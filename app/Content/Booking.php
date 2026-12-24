<?php

namespace App\Content;

use App\Models\Bookable;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Reservieren ohne Doppelbelegung, einzeln oder wöchentlich. */
final class Booking
{
    /** Höchstzahl der Wochen einer Serie (ein Schuljahr). */
    public const MAX_WEEKS = 53;

    /** @return int Zahl der angelegten Reservationen */
    public static function reserve(Bookable $resource, User $user, Carbon $from, Carbon $until, string $purpose, ?string $repeatUntil): int
    {
        $slots = self::slots($from, $until, $repeatUntil);

        return DB::transaction(function () use ($resource, $user, $slots, $purpose): int {
            // Sperre auf der Ressource: gleichzeitige Eingaben laufen nacheinander (SQLite sperrt mit BEGIN IMMEDIATE)
            $current = Bookable::query()->lockForUpdate()->findOrFail($resource->id);
            if (! $current->is_active) {
                throw new AuthorizationException('Das lässt sich zurzeit nicht reservieren.');
            }
            $conflicts = [];
            foreach ($slots as [$start, $end]) {
                $other = self::overlapping($current, $start, $end)->with('user')->first();
                if ($other !== null) {
                    $conflicts[] = $other->starts_at->format('d.m.Y, H:i').' bis '.$other->ends_at->format($other->ends_at->isSameDay($other->starts_at) ? 'H:i' : 'd.m.Y, H:i').' ('.($other->user->name ?? 'belegt').')';
                }
            }
            if ($conflicts !== []) {
                $more = count($conflicts) - 5;
                throw ValidationException::withMessages(['date' => 'Schon belegt: '.implode('; ', array_slice($conflicts, 0, 5)).($more > 0 ? " und {$more} weitere" : '').'.']);
            }
            $series = count($slots) > 1 ? (string) Str::uuid7() : null;
            foreach ($slots as [$start, $end]) {
                Reservation::query()->create(['resource_id' => $current->id, 'user_id' => $user->id, 'series_id' => $series, 'starts_at' => $start, 'ends_at' => $end, 'purpose' => $purpose, 'status' => $current->needs_approval ? 'requested' : 'approved']);
            }

            return count($slots);
        });
    }

    /** Reservation oder ab hier die ganze Serie absagen; vergangene bleiben. */
    public static function cancel(Reservation $reservation, bool $series): int
    {
        $targets = $series && $reservation->series_id !== null
            ? Reservation::query()->where('series_id', $reservation->series_id)->where('starts_at', '>=', $reservation->starts_at)->whereIn('status', Reservation::BLOCKING)->get()
            : collect([$reservation]);
        $count = 0;
        foreach ($targets as $r) {
            if ($r->ends_at->isFuture() && in_array($r->status, Reservation::BLOCKING, true)) {
                $r->update(['status' => 'cancelled']);
                $count++;
            }
        }
        if ($count === 0) {
            throw new AuthorizationException('Diese Reservation lässt sich nicht mehr absagen.');
        }

        return $count;
    }

    /** Anfrage freigeben oder ablehnen; bei einer Serie alle offenen Anfragen. */
    public static function decide(Reservation $reservation, bool $approve, ?string $note): void
    {
        $targets = $reservation->series_id === null ? collect([$reservation]) : Reservation::query()->where('series_id', $reservation->series_id)->where('status', 'requested')->get();
        if ($reservation->status !== 'requested') {
            throw new AuthorizationException('Über diese Anfrage ist schon entschieden.');
        }
        DB::transaction(fn () => $targets->each(fn (Reservation $r) => $r->update(['status' => $approve ? 'approved' : 'declined', 'decision_note' => $note, 'decided_at' => now()])));
    }

    /** @return Builder<Reservation> */
    public static function overlapping(Bookable $resource, Carbon $from, Carbon $until)
    {
        return Reservation::query()->where('resource_id', $resource->id)->whereIn('status', Reservation::BLOCKING)->where('starts_at', '<', $until)->where('ends_at', '>', $from)->orderBy('starts_at');
    }

    /** @return list<array{0: Carbon, 1: Carbon}> */
    private static function slots(Carbon $from, Carbon $until, ?string $repeatUntil): array
    {
        $slots = [[$from, $until]];
        if ($repeatUntil === null) {
            return $slots;
        }
        if ($from->diffInDays($until) >= 7) {
            throw ValidationException::withMessages(['repeat_until' => 'Eine Serie geht nur bei Reservationen unter einer Woche.']);
        }
        $last = Carbon::parse($repeatUntil)->endOfDay();
        for ($week = 1; $from->copy()->addWeeks($week)->lte($last); $week++) {
            if ($week >= self::MAX_WEEKS) {
                throw ValidationException::withMessages(['repeat_until' => 'Eine Serie dauert höchstens ein Jahr.']);
            }
            $slots[] = [$from->copy()->addWeeks($week), $until->copy()->addWeeks($week)];
        }

        return $slots;
    }
}
