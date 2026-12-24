<?php

namespace App\Http\Controllers;

use App\Content\Search;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Gemeinsame Suche und Glocke. */
class SearchController extends Controller
{
    public function index(#[CurrentUser] User $user, Request $request): Response
    {
        $query = mb_substr($request->string('q')->trim()->toString(), 0, 100);

        return Inertia::render('search', ['query' => $query, 'results' => Search::run($query, $user)]);
    }

    public function seen(#[CurrentUser] User $user): RedirectResponse
    {
        // ohne Historie: Wann jemand schaut, geht niemanden etwas an
        User::query()->whereKey($user->id)->toBase()->update(['notifications_seen_at' => now()]);

        return back();
    }
}
