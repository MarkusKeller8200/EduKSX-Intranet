<?php

namespace App\Http\Controllers;

use App\Content\Handbook;
use App\Models\HandbookPage;
use App\Models\HandbookVersion;
use App\Support\Today;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Handbuch: Kapitel lesen, pflegen, frühere Fassungen ansehen. */
class HandbookController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('handbook', ['tree' => Handbook::tree(), 'page' => null, 'version' => null, 'versions' => [], 'today' => Today::date()]);
    }

    public function show(string $page): Response
    {
        return $this->render(HandbookPage::query()->findOrFail($page), null);
    }

    public function version(string $page, int $number): Response
    {
        $model = HandbookPage::query()->findOrFail($page);

        return $this->render($model, $model->versions()->where('version_number', $number)->firstOrFail());
    }

    public function store(Request $request): RedirectResponse
    {
        $page = Handbook::save(null, ...$this->validated($request));

        return redirect("/handbuch/{$page->id}")->with('status', 'Die Seite ist angelegt.');
    }

    public function update(Request $request, string $page): RedirectResponse
    {
        $model = HandbookPage::query()->findOrFail($page);
        $data = $this->validated($request);
        $model->assertLockVersion($request->input('lock_version'));
        Handbook::save($model, ...$data);

        return redirect("/handbuch/{$model->id}")->with('status', 'Die Seite ist gespeichert.');
    }

    public function destroy(string $page): RedirectResponse
    {
        $model = HandbookPage::query()->findOrFail($page);
        if (HandbookPage::query()->where('parent_id', $model->id)->exists()) {
            throw ValidationException::withMessages(['action' => 'Diese Seite hat Unterseiten. Bitte zuerst diese verschieben oder löschen.']);
        }
        $model->delete();

        return redirect('/handbuch')->with('status', 'Die Seite ist gelöscht.');
    }

    private function render(HandbookPage $page, ?HandbookVersion $version): Response
    {
        return Inertia::render('handbook', [
            'tree' => Handbook::tree(), 'today' => Today::date(),
            'page' => [...$page->only(['id', 'parent_id', 'title', 'body', 'position', 'responsible', 'review_on', 'version_number', 'lock_version']), 'updated_at' => $page->updated_at?->toIso8601String()],
            'version' => $version?->only(['version_number', 'title', 'body']),
            'versions' => $page->versions()->with('author')->get()->map(fn (HandbookVersion $v): array => ['version_number' => $v->version_number, 'change_note' => $v->change_note, 'created_at' => $v->created_at?->toIso8601String(), 'author' => $v->author?->name]),
        ]);
    }

    /** @return array{data: array{parent_id: string|null, title: string, body: string, position: int, responsible: string|null, review_on: string|null}, note: string|null} */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'], 'body' => ['required', 'string', 'max:100000'], 'parent_id' => ['nullable', 'uuid', Rule::in(HandbookPage::query()->pluck('id')->all())], 'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'responsible' => ['nullable', 'string', 'max:120'], 'review_on' => ['nullable', 'date_format:Y-m-d'], 'change_note' => ['nullable', 'string', 'max:200'],
        ]);

        return [
            'data' => ['parent_id' => $data['parent_id'] ?? null, 'title' => $data['title'], 'body' => $data['body'], 'position' => (int) ($data['position'] ?? 0), 'responsible' => $data['responsible'] ?? null, 'review_on' => $data['review_on'] ?? null],
            'note' => $data['change_note'] ?? null,
        ];
    }
}
