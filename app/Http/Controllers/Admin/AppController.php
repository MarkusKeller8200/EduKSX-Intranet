<?php

namespace App\Http\Controllers\Admin;

use App\Content\ContentView;
use App\Content\Lists;
use App\Http\Controllers\Controller;
use App\Models\App;
use App\Support\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Fachanwendungen pflegen: nur Verweise, nie Zugangsdaten. */
class AppController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/apps', ['apps' => App::query()->with('category')->orderBy('position')->orderBy('name')->get()->map(ContentView::app(...)), 'categories' => Lists::categories('app'), 'groups' => Lists::groups(), 'modes' => App::MODES]);
    }

    public function store(Request $request): RedirectResponse
    {
        App::query()->create($this->validated($request, null));

        return back()->with('status', 'Die Anwendung ist erfasst.');
    }

    public function update(Request $request, string $app): RedirectResponse
    {
        $model = App::query()->findOrFail($app);
        $data = $this->validated($request, $model);
        $model->assertLockVersion($request->input('lock_version'));
        $model->update($data);

        return back()->with('status', 'Die Anwendung ist gespeichert.');
    }

    public function destroy(string $app): RedirectResponse
    {
        App::query()->findOrFail($app)->delete();

        return back()->with('status', 'Die Anwendung liegt im Papierkorb.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?App $current): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('apps')->where('organization_id', Organization::id())->withoutTrashed()->ignore($current?->id)], 'description' => ['nullable', 'string', 'max:300'],
            'url' => ['required', 'string', 'max:2000', 'url:https', fn (string $attribute, mixed $value, \Closure $fail) => is_string(parse_url((string) $value, PHP_URL_USER)) ? $fail('Die Adresse darf keine Zugangsdaten enthalten.') : null],
            'category_id' => Lists::categoryRule('app'), 'open_mode' => ['required', Rule::in(array_keys(App::MODES))], 'position' => ['nullable', 'integer', 'min:0', 'max:9999'], 'is_active' => ['boolean'], ...Lists::audienceRules(),
        ], ['url.url' => 'Bitte eine vollständige Adresse mit https:// angeben.']);

        return [...$data, 'position' => (int) ($data['position'] ?? 0), 'is_active' => $request->boolean('is_active')];
    }
}
