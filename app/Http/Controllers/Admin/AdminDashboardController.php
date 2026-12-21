<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\ComplaintStatus;
use App\Enums\ServiceRequestStatus;
use App\Enums\SettlementStatus;
use App\Enums\WorkerPublicationStatus;
use App\Enums\WorkerVerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\CommissionSettlement;
use App\Models\CommissionTransaction;
use App\Models\Complaint;
use App\Models\Location;
use App\Models\Occupation;
use App\Models\OccupationCategory;
use App\Models\Review;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\WorkerProfile;
use App\Services\CommissionService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Phase 9 — Complete admin dashboard.
 *
 * One admin home page consolidating what was scattered across
 * separate admin pages. Every number is computed from the live
 * database — no seeded or fake figures — and every card links
 * through to its existing admin list page. Empty states are shown
 * when there is nothing yet (all finance figures are zero until a
 * booking completes with a final amount under an active rule).
 *
 * Sections are permission-gated: finance is shown only to users
 * with commissions.manage, user counts only to staff.manage, and
 * recent audit entries only to reports.view holders.
 */
class AdminDashboardController extends Controller
{
    public function __construct(private readonly CommissionService $commissions) {}

    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $canViewFinance = $user->can('commissions.manage');
        $canViewLogs = $user->can('reports.view') || $user->hasRole('super_admin');
        $canManageStaff = $user->can('staff.manage');

        return Inertia::render('Admin/Index', [
            'stats' => [
                'locations_total' => Location::count(),
                'locations_active' => Location::where('is_active', true)->count(),
                'categories_total' => OccupationCategory::count(),
                'occupations_total' => Occupation::count(),
                'workers_total' => WorkerProfile::count(),
                'workers_published' => WorkerProfile::where('publication_status', WorkerPublicationStatus::Published->value)->count(),
            ],
            'usersByRole' => $canManageStaff ? [
                'super_admin' => User::role('super_admin')->count(),
                'admin_staff' => User::role('admin_staff')->count(),
                'customer' => User::role('customer')->count(),
                'worker' => User::role('worker')->count(),
                'suspended' => User::where('status', 'suspended')->count(),
            ] : null,
            'workers' => [
                'pending_verification' => WorkerProfile::where('verification_status', WorkerVerificationStatus::PendingReview->value)->count(),
                'approved' => WorkerProfile::where('verification_status', WorkerVerificationStatus::Approved->value)->count(),
                'published' => WorkerProfile::where('publication_status', WorkerPublicationStatus::Published->value)->count(),
                'suspended' => WorkerProfile::where('verification_status', WorkerVerificationStatus::Suspended->value)->count(),
            ],
            'requestsByStatus' => ServiceRequest::query()
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->mapWithKeys(fn ($total, $status) => [$status => (int) $total])
                ->all(),
            'bookingsByStatus' => Booking::query()
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->mapWithKeys(fn ($total, $status) => [$status => (int) $total])
                ->all(),
            'complaints' => [
                'open' => Complaint::where('status', ComplaintStatus::Open->value)->count(),
                'under_review' => Complaint::where('status', ComplaintStatus::UnderReview->value)->count(),
                'recent_open' => Complaint::with(['booking:id,booking_number', 'filer:id,name'])
                    ->whereIn('status', [ComplaintStatus::Open->value, ComplaintStatus::UnderReview->value])
                    ->latest('created_at')
                    ->limit(5)
                    ->get()
                    ->map(fn (Complaint $c) => [
                        'id' => $c->id,
                        'booking_number' => $c->booking?->booking_number,
                        'filed_by_name' => $c->filer?->name,
                        'category' => $c->category->value,
                        'status' => $c->status->value,
                        'created_at' => $c->created_at?->toIso8601String(),
                    ]),
            ],
            'actionNeeded' => [
                'workers_pending_verification' => WorkerProfile::where('verification_status', WorkerVerificationStatus::PendingReview->value)->count(),
                'complaints_open' => Complaint::where('status', ComplaintStatus::Open->value)->count(),
                'bookings_disputed' => Booking::where('status', BookingStatus::Disputed->value)->count(),
                'requests_open' => ServiceRequest::where('status', ServiceRequestStatus::Open->value)->count(),
                'settlements_pending' => CommissionSettlement::whereIn('status', [SettlementStatus::Pending->value, SettlementStatus::PartiallyPaid->value])->count(),
            ],
            'recentReviews' => Review::with(['workerProfile:id,display_name', 'customer:id,name'])
                ->latest('created_at')
                ->limit(5)
                ->get()
                ->map(fn (Review $r) => [
                    'id' => $r->id,
                    'rating' => $r->rating,
                    'comment' => $r->comment,
                    'worker_name' => $r->workerProfile?->display_name,
                    'customer_name' => $r->customer?->name,
                    'is_hidden' => $r->is_hidden,
                    'created_at' => $r->created_at?->toIso8601String(),
                ]),
            'finance' => $canViewFinance ? array_merge(
                $this->commissions->platformSummary(),
                [
                    'pending_settlements' => CommissionSettlement::whereIn('status', [SettlementStatus::Pending->value, SettlementStatus::PartiallyPaid->value])->count(),
                    'pending_settlements_amount' => round(
                        (float) CommissionSettlement::whereIn('status', [SettlementStatus::Pending->value, SettlementStatus::PartiallyPaid->value])->sum('total_amount')
                        - (float) CommissionSettlement::whereIn('status', [SettlementStatus::Pending->value, SettlementStatus::PartiallyPaid->value])->sum('paid_amount'),
                        2
                    ),
                ],
            ) : null,
            'recentLogs' => $canViewLogs
                ? AuditLog::with('actor:id,name')
                    ->latest('created_at')
                    ->limit(8)
                    ->get()
                    ->map(fn (AuditLog $log) => [
                        'id' => $log->id,
                        'action' => $log->action,
                        'entity_type' => class_basename($log->entity_type),
                        'entity_id' => $log->entity_id,
                        'actor_name' => $log->actor?->name,
                        'created_at' => $log->created_at?->toIso8601String(),
                    ])
                : [],
        ]);
    }
}
