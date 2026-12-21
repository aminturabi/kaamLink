<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingPayment;
use App\Services\CommissionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Phase 8 — Commission & Financial Settlements.
 *
 * Cash-first: the customer pays the worker in cash, and the cash
 * received for a completed booking is recorded here — by the worker
 * who collected it, or by an admin. No payment gateway, no card or
 * bank details are ever stored. The customer never records a payment.
 */
class BookingPaymentController extends Controller
{
    public function __construct(private readonly CommissionService $commissions) {}

    public function store(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('create', [BookingPayment::class, $booking]);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:10000000'],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->commissions->recordBookingPayment(
                $booking,
                $request->user(),
                (float) $validated['amount'],
                $validated['reference'] ?? null,
                $validated['notes'] ?? null
            );
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Cash payment recorded.');
    }
}
