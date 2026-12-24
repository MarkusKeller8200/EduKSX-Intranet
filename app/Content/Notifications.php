<?php

namespace App\Content;

use App\Models\Announcement;
use App\Models\Poll;
use App\Models\Reservation;
use App\Models\User;
use App\Support\IntranetSettings;
use Illuminate\Support\Carbon;

/** Glocke: Neues der letzten 14 Tage. Gespeichert wird je Konto nur, wann die Glocke zuletzt geöffnet wurde. */
final class Notifications
{
    public const DAYS = 14;

    /** @return list<array{id: string, title: string, text: string, at: string, href: string, unread: bool}> */
    public static function for(User $user): array
    {
        $since = now()->subDays(self::DAYS);
        $seen = $user->notifications_seen_at;
        $item = fn (string $id, string $title, string $text, ?Carbon $at, string $href): array => ['id' => $id, 'title' => $title, 'text' => $text, 'at' => ($at ?? now())->toIso8601String(), 'href' => $href, 'unread' => $seen === null || $at === null || $at->gt($seen)];
        $items = Announcement::query()->visibleTo($user)->published()->where('published_at', '>=', $since)->orderByDesc('published_at')->limit(10)->get()
            ->map(fn (Announcement $a): array => $item($a->id, $a->title, 'Mitteilung', $a->published_at, "/mitteilungen/{$a->id}"))->all();
        if (IntranetSettings::enabled('polls')) {
            $polls = Poll::query()->visibleTo($user)->open()->where('created_at', '>=', $since)->whereDoesntHave('participations', fn ($q) => $q->where('user_id', $user->id))->orderByDesc('created_at')->limit(5)->get();
            array_push($items, ...$polls->map(fn (Poll $p): array => $item($p->id, $p->title, 'Neue Umfrage', $p->created_at, "/umfragen/{$p->id}"))->all());
        }
        if (IntranetSettings::enabled('reservations')) {
            $own = Reservation::query()->with('resource')->where('user_id', $user->id)->where('decided_at', '>=', $since)->orderByDesc('decided_at')->limit(5)->get();
            array_push($items, ...$own->map(fn (Reservation $r): array => $item($r->id, $r->resource->name, $r->status === 'declined' ? 'Reservation abgelehnt' : 'Reservation freigegeben', $r->decided_at, '/reservationen/eigene'))->all());
            if ($user->can('resources.write')) {
                $open = Reservation::query()->with('resource')->where('status', 'requested')->where('ends_at', '>=', now())->orderByDesc('created_at')->limit(5)->get();
                array_push($items, ...$open->map(fn (Reservation $r): array => $item("anfrage-{$r->id}", $r->resource->name, 'Anfrage wartet auf Entscheid', $r->created_at, '/reservationen/anfragen'))->all());
            }
        }
        usort($items, fn (array $a, array $b): int => strcmp($b['at'], $a['at']));

        return array_slice($items, 0, 20);
    }
}
