<?php

namespace Tests\Feature\Phase5;

use App\Models\ServiceRequest;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ServiceRequestOwnershipTest extends TestCase
{
    use CreatesPhase5Data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPhase5Catalog();
    }

    public function test_owner_can_view_own_request_with_private_address(): void
    {
        $customer = $this->customer();
        $request = $this->openRequest($customer, ['address_summary' => 'House 12, Street 3, Mardan']);

        $this->actingAs($customer)
            ->get("/requests/{$request->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Requests/Show')
                ->where('serviceRequest.request_number', $request->request_number)
                ->where('serviceRequest.address_summary', 'House 12, Street 3, Mardan')
                ->where('serviceRequest.customer.phone', $customer->phone)
            );
    }

    public function test_other_customer_cannot_view_or_cancel_the_request(): void
    {
        $customer = $this->customer();
        $other = $this->customer();
        $request = $this->openRequest($customer);

        $this->actingAs($other)->get("/requests/{$request->id}")->assertForbidden();
        $this->actingAs($other)->patch("/requests/{$request->id}/cancel")->assertForbidden();
        $this->assertSame('open', $request->fresh()->status->value);
    }

    public function test_unrelated_worker_cannot_view_the_request(): void
    {
        $customer = $this->customer();
        $request = $this->openRequest($customer, [
            'occupation_id' => $this->plumber->id,
            'location_id' => $this->peshawar->id,
        ]);
        $electrician = $this->publishedElectricianInMardan();

        $this->actingAs($electrician->user)->get("/requests/{$request->id}")->assertForbidden();
    }

    public function test_owner_can_cancel_an_open_request(): void
    {
        $customer = $this->customer();
        $request = $this->openRequest($customer);

        $this->actingAs($customer)
            ->patch("/requests/{$request->id}/cancel", ['reason' => 'No longer needed'])
            ->assertRedirect();

        $this->assertSame('cancelled', $request->fresh()->status->value);
    }

    public function test_cancelled_request_cannot_be_cancelled_again(): void
    {
        $customer = $this->customer();
        $request = $this->openRequest($customer, ['status' => 'cancelled']);

        $this->actingAs($customer)
            ->patch("/requests/{$request->id}/cancel")
            ->assertSessionHasErrors('status');
    }

    public function test_customer_dashboard_lists_own_requests_and_bookings(): void
    {
        $customer = $this->customer();
        $other = $this->customer();
        $this->openRequest($customer);
        $this->openRequest($other);

        $this->actingAs($customer)
            ->get('/requests')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Requests/Index')
                ->has('requests.data', 1)
                ->where('requests.data.0.customer.phone', $customer->phone)
            );
    }
}
