<?php

namespace App\Content;

use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollParticipation;
use App\Models\User;
use App\Support\Today;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Abstimmen und auswerten. Bei anonymen Umfragen entsteht nie eine Verbindung zwischen Person und Antwort. */
final class PollResults
{
    /** @param  list<string>  $optionIds */
    public static function vote(Poll $poll, User $user, array $optionIds): void
    {
        DB::transaction(function () use ($poll, $user, $optionIds): void {
            $current = Poll::query()->lockForUpdate()->findOrFail($poll->id);
            if (! $current->isOpen()) {
                throw new AuthorizationException('Diese Umfrage ist geschlossen.');
            }
            $valid = $current->options()->whereIn('id', $optionIds)->pluck('id')->all();
            if ($valid === [] || count($valid) !== count($optionIds) || (! $current->is_multiple && count($valid) > 1)) {
                throw ValidationException::withMessages(['options' => $current->is_multiple ? 'Bitte mindestens eine Antwort wählen.' : 'Bitte eine Antwort wählen.']);
            }
            if (PollParticipation::query()->where('poll_id', $poll->id)->where('user_id', $user->id)->exists()) {
                throw new AuthorizationException('Sie haben schon teilgenommen.');
            }
            PollParticipation::query()->create(['poll_id' => $poll->id, 'user_id' => $user->id, 'option_ids' => $current->is_anonymous ? null : $valid]);
            // ohne Modell: weder Historie noch Zeitpunkt, sonst liesse sich die Stimme über die Zeit zuordnen
            PollOption::query()->where('poll_id', $poll->id)->whereIn('id', $valid)->toBase()->increment('vote_count');
        });
    }

    /**
     * Ergebnis, sobald es die Person sehen darf: namentlich nach der eigenen Stimme oder nach Schluss, anonym nur nach
     * Schluss und ab Poll::MINIMUM Teilnahmen. Namen sieht nur die Redaktion und nur bei namentlichen Umfragen.
     *
     * @return array{options: list<array{label: string, votes: int, names: list<string>|null}>}|array{hidden: string}
     */
    public static function for(Poll $poll, User $viewer): array
    {
        $count = $poll->participations->count();
        if ($poll->is_anonymous) {
            if ($poll->isOpen()) {
                return ['hidden' => 'Das Ergebnis erscheint nach dem Schluss der Umfrage.'];
            }
            if ($count < Poll::MINIMUM) {
                return ['hidden' => 'Zu wenige Stimmen: Ein Ergebnis könnte Rückschlüsse auf einzelne Personen zulassen.'];
            }
        } elseif ($poll->isOpen() && ! $viewer->can('content.write') && ! $poll->participations->contains('user_id', $viewer->id)) {
            return ['hidden' => 'Das Ergebnis erscheint, sobald Sie abgestimmt haben.'];
        }
        $names = ! $poll->is_anonymous && $viewer->can('content.write') ? User::query()->whereIn('id', $poll->participations->pluck('user_id'))->pluck('name', 'id') : null;

        return ['options' => array_values($poll->options->map(fn (PollOption $o): array => [
            'label' => $o->label, 'votes' => $o->vote_count,
            'names' => $names === null ? null : array_values($poll->participations->filter(fn (PollParticipation $p): bool => in_array($o->id, $p->option_ids ?? [], true))->map(fn (PollParticipation $p): string => (string) ($names[$p->user_id] ?? 'ehemaliges Konto'))->all()),
        ])->all())];
    }

    public static function close(Poll $poll): void
    {
        if ($poll->isOpen()) {
            $poll->update(['closed_at' => now(), 'closes_on' => min($poll->closes_on, Today::date())]);
        }
    }
}
