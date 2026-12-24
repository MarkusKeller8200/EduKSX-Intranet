<?php

namespace App\Http\Controllers;

use App\Content\ContentView;
use App\Content\Lists;
use App\Models\CalendarEvent;
use App\Models\User;
use App\Support\Today;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Termine der Schule. */
class EventController extends Controller
{
    public function index(Request $request, #[CurrentUser] User $user): Response
    {
        $from = Carbon::parse(Today::date())->subYear()->toDateString();

        return Inertia::render('events', [
            'today' => Today::date(), 'subscribed' => $user->calendar_token_hash !== null, 'subscription_url' => $request->session()->get('calendar_url'),
            'events' => CalendarEvent::query()->with('category')->visibleTo($user)->where('ends_on', '>=', $from)->orderBy('starts_on')->orderBy('start_time')->limit(2000)->get()->map(fn (CalendarEvent $e): array => [...ContentView::event($e), 'editable' => $e->external_id === null && $e->isEditableBy($user)]),
            'categories' => Lists::categories('event'), 'groups' => $user->can('content.create') ? Lists::groups() : [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        CalendarEvent::query()->create($this->validated($request));

        return back()->with('status', 'Der Termin ist erfasst.');
    }

    public function update(Request $request, #[CurrentUser] User $user, string $event): RedirectResponse
    {
        $model = $this->editable($event, $user);
        $data = $this->validated($request);
        $model->assertLockVersion($request->input('lock_version'));
        $model->update($data);

        return back()->with('status', 'Der Termin ist gespeichert.');
    }

    public function destroy(#[CurrentUser] User $user, string $event): RedirectResponse
    {
        $this->editable($event, $user)->delete();

        return back()->with('status', 'Der Termin liegt im Papierkorb.');
    }

    private function editable(string $id, User $user): CalendarEvent
    {
        $event = CalendarEvent::query()->findOrFail($id);
        if ($event->external_id !== null) {
            throw new AuthorizationException('Dieser Termin kommt aus EduKSX-Planner und lässt sich nur dort ändern.');
        }
        $event->assertEditableBy($user);

        return $event;
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'], 'description' => ['nullable', 'string', 'max:5000'], 'place' => ['nullable', 'string', 'max:160'], 'category_id' => Lists::categoryRule('event'), ...Lists::audienceRules(),
            'starts_on' => ['required', 'date_format:Y-m-d'], 'ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:starts_on'], 'start_time' => ['nullable', 'date_format:H:i', 'required_with:end_time'], 'end_time' => ['nullable', 'date_format:H:i'],
        ]);
        $data['ends_on'] ??= $data['starts_on'];
        if (isset($data['end_time']) && $data['ends_on'] === $data['starts_on'] && $data['end_time'] <= $data['start_time']) {
            throw ValidationException::withMessages(['end_time' => 'Das Ende muss nach dem Beginn liegen.']);
        }

        return $data;
    }
}
