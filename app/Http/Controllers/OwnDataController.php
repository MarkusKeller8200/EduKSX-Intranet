<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Privacy\PersonExport;
use App\Support\Organization;
use EduKSX\Core\Data\Actor;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Container\Attributes\CurrentUser;
use Inertia\Inertia;
use Inertia\Response;

/** «Meine Daten» (DB-Standard B8): Jede Person sieht und speichert die Angaben zum eigenen Konto. */
class OwnDataController extends Controller
{
    public function __invoke(#[CurrentUser] User $user, PersonExport $export): Response
    {
        $result = $export->own($user);
        SecurityLog::record('persons.self_disclosed', Organization::id(), ['entries' => array_sum(array_map(fn (array $s): int => count($s['items']), $result['sections']))], null, new Actor('user', $user->id));

        return Inertia::render('own-data', ['result' => $result]);
    }
}
