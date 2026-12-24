<?php

namespace App\Content;

use App\Models\Announcement;
use App\Models\AnnouncementConfirmation;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/** Lesebestätigung bei Weisungen: Gespeichert wird nur der Klick auf «Gelesen», nie das Öffnen. */
final class Confirmations
{
    public static function confirm(Announcement $announcement, User $user): void
    {
        if (! self::expects($announcement, $user)) {
            throw ValidationException::withMessages(['action' => 'Diese Mitteilung verlangt von Ihnen keine Bestätigung.']);
        }
        AnnouncementConfirmation::query()->createOrFirst(['announcement_id' => $announcement->id, 'user_id' => $user->id]);
    }

    /** Alle bestätigen neu, etwa nach einer inhaltlichen Änderung. */
    public static function reset(Announcement $announcement): void
    {
        AnnouncementConfirmation::query()->where('announcement_id', $announcement->id)->delete();
    }

    /**
     * @param  list<string>  $ids
     * @return list<string> davon noch zu bestätigen
     */
    public static function open(array $ids, User $user): array
    {
        $done = AnnouncementConfirmation::query()->where('user_id', $user->id)->whereIn('announcement_id', $ids)->pluck('announcement_id')->all();

        return array_values(array_diff($ids, $done));
    }

    /**
     * Eigener Stand; Namen nur für die Redaktion.
     *
     * @return array{expected: bool, confirmed_at: string|null, people: array{confirmed: list<array{name: string, at: string|null}>, missing: list<string>}|null}|null
     */
    public static function for(Announcement $announcement, User $viewer): ?array
    {
        if (! $announcement->needs_confirmation) {
            return null;
        }
        $all = AnnouncementConfirmation::query()->where('announcement_id', $announcement->id)->get()->keyBy('user_id');

        return [
            'expected' => self::expects($announcement, $viewer), 'confirmed_at' => $all->get($viewer->id)?->created_at?->toIso8601String(),
            'people' => $viewer->can('content.write') ? self::people($announcement, $all->all()) : null,
        ];
    }

    /** Angesprochen ist, wer zur Zielgruppe gehört; die Verfasser:in kennt den Inhalt. */
    public static function expects(Announcement $announcement, User $user): bool
    {
        return $announcement->needs_confirmation && $announcement->state() === 'published' && self::addresses($announcement, $user);
    }

    private static function addresses(Announcement $announcement, User $user): bool
    {
        return $announcement->created_by_id !== $user->id && ($announcement->audience === [] || array_intersect($announcement->audience, $user->groups) !== []);
    }

    /**
     * @param  array<string, AnnouncementConfirmation>  $confirmations
     * @return array{confirmed: list<array{name: string, at: string|null}>, missing: list<string>}
     */
    private static function people(Announcement $announcement, array $confirmations): array
    {
        $confirmed = $missing = [];
        foreach (User::query()->where('organization_id', $announcement->organization_id)->orderBy('name')->get() as $user) {
            if (isset($confirmations[$user->id])) {
                $confirmed[] = ['name' => $user->name, 'at' => $confirmations[$user->id]->created_at?->toIso8601String()];
            } elseif ($user->isActive() && self::addresses($announcement, $user)) {
                $missing[] = $user->name;
            }
        }

        return ['confirmed' => $confirmed, 'missing' => $missing];
    }
}
