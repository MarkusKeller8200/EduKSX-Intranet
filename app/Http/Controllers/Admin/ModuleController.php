<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Modules\ModuleConnector;
use App\Support\Organization;
use EduKSX\Core\Data\Actor;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** EduKSX-Module verbinden: Adresse prüfen, Steckbrief lesen, Menü übernehmen. */
class ModuleController extends Controller
{
    public function __construct(private readonly ModuleConnector $connector) {}

    public function index(): Response
    {
        return Inertia::render('admin/modules', ['modules' => Module::query()->orderBy('name')->get()->map(fn (Module $m): array => [...$m->only(['id', 'module_key', 'name', 'base_url', 'is_active', 'menu', 'module_version', 'last_error']), 'checked_at' => $m->checked_at?->toIso8601String()])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['base_url' => ['required', 'string', 'max:300']]);
        $url = ModuleConnector::normalize($data['base_url']) ?? throw ValidationException::withMessages(['base_url' => 'Bitte eine Adresse mit https:// ohne Zugangsdaten angeben.']);
        $module = new Module(['module_key' => '', 'name' => '', 'base_url' => $url, 'is_active' => true, 'menu' => []]);
        if (Module::query()->where('base_url', $url)->exists()) {
            throw ValidationException::withMessages(['base_url' => 'Diese Adresse ist schon verbunden.']);
        }
        $probe = $this->connector->probe($module);
        if ($probe !== null) {
            throw ValidationException::withMessages(['base_url' => $probe]);
        }
        if ($module->module_key === 'intranet' || Module::query()->where('module_key', $module->module_key)->exists()) {
            throw ValidationException::withMessages(['base_url' => "Das Modul «{$module->name}» ist schon verbunden."]);
        }
        $module->save();
        $this->log($request, 'module.connected', $module);

        return back()->with('status', "{$module->name} ist verbunden.");
    }

    public function act(Request $request, string $module, string $action): RedirectResponse
    {
        $model = Module::query()->findOrFail($module);
        if ($action === 'pruefen') {
            $error = $this->connector->probe($model);
            $model->save();

            return $error === null ? back()->with('status', 'Der Steckbrief ist aktuell.') : back()->withErrors(['action' => $error]);
        }
        $model->update(['is_active' => ! $model->is_active]);

        return back()->with('status', $model->is_active ? 'Das Modul erscheint im Menü.' : 'Das Modul ist ausgeblendet.');
    }

    public function destroy(Request $request, string $module): RedirectResponse
    {
        $model = Module::query()->findOrFail($module);
        $model->delete();
        $this->log($request, 'module.disconnected', $model);

        return back()->with('status', 'Die Verbindung ist entfernt.');
    }

    private function log(Request $request, string $action, Module $module): void
    {
        SecurityLog::record($action, Organization::id(), ['module' => $module->module_key], null, new Actor('user', (string) $request->user()?->getAuthIdentifier()));
    }
}
