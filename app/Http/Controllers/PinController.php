<?php

namespace App\Http\Controllers;

use App\Content\Lists;
use App\Models\Pin;
use App\Models\PinComment;
use App\Models\User;
use App\Privacy\Purge;
use App\Support\Today;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/** Pinnwand: Alle hängen auf, ändern können nur die eigenen Beiträge; die Redaktion kann entfernen. */
class PinController extends Controller
{
    /** Beiträge hängen höchstens so viele Tage. */
    private const MAX_DAYS = 180;

    public function index(#[CurrentUser] User $user): Response
    {
        return Inertia::render('pins', [
            'pins' => Pin::query()->with(['category', 'location', 'author', 'comments.author'])->where('expires_on', '>=', Today::date())->orderByDesc('created_at')->limit(200)->get()->map(fn (Pin $p): array => [
                'id' => $p->id, 'title' => $p->title, 'body' => $p->body, 'category' => $p->category?->only(['name', 'color']), 'category_id' => $p->category?->id, 'location' => $p->location?->name, 'location_id' => $p->location?->id,
                'author' => $p->author->name ?? 'ehemaliges Konto', 'own' => $p->created_by_id === $user->id, 'created_at' => $p->created_at?->toIso8601String(), 'expires_on' => $p->expires_on, 'lock_version' => $p->lock_version,
                'comments' => $p->comments->map(fn (PinComment $c): array => ['id' => $c->id, 'body' => $c->body, 'author' => $c->author->name ?? 'ehemaliges Konto', 'own' => $c->created_by_id === $user->id, 'created_at' => $c->created_at?->toIso8601String()]),
            ]),
            'categories' => Lists::categories('pin'), 'locations' => Lists::locations(), 'suggested_expiry' => Carbon::parse(Today::date())->addDays(30)->toDateString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Pin::query()->create($this->validated($request));

        return back()->with('status', 'Ihr Beitrag hängt an der Pinnwand.');
    }

    public function update(#[CurrentUser] User $user, Request $request, string $pin): RedirectResponse
    {
        $model = Pin::query()->findOrFail($pin);
        if ($model->created_by_id !== $user->id) {
            throw new AuthorizationException('Ändern kann nur, wer den Beitrag geschrieben hat.');
        }
        $data = $this->validated($request);
        $model->assertLockVersion($request->input('lock_version'));
        $model->update($data);

        return back()->with('status', 'Der Beitrag ist gespeichert.');
    }

    public function destroy(#[CurrentUser] User $user, string $pin): RedirectResponse
    {
        $model = Pin::query()->findOrFail($pin);
        $this->mayRemove($user, $model);
        $model->delete();

        return back()->with('status', 'Der Beitrag liegt im Papierkorb.');
    }

    public function comment(Request $request, string $pin): RedirectResponse
    {
        $data = $request->validate(['comment' => ['required', 'string', 'max:1000']], [], ['comment' => 'Kommentar']);
        $model = Pin::query()->where('expires_on', '>=', Today::date())->findOrFail($pin);
        PinComment::query()->create(['pin_id' => $model->id, 'body' => $data['comment']]);

        return back();
    }

    public function removeComment(#[CurrentUser] User $user, string $comment): RedirectResponse
    {
        $model = PinComment::query()->findOrFail($comment);
        $this->mayRemove($user, $model);
        Purge::entries('pin_comments', [$model->id], 'request');

        return back()->with('status', 'Der Kommentar ist entfernt.');
    }

    private function mayRemove(User $user, Pin|PinComment $model): void
    {
        if ($model->created_by_id !== $user->id && ! $user->can('content.write')) {
            throw new AuthorizationException('Entfernen können nur Sie selbst oder die Redaktion.');
        }
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:120'], 'body' => ['required', 'string', 'max:5000'], 'category_id' => Lists::categoryRule('pin'), 'location_id' => Lists::locationRule(),
            'expires_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.Carbon::parse(Today::date())->addDays(self::MAX_DAYS)->toDateString()],
        ], ['expires_on.before_or_equal' => 'Beiträge hängen höchstens '.self::MAX_DAYS.' Tage.']);
    }
}
