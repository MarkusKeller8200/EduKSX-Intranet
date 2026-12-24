<?php

namespace App\Http\Controllers;

use App\Content\ContentView;
use App\Content\Lists;
use App\Models\Announcement;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/** Mitteilungen der Redaktion. */
class AnnouncementController extends Controller
{
    public function index(#[CurrentUser] User $user): Response
    {
        $query = Announcement::query()->with('category')->visibleTo($user);
        if (! $user->can('content.write')) {
            $query->published();
        }

        return Inertia::render('announcements/index', [
            'announcements' => $query->orderByDesc('is_pinned')->orderByRaw('published_at is null desc')->orderByDesc('published_at')->limit(300)->get()->map(fn (Announcement $a): array => ContentView::announcement($a)),
            ...$this->lists($user),
        ]);
    }

    public function show(#[CurrentUser] User $user, string $announcement): Response
    {
        $query = Announcement::query()->with(['category', 'author'])->visibleTo($user);
        if (! $user->can('content.write')) {
            $query->published();
        }

        return Inertia::render('announcements/show', ['announcement' => ContentView::announcement($query->findOrFail($announcement), true), ...$this->lists($user)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $announcement = Announcement::query()->create($this->validated($request));

        return redirect("/mitteilungen/{$announcement->id}")->with('status', $this->message($announcement));
    }

    public function update(Request $request, string $announcement): RedirectResponse
    {
        $model = Announcement::query()->findOrFail($announcement);
        $data = $this->validated($request, $model);
        $model->assertLockVersion($request->input('lock_version'));
        $model->update($data);

        return back()->with('status', $this->message($model));
    }

    public function destroy(string $announcement): RedirectResponse
    {
        Announcement::query()->findOrFail($announcement)->delete();

        return redirect('/mitteilungen')->with('status', 'Die Mitteilung ist gelöscht.');
    }

    /** @return array<string, mixed> */
    private function lists(User $user): array
    {
        return ['categories' => Lists::categories('announcement'), 'groups' => $user->can('content.write') ? Lists::groups() : []];
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Announcement $current = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'], 'body' => ['required', 'string', 'max:20000'], 'category_id' => Lists::categoryRule('announcement'), ...Lists::audienceRules(),
            'is_pinned' => ['boolean'], 'publish' => ['required', 'in:draft,now,later'], 'publish_date' => ['required_if:publish,later', 'nullable', 'date_format:Y-m-d'], 'publish_time' => ['nullable', 'date_format:H:i'],
            'expires_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);
        $published = match ($data['publish']) {
            'draft' => null,
            'later' => Carbon::parse($data['publish_date'].' '.($data['publish_time'] ?? '07:00')),
            // schon veröffentlicht: Zeitpunkt behalten, sonst stünde sie nach jeder Korrektur wieder zuoberst
            default => $current?->published_at?->isPast() ? $current->published_at : now(),
        };

        return ['title' => $data['title'], 'body' => $data['body'], 'category_id' => $data['category_id'] ?? null, 'audience' => $data['audience'], 'is_pinned' => $request->boolean('is_pinned'), 'published_at' => $published, 'expires_on' => $data['expires_on'] ?? null];
    }

    private function message(Announcement $announcement): string
    {
        return match ($announcement->state()) {
            'draft' => 'Der Entwurf ist gespeichert.',
            'planned' => 'Gespeichert. Die Mitteilung erscheint am '.$announcement->published_at?->format('d.m.Y, H:i').'.',
            default => 'Die Mitteilung ist veröffentlicht.',
        };
    }
}
