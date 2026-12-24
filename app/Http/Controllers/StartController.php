<?php

namespace App\Http\Controllers;

use App\Content\ContentView;
use App\Models\Announcement;
use App\Models\App;
use App\Models\CalendarEvent;
use App\Models\Pin;
use App\Models\Poll;
use App\Models\Reservation;
use App\Models\User;
use App\Support\IntranetSettings;
use App\Support\Today;
use Illuminate\Container\Attributes\CurrentUser;
use Inertia\Inertia;
use Inertia\Response;

/** Start: Was heute gilt. Ausgeschaltete Bereiche fehlen (null). */
class StartController extends Controller
{
    public function __invoke(#[CurrentUser] User $user): Response
    {
        $today = Today::date();
        $on = IntranetSettings::enabled(...);

        return Inertia::render('start', [
            'announcements' => Announcement::query()->with('category')->visibleTo($user)->published()->orderByDesc('is_pinned')->orderByDesc('published_at')->limit(5)->get()->map(fn (Announcement $a): array => ContentView::announcement($a)),
            'events' => $on('events') ? CalendarEvent::query()->with('category')->visibleTo($user)->where('ends_on', '>=', $today)->orderBy('starts_on')->orderBy('start_time')->limit(6)->get()->map(ContentView::event(...)) : null,
            'polls' => $on('polls') ? Poll::query()->with('participations')->visibleTo($user)->open()->orderBy('closes_on')->limit(5)->get()->map(fn (Poll $p): array => ContentView::poll($p, $user)) : null,
            'pins' => $on('pins') ? Pin::query()->with('author')->where('expires_on', '>=', $today)->orderByDesc('created_at')->limit(3)->get()->map(fn (Pin $p): array => ['id' => $p->id, 'title' => $p->title, 'author' => $p->author->name ?? 'ehemaliges Konto', 'excerpt' => ContentView::excerpt($p->body, 90)]) : null,
            'reservations' => $on('reservations') ? Reservation::query()->with(['resource', 'user'])->where('user_id', $user->id)->whereIn('status', Reservation::BLOCKING)->where('ends_at', '>=', now())->orderBy('starts_at')->limit(5)->get()->map(fn (Reservation $r): array => ContentView::reservation($r, $user)) : null,
            'apps' => $on('apps') ? App::query()->with('category')->visibleTo($user)->where('is_active', true)->orderBy('position')->orderBy('name')->limit(12)->get()->map(ContentView::app(...)) : null,
        ]);
    }
}
