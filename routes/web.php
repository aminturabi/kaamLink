<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminSettingsController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\CommissionRuleController;
use App\Http\Controllers\Admin\FinanceController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\OccupationCategoryController;
use App\Http\Controllers\Admin\OccupationController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ServiceRequestController as AdminServiceRequestController;
use App\Http\Controllers\Admin\SettlementController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\WorkerController;
use App\Http\Controllers\Admin\ComplaintController as AdminComplaintController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\BookingPaymentController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\Customer\BookingController as CustomerBookingController;
use App\Http\Controllers\Customer\ReviewController as CustomerReviewController;
use App\Http\Controllers\Customer\ServiceRequestController as CustomerServiceRequestController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Public\CategoriesController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\OccupationsController;
use App\Http\Controllers\Public\StaticController;
use App\Http\Controllers\Public\WorkersController as PublicWorkersController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\Worker\BookingController as WorkerBookingController;
use App\Http\Controllers\Worker\EarningsController;
use App\Http\Controllers\Worker\ProfileController as WorkerProfileController;
use App\Http\Controllers\Worker\ReviewController as WorkerReviewController;
use App\Http\Controllers\Worker\ServiceRequestController as WorkerServiceRequestController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Public website (Phase 4). All of these serve published workers only;
// privacy is enforced in the controllers via WorkerDirectoryService.
Route::get('/', HomeController::class)->name('home');

Route::get('/workers', [PublicWorkersController::class, 'index'])->name('workers.index');
Route::get('/workers/{worker}', [PublicWorkersController::class, 'show'])->name('workers.show');

Route::get('/categories', [CategoriesController::class, 'index'])->name('categories.index');
Route::get('/categories/{category}', [CategoriesController::class, 'show'])->name('categories.show');

Route::get('/occupations/{occupation}', [OccupationsController::class, 'show'])->name('occupations.show');

Route::get('/about', [StaticController::class, 'about'])->name('about');
Route::get('/contact', [StaticController::class, 'contact'])->name('contact');
Route::get('/privacy', [StaticController::class, 'privacy'])->name('privacy');
Route::get('/terms', [StaticController::class, 'terms'])->name('terms');

Route::post('/locale', function (Request $request) {
    $supported = array_keys(config('branding.locales', ['en' => []]));

    $validated = $request->validate([
        'locale' => ['required', 'string', 'in:'.implode(',', $supported)],
    ]);

    $locale = $validated['locale'];
    $request->session()->put('locale', $locale);

    if ($request->user()) {
        $request->user()->forceFill(['preferred_locale' => $locale])->save();
    }

    return back()->withCookie(cookie('kaamlink_locale', $locale, 60 * 24 * 365));
})->name('locale.update');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', function (Request $request) {
        $user = $request->user();

        if ($user->hasAnyRole(['super_admin', 'admin_staff'])) {
            return redirect()->route('admin.dashboard');
        }

        return Inertia::render('Dashboard', [
            'roles' => $user->getRoleNames()->values()->all(),
        ]);
    })->name('dashboard');

    // Customer — service requests & bookings (Phase 5). Any authenticated
    // user acts as a customer for their own requests; ownership is enforced
    // by policies + BookingService on every route.
    Route::get('/requests', [CustomerServiceRequestController::class, 'index'])->name('requests.index');
    Route::get('/requests/create', [CustomerServiceRequestController::class, 'create'])->name('requests.create');
    Route::post('/requests', [CustomerServiceRequestController::class, 'store'])->name('requests.store');
    Route::get('/requests/{serviceRequest}', [CustomerServiceRequestController::class, 'show'])->name('requests.show');
    Route::patch('/requests/{serviceRequest}/cancel', [CustomerServiceRequestController::class, 'cancel'])->name('requests.cancel');
    Route::get('/requests/{serviceRequest}/attachments/{attachment}/download', [CustomerServiceRequestController::class, 'downloadAttachment'])->name('requests.attachments.download');

    Route::get('/bookings', [CustomerBookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/{booking}', [CustomerBookingController::class, 'show'])->name('bookings.show');
    Route::patch('/bookings/{booking}/confirm', [CustomerBookingController::class, 'confirm'])->name('bookings.confirm');
    Route::patch('/bookings/{booking}/confirm-completed', [CustomerBookingController::class, 'confirmCompleted'])->name('bookings.confirm-completed');
    Route::patch('/bookings/{booking}/cancel', [CustomerBookingController::class, 'cancel'])->name('bookings.cancel');
    Route::patch('/bookings/{booking}/dispute', [CustomerBookingController::class, 'dispute'])->name('bookings.dispute');

    // Phase 6 — Communication & Notifications. The conversation routes
    // live on the booking itself (no open chat, no chat without a
    // booking); any participant — customer or assigned worker — uses
    // the same URLs, and access is enforced by the controller/policy.
    Route::get('/bookings/{booking}/conversation', [ConversationController::class, 'show'])->name('bookings.conversation');
    Route::post('/bookings/{booking}/messages', [ConversationController::class, 'store'])->name('bookings.messages.store');

    // Phase 6 — notification centre (own notifications only).
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Phase 7 — Reviews & Complaints. Reviews live on a booking: the
    // customer posts one after completion; the worker replies once.
    // Complaints are filed by either participant and are never public.
    Route::post('/bookings/{booking}/reviews', [CustomerReviewController::class, 'store'])->name('bookings.reviews.store');
    Route::get('/complaints', [ComplaintController::class, 'index'])->name('complaints.index');
    Route::get('/complaints/{complaint}', [ComplaintController::class, 'show'])->name('complaints.show');
    Route::post('/bookings/{booking}/complaints', [ComplaintController::class, 'store'])->name('bookings.complaints.store');

    // Phase 11 — account security: password change + two-factor
    // authentication (Fortify endpoints; this page only renders state).
    Route::get('/security', [SecurityController::class, 'index'])->name('security.index');

    // Phase 8 — cash payments. The assigned worker (who collected the
    // cash) or an admin records the cash received for a completed
    // booking. No payment gateway; no card/bank details are stored.
    Route::post('/bookings/{booking}/payments', [BookingPaymentController::class, 'store'])->name('bookings.payments.store');
});

Route::middleware(['auth', 'role:worker'])
    ->prefix('worker')
    ->name('worker.')
    ->group(function () {
        // Worker — incoming service requests (Phase 5).
        Route::get('/requests', [WorkerServiceRequestController::class, 'index'])->name('requests.index');
        Route::get('/requests/{serviceRequest}', [WorkerServiceRequestController::class, 'show'])->name('requests.show');
        Route::post('/requests/{serviceRequest}/accept', [WorkerServiceRequestController::class, 'accept'])->name('requests.accept');
        Route::post('/requests/{serviceRequest}/decline', [WorkerServiceRequestController::class, 'decline'])->name('requests.decline');

        // Worker — assigned bookings (Phase 5).
        Route::get('/bookings', [WorkerBookingController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/{booking}', [WorkerBookingController::class, 'show'])->name('bookings.show');
        Route::patch('/bookings/{booking}/accept', [WorkerBookingController::class, 'accept'])->name('bookings.accept');
        Route::patch('/bookings/{booking}/decline', [WorkerBookingController::class, 'decline'])->name('bookings.decline');
        Route::patch('/bookings/{booking}/start', [WorkerBookingController::class, 'start'])->name('bookings.start');
        Route::patch('/bookings/{booking}/complete', [WorkerBookingController::class, 'complete'])->name('bookings.complete');
        Route::patch('/bookings/{booking}/cancel', [WorkerBookingController::class, 'cancel'])->name('bookings.cancel');
        Route::patch('/bookings/{booking}/dispute', [WorkerBookingController::class, 'dispute'])->name('bookings.dispute');

        // Phase 7 — the reviewed worker replies once to a review.
        Route::patch('/reviews/{review}/reply', [WorkerReviewController::class, 'reply'])->name('reviews.reply');

        // Phase 8 — the worker's own earnings: gross, commission
        // deducted, net earnings, commission owed vs collected.
        Route::get('/earnings', [EarningsController::class, 'index'])->name('earnings.index');
    });

Route::middleware(['auth', 'role:worker'])
    ->prefix('worker')
    ->name('worker.')
    ->group(function () {
        Route::get('/profile', [WorkerProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [WorkerProfileController::class, 'update'])->name('profile.update');
        Route::post('/profile/documents', [WorkerProfileController::class, 'uploadDocument'])->name('profile.documents.store');
        Route::delete('/profile/documents/{document}', [WorkerProfileController::class, 'deleteDocument'])->name('profile.documents.destroy');
        Route::post('/profile/submit', [WorkerProfileController::class, 'submit'])->name('profile.submit');
    });

Route::middleware(['auth', 'role_or_permission:super_admin|admin_staff|locations.manage|occupations.manage|workers.verify|reports.view'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');

        Route::middleware('permission:locations.manage')->group(function () {
            Route::get('/locations', [LocationController::class, 'index'])->name('locations.index');
            Route::post('/locations', [LocationController::class, 'store'])->name('locations.store');
            Route::put('/locations/{location}', [LocationController::class, 'update'])->name('locations.update');
            Route::patch('/locations/{location}/toggle', [LocationController::class, 'toggleActive'])->name('locations.toggle');
            Route::delete('/locations/{location}', [LocationController::class, 'destroy'])->name('locations.destroy');
        });

        Route::middleware('permission:occupations.manage')->group(function () {
            Route::get('/occupation-categories', [OccupationCategoryController::class, 'index'])->name('categories.index');
            Route::get('/occupation-categories/{category}', [OccupationCategoryController::class, 'show'])->name('categories.show');
            Route::post('/occupation-categories', [OccupationCategoryController::class, 'store'])->name('categories.store');
            Route::put('/occupation-categories/{category}', [OccupationCategoryController::class, 'update'])->name('categories.update');
            Route::patch('/occupation-categories/{category}/toggle', [OccupationCategoryController::class, 'toggleActive'])->name('categories.toggle');
            Route::delete('/occupation-categories/{category}', [OccupationCategoryController::class, 'destroy'])->name('categories.destroy');

            Route::get('/occupations', [OccupationController::class, 'index'])->name('occupations.index');
            Route::post('/occupations', [OccupationController::class, 'store'])->name('occupations.store');
            Route::put('/occupations/{occupation}', [OccupationController::class, 'update'])->name('occupations.update');
            Route::patch('/occupations/{occupation}/toggle', [OccupationController::class, 'toggleActive'])->name('occupations.toggle');
            Route::patch('/occupations/{occupation}/featured', [OccupationController::class, 'toggleFeatured'])->name('occupations.featured');
            Route::delete('/occupations/{occupation}', [OccupationController::class, 'destroy'])->name('occupations.destroy');
        });

        Route::middleware('permission:workers.verify')->group(function () {
            Route::get('/workers', [WorkerController::class, 'index'])->name('workers.index');
            Route::get('/workers/{worker}', [WorkerController::class, 'show'])->name('workers.show');
            Route::patch('/workers/{worker}/approve', [WorkerController::class, 'approve'])->name('workers.approve');
            Route::patch('/workers/{worker}/reject', [WorkerController::class, 'reject'])->name('workers.reject');
            Route::patch('/workers/{worker}/suspend', [WorkerController::class, 'suspend'])->name('workers.suspend');
            Route::patch('/workers/{worker}/reactivate', [WorkerController::class, 'reactivate'])->name('workers.reactivate');
            Route::patch('/workers/{worker}/publish', [WorkerController::class, 'publish'])->name('workers.publish');
            Route::patch('/workers/{worker}/unpublish', [WorkerController::class, 'unpublish'])->name('workers.unpublish');
            Route::get('/workers/{worker}/documents/{document}/download', [WorkerController::class, 'downloadDocument'])->name('workers.documents.download');
            Route::patch('/workers/{worker}/documents/{document}/review', [WorkerController::class, 'reviewDocument'])->name('workers.documents.review');
        });

        Route::middleware('permission:bookings.manage')->group(function () {
            Route::get('/requests', [AdminServiceRequestController::class, 'index'])->name('requests.index');
            Route::get('/requests/{serviceRequest}', [AdminServiceRequestController::class, 'show'])->name('requests.show');
            Route::post('/requests/{serviceRequest}/assign', [AdminServiceRequestController::class, 'assign'])->name('requests.assign');
            Route::get('/requests/{serviceRequest}/attachments/{attachment}/download', [AdminServiceRequestController::class, 'downloadAttachment'])->name('requests.attachments.download');

            Route::get('/bookings', [AdminBookingController::class, 'index'])->name('bookings.index');
            Route::get('/bookings/{booking}', [AdminBookingController::class, 'show'])->name('bookings.show');
            Route::post('/bookings/{booking}/reassign', [AdminBookingController::class, 'reassign'])->name('bookings.reassign');
            Route::patch('/bookings/{booking}/cancel', [AdminBookingController::class, 'cancel'])->name('bookings.cancel');
            Route::patch('/bookings/{booking}/resolve-dispute', [AdminBookingController::class, 'resolveDispute'])->name('bookings.resolve-dispute');
            // Phase 6 — admin moderation view of a booking conversation
            // (read-only, audit-logged; admins never send messages).
            Route::get('/bookings/{booking}/conversation', [ConversationController::class, 'moderate'])->name('bookings.conversation');
        });

        Route::middleware('role_or_permission:super_admin|reports.view')->group(function () {
            Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        });

        // Phase 9 — Admin user management (owner-only, staff.manage).
        // Admin accounts are never created here; creation stays with
        // the CLI create-admin command.
        Route::middleware('permission:staff.manage')->group(function () {
            Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
            Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
            Route::patch('/users/{user}/suspend', [AdminUserController::class, 'suspend'])->name('users.suspend');
            Route::patch('/users/{user}/reactivate', [AdminUserController::class, 'reactivate'])->name('users.reactivate');
            Route::patch('/users/{user}/role', [AdminUserController::class, 'changeRole'])->name('users.role');
        });

        // Phase 9 — Admin reports with CSV export of exactly the
        // filtered rows (exports are audit-logged, capped at 5,000
        // rows, and never contain phone/email/address).
        Route::middleware('permission:reports.view')->group(function () {
            Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
            Route::get('/reports/bookings', [ReportController::class, 'bookings'])->name('reports.bookings');
            Route::get('/reports/bookings/export', [ReportController::class, 'export'])->defaults('report', 'bookings')->name('reports.bookings.export');
            Route::get('/reports/workers', [ReportController::class, 'workers'])->name('reports.workers');
            Route::get('/reports/workers/export', [ReportController::class, 'export'])->defaults('report', 'workers')->name('reports.workers.export');
            Route::get('/reports/complaints', [ReportController::class, 'complaints'])->name('reports.complaints');
            Route::get('/reports/complaints/export', [ReportController::class, 'export'])->defaults('report', 'complaints')->name('reports.complaints.export');
        });

        // Phase 9 — Finance report and admin settings hub (owner-only:
        // commissions.manage, same gate as the Finance page).
        Route::middleware('permission:commissions.manage')->group(function () {
            Route::get('/reports/finance', [ReportController::class, 'finance'])->name('reports.finance');
            Route::get('/reports/finance/export', [ReportController::class, 'export'])->defaults('report', 'finance')->name('reports.finance.export');
            Route::get('/settings', AdminSettingsController::class)->name('settings.index');
        });

        // Phase 7 — admin review moderation and complaint triage.
        Route::middleware('permission:reviews.moderate')->group(function () {
            Route::get('/reviews', [AdminReviewController::class, 'index'])->name('reviews.index');
            Route::patch('/reviews/{review}/hide', [AdminReviewController::class, 'hide'])->name('reviews.hide');
            Route::patch('/reviews/{review}/unhide', [AdminReviewController::class, 'unhide'])->name('reviews.unhide');
        });

        Route::middleware('permission:complaints.manage')->group(function () {
            Route::get('/complaints', [AdminComplaintController::class, 'index'])->name('complaints.index');
            Route::get('/complaints/{complaint}', [AdminComplaintController::class, 'show'])->name('complaints.show');
            Route::patch('/complaints/{complaint}', [AdminComplaintController::class, 'transition'])->name('complaints.transition');
        });

        // Phase 8 — Commission & Financial Settlements. Finance
        // (summary + rules) is owner-only; settlements are collected
        // by admins with settlements.record. No payment gateway, no
        // online payments — cash collection only.
        Route::middleware('permission:commissions.manage')->group(function () {
            Route::get('/finance', [FinanceController::class, 'index'])->name('finance.index');
            Route::post('/commission-rules', [CommissionRuleController::class, 'store'])->name('commission-rules.store');
            Route::put('/commission-rules/{rule}', [CommissionRuleController::class, 'update'])->name('commission-rules.update');
        });

        Route::middleware('permission:settlements.record')->group(function () {
            Route::get('/settlements', [SettlementController::class, 'index'])->name('settlements.index');
            Route::get('/settlements/create/{worker}', [SettlementController::class, 'unpaid'])->name('settlements.create');
            Route::post('/settlements', [SettlementController::class, 'store'])->name('settlements.store');
            Route::get('/settlements/{settlement}', [SettlementController::class, 'show'])->name('settlements.show');
            Route::post('/settlements/{settlement}/payments', [SettlementController::class, 'recordPayment'])->name('settlements.payments.store');
        });
    });
