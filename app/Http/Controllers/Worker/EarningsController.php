<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Services\CommissionService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Phase 8 — Commission & Financial Settlements.
 *
 * A worker sees only their own earnings: gross, commission deducted,
 * net earnings, commission owed vs collected, plus their own ledger
 * entries and settlements. Never another worker's.
 */
class EarningsController extends Controller
{
    public function __construct(private readonly CommissionService $commissions) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $profile = $user->workerProfile;
        abort_unless($profile !== null, 403, 'A worker profile is required.');

        $transactions = $profile->commissionTransactions()
            ->with('booking:id,booking_number')
            ->latest('created_at')
            ->paginate(15, ['*'], 'transactions_page')
            ->withQueryString()
            ->through(fn ($t) => $t->toArrayFor());

        $settlements = $profile->settlements()
            ->latest('created_at')
            ->paginate(10, ['*'], 'settlements_page')
            ->withQueryString()
            ->through(fn ($s) => $s->toArrayFor());

        return Inertia::render('Worker/Earnings/Index', [
            'summary' => $this->commissions->workerEarnings($profile),
            'transactions' => $transactions,
            'settlements' => $settlements,
        ]);
    }
}
