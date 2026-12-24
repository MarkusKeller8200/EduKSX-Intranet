<?php

namespace App\Privacy;

use App\Models\Announcement;
use App\Models\AnnouncementConfirmation;
use App\Models\AudienceGroup;
use App\Support\Organization;
use EduKSX\Core\Archive\ArchiveOffer;
use EduKSX\Core\Archive\ArchiveOffers;
use EduKSX\Core\Archive\ArchivePackage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/** Anbieten, dann löschen (DB-Standard B3): Mitteilungen gehen nach Ablauf der Frist zuerst als Angebot an das Archiv. */
final class AnnouncementArchive
{
    public const KIND = 'announcements';

    /** Höchstens ein Angebot je Monat, sonst entstünde fast täglich eines mit einer einzelnen Mitteilung. */
    private const INTERVAL_DAYS = 30;

    private const PER_OFFER = 200;

    private const COLUMNS = [
        'file' => 'Datei', 'id' => 'Kennung', 'title' => 'Titel', 'published_at' => 'Veröffentlicht am', 'expires_on' => 'Sichtbar bis', 'author' => 'Verfasser:in',
        'category' => 'Kategorie', 'audience' => 'Zielgruppe', 'needs_confirmation' => 'Weisung', 'confirmations' => 'Anzahl Bestätigungen',
    ];

    public function __construct(private readonly ArchiveOffers $offers) {}

    /**
     * @param  Builder<Announcement>  $due  Mitteilungen nach Ablauf der Frist
     * @return int neu angebotene Mitteilungen
     */
    public function offer(Builder $due, bool $preview = false): int
    {
        if (ArchiveOffer::query()->where('organization_id', Organization::id())->where('kind', self::KIND)->where('offered_at', '>', now()->subDays(self::INTERVAL_DAYS))->exists()) {
            return 0;
        }
        $ids = array_values(array_diff($due->orderBy('published_at')->orderBy('id')->pluck('id')->all(), $this->offers->pendingIds(self::KIND, Organization::id())));
        if (! $preview) {
            foreach (array_chunk($ids, self::PER_OFFER) as $part) {
                $this->offerPart($part);
            }
        }

        return count($ids);
    }

    /** Was im Angebot liegt, bleibt unverändert, sonst passte das Paket nicht mehr zum Inhalt. */
    public function assertNotOffered(Announcement $announcement): void
    {
        if ($this->isOffered($announcement)) {
            throw ValidationException::withMessages(['action' => 'Diese Mitteilung ist dem Archiv angeboten und lässt sich nicht mehr ändern.']);
        }
    }

    public function isOffered(Announcement $announcement): bool
    {
        return in_array($announcement->id, $this->offers->pendingIds(self::KIND, $announcement->organization_id), true);
    }

    /** @param  list<string>  $ids */
    private function offerPart(array $ids): void
    {
        DB::transaction(function () use ($ids): void {
            $announcements = Announcement::query()->with(['author', 'category'])->whereIn('id', $ids)->orderBy('published_at')->orderBy('id')->get();
            $offer = $this->offers->offer(self::KIND, 'announcements', $ids, $this->package($announcements), Organization::id());
            if (! $this->offers->verify($offer)) {
                throw new RuntimeException('Das Archivangebot liess sich nicht vollständig ablegen.');
            }
            // Wer bestätigt hat, braucht nach Ablauf der Frist niemand mehr; die Zahl steht im Paket
            AnnouncementConfirmation::query()->whereIn('announcement_id', $ids)->delete();
            Announcement::query()->whereIn('id', $ids)->toBase()->update(['needs_confirmation' => false]);
        });
    }

    /** @param  Collection<int, Announcement>  $announcements */
    private function package(Collection $announcements): ArchivePackage
    {
        $groups = AudienceGroup::query()->pluck('name', 'code')->all();
        $confirmations = AnnouncementConfirmation::query()->whereIn('announcement_id', $announcements->pluck('id'))->pluck('announcement_id')->countBy();
        $package = new ArchivePackage;
        $rows = [];
        foreach ($announcements->values() as $index => $announcement) {
            $audience = $announcement->audience === [] ? 'alle' : implode(', ', array_map(fn (string $code): string => $groups[$code] ?? $code, $announcement->audience));
            $count = (int) $confirmations->get($announcement->id, 0);
            $file = sprintf('mitteilung-%s-%03d.pdf', $announcement->published_at?->format('Y-m-d'), $index + 1);
            $package->addPdf($file, ArchivePdf::announcement($announcement, $audience, $count), 'Mitteilung als PDF/A');
            $rows[] = [
                'file' => $file, 'id' => $announcement->id, 'title' => $announcement->title, 'published_at' => $announcement->published_at, 'expires_on' => $announcement->expires_on, 'author' => $announcement->author?->name,
                'category' => $announcement->category?->name, 'audience' => $audience, 'needs_confirmation' => $announcement->needs_confirmation, 'confirmations' => $count,
            ];
        }

        return $package->addCsv('mitteilungen.csv', self::COLUMNS, $rows, 'Angaben zu den Mitteilungen');
    }
}
