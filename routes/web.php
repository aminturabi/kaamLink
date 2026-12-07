<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\OccupationCategoryController;
use App\Http\Controllers\Admin\OccupationController;
use App\Http\Controllers\Admin\WorkerController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Home');
})->name('home');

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
        });

        Route::middleware('role_or_permission:super_admin|reports.view')->group(function () {
            Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        });
    });
