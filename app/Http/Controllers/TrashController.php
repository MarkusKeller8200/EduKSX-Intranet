<?php

namespace App\Http\Controllers;

use App\Content\Trash;
use App\Models\User;
use App\Privacy\Purge;
use App\Support\Organization;
use EduKSX\Core\Data\Actor;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Papierkorb: Gelöschtes zurückholen oder, nur die Administration, sofort endgültig löschen. */
class TrashController extends Controller
{
    public function index(#[CurrentUser] User $user): Response
    {
        $this->authorizeTrash($user);

        return Inertia::render('trash', ['entries' => Trash::entries($user), 'days' => Trash::days()]);
    }

    public function restore(#[CurrentUser] User $user, string $kind, string $id): RedirectResponse
    {
        $this->authorizeTrash($user);

        return back()->with('status', Trash::restore($kind, Trash::find($user, $kind, $id)));
    }

    /** Zum Beispiel, wenn eine Person die sofortige Löschung verlangt. */
    public function purge(#[CurrentUser] User $user, string $kind, string $id): RedirectResponse
    {
        $entry = Trash::find($user, $kind, $id);
        Purge::entries($kind, [$entry->id], 'request');
        SecurityLog::record('trash.purged', Organization::id(), ['type' => $kind, 'id' => $entry->id], null, new Actor('user', $user->id));

        return back()->with('status', 'Endgültig gelöscht.');
    }

    private function authorizeTrash(User $user): void
    {
        if (! Trash::allows($user)) {
            throw new AuthorizationException('Den Papierkorb nutzt zurzeit nur die Administration.');
        }
    }
}
