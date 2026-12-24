<?php

namespace App\Http\Controllers;

use App\Access\Accounts;
use App\Content\CalendarFeed;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

/** Kalender abonnieren: eine geheime, widerrufbare Adresse je Konto. Sie zeigt nur Termine, die alle sehen. */
class CalendarFeedController extends Controller
{
    public function show(string $token): Response
    {
        $user = User::query()->where('calendar_token_hash', hash('sha256', $token))->first();
        abort_unless($user !== null && $user->isActive(), 404);

        return response(CalendarFeed::render(), 200, ['Content-Type' => 'text/calendar; charset=utf-8', 'Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex']);
    }

    public function store(#[CurrentUser] User $user, Accounts $accounts): RedirectResponse
    {
        return back()->with('calendar_url', route('calendar.feed', ['token' => $accounts->createCalendarToken($user)]));
    }

    public function destroy(#[CurrentUser] User $user, Accounts $accounts): RedirectResponse
    {
        $accounts->removeCalendarToken($user);

        return back()->with('status', 'Das Abo ist beendet. Die bisherige Adresse gilt nicht mehr.');
    }
}
