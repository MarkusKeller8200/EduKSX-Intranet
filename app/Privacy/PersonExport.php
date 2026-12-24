<?php

namespace App\Privacy;

use App\Models\Announcement;
use App\Models\AnnouncementConfirmation;
use App\Models\CalendarEvent;
use App\Models\Contact;
use App\Models\Document;
use App\Models\HandbookPage;
use App\Models\Pin;
use App\Models\PinComment;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollParticipation;
use App\Models\Reservation;
use App\Models\User;
use App\Support\Organization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Angaben zu einer Person für Auskunft und Herausgabe: Konto, Verzeichnis, eigene Beiträge, Reservationen, Teilnahmen
 * und Texte, die den Namen nennen, auch aus dem Papierkorb. Wer die Auskunft gibt, prüft Treffer gleichen Namens und Rechte Dritter.
 */
final class PersonExport
{
    /** @return array{name: string, created_at: string, sections: list<array{label: string, items: list<array<string, mixed>>}>} */
    public function for(string $name): array
    {
        $users = User::query()->where('organization_id', Organization::id())->get()->filter(fn (User $u): bool => $this->contains($u->name, $name));
        $ids = array_values($users->pluck('id')->all());

        return $this->result($name, [
            ...$this->account($users, $this->mentioning(Contact::withTrashed(), ['name', 'function_title', 'note'], $name), $ids),
            'Texte, die den Namen nennen' => collect([...$this->mentioning(Announcement::withTrashed(), ['title', 'body'], $name), ...$this->mentioning(CalendarEvent::withTrashed(), ['title', 'description'], $name), ...$this->mentioning(HandbookPage::withTrashed(), ['title', 'body'], $name), ...$this->mentioning(Pin::withTrashed()->where(fn ($q) => $q->whereNull('created_by_id')->orWhereNotIn('created_by_id', $ids)), ['title', 'body'], $name)])
                ->map(fn (Model $m): array => ['title' => $m->getAttribute('title'), 'body' => $m->getAttribute('body') ?? $m->getAttribute('description'), ...$this->trash($m)]),
        ]);
    }

    /**
     * Auskunft an die Person selbst: nur, was über die Kennung des Kontos bzw. dessen E-Mail-Adresse sicher zu ihr gehört, nie
     * Treffer über den Namen.
     *
     * @return array{name: string, created_at: string, sections: list<array{label: string, items: list<array<string, mixed>>}>}
     */
    public function own(User $user): array
    {
        $contacts = Contact::withTrashed()->whereNotNull('email')->get()->filter(fn (Contact $c): bool => mb_strtolower((string) $c->email) === mb_strtolower($user->email));

        return $this->result($user->name, $this->account(new Collection([$user]), $contacts, [$user->id]));
    }

    /**
     * @param  Collection<int, User>  $users
     * @param  Collection<int, Contact>  $contacts
     * @param  list<string>  $ids
     * @return array<string, Collection<int, covariant array<string, mixed>>>
     */
    private function account(Collection $users, Collection $contacts, array $ids): array
    {
        $labels = PollOption::query()->pluck('label', 'id')->all();

        return [
            'Konten' => $users->map(fn (User $u): array => ['title' => $u->name, 'email' => $u->email, 'role' => $u->role, 'groups' => $u->groups, 'last_login_on' => $u->last_login_on, 'calendar_subscribed' => $u->calendar_token_hash !== null]),
            'Verzeichnis' => $contacts->map(fn (Contact $c): array => ['title' => $c->name, ...$c->only(['function_title', 'email', 'phone', 'mobile', 'note', 'groups']), ...$this->trash($c)]),
            'Reservationen' => Reservation::query()->with('resource')->whereIn('user_id', $ids)->orderBy('starts_at')->get()->map(fn (Reservation $r): array => ['title' => $r->resource->name, 'starts_at' => $r->starts_at->toIso8601String(), 'ends_at' => $r->ends_at->toIso8601String(), 'purpose' => $r->purpose, 'status' => $r->status, 'decision_note' => $r->decision_note]),
            'Teilnahmen an Umfragen' => PollParticipation::query()->whereIn('user_id', $ids)->join('polls', 'polls.id', '=', 'poll_participations.poll_id')->get(['poll_participations.*', 'polls.title as poll_title'])->map(fn (PollParticipation $p): array => ['title' => $p->getAttribute('poll_title'), 'anonymous' => $p->option_ids === null, 'answers' => $p->option_ids === null ? null : array_map(fn (string $id): string => $labels[$id] ?? '', $p->option_ids), 'at' => $p->created_at?->toIso8601String()]),
            'Bestätigte Weisungen' => AnnouncementConfirmation::query()->whereIn('user_id', $ids)->join('announcements', 'announcements.id', '=', 'announcement_confirmations.announcement_id')->get(['announcement_confirmations.*', 'announcements.title as announcement_title'])->map(fn (AnnouncementConfirmation $c): array => ['title' => $c->getAttribute('announcement_title'), 'at' => $c->created_at?->toIso8601String()]),
            'Eigene Beiträge und Kommentare' => Pin::withTrashed()->whereIn('created_by_id', $ids)->get()->map(fn (Pin $p): array => ['title' => $p->title, 'body' => $p->body, 'at' => $p->created_at?->toIso8601String(), ...$this->trash($p)])->concat(PinComment::query()->whereIn('created_by_id', $ids)->get()->map(fn (PinComment $c): array => ['title' => 'Kommentar', 'body' => $c->body, 'at' => $c->created_at?->toIso8601String()])),
            'Erfasste Inhalte' => $this->created([Announcement::class => 'Mitteilung', CalendarEvent::class => 'Termin', Poll::class => 'Umfrage', HandbookPage::class => 'Handbuch', Document::class => 'Dokument'], $ids),
        ];
    }

    /**
     * @param  array<string, Collection<int, covariant array<string, mixed>>>  $sections
     * @return array{name: string, created_at: string, sections: list<array{label: string, items: list<array<string, mixed>>}>}
     */
    private function result(string $name, array $sections): array
    {
        return [
            'name' => $name, 'created_at' => now()->toIso8601String(),
            'sections' => array_map(fn (string $label, $items): array => ['label' => $label, 'items' => array_values($items->all())], array_keys($sections), $sections),
        ];
    }

    /**
     * Inhalte, bei denen die Person als Verfasser:in festgehalten ist; der Text selbst gehört der Schule.
     *
     * @param  array<class-string<Model>, string>  $types
     * @param  list<string>  $ids
     * @return Collection<int, array<string, mixed>>
     */
    private function created(array $types, array $ids): Collection
    {
        $found = [];
        foreach ($types as $class => $type) {
            foreach ($class::query()->withoutGlobalScope(SoftDeletingScope::class)->whereIn('created_by_id', $ids)->get() as $entry) {
                /** @var array<string, mixed> $item */
                $item = ['title' => $entry->getAttribute('title'), 'type' => $type, 'at' => $entry->getAttribute('created_at')?->toIso8601String(), ...$this->trash($entry)];
                $found[] = $item;
            }
        }

        return new Collection($found);
    }

    /**
     * Gross- und Kleinschreibung mit Umlauten vergleicht PHP, nicht die Datenbank.
     *
     * @template T of Model
     *
     * @param  Builder<T>  $query
     * @param  list<string>  $columns
     * @return Collection<int, T>
     */
    private function mentioning(Builder $query, array $columns, string $name)
    {
        $found = [];
        foreach ($query->get() as $entry) {
            if (array_any($columns, fn (string $c): bool => $this->contains((string) $entry->getAttribute($c), $name))) {
                $found[] = $entry;
            }
        }

        return new Collection($found);
    }

    /** @return array{in_trash_since?: string} */
    private function trash(Model $entry): array
    {
        $at = $entry->getAttribute('deleted_at');

        return $at instanceof Carbon ? ['in_trash_since' => $at->toIso8601String()] : [];
    }

    private function contains(string $text, string $name): bool
    {
        return mb_stripos($text, trim($name)) !== false;
    }
}
