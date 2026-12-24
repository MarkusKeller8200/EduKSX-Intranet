<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Organization;
use EduKSX\Core\Archive\ArchiveOffer;
use EduKSX\Core\Archive\ArchiveOffers;
use EduKSX\Core\Data\Actor;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

/** Archivangebote: Paket herunterladen und entscheiden; erst der Entscheid löscht die Unterlagen. */
class ArchiveController extends Controller
{
    public function __construct(private readonly ArchiveOffers $offers) {}

    public function index(): Response
    {
        $offers = ArchiveOffer::query()->where('organization_id', Organization::id())->orderByDesc('offered_at')->limit(100)->get();
        $names = User::query()->whereIn('id', $offers->pluck('decided_by_id')->filter())->pluck('name', 'id');

        return Inertia::render('admin/archive', ['offers' => $offers->map(fn (ArchiveOffer $o): array => [
            'id' => $o->id, 'count' => count($o->subject_ids), 'status' => $o->status, 'offered_at' => $o->offered_at->toIso8601String(), 'reminded' => $o->reminder_count > 0,
            'decided_at' => $o->decided_at?->toIso8601String(), 'decided_by' => $names[$o->decided_by_id ?? ''] ?? null, 'note' => $o->decision_note,
        ])]);
    }

    public function download(#[CurrentUser] User $user, string $offer): BinaryFileResponse
    {
        $model = $this->find($offer);
        if (! $model->isOpen()) {
            throw ValidationException::withMessages(['action' => 'Dieses Angebot ist entschieden, das Paket gibt es nicht mehr.']);
        }
        if (! $this->offers->verify($model)) {
            throw ValidationException::withMessages(['action' => 'Das Paket fehlt oder ist verändert. Bitte nicht entscheiden und den Betrieb informieren.']);
        }
        $path = (string) tempnam(sys_get_temp_dir(), 'archiv');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        foreach ($this->offers->files($model) as $file) {
            $zip->addFromString(basename($file), (string) $this->offers->disk()->get($file));
        }
        $zip->close();
        SecurityLog::record('archive.downloaded', Organization::id(), ['offer_id' => $model->id], null, new Actor('user', $user->id));

        return response()->download($path, 'archivangebot-'.$model->offered_at->format('Y-m-d').'.zip', ['Content-Type' => 'application/zip', 'Cache-Control' => 'no-store, private'])->deleteFileAfterSend();
    }

    public function decide(Request $request, #[CurrentUser] User $user, string $offer): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', 'in:taken_over,not_archival'], 'note' => ['nullable', 'string', 'max:190']], [], ['decision' => 'Entscheid', 'note' => 'Bemerkung']);
        $model = $this->find($offer);
        if (! $model->isOpen()) {
            throw ValidationException::withMessages(['action' => 'Über dieses Angebot ist bereits entschieden.']);
        }
        if ($data['decision'] === 'taken_over' && ! $this->offers->verify($model)) {
            throw ValidationException::withMessages(['action' => 'Das Paket fehlt oder ist verändert. Bitte den Betrieb informieren.']);
        }
        try {
            $this->offers->decide($model, $data['decision'], $user->id, $data['note'] ?? null);
        } catch (RuntimeException $e) {
            // Gleichzeitig entschieden: der erste Entscheid gilt
            if ($model->refresh()->isOpen()) {
                throw $e;
            }
            throw ValidationException::withMessages(['action' => 'Über dieses Angebot ist bereits entschieden.']);
        }

        return back()->with('status', 'Entschieden. Die Mitteilungen und das Paket sind gelöscht.');
    }

    private function find(string $id): ArchiveOffer
    {
        return ArchiveOffer::query()->where('organization_id', Organization::id())->findOrFail($id);
    }
}
