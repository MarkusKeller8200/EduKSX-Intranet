<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Privacy\PersonExport;
use App\Support\Organization;
use EduKSX\Core\Data\Actor;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Auskunft an eine betroffene Person (§ 20 IDG): alles zusammenstellen, was das Intranet zu ihr enthält. */
class DisclosureController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/disclosure', ['result' => null]);
    }

    /** Antwort auf POST, damit der Name nie in einer Adresse steht. */
    public function search(Request $request, PersonExport $export): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'min:3', 'max:120'], 'reference' => ['required', 'string', 'max:50', 'regex:/^[\pL0-9 .\/-]+$/u']], [], ['name' => 'Name', 'reference' => 'Geschäftsnummer']);
        $result = $export->for($data['name']);
        SecurityLog::record('persons.disclosed', Organization::id(), ['entries' => array_sum(array_map(fn (array $s): int => count($s['items']), $result['sections'])), 'reference' => $data['reference']], null, new Actor('user', (string) $request->user()?->getAuthIdentifier()));

        return new JsonResponse($result, 200, ['Cache-Control' => 'no-store, private']);
    }
}
