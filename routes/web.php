<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\OccupationCategoryController;
use App\Http\Controllers\Admin\OccupationController;
use App\Http\Controllers\Admin\WorkerController;
use App\Http\Controllers\Public\CategoriesController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\OccupationsController;
use App\Http\Controllers\Public\StaticController;
use App\Http\Controllers\Public\WorkersController as PublicWorkersController;
use App\Http\Controllers\Worker\ProfileController as WorkerProfileController;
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

        Route::middleware('role_or_permission:super_admin|reports.view')->group(function () {
            Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        });
    });
