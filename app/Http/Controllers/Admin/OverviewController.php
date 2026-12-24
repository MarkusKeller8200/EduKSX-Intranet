<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Bookable;
use App\Models\Document;
use App\Models\HandbookPage;
use App\Models\Module;
use App\Models\User;
use App\Support\Organization;
use EduKSX\Core\Archive\ArchiveOffer;
use EduKSX\Core\Backup\BackupEntry;
use EduKSX\Core\Backup\BackupStore;
use EduKSX\Core\Security\SecurityLogReader;
use EduKSX\Core\Settings\Settings;
use EduKSX\Core\System\SystemOverview;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Administration: nur Zahlen, Systemzustand, Sicherungen und Sicherheitsprotokoll, keine Inhalte. */
class OverviewController extends Controller
{
    public function index(): Response
    {
        $users = User::query()->where('organization_id', Organization::id());

        return Inertia::render('admin/overview', [
            'counts' => [
                'aktive Konten' => (clone $users)->whereNull('disabled_at')->count(),
                'gesperrte Konten' => (clone $users)->whereNotNull('disabled_at')->count(),
                'veröffentlichte Mitteilungen' => Announcement::query()->published()->count(),
                'Dokumente' => Document::query()->count(),
                'Seiten im Handbuch' => HandbookPage::query()->count(),
                'Räume und Geräte' => Bookable::query()->where('is_active', true)->count(),
                'verbundene Module' => Module::query()->where('is_active', true)->count(),
            ],
            'failing' => Module::query()->where('is_active', true)->whereNotNull('last_error')->pluck('name'),
            'archive' => ArchiveOffer::query()->where('organization_id', Organization::id())->where('status', 'offered')->count(),
            'operator' => app(Settings::class)->string('operator.name') !== '',
        ]);
    }

    public function system(): Response
    {
        return Inertia::render('admin/system', ['system' => SystemOverview::toArray(), 'backups' => array_map(fn (BackupEntry $b): array => $b->toPublicArray(), array_slice(BackupStore::entries(), 0, 50))]);
    }

    public function securityLog(Request $request): Response
    {
        $page = SecurityLogReader::page(Organization::id(), [], max(1, $request->integer('seite', 1)));
        $names = User::query()->whereIn('id', array_filter(array_column($page['entries'], 'actor_id')))->pluck('name', 'id');

        return Inertia::render('admin/security-log', ['page' => $page['page'], 'more' => $page['more'], 'entries' => array_map(fn (array $e): array => [
            'id' => $e['event_id'], 'at' => $e['occurred_at'], 'action' => $e['action'], 'actor' => $names[$e['actor_id'] ?? ''] ?? ($e['actor_type'] === 'user' ? 'Konto' : 'System'), 'result' => $e['result'], 'reason' => $e['reason'],
        ], $page['entries'])]);
    }
}
