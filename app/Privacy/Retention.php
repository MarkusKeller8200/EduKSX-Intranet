<?php

namespace App\Privacy;

use App\Models\Announcement;
use App\Models\CalendarEvent;
use App\Models\Pin;
use App\Models\PinComment;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollParticipation;
use App\Models\Reservation;
use App\Support\Organization;
use App\Support\Today;
use EduKSX\Core\Data\DataChanges;
use EduKSX\Core\Security\SecurityLog;
use EduKSX\Core\Settings\Settings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Löschfristen (IDG § 5: nur so lange wie nötig). Mit den Einträgen verschwinden Unterdaten und Historie. */
final class Retention
{
    public function __construct(private readonly Settings $settings) {}

    /** @return array<string, int> gelöschte (bzw. in der Vorschau fällige) Einträge */
    public function run(bool $preview = false): array
    {
        $queries = [
            'announcements' => ['Mitteilungen', Announcement::query()->where('published_at', '<', $this->before('announcements'))],
            'events' => ['Termine', CalendarEvent::query()->where('ends_on', '<', $this->before('events'))],
            'pins' => ['Beiträge der Pinnwand', Pin::query()->where('expires_on', '<', $this->before('pins'))],
            'polls' => ['Umfragen', Poll::query()->where('closes_on', '<', $this->before('polls'))],
            'reservations' => ['Reservationen', Reservation::query()->where('ends_at', '<', $this->before('reservations'))],
        ];
        $counts = [];
        foreach ($queries as [$label, $query]) {
            $counts[$label] = (clone $query)->count();
        }
        if ($preview || array_sum($counts) === 0) {
            return $counts;
        }
        DB::transaction(function () use ($queries): void {
            foreach ($queries as $key => [, $query]) {
                $ids = (clone $query)->pluck('id');
                foreach ($ids->chunk(500) as $part) {
                    $list = array_values($part->all());
                    if ($key === 'pins') {
                        $this->forget('pin_comments', array_values(PinComment::query()->whereIn('pin_id', $list)->pluck('id')->all()));
                    }
                    if ($key === 'polls') {
                        $this->forget('poll_options', array_values(PollOption::query()->whereIn('poll_id', $list)->pluck('id')->all()));
                        $this->forget('poll_participations', array_values(PollParticipation::query()->whereIn('poll_id', $list)->pluck('id')->all()));
                    }
                    $this->forget($query->getModel()->getTable(), $list);
                    $query->getModel()->newQuery()->whereIn('id', $list)->toBase()->delete();
                }
            }
        });
        SecurityLog::step('retention.applied', null, 'ok', Organization::id(), $counts);

        return $counts;
    }

    private function before(string $key): string
    {
        return Carbon::parse(Today::date())->subDays($this->settings->int('retention.'.$key.'_days'))->toDateString();
    }

    /** @param  list<string>  $ids Historie der gelöschten Einträge entfernen */
    private function forget(string $table, array $ids): void
    {
        foreach (array_chunk($ids, 500) as $part) {
            DB::table(DataChanges::table())->where('subject_type', $table)->whereIn('subject_id', $part)->delete();
        }
    }
}
