<?php

namespace Tests\Feature;

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class Phase1FoundationTest extends TestCase
{
    public function test_homepage_renders_with_kaamlink_branding_and_default_ltr(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('dir="ltr"', false);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->where('brand.name', 'KaamLink')
            ->where('brand.name_ur', 'کام لنک')
            ->where('locale', 'en')
            ->where('dir', 'ltr')
            ->where('auth.user', null)
        );
    }

    public function test_locale_switches_to_urdu_and_pashto_with_rtl_direction(): void
    {
        foreach (['ur', 'ps'] as $rtlLocale) {
            $postResponse = $this->from('/')->post('/locale', ['locale' => $rtlLocale]);
            $postResponse->assertRedirect('/');

            $pageResponse = $this->withSession(['locale' => $rtlLocale])->get('/');
            $pageResponse->assertStatus(200);
            $pageResponse->assertSee('dir="rtl"', false);
            $pageResponse->assertInertia(fn (Assert $page) => $page
                ->where('locale', $rtlLocale)
                ->where('dir', 'rtl')
            );
        }
    }

    public function test_invalid_locale_is_rejected(): void
    {
        $response = $this->post('/locale', ['locale' => 'fr']);

        $response->assertSessionHasErrors('locale');
    }

    public function test_login_and_register_pages_render_via_inertia(): void
    {
        $this->get('/login')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));

        $this->get('/register')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Register'));
    }

    public function test_dashboard_requires_authentication(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_user_model_hides_private_contact_and_security_attributes(): void
    {
        $user = new User([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'phone' => '03001234567',
            'password' => 'secret-password',
        ]);

        $serialized = $user->toArray();

        $this->assertArrayNotHasKey('phone', $serialized);
        $this->assertArrayNotHasKey('password', $serialized);
        $this->assertArrayNotHasKey('remember_token', $serialized);
        $this->assertArrayNotHasKey('two_factor_secret', $serialized);
        $this->assertArrayNotHasKey('two_factor_recovery_codes', $serialized);
    }
}
