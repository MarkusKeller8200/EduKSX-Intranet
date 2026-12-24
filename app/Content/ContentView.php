<?php

namespace App\Content;

use App\Models\Announcement;
use App\Models\App;
use App\Models\CalendarEvent;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Document;
use App\Models\Poll;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Str;

/** Inhalte für Oberfläche und API: gleiche Felder, nur was die Ansicht braucht. */
final class ContentView
{
    /** Anfang eines Textes ohne Markdown-Zeichen. */
    public static function excerpt(?string $markdown, int $length = 180): string
    {
        $text = (string) preg_replace(['/\[([^\]]+)\]\([^)]*\)/', '/^\s*(#+|[-*]|\d+\.)\s+/m', '/[*_`|]+/', '/\s+/'], ['$1', '', '', ' '], (string) $markdown);

        return Str::limit(trim($text), $length, '…');
    }

    /** @return array{name: string, color: string}|null */
    public static function category(?Category $category): ?array
    {
        return $category === null ? null : ['name' => $category->name, 'color' => $category->color];
    }

    /** @return array<string, mixed> */
    public static function announcement(Announcement $a, bool $full = false): array
    {
        return [
            'id' => $a->id, 'title' => $a->title, 'excerpt' => self::excerpt($a->body), 'category' => self::category($a->category), 'audience' => $a->audience,
            'is_pinned' => $a->is_pinned, 'needs_confirmation' => $a->needs_confirmation, 'published_at' => $a->published_at?->toIso8601String(), 'expires_on' => $a->expires_on, 'state' => $a->state(),
            ...($full ? ['body' => $a->body, 'category_id' => $a->category?->id, 'author' => $a->author?->name, 'lock_version' => $a->lock_version] : []),
        ];
    }

    /** @return array<string, mixed> */
    public static function event(CalendarEvent $e): array
    {
        return [
            'id' => $e->id, 'title' => $e->title, 'description' => $e->description, 'place' => $e->place, 'category' => self::category($e->category), 'category_id' => $e->category?->id, 'audience' => $e->audience,
            'starts_on' => $e->starts_on, 'ends_on' => $e->ends_on, 'start_time' => $e->start_time, 'end_time' => $e->end_time, 'read_only' => $e->external_id !== null, 'lock_version' => $e->lock_version,
        ];
    }

    /** @return array<string, mixed> */
    public static function document(Document $d): array
    {
        return [
            'id' => $d->id, 'title' => $d->title, 'description' => $d->description, 'category' => self::category($d->category), 'category_id' => $d->category?->id, 'audience' => $d->audience, 'kind' => $d->kind, 'is_template' => $d->is_template,
            'url' => $d->kind === 'link' ? $d->url : "/dokumente/{$d->id}/datei", 'file_name' => $d->file_name, 'file_type' => $d->file_type, 'file_size' => $d->file_size, 'updated_at' => $d->updated_at?->toIso8601String(), 'lock_version' => $d->lock_version,
        ];
    }

    /** @return array<string, mixed> */
    public static function contact(Contact $c): array
    {
        return [
            'id' => $c->id, 'kind' => $c->kind, 'name' => $c->name, 'function_title' => $c->function_title, 'email' => $c->email, 'phone' => $c->phone, 'mobile' => $c->mobile, 'note' => $c->note,
            'groups' => $c->groups, 'location' => $c->location?->name, 'location_id' => $c->location?->id, 'position' => $c->position, 'lock_version' => $c->lock_version,
        ];
    }

    /** @return array<string, mixed> */
    public static function app(App $a): array
    {
        return [
            'id' => $a->id, 'name' => $a->name, 'description' => $a->description, 'url' => $a->url, 'category' => self::category($a->category), 'category_id' => $a->category?->id, 'audience' => $a->audience,
            'open_mode' => $a->open_mode, 'is_active' => $a->is_active, 'position' => $a->position, 'lock_version' => $a->lock_version,
        ];
    }

    /** @return array<string, mixed> Zweck und Begründung nur für die Person selbst und die Redaktion (Datenminimierung) */
    public static function reservation(Reservation $r, User $viewer): array
    {
        $own = $r->user_id === $viewer->id;
        $details = $own || $viewer->can('resources.write');

        return [
            'id' => $r->id, 'resource_id' => $r->resource_id, 'resource' => $r->resource->name, 'starts_at' => $r->starts_at->toIso8601String(), 'ends_at' => $r->ends_at->toIso8601String(),
            'person' => $r->user->name ?? 'ehemaliges Konto', 'status' => $r->status, 'own' => $own, 'in_series' => $r->series_id !== null,
            'purpose' => $details ? $r->purpose : null, 'decision_note' => $details ? $r->decision_note : null,
        ];
    }

    /** @return array<string, mixed> */
    public static function poll(Poll $p, User $viewer, bool $detail = false): array
    {
        $mine = $p->participations->firstWhere('user_id', $viewer->id);
        $results = PollResults::for($p, $viewer);

        return [
            'id' => $p->id, 'title' => $p->title, 'description' => $p->description, 'audience' => $p->audience, 'is_multiple' => $p->is_multiple, 'is_anonymous' => $p->is_anonymous, 'closes_on' => $p->closes_on,
            'open' => $p->isOpen(), 'voted' => $mine !== null, 'participants' => $p->participations->count(),
            ...($detail ? ['options' => $p->options->map->only(['id', 'label'])->values()->all(), 'mine' => $mine?->option_ids, 'results' => $results, 'lock_version' => $p->lock_version] : []),
        ];
    }
}
