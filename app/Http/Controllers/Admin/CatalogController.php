<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AudienceGroup;
use App\Models\Category;
use App\Models\IntranetModel;
use App\Models\Location;
use App\Support\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Grundlagen: Gruppen, Kategorien, Standorte. */
class CatalogController extends Controller
{
    /** Adresse → Modell */
    public const CATALOGS = ['gruppen' => AudienceGroup::class, 'kategorien' => Category::class, 'standorte' => Location::class];

    private const COLORS = ['brand', 'slate', 'sky', 'cyan', 'teal', 'emerald', 'amber', 'orange', 'rose', 'violet', 'indigo'];

    public function index(string $catalog): Response
    {
        $query = self::CATALOGS[$catalog]::query();

        return Inertia::render('admin/catalogs', [
            'catalog' => $catalog, 'areas' => Category::AREAS,
            'entries' => ($catalog === 'kategorien' ? $query->orderBy('area') : $query)->orderBy('position')->orderBy('name')->get()->map(fn (IntranetModel $e): array => [...$e->only(['id', 'code', 'area', 'name', 'color', 'address', 'position', 'is_active', 'lock_version'])]),
        ]);
    }

    public function store(Request $request, string $catalog): RedirectResponse
    {
        self::CATALOGS[$catalog]::query()->create($this->validated($request, $catalog, null));

        return back()->with('status', 'Gespeichert.');
    }

    public function update(Request $request, string $catalog, string $id): RedirectResponse
    {
        $model = self::CATALOGS[$catalog]::query()->findOrFail($id);
        $data = $this->validated($request, $catalog, $model);
        $model->assertLockVersion($request->input('lock_version'));
        $model->update($data);

        return back()->with('status', 'Gespeichert.');
    }

    /** Kategorien und Standorte: Inhalte bleiben, die Zuordnung ruht, solange der Eintrag im Papierkorb liegt. Gruppen lassen sich nur ausschalten. */
    public function destroy(string $catalog, string $id): RedirectResponse
    {
        abort_if($catalog === 'gruppen', 404);
        self::CATALOGS[$catalog]::query()->findOrFail($id)->delete();

        return back()->with('status', 'Der Eintrag liegt im Papierkorb.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, string $catalog, ?IntranetModel $current): array
    {
        $table = (new (self::CATALOGS[$catalog]))->getTable();
        $unique = Rule::unique($table, 'name')->where('organization_id', Organization::id())->ignore($current?->id);
        if ($catalog !== 'gruppen') {
            $unique->withoutTrashed();
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', $catalog === 'kategorien' ? $unique->where('area', $request->input('area')) : $unique], 'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
            ...match ($catalog) {
                'gruppen' => ['is_active' => ['boolean'], ...($current === null ? ['code' => ['required', 'string', 'max:40', 'regex:/^[a-z][a-z0-9-]*$/', Rule::unique($table)->where('organization_id', Organization::id())]] : [])],
                'kategorien' => ['area' => ['required', Rule::in(array_keys(Category::AREAS))], 'color' => ['required', Rule::in(self::COLORS)]],
                default => ['address' => ['nullable', 'string', 'max:200']],
            },
        ], ['code.regex' => 'Kleinbuchstaben, Ziffern und Bindestrich, z. B. lehrpersonen.']);
        $data['position'] = (int) ($data['position'] ?? 0);

        return $catalog === 'gruppen' ? [...$data, 'is_active' => $request->boolean('is_active')] : $data;
    }
}
