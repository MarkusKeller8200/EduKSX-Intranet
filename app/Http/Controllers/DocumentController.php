<?php

namespace App\Http\Controllers;

use App\Content\ContentView;
use App\Content\Lists;
use App\Models\Document;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Dokumente (Dateien) und Links. Dateien liegen ausserhalb des Webordners und werden immer heruntergeladen. */
class DocumentController extends Controller
{
    public function index(#[CurrentUser] User $user): Response
    {
        return Inertia::render('documents', [
            'documents' => Document::query()->with('category')->visibleTo($user)->orderBy('title')->limit(2000)->get()->map(ContentView::document(...)),
            'categories' => Lists::categories('document'), 'groups' => $user->can('content.write') ? Lists::groups() : [],
            'types' => config('intranet.documents.types'), 'max_bytes' => (int) config('intranet.documents.max_kilobytes') * 1024,
        ]);
    }

    public function file(#[CurrentUser] User $user, string $document): StreamedResponse
    {
        $model = Document::query()->visibleTo($user)->where('kind', 'file')->findOrFail($document);
        abort_unless($model->file_path !== null && Storage::exists($model->file_path), 404);

        return Storage::download($model->file_path, (string) $model->file_name, ['Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);
        $file = $data['kind'] === 'file' ? $this->keep($request->file('file')) : [];
        Document::query()->create([...$data, ...$file]);

        return back()->with('status', $data['kind'] === 'file' ? 'Das Dokument ist gespeichert.' : 'Der Link ist gespeichert.');
    }

    /** Datei ersetzen: neue zuerst ablegen, alte erst nach dem Speichern entfernen. */
    public function update(Request $request, string $document): RedirectResponse
    {
        $model = Document::query()->findOrFail($document);
        $data = $this->validated($request, $model);
        $model->assertLockVersion($request->input('lock_version'));
        $old = $model->file_path;
        $file = $data['kind'] === 'file' ? $this->keep($request->file('file')) : [];
        $model->update([...$data, ...$file]);
        if ($file !== [] && $old !== null) {
            Storage::delete($old);
        }

        return back()->with('status', 'Das Dokument ist gespeichert.');
    }

    public function destroy(string $document): RedirectResponse
    {
        $model = Document::query()->findOrFail($document);
        $model->delete();
        if ($model->file_path !== null) {
            Storage::delete($model->file_path);
        }

        return back()->with('status', 'Das Dokument ist gelöscht.');
    }

    /** @return array{}|array{file_path: string, file_name: string, file_type: string, file_size: int} */
    private function keep(mixed $file): array
    {
        if (! $file instanceof UploadedFile) {
            return [];
        }
        $type = strtolower($file->getClientOriginalExtension());
        // als Datenstrom ablegen: Grosse Dateien passen nicht in den Arbeitsspeicher
        $path = Storage::putFileAs('documents', $file, Str::uuid7().'.'.$type) ?: abort(500, 'Die Datei liess sich nicht speichern.');
        $name = trim((string) preg_replace('/[\x00-\x1f\/\\\\:*?"<>|%]+/u', '-', $file->getClientOriginalName()));

        return ['file_path' => $path, 'file_name' => Str::limit(pathinfo($name, PATHINFO_FILENAME), 180, '').'.'.$type, 'file_type' => $type, 'file_size' => (int) $file->getSize()];
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Document $current): array
    {
        // Formulare mit Datei übertragen eine leere Liste nicht
        $request->mergeIfMissing(['audience' => []]);
        $types = implode(',', (array) config('intranet.documents.types'));
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'], 'description' => ['nullable', 'string', 'max:2000'], 'category_id' => Lists::categoryRule('document'), 'is_template' => ['boolean'], ...Lists::audienceRules(),
            'kind' => [$current === null ? 'required' : 'nullable', 'in:file,link'],
            'url' => ['nullable', 'required_if:kind,link', 'string', 'max:2000', 'url:https'],
            'file' => ['nullable', ...($current === null ? ['required_if:kind,file'] : []), 'file', 'max:'.config('intranet.documents.max_kilobytes'), "extensions:{$types}", "mimes:{$types}"],
        ], ['url.url' => 'Bitte eine vollständige Adresse mit https:// angeben.', 'file.extensions' => 'Dieser Dateityp ist nicht erlaubt.', 'file.mimes' => 'Der Inhalt passt nicht zu einem erlaubten Dateityp.', 'file.max' => 'Die Datei ist grösser als 100 MB.', 'file.required_if' => 'Bitte eine Datei wählen.', 'file.uploaded' => 'Die Datei liess sich nicht hochladen. Erlaubt sind 100 MB.']);
        $kind = $current->kind ?? $data['kind'];

        return ['title' => $data['title'], 'description' => $data['description'] ?? null, 'category_id' => $data['category_id'] ?? null, 'is_template' => $request->boolean('is_template'), 'audience' => $data['audience'], 'kind' => $kind, ...($kind === 'link' ? ['url' => $data['url'] ?? $current?->url] : [])];
    }
}
