<?php

namespace Tests\Feature\Phase8;

use App\Models\CommissionSettlement;
use App\Models\CommissionTransaction;
use App\Services\SettlementService;
use Tests\TestCase;

class SettlementTest extends TestCase
{
    use CreatesPhase8Data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPhase5Catalog();
    }

    public function test_settlement_groups_unpaid_commission(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBookingWithAmount(10000, 10);
        $entry = $this->commissionFor($booking);

        $settlement = app(SettlementService::class)->createSettlement(
            $worker, $admin, [$entry->id], 'CASH-001', 'Collected at the shop.'
        );

        $this->assertSame('pending', $settlement->status->value);
        $this->assertSame('1000.00', (string) $settlement->total_amount);
        $this->assertSame('0.00', (string) $settlement->paid_amount);
        $this->assertCount(1, $settlement->items);
        $this->assertSame('1000.00', (string) $settlement->items->first()->amount_applied);
        $this->assertDatabaseHas('audit_logs', ['action' => 'settlement.created']);
    }

    public function test_partial_payment_moves_to_partially_paid(): void
    {
        [$customer, $worker, $admin, $booking1] = $this->completedBookingWithAmount(10000, 10);
        $entry1 = $this->commissionFor($booking1);

        $service = app(SettlementService::class);
        $settlement = $service->createSettlement($worker, $admin, [$entry1->id]);

        $service->recordPayment($settlement->fresh(), $admin, 400, 'RCPT-1');

        $fresh = $settlement->fresh();
        $this->assertSame('partially_paid', $fresh->status->value);
        $this->assertSame('400.00', (string) $fresh->paid_amount);
        $this->assertSame(600.0, $fresh->remainingAmount());
        $this->assertSame('400.00', (string) $entry1->fresh()->settled_amount);
        $this->assertDatabaseCount('commission_settlement_payments', 1);
    }

    public function test_full_payment_marks_paid_and_notifies_the_worker(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBookingWithAmount(10000, 10);
        $entry = $this->commissionFor($booking);

        $service = app(SettlementService::class);
        $settlement = $service->createSettlement($worker, $admin, [$entry->id]);
        $service->recordPayment($settlement->fresh(), $admin, 1000, 'RCPT-FULL');

        $fresh = $settlement->fresh();
        $this->assertSame('paid', $fresh->status->value);
        $this->assertNotNull($fresh->paid_at);
        $this->assertSame('1000.00', (string) $entry->fresh()->settled_amount);
        $this->assertSame(0.0, $entry->fresh()->outstandingAmount());

        $this->assertTrue(
            $worker->user->fresh()->notifications
                ->contains(fn ($n) => ($n->data['kind'] ?? null) === 'settlement_paid')
        );
    }

    public function test_overpayment_is_rejected(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBookingWithAmount(10000, 10);
        $entry = $this->commissionFor($booking);

        $service = app(SettlementService::class);
        $settlement = $service->createSettlement($worker, $admin, [$entry->id]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $service->recordPayment($settlement->fresh(), $admin, 1001);
    }

    public function test_payment_on_a_paid_settlement_is_rejected(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBookingWithAmount(10000, 10);
        $entry = $this->commissionFor($booking);

        $service = app(SettlementService::class);
        $settlement = $service->createSettlement($worker, $admin, [$entry->id]);
        $service->recordPayment($settlement->fresh(), $admin, 1000, 'RCPT-FULL');

        $this->assertSame('paid', $settlement->fresh()->status->value);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $service->recordPayment($settlement->fresh(), $admin, 1);
    }

    public function test_entry_in_open_settlement_cannot_be_grouped_again(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBookingWithAmount(10000, 10);
        $entry = $this->commissionFor($booking);

        $service = app(SettlementService::class);
        $service->createSettlement($worker, $admin, [$entry->id]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $service->createSettlement($worker, $admin, [$entry->id]);
    }

    public function test_worker_cannot_create_a_settlement_via_http(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBookingWithAmount(10000, 10);
        $entry = $this->commissionFor($booking);

        $this->actingAs($worker->user)
            ->post('/admin/settlements', [
                'worker_profile_id' => $worker->id,
                'transaction_ids' => [$entry->id],
            ])
            ->assertForbidden();
    }

    public function test_admin_staff_can_create_settlement_and_record_payment(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBookingWithAmount(10000, 10);
        $entry = $this->commissionFor($booking);
        $staff = $this->staffUser();

        $this->actingAs($staff)
            ->post('/admin/settlements', [
                'worker_profile_id' => $worker->id,
                'transaction_ids' => [$entry->id],
                'reference' => 'CASH-STAFF',
            ])
            ->assertRedirect();

        $settlement = CommissionSettlement::firstOrFail();
        $this->assertSame('1000.00', (string) $settlement->total_amount);

        $this->actingAs($staff)
            ->post("/admin/settlements/{$settlement->id}/payments", ['amount' => 1000, 'reference' => 'RCPT-STAFF'])
            ->assertRedirect();

        $this->assertSame('paid', $settlement->fresh()->status->value);
    }

    public function test_settlement_totals_match_the_underlying_transactions(): void
    {
        [$customer, $worker, $admin, $booking1] = $this->completedBookingWithAmount(10000, 10);
        $entry1 = $this->commissionFor($booking1);

        $service = app(SettlementService::class);
        $settlement = $service->createSettlement($worker, $admin, [$entry1->id]);
        $service->recordPayment($settlement->fresh(), $admin, 400);

        $this->assertSame(
            (float) $settlement->items()->sum('amount_applied'),
            (float) $settlement->total_amount
        );
        $this->assertSame(
            (float) $settlement->payments()->sum('amount'),
            (float) $settlement->fresh()->paid_amount
        );
    }
}
