<?php

namespace Tests\Feature\Phase4;

use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StaticPagesTest extends TestCase
{
    #[DataProvider('staticPageProvider')]
    public function test_static_pages_render(string $url, string $component, string $expectedText): void
    {
        $this->get($url)
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page->component($component))
            ->assertSee($expectedText, false);
    }

    public static function staticPageProvider(): array
    {
        return [
            'about' => ['/about', 'Static/About', 'About KaamLink'],
            'contact' => ['/contact', 'Static/Contact', 'Contact Us'],
            'privacy' => ['/privacy', 'Static/Privacy', 'Privacy Policy'],
            'terms' => ['/terms', 'Static/Terms', 'Terms'],
        ];
    }

    public function test_contact_page_invents_no_contact_details(): void
    {
        $response = $this->get('/contact');
        $response->assertStatus(200);
        $response->assertDontSee('0300');
        $response->assertDontSee('@kaamlink');
    }
}
