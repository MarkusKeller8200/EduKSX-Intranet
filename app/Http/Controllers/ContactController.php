<?php

namespace App\Http\Controllers;

use App\Content\ContentView;
use App\Content\Lists;
use App\Models\Contact;
use App\Models\User;
use App\Support\Organization;
use EduKSX\Core\Data\Actor;
use EduKSX\Core\Security\SecurityLog;
use EduKSX\Core\Spreadsheet\Download;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/** Verzeichnis: Personen, Stellen und Notfallnummern. */
class ContactController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('contacts', [
            'contacts' => Contact::query()->with('location')->orderBy('position')->orderBy('name')->limit(2000)->get()->map(ContentView::contact(...)),
            'groups' => Lists::groups(), 'locations' => Lists::locations(),
        ]);
    }

    /** Export mit Eintrag im Sicherheitsprotokoll (nur Anzahl), denn die Liste enthält Personendaten. */
    public function export(Request $request, #[CurrentUser] User $user): HttpResponse
    {
        $format = $request->validate(['format' => ['nullable', Rule::in(Download::FORMATS)]])['format'] ?? 'csv';
        $names = Lists::groupNames();
        $rows = Contact::query()->with('location')->orderBy('kind')->orderBy('position')->orderBy('name')->get();
        SecurityLog::record('contacts.exported', Organization::id(), ['rows' => $rows->count(), 'format' => $format], null, new Actor('user', $user->id));

        return Download::table($format, ['Art', 'Name', 'Funktion', 'Telefon', 'Mobil', 'E-Mail', 'Standort', 'Gruppen', 'Bemerkung'], $rows->map(fn (Contact $c): array => [
            Contact::KINDS[$c->kind], $c->name, $c->function_title, $c->phone, $c->mobile, $c->email, $c->location?->name, implode(', ', array_map(fn (string $g): string => $names[$g] ?? $g, $c->groups)), $c->note,
        ]), 'verzeichnis', 'Verzeichnis');
    }

    public function store(Request $request): RedirectResponse
    {
        Contact::query()->create($this->validated($request));

        return back()->with('status', 'Der Eintrag ist erfasst.');
    }

    public function update(Request $request, string $contact): RedirectResponse
    {
        $model = Contact::query()->findOrFail($contact);
        $data = $this->validated($request);
        $model->assertLockVersion($request->input('lock_version'));
        $model->update($data);

        return back()->with('status', 'Der Eintrag ist gespeichert.');
    }

    public function destroy(string $contact): RedirectResponse
    {
        Contact::query()->findOrFail($contact)->delete();

        return back()->with('status', 'Der Eintrag liegt im Papierkorb.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $phone = ['nullable', 'string', 'max:40', 'regex:/^[0-9 +()\/.-]+$/'];
        $data = $request->validate([
            'kind' => ['required', Rule::in(array_keys(Contact::KINDS))], 'name' => ['required', 'string', 'max:120'], 'function_title' => ['nullable', 'string', 'max:120'], 'email' => ['nullable', 'email', 'max:254'],
            'phone' => $phone, 'mobile' => $phone, 'note' => ['nullable', 'string', 'max:300'], 'location_id' => Lists::locationRule(), 'position' => ['nullable', 'integer', 'min:0', 'max:9999'], ...Lists::audienceRules('groups'),
        ], ['phone.regex' => 'Bitte nur Ziffern, Leerzeichen und + ( ) / . - verwenden.', 'mobile.regex' => 'Bitte nur Ziffern, Leerzeichen und + ( ) / . - verwenden.']);

        return [...$data, 'position' => (int) ($data['position'] ?? 0)];
    }
}
