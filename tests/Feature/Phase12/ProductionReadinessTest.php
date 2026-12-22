<?php

namespace Tests\Feature\Phase12;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Phase 12 — Production Deployment (preparation).
 *
 * Guards the deploy-time surface: the health endpoint the host pings,
 * error pages that must not leak internals, a production-safe seeder,
 * the production-safe .env.example, trusted-proxy behaviour behind a
 * load balancer, and the rule that keeps `php artisan config:cache`
 * safe (no env() calls outside config/).
 */
class ProductionReadinessTest extends TestCase
{
    public function test_health_endpoint_returns_ok(): void
    {
        // The host's uptime check pings /up (registered in
        // bootstrap/app.php via withRouting(health: '/up')).
        $this->get('/up')->assertOk();
    }

    public function test_missing_page_does_not_leak_internals_when_debug_is_off(): void
    {
        config(['app.debug' => false]);

        $response = $this->get('/this-page-does-not-exist');

        $response->assertNotFound();
        $response->assertDontSee('Stack trace');
        $response->assertDontSee('Illuminate\\');
        $response->assertDontSee('APP_DEBUG');
    }

    public function test_database_seeder_is_production_safe(): void
    {
        // Phase 12 — DatabaseSeeder must create NO test/demo users and
        // NO fake data: only roles/permissions and the explicit UNSET
        // commission state. The Laravel scaffold's Test User
        // (test@example.com) was removed because a known-email account
        // must never be created by a production deploy step.
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
        $this->assertSame(0, User::count());
        $this->assertTrue(Role::where('name', 'super_admin')->exists());
        $this->assertTrue(Role::where('name', 'customer')->exists());
        $this->assertTrue(Role::where('name', 'worker')->exists());

        $rule = DB::table('commission_rules')->first();
        $this->assertNotNull($rule);
        $this->assertSame(0, (int) $rule->is_active);
        $this->assertSame('0.00', number_format((float) $rule->percentage, 2));
    }

    public function test_env_example_is_production_safe(): void
    {
        $example = file_get_contents(base_path('.env.example'));
        $this->assertNotFalse($example);

        $values = [];
        foreach (explode("\n", $example) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            [$key, $value] = array_pad(explode('=', $line, 2), 2, '');
            $values[$key] = trim($value, '"');
        }

        $this->assertSame('production', $values['APP_ENV'] ?? null);
        $this->assertSame('false', $values['APP_DEBUG'] ?? null);
        $this->assertSame('true', $values['SESSION_SECURE_COOKIE'] ?? null);
        $this->assertSame('true', $values['SESSION_ENCRYPT'] ?? null);
        // A real mailer, never the log driver (reset tokens would land
        // in the log file).
        $this->assertSame('smtp', $values['MAIL_MAILER'] ?? null);
        // Log rotation instead of a single file growing forever.
        $this->assertSame('daily', $values['LOG_STACK'] ?? null);
        // Trusted-proxy setting exists (bootstrap/app.php reads it).
        $this->assertArrayHasKey('TRUSTED_PROXIES', $values);
        // No real secret may ever be committed in the example.
        $this->assertSame('', $values['APP_KEY'] ?? null);
        $this->assertSame('', $values['DB_PASSWORD'] ?? null);
    }

    public function test_forwarded_https_is_trusted_behind_a_proxy(): void
    {
        // Phase 12 — hosts terminate TLS at their load balancer and
        // forward X-Forwarded-Proto. With TRUSTED_PROXIES unset the
        // default is '*', so the app must see the request as secure:
        // otherwise secure cookies are never sent and sign-in breaks.
        // NOTE: the URL must be explicit http here. The test .env sets
        // APP_URL to https, and $this->call('/') builds the request
        // from APP_URL — that bakes HTTPS=on into the request and the
        // assertion would pass even with no trusted proxy at all.
        $this->call('GET', 'http://kaamlink.example.com/', [], [], [], ['HTTP_X_FORWARDED_PROTO' => 'https']);

        $this->assertTrue(request()->secure());
    }

    public function test_no_env_calls_outside_config(): void
    {
        // `php artisan config:cache` (a standard deploy step) makes
        // env() return null everywhere except config files. Any env()
        // call in app/, routes/ or database/ would silently break in
        // production, so none may exist there.
        $offenders = [];
        $dirs = [base_path('app'), base_path('routes'), base_path('database')];

        foreach ($dirs as $dir) {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($iterator as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }
                $contents = file_get_contents($file->getPathname());
                if (preg_match('/\benv\s*\(/', $contents)) {
                    $offenders[] = $file->getPathname();
                }
            }
        }

        $this->assertSame([], $offenders, 'env() calls found outside config/: '.implode(', ', $offenders));
    }
}
