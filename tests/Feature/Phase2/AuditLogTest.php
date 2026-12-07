<?php

namespace Tests\Feature\Phase2;

use App\Models\AuditLog;
use App\Models\Location;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use LogicException;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_admin_actions_are_logged_and_sensitive_fields_are_redacted(): void
    {
        $admin = User::factory()->create();
        $admin->givePermissionTo('locations.manage');

        $this->actingAs($admin)->post('/admin/locations', [
            'type' => 'country',
            'name_en' => 'Audited Country',
        ])->assertRedirect();

        $log = AuditLog::where('action', 'location.created')
            ->where('entity_type', Location::class)
            ->latest('id')
            ->first();

        $this->assertNotNull($log);
        $this->assertSame($admin->id, $log->actor_id);

        /** @var AuditLogger $logger */
        $logger = app(AuditLogger::class);
        $sanitized = $logger->record(
            $admin,
            'security.test',
            User::class,
            $admin->id,
            ['password' => 'secret123', 'phone' => '03001112233', 'name' => 'Safe'],
            ['two_factor_secret' => 'TOTP_SECRET', 'cnic_number' => '12345-6789012-3'],
        );

        $this->assertSame('[REDACTED]', $sanitized->before_changes['password']);
        $this->assertSame('[REDACTED]', $sanitized->before_changes['phone']);
        $this->assertSame('Safe', $sanitized->before_changes['name']);
        $this->assertSame('[REDACTED]', $sanitized->after_changes['two_factor_secret']);
        $this->assertSame('[REDACTED]', $sanitized->after_changes['cnic_number']);
    }

    public function test_audit_logs_are_immutable_and_protected_from_unauthorized_users(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $this->actingAs($customer)->get('/admin/audit-logs')->assertStatus(403);

        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('super_admin');

        $log = AuditLog::create([
            'actor_id' => $superAdmin->id,
            'action' => 'immutable.check',
            'entity_type' => User::class,
            'entity_id' => $superAdmin->id,
        ]);

        $this->assertFalse($superAdmin->can('update', $log));
        $this->assertFalse($superAdmin->can('delete', $log));

        $this->expectException(LogicException::class);
        $log->update(['action' => 'tampered']);
    }
}
