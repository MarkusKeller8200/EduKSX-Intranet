<?php

namespace App\Http\Controllers;

use App\Content\ContentView;
use App\Content\Lists;
use App\Content\PollResults;
use App\Models\Poll;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Umfragen: erstellen, abstimmen, schliessen, auswerten. */
class PollController extends Controller
{
    public function index(#[CurrentUser] User $user): Response
    {
        return Inertia::render('polls/index', [
            'polls' => Poll::query()->with(['participations', 'options'])->visibleTo($user)->orderByDesc('closes_on')->orderByDesc('created_at')->limit(200)->get()->map(fn (Poll $p): array => ContentView::poll($p, $user)),
            'groups' => $user->can('content.write') ? Lists::groups() : [],
        ]);
    }

    public function show(#[CurrentUser] User $user, string $poll): Response
    {
        return Inertia::render('polls/show', ['poll' => ContentView::poll(Poll::query()->with(['participations', 'options'])->visibleTo($user)->findOrFail($poll), $user, true)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'], 'description' => ['nullable', 'string', 'max:5000'], 'options' => ['required', 'string', 'max:3000'], 'is_multiple' => ['boolean'], 'is_anonymous' => ['boolean'],
            'closes_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'], ...Lists::audienceRules(),
        ]);
        $labels = array_values(array_unique(array_filter(array_map(trim(...), preg_split('/\R/u', $data['options']) ?: []), fn (string $l): bool => $l !== '')));
        if (count($labels) < 2 || count($labels) > 20) {
            throw ValidationException::withMessages(['options' => 'Bitte 2 bis 20 verschiedene Antworten erfassen, eine je Zeile.']);
        }
        if (array_any($labels, fn (string $l): bool => mb_strlen($l) > 160)) {
            throw ValidationException::withMessages(['options' => 'Eine Antwort hat höchstens 160 Zeichen.']);
        }
        $poll = DB::transaction(function () use ($data, $labels, $request): Poll {
            $poll = Poll::query()->create(['title' => $data['title'], 'description' => $data['description'] ?? null, 'audience' => $data['audience'], 'is_multiple' => $request->boolean('is_multiple'), 'is_anonymous' => $request->boolean('is_anonymous'), 'closes_on' => $data['closes_on']]);
            foreach ($labels as $position => $label) {
                $poll->options()->create(['label' => $label, 'position' => $position, 'vote_count' => 0]);
            }

            return $poll;
        });

        return redirect("/umfragen/{$poll->id}")->with('status', 'Die Umfrage läuft.');
    }

    public function vote(#[CurrentUser] User $user, Request $request, string $poll): RedirectResponse
    {
        $data = $request->validate(['options' => ['required', 'array', 'max:20'], 'options.*' => ['uuid', 'distinct']], ['options.required' => 'Bitte eine Antwort wählen.']);
        PollResults::vote(Poll::query()->visibleTo($user)->findOrFail($poll), $user, array_values($data['options']));

        return back()->with('status', 'Danke, Ihre Stimme ist gezählt.');
    }

    public function close(string $poll): RedirectResponse
    {
        PollResults::close(Poll::query()->findOrFail($poll));

        return back()->with('status', 'Die Umfrage ist geschlossen.');
    }

    public function destroy(string $poll): RedirectResponse
    {
        Poll::query()->findOrFail($poll)->delete();

        return redirect('/umfragen')->with('status', 'Die Umfrage liegt im Papierkorb.');
    }
}
