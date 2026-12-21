<?php

namespace Tests\Feature\Phase10;

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Phase5\CreatesPhase5Data;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use CreatesPhase5Data;

    public function test_english_is_ltr_and_urdu_and_pashto_are_rtl(): void
    {
        $this->withCookie('kaamlink_locale', 'en')
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'en')
                ->where('dir', 'ltr')
            );

        $this->withCookie('kaamlink_locale', 'ur')
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'ur')
                ->where('dir', 'rtl')
            );

        $this->withCookie('kaamlink_locale', 'ps')
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'ps')
                ->where('dir', 'rtl')
            );
    }

    public function test_locale_switch_persists_in_session_cookie_and_user_profile(): void
    {
        $user = $this->customer();

        $this->actingAs($user)
            ->post('/locale', ['locale' => 'ps'])
            ->assertRedirect()
            ->assertSessionHas('locale', 'ps');

        $this->assertSame('ps', $user->fresh()->preferred_locale);

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertInertia(function (Assert $page) {
                $page->where('locale', 'ps')->where('dir', 'rtl');
                // translations is a FLAT dotted-key array, so where() dot paths
                // cannot address it — read it via toArray() instead.
                $translations = $page->toArray()['props']['translations'];
                $this->assertSame('کور', $translations['nav.home']);
                $this->assertSame('بکینګونه', $translations['bookings.title']);
                $this->assertSame('د مالیاتو لنډیز', $translations['admin.dashboard.finance_summary']);
            });
    }

    public function test_guest_locale_switch_persists_via_cookie(): void
    {
        $this->post('/locale', ['locale' => 'ur'])
            ->assertRedirect()
            ->assertSessionHas('locale', 'ur')
            ->assertCookie('kaamlink_locale', 'ur');
    }

    public function test_invalid_locale_is_rejected(): void
    {
        $this->post('/locale', ['locale' => 'fr'])->assertSessionHasErrors('locale');
    }

    public function test_public_pages_render_in_each_locale(): void
    {
        foreach (['en', 'ur', 'ps'] as $locale) {
            $this->withCookie('kaamlink_locale', $locale)->get('/')->assertOk();
            $this->withCookie('kaamlink_locale', $locale)->get('/workers')->assertOk();
            $this->withCookie('kaamlink_locale', $locale)->get('/about')->assertOk();
            $this->withCookie('kaamlink_locale', $locale)->get('/privacy')->assertOk();
            $this->withCookie('kaamlink_locale', $locale)->get('/terms')->assertOk();
            $this->withCookie('kaamlink_locale', $locale)->get('/login')->assertOk();
        }
    }

    public function test_authenticated_pages_render_in_pashto(): void
    {
        $this->setUpPhase5Catalog();
        $customer = $this->customer();
        $admin = $this->adminUser();

        $this->actingAs($customer)
            ->withCookie('kaamlink_locale', 'ps')
            ->get('/requests/create')
            ->assertOk()
            ->assertInertia(function (Assert $page) {
                $page->where('locale', 'ps');
                $this->assertSame('نوې د خدمت غوښتنه', $page->toArray()['props']['translations']['requests.create']);
            });

        $this->actingAs($customer)
            ->withCookie('kaamlink_locale', 'ps')
            ->get('/bookings')
            ->assertOk();

        $this->actingAs($customer)
            ->withCookie('kaamlink_locale', 'ps')
            ->get('/notifications')
            ->assertOk()
            ->assertInertia(function (Assert $page) {
                $this->assertSame('خبرتیاوې', $page->toArray()['props']['translations']['notifications.title']);
            });

        $this->actingAs($admin)
            ->withCookie('kaamlink_locale', 'ps')
            ->get('/admin')
            ->assertOk()
            ->assertInertia(function (Assert $page) {
                $this->assertSame('د مالیاتو لنډیز', $page->toArray()['props']['translations']['admin.dashboard.finance_summary']);
            });

        $this->actingAs($admin)
            ->withCookie('kaamlink_locale', 'ur')
            ->get('/admin/reports')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('locale', 'ur'));
    }

    public function test_translations_shared_prop_contains_no_english_fallback_for_pashto(): void
    {
        // Spot-check Phase 5-9 strings that were English fallbacks before Phase 10.
        // translations is a FLAT dotted-key array — read it via toArray().
        $expected = [
            'requests.title' => 'د خدمت غوښتنې',
            'notifications.title' => 'خبرتیاوې',
            'messages.title' => 'پیغامونه',
            'reviews.title' => 'بیاکتنې',
            'complaints.title' => 'شکایتونه',
            'commissions.title' => 'د کمېشن اصول',
            'finance.title' => 'مالیات',
            'earnings.title' => 'زما ګټه',
            'settlements.title' => 'تصفیې',
            'payments.title' => 'تادیات',
        ];

        $this->withCookie('kaamlink_locale', 'ps')
            ->get('/')
            ->assertOk()
            ->assertInertia(function (Assert $page) use ($expected) {
                $translations = $page->toArray()['props']['translations'];
                foreach ($expected as $key => $value) {
                    $this->assertSame($value, $translations[$key] ?? null, "Pashto translation wrong for {$key}");
                }
            });
    }
}
