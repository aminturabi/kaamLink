<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Phase 7 — admin review moderation.
 *
 * Admins can hide/unhide a review (hidden reviews are excluded from
 * the public average, count, and profile display). They can never
 * edit review text or rating, and there is no delete path. Every
 * moderation action is audit-logged by ReviewService.
 */
class ReviewController extends Controller
{
    public function __construct(private readonly ReviewService $reviews) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Review::class);

        $status = $request->query('status');

        $reviews = Review::with(['customer:id,name', 'workerProfile:id,display_name', 'booking:id,booking_number'])
            ->when($status === 'hidden', fn ($q) => $q->where('is_hidden', true))
            ->when($status === 'visible', fn ($q) => $q->where('is_hidden', false))
            ->latest()
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Review $r) => $r->toAdminArray());

        return Inertia::render('Admin/Reviews/Index', [
            'reviews' => $reviews,
            'status' => $status ?? '',
        ]);
    }

    public function hide(Request $request, Review $review): RedirectResponse
    {
        try {
            $this->reviews->hideReview($review, $request->user());
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        }

        return back()->with('success', 'Review hidden.');
    }

    public function unhide(Request $request, Review $review): RedirectResponse
    {
        try {
            $this->reviews->unhideReview($review, $request->user());
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        }

        return back()->with('success', 'Review visible again.');
    }
}
