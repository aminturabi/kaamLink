<?php

namespace Tests\Feature\Phase11;

use App\Services\BookingService;
use Tests\Feature\Phase5\CreatesPhase5Data;
use Tests\TestCase;

/**
 * Phase 11 (F4): CSV formula injection. Display names are
 * user-controlled, and a cell starting with =, +, - or @ executes as a
 * formula when the exported CSV is opened in a spreadsheet.
 * ReportController prefixes such cells with a single quote so they
 * render as text, never as a formula.
 */
class CsvExportSanitizationTest extends TestCase
{
    use CreatesPhase5Data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPhase5Catalog();
    }

    public function test_formula_like_customer_names_are_neutralised_in_bookings_export(): void
    {
        $admin = $this->adminUser();
        $worker = $this->publishedElectricianInMardan();

        foreach (['=2+5+cmd', '+2+5+cmd', '-2+5+cmd', '@2+5+cmd'] as $name) {
            $customer = $this->customer(['name' => $name]);
            $request = $this->openRequest($customer);
            app(BookingService::class)->assignWorker($request, $worker, $admin);
        }

        $content = $this->actingAs($admin)
            ->get('/admin/reports/bookings/export')
            ->assertOk()
            ->streamedContent();

        foreach (['=2+5+cmd', '+2+5+cmd', '-2+5+cmd', '@2+5+cmd'] as $name) {
            // The cell must appear single-quote-prefixed...
            $this->assertStringContainsString("'{$name}", $content, "Name {$name} was not neutralised");
            // ...and never bare at a cell boundary.
            $this->assertStringNotContainsString(",{$name}", $content, "Name {$name} appears as a live formula");
        }
    }

    public function test_ordinary_names_are_untouched_in_exports(): void
    {
        $admin = $this->adminUser();
        $worker = $this->publishedElectricianInMardan();
        $customer = $this->customer(['name' => 'Amin Khan']);
        $request = $this->openRequest($customer);
        app(BookingService::class)->assignWorker($request, $worker, $admin);

        $content = $this->actingAs($admin)
            ->get('/admin/reports/bookings/export')
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('Amin Khan', $content);
        $this->assertStringNotContainsString("'Amin Khan", $content);
    }
}
