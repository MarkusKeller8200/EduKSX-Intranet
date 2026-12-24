<?php

namespace App\Content;

use App\Models\Announcement;
use App\Models\App;
use App\Models\Bookable;
use App\Models\CalendarEvent;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Document;
use App\Models\HandbookPage;
use App\Models\Location;
use App\Models\Pin;
use App\Models\Poll;
use App\Models\TrashableModel;
use App\Models\User;
use App\Support\IntranetSettings;
use EduKSX\Core\Settings\Settings;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Papierkorb (DB-Standard B3) für alle Hauptobjekte. Unterdaten (Kommentare, Antworten, Fassungen, Bestätigungen) folgen
 * ihrem Hauptobjekt; Verbindungen zu Modulen und Reservationen gehören nicht hinein.
 */
final class Trash
{
    /** Tabelle → [Modell, Bezeichnung, nötiges Recht, Spalte mit dem Titel] */
    public const KINDS = [
        'announcements' => [Announcement::class, 'Mitteilung', 'content.write', 'title'],
        'calendar_events' => [CalendarEvent::class, 'Termin', 'content.write', 'title'],
        'pins' => [Pin::class, 'Pinnwand', 'content.write', 'title'],
        'polls' => [Poll::class, 'Umfrage', 'content.write', 'title'],
        'documents' => [Document::class, 'Dokument', 'content.write', 'title'],
        'handbook_pages' => [HandbookPage::class, 'Handbuch', 'content.write', 'title'],
        'contacts' => [Contact::class, 'Verzeichnis', 'content.write', 'name'],
        'resources' => [Bookable::class, 'Raum oder Gerät', 'resources.write', 'name'],
        'apps' => [App::class, 'Fachanwendung', 'apps.write', 'name'],
        'categories' => [Category::class, 'Kategorie', 'catalogs.write', 'name'],
        'locations' => [Location::class, 'Standort', 'catalogs.write', 'name'],
    ];

    /** Namen, die es unter den vorhandenen Einträgen nur einmal geben darf */
    private const UNIQUE = ['resources' => ['name'], 'apps' => ['name'], 'categories' => ['area', 'name'], 'locations' => ['name']];

    private const LIMIT = 200;

    /** Die Administration immer, die Redaktion nach Einstellung. */
    public static function allows(User $user): bool
    {
        return $user->can('trash.restore') && ($user->can('settings.write') || app(Settings::class)->bool(IntranetSettings::TRASH_EDITORS));
    }

    public static function days(): int
    {
        return app(Settings::class)->int('retention.trash_days');
    }

    /** @return list<array{kind: string, label: string, id: string, title: string, deleted_at: string, deleted_by: string|null, until: string}> neueste zuerst */
    public static function entries(User $user): array
    {
        $days = self::days();
        $found = [];
        foreach (self::KINDS as $kind => [, $label, $ability, $column]) {
            if (! $user->can($ability)) {
                continue;
            }
            foreach (self::query($kind)->with('deletedBy')->orderByDesc('deleted_at')->limit(self::LIMIT)->get() as $entry) {
                $at = $entry->deleted_at ?? now();
                $found[] = ['kind' => $kind, 'label' => $label, 'id' => $entry->id, 'title' => (string) $entry->getAttribute($column), 'deleted_at' => $at->toIso8601String(), 'deleted_by' => $entry->deletedBy?->name, 'until' => $at->copy()->addDays($days)->toIso8601String()];
            }
        }
        usort($found, fn (array $a, array $b): int => $b['deleted_at'] <=> $a['deleted_at']);

        return $found;
    }

    public static function find(User $user, string $kind, string $id): TrashableModel
    {
        if (! $user->can(self::KINDS[$kind][2])) {
            throw new AuthorizationException('Diese Einträge pflegt nur die Administration.');
        }

        return self::query($kind)->findOrFail($id);
    }

    /** @return string Meldung für die Oberfläche */
    public static function restore(string $kind, TrashableModel $entry): string
    {
        return DB::transaction(function () use ($kind, $entry): string {
            $title = (string) $entry->getAttribute(self::KINDS[$kind][3]);
            $same = array_map(fn (string $column): mixed => $entry->getAttribute($column), array_combine(self::UNIQUE[$kind] ?? [], self::UNIQUE[$kind] ?? []));
            if ($same !== [] && self::KINDS[$kind][0]::query()->where($same)->exists()) {
                throw ValidationException::withMessages(['action' => "«{$title}» gibt es inzwischen wieder. Bitte zuerst den neuen Eintrag umbenennen."]);
            }
            $orphan = $entry instanceof HandbookPage && $entry->parent_id !== null && ! HandbookPage::query()->whereKey($entry->parent_id)->exists();
            if ($orphan) {
                // Unter einer gelöschten Seite wäre sie im Inhaltsverzeichnis nicht zu finden
                $entry->setAttribute('parent_id', null);
            }
            $entry->restore();

            return $orphan ? "«{$title}» ist wieder da, neu auf der obersten Ebene, weil die übergeordnete Seite fehlt." : "«{$title}» ist wieder da.";
        });
    }

    /** @return array<string, list<string>> Tabelle → Kennungen nach Ablauf der Frist */
    public static function expired(): array
    {
        $before = now()->subDays(self::days());
        $found = [];
        foreach (array_keys(self::KINDS) as $kind) {
            $found[$kind] = array_values(self::query($kind)->where('deleted_at', '<', $before)->pluck('id')->all());
        }

        return array_filter($found);
    }

    /** @return Builder<covariant TrashableModel> */
    private static function query(string $kind): Builder
    {
        return self::KINDS[$kind][0]::onlyTrashed();
    }
}
