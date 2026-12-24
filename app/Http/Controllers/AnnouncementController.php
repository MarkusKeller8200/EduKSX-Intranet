<?php

namespace App\Http\Controllers;

use App\Content\Confirmations;
use App\Content\ContentView;
use App\Content\Lists;
use App\Models\Announcement;
use App\Models\User;
use App\Privacy\AnnouncementArchive;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/** Mitteilungen: Alle schreiben, eigene ändern sie selbst, anheften und fremde ändern nur die Redaktion. */
class AnnouncementController extends Controller
{
    public function __construct(private readonly AnnouncementArchive $archive) {}

    public function index(#[CurrentUser] User $user): Response
    {
        $query = Announcement::query()->with('category')->visibleTo($user)->publishedFor($user);

        $list = $query->orderByDesc('is_pinned')->orderByRaw('published_at is null desc')->orderByDesc('published_at')->limit(300)->get();
        $open = Confirmations::open(array_values($list->filter(fn (Announcement $a): bool => Confirmations::expects($a, $user))->pluck('id')->all()), $user);

        return Inertia::render('announcements/index', [
            'announcements' => $list->map(fn (Announcement $a): array => [...ContentView::announcement($a), 'to_confirm' => in_array($a->id, $open, true)]),
            ...$this->lists($user),
        ]);
    }

    public function show(#[CurrentUser] User $user, string $announcement): Response
    {
        $query = Announcement::query()->with(['category', 'author'])->visibleTo($user)->publishedFor($user);
        $model = $query->findOrFail($announcement);

        return Inertia::render('announcements/show', ['announcement' => [...ContentView::announcement($model, true), 'editable' => $model->isEditableBy($user) && ! $this->archive->isOffered($model), 'confirmation' => Confirmations::for($model, $user)], ...$this->lists($user)]);
    }

    public function store(Request $request, #[CurrentUser] User $user): RedirectResponse
    {
        $announcement = Announcement::query()->create($this->validated($request, $user));

        return redirect("/mitteilungen/{$announcement->id}")->with('status', $this->message($announcement));
    }

    public function update(Request $request, #[CurrentUser] User $user, string $announcement): RedirectResponse
    {
        $model = Announcement::query()->findOrFail($announcement);
        $model->assertEditableBy($user);
        $this->archive->assertNotOffered($model);
        $data = $this->validated($request, $user, $model);
        $model->assertLockVersion($request->input('lock_version'));
        $model->update($data);
        if ($user->can('content.write') && $request->boolean('reset_confirmations')) {
            Confirmations::reset($model);
        }

        return back()->with('status', $this->message($model));
    }

    public function confirm(#[CurrentUser] User $user, string $announcement): RedirectResponse
    {
        Confirmations::confirm(Announcement::query()->visibleTo($user)->published()->findOrFail($announcement), $user);

        return back()->with('status', 'Danke, Ihre Bestätigung ist gespeichert.');
    }

    public function destroy(#[CurrentUser] User $user, string $announcement): RedirectResponse
    {
        $model = Announcement::query()->findOrFail($announcement);
        $model->assertEditableBy($user);
        $this->archive->assertNotOffered($model);
        $model->delete();

        return redirect('/mitteilungen')->with('status', 'Die Mitteilung liegt im Papierkorb.');
    }

    /** @return array<string, mixed> */
    private function lists(User $user): array
    {
        return ['categories' => Lists::categories('announcement'), 'groups' => $user->can('content.create') ? Lists::groups() : []];
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, User $user, ?Announcement $current = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'], 'body' => ['required', 'string', 'max:20000'], 'category_id' => Lists::categoryRule('announcement'), ...Lists::audienceRules(),
            'is_pinned' => ['boolean'], 'needs_confirmation' => ['boolean'], 'publish' => ['required', 'in:draft,now,later'], 'publish_date' => ['required_if:publish,later', 'nullable', 'date_format:Y-m-d'], 'publish_time' => ['nullable', 'date_format:H:i'],
            'expires_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);
        $published = match ($data['publish']) {
            'draft' => null,
            'later' => Carbon::parse($data['publish_date'].' '.($data['publish_time'] ?? '07:00')),
            // schon veröffentlicht: Zeitpunkt behalten, sonst stünde sie nach jeder Korrektur wieder zuoberst
            default => $current?->published_at?->isPast() ? $current->published_at : now(),
        };

        return ['title' => $data['title'], 'body' => $data['body'], 'category_id' => $data['category_id'] ?? null, 'audience' => $data['audience'], 'is_pinned' => $user->can('content.write') ? $request->boolean('is_pinned') : ($current->is_pinned ?? false),
            'needs_confirmation' => $user->can('content.write') ? $request->boolean('needs_confirmation') : ($current->needs_confirmation ?? false), 'published_at' => $published, 'expires_on' => $data['expires_on'] ?? null];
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
