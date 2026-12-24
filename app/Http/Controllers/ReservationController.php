<?php

namespace App\Http\Controllers;

use App\Content\Booking;
use App\Content\ContentView;
use App\Content\Lists;
use App\Models\Bookable;
use App\Models\Reservation;
use App\Models\User;
use App\Support\Dates;
use App\Support\Organization;
use App\Support\Today;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Räume und Geräte: Belegung ansehen, reservieren, freigeben, pflegen. */
class ReservationController extends Controller
{
    /** Belegung einer Woche. */
    public function index(#[CurrentUser] User $user, Request $request): Response
    {
        $day = $request->string('tag')->toString();
        $week = Carbon::parse(Dates::isValid($day) ? $day : Today::date())->startOfWeek();
        $resources = Bookable::query()->with('location')->where('is_active', true)->orderBy('kind')->orderBy('name')->get();

        return Inertia::render('reservations/index', [
            'week' => $week->toDateString(), 'today' => Today::date(),
            'resources' => $resources->map(fn (Bookable $r): array => $this->resource($r)),
            'reservations' => Reservation::query()->with(['resource', 'user'])->whereIn('resource_id', $resources->pluck('id'))->whereIn('status', Reservation::BLOCKING)
                ->where('starts_at', '<', $week->copy()->addWeek())->where('ends_at', '>', $week)->orderBy('starts_at')->get()->map(fn (Reservation $r): array => ContentView::reservation($r, $user)),
            'locations' => Lists::locations(),
        ]);
    }

    public function own(#[CurrentUser] User $user): Response
    {
        return Inertia::render('reservations/own', ['reservations' => Reservation::query()->with(['resource', 'user'])->where('user_id', $user->id)->where('ends_at', '>=', now()->subDays(30))->orderBy('starts_at')->limit(300)->get()->map(fn (Reservation $r): array => ContentView::reservation($r, $user))]);
    }

    public function requests(#[CurrentUser] User $user): Response
    {
        return Inertia::render('reservations/requests', ['reservations' => Reservation::query()->with(['resource', 'user'])->where('status', 'requested')->where('ends_at', '>=', now())->orderBy('starts_at')->limit(500)->get()->unique(fn (Reservation $r): string => $r->series_id ?? $r->id)->values()->map(fn (Reservation $r): array => ContentView::reservation($r, $user))]);
    }

    public function store(#[CurrentUser] User $user, Request $request): RedirectResponse
    {
        $data = $request->validate([
            'resource_id' => ['required', 'uuid'], 'date' => ['required', 'date_format:Y-m-d'], 'from' => ['required', 'date_format:H:i'], 'until' => ['required', 'date_format:H:i'], 'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date'],
            'purpose' => ['required', 'string', 'max:160'], 'repeat_until' => ['nullable', 'date_format:Y-m-d', 'after:date'],
        ]);
        $from = Carbon::parse("{$data['date']} {$data['from']}");
        $until = Carbon::parse(($data['end_date'] ?? $data['date'])." {$data['until']}");
        if ($until->lte($from)) {
            throw ValidationException::withMessages(['until' => 'Das Ende muss nach dem Beginn liegen.']);
        }
        if ($until->isPast()) {
            throw ValidationException::withMessages(['date' => 'Dieser Zeitraum ist schon vorbei.']);
        }
        if ($from->diffInDays($until) > 60) {
            throw ValidationException::withMessages(['end_date' => 'Eine Reservation dauert höchstens 60 Tage.']);
        }
        $resource = Bookable::query()->where('is_active', true)->findOrFail((string) $data['resource_id']);
        $count = Booking::reserve($resource, $user, $from, $until, $data['purpose'], $data['repeat_until'] ?? null);

        return back()->with('status', ($resource->needs_approval ? 'Die Anfrage ist gestellt' : 'Reserviert').($count > 1 ? ", {$count} Termine." : '.'));
    }

    public function cancel(#[CurrentUser] User $user, Request $request, string $reservation): RedirectResponse
    {
        $model = Reservation::query()->findOrFail($reservation);
        if ($model->user_id !== $user->id && ! $user->can('resources.write')) {
            throw new AuthorizationException('Absagen können nur Sie selbst oder die Redaktion.');
        }
        $count = Booking::cancel($model, $request->boolean('series'));

        return back()->with('status', $count > 1 ? "{$count} Reservationen sind abgesagt." : 'Die Reservation ist abgesagt.');
    }

    public function decide(Request $request, string $reservation): RedirectResponse
    {
        $data = $request->validate(['approve' => ['required', 'boolean'], 'note' => ['nullable', 'required_if:approve,false', 'string', 'max:300']], ['note.required_if' => 'Bitte die Ablehnung begründen.']);
        Booking::decide(Reservation::query()->findOrFail($reservation), $request->boolean('approve'), $data['note'] ?? null);

        return back()->with('status', $request->boolean('approve') ? 'Freigegeben.' : 'Abgelehnt.');
    }

    // ---- Räume und Geräte pflegen ----------------------------------------------------------------------------------------

    public function resources(): Response
    {
        return Inertia::render('reservations/resources', ['resources' => Bookable::query()->with('location')->orderBy('kind')->orderBy('name')->get()->map(fn (Bookable $r): array => $this->resource($r)), 'locations' => Lists::locations()]);
    }

    public function storeResource(Request $request): RedirectResponse
    {
        Bookable::query()->create($this->validatedResource($request, null));

        return back()->with('status', 'Gespeichert.');
    }

    public function updateResource(Request $request, string $resource): RedirectResponse
    {
        $model = Bookable::query()->findOrFail($resource);
        $data = $this->validatedResource($request, $model);
        $model->assertLockVersion($request->input('lock_version'));
        $model->update($data);

        return back()->with('status', 'Gespeichert.');
    }

    public function destroyResource(string $resource): RedirectResponse
    {
        $model = Bookable::query()->findOrFail($resource);
        if (Reservation::query()->where('resource_id', $model->id)->whereIn('status', Reservation::BLOCKING)->where('ends_at', '>=', now())->exists()) {
            throw ValidationException::withMessages(['action' => 'Es gibt noch künftige Reservationen. Bitte zuerst absagen oder den Eintrag auf inaktiv setzen.']);
        }
        $model->delete();

        return back()->with('status', 'Der Eintrag liegt im Papierkorb.');
    }

    /** @return array<string, mixed> */
    private function resource(Bookable $r): array
    {
        return [...$r->only(['id', 'kind', 'name', 'description', 'capacity', 'needs_approval', 'is_active', 'lock_version']), 'location_id' => $r->location?->id, 'location' => $r->location?->name];
    }

    /** @return array<string, mixed> */
    private function validatedResource(Request $request, ?Bookable $current): array
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(array_keys(Bookable::KINDS))], 'name' => ['required', 'string', 'max:120', Rule::unique('resources')->where('organization_id', Organization::id())->withoutTrashed()->ignore($current?->id)], 'description' => ['nullable', 'string', 'max:1000'], 'capacity' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'location_id' => Lists::locationRule(), 'needs_approval' => ['boolean'], 'is_active' => ['boolean'],
        ]);

        return [...$data, 'needs_approval' => $request->boolean('needs_approval'), 'is_active' => $request->boolean('is_active')];
    }
}
