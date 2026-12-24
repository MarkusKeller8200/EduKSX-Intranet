<?php

namespace App\Privacy;

use App\Content\Trash;
use App\Models\Announcement;
use App\Models\CalendarEvent;
use App\Models\Pin;
use App\Models\Poll;
use App\Models\Reservation;
use App\Support\Organization;
use App\Support\Today;
use EduKSX\Core\Security\SecurityLog;
use EduKSX\Core\Settings\Settings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Löschfristen (IDG § 5: nur so lange wie nötig). Mit den Einträgen verschwinden Unterdaten und Historie; Mitteilungen gehen zuerst ans Archiv. */
final class Retention
{
    public function __construct(private readonly Settings $settings, private readonly AnnouncementArchive $archive) {}

    /** @return array<string, int> gelöschte bzw. angebotene (in der Vorschau fällige) Einträge */
    public function run(bool $preview = false): array
    {
        $queries = [
            'events' => ['Termine', CalendarEvent::query()->where('ends_on', '<', $this->before('events'))],
            'pins' => ['Beiträge der Pinnwand', Pin::query()->where('expires_on', '<', $this->before('pins'))],
            'polls' => ['Umfragen', Poll::query()->where('closes_on', '<', $this->before('polls'))],
            'reservations' => ['Reservationen', Reservation::query()->where('ends_at', '<', $this->before('reservations'))],
        ];
        $counts = ['Mitteilungen, dem Archiv angeboten' => $this->archive->offer(Announcement::query()->where('published_at', '<', $this->before('announcements')), $preview)];
        foreach ($queries as [$label, $query]) {
            $counts[$label] = (clone $query)->count();
        }
        $trash = Trash::expired();
        $counts['Einträge aus dem Papierkorb'] = array_sum(array_map(count(...), $trash));
        if ($preview || array_sum($counts) === 0) {
            return $counts;
        }
        DB::transaction(function () use ($queries, $trash): void {
            foreach ($queries as [, $query]) {
                $ids = (clone $query)->pluck('id');
                Purge::entries($query->getModel()->getTable(), array_values($ids->all()), 'retention');
            }
            foreach ($trash as $table => $ids) {
                Purge::entries($table, $ids, 'request');
            }
        });
        SecurityLog::step('retention.applied', null, 'ok', Organization::id(), $counts);

        return $counts;
    }

    /**
     * Nach dem Entscheid zum Archivangebot, in dessen Transaktion.
     *
     * @param  list<string>  $ids
     */
    public function deleteAnnouncements(array $ids): void
    {
        Purge::entries('announcements', $ids, 'retention');
    }

    private function before(string $key): string
    {
        return Carbon::parse(Today::date())->subDays($this->settings->int('retention.'.$key.'_days'))->toDateString();
    }
}
