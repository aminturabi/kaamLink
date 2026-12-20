<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Simple static public pages (Phase 4). No contact details are invented:
 * the Contact page directs visitors to register and use their dashboard,
 * since there is no public support channel yet.
 */
class StaticController extends Controller
{
    public function about(): Response
    {
        return Inertia::render('Static/About');
    }

    public function contact(): Response
    {
        return Inertia::render('Static/Contact');
    }

    public function privacy(): Response
    {
        return Inertia::render('Static/Privacy');
    }

    public function terms(): Response
    {
        return Inertia::render('Static/Terms');
    }
}
