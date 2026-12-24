<?php

namespace App\Listeners;

use App\Models\CalendarEvent;
use App\Privacy\Purge;
use App\Support\Dates;
use EduKSX\Core\Events\PlatformEventReceived;
use Illuminate\Support\Str;

/** Termine aus EduKSX-Planner (`planner.event.changed`) übernehmen; im Intranet sind sie nur lesbar. */
class ReceivePlannerEvent
{
    public function handle(PlatformEventReceived $event): void
    {
        $data = $event->data;
        $id = $this->text($data['event_id'] ?? null, 36);
        $from = $this->text($data['starts_on'] ?? null, 10);
        if ($id === null || ! Str::isUuid($id) || ! Dates::isValid($from)) {
            return;
        }
        if ((bool) ($data['cancelled'] ?? false)) {
            // ohne Papierkorb: Massgebend ist EduKSX-Planner
            Purge::entries('calendar_events', array_values(CalendarEvent::query()->where('external_id', $id)->pluck('id')->all()), 'source');

            return;
        }
        $until = $this->text($data['ends_on'] ?? null, 10);
        CalendarEvent::query()->updateOrCreate(['external_id' => $id], [
            'title' => $this->text($data['title'] ?? null, 160) ?? 'Termin', 'place' => $this->text($data['location'] ?? null, 160),
            'starts_on' => $from, 'ends_on' => Dates::isValid($until) && $until >= $from ? $until : $from,
            'start_time' => $this->time($data['start_time'] ?? null), 'end_time' => $this->time($data['end_time'] ?? null), 'audience' => [],
        ]);
    }

    private function text(mixed $value, int $max): ?string
    {
        return is_string($value) && trim($value) !== '' ? mb_substr(trim($value), 0, $max) : null;
    }

    private function time(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^([01]\d|2[0-3]):[0-5]\d/', $value) === 1 ? substr($value, 0, 5) : null;
    }
}
