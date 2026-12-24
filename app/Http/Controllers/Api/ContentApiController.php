<?php

namespace App\Http\Controllers\Api;

use App\Content\ContentView;
use App\Content\Handbook;
use App\Content\Search;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\CalendarEvent;
use App\Models\Contact;
use App\Models\Document;
use App\Models\HandbookPage;
use App\Models\Reservation;
use App\Models\User;
use App\Support\Today;
use EduKSX\Core\Http\ETag;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Inhalte lesen (openapi/intranet-v1.json); dieselben Zielgruppen wie die Oberfläche. */
class ContentApiController extends Controller
{
    public function announcements(#[CurrentUser] User $user): JsonResponse
    {
        return $this->respond(Announcement::query()->with('category')->visibleTo($user)->published()->orderByDesc('published_at')->limit(200)->get()->map(fn (Announcement $a): array => ContentView::announcement($a)));
    }

    public function announcement(#[CurrentUser] User $user, string $announcement): JsonResponse
    {
        $model = Announcement::query()->with(['category', 'author'])->visibleTo($user)->published()->findOrFail($announcement);

        return ETag::withModel($this->respond(ContentView::announcement($model, true)), $model);
    }

    public function events(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        [$from, $until] = $this->range($request);

        return $this->respond(CalendarEvent::query()->with('category')->visibleTo($user)->where('ends_on', '>=', $from)->where('starts_on', '<=', $until)->orderBy('starts_on')->orderBy('start_time')->limit(1000)->get()->map(ContentView::event(...)));
    }

    public function documents(#[CurrentUser] User $user): JsonResponse
    {
        return $this->respond(Document::query()->with('category')->visibleTo($user)->orderBy('title')->limit(2000)->get()->map(ContentView::document(...)));
    }

    public function handbook(): JsonResponse
    {
        return $this->respond(Handbook::tree());
    }

    public function handbookPage(string $page): JsonResponse
    {
        $model = HandbookPage::query()->findOrFail($page);

        return ETag::withModel($this->respond($model->only(['id', 'parent_id', 'title', 'body', 'responsible', 'review_on', 'version_number'])), $model);
    }

    public function contacts(): JsonResponse
    {
        return $this->respond(Contact::query()->with('location')->orderBy('position')->orderBy('name')->limit(2000)->get()->map(ContentView::contact(...)));
    }

    public function reservations(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        [$from, $until] = $this->range($request);
        $resource = $request->validate(['resource_id' => ['nullable', 'uuid']])['resource_id'] ?? null;

        return $this->respond(Reservation::query()->with(['resource', 'user'])->whereIn('status', Reservation::BLOCKING)->when($resource, fn ($q) => $q->where('resource_id', $resource))
            ->where('ends_at', '>=', $from)->where('starts_at', '<', Carbon::parse($until)->addDay())->orderBy('starts_at')->limit(1000)->get()->map(fn (Reservation $r): array => ContentView::reservation($r, $user)));
    }

    public function search(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        return $this->respond(Search::run($request->validate(['q' => ['required', 'string', 'max:100']])['q'], $user));
    }

    /** @return array{0: string, 1: string} Zeitraum, Vorgabe 90 Tage ab heute, höchstens ein Jahr */
    private function range(Request $request): array
    {
        $data = $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'until' => ['nullable', 'date_format:Y-m-d']]);
        $from = Carbon::parse($data['from'] ?? Today::date());
        $until = isset($data['until']) ? Carbon::parse($data['until']) : $from->copy()->addDays(90);

        return [$from->toDateString(), min($until->toDateString(), $from->copy()->addYear()->toDateString())];
    }

    private function respond(mixed $data): JsonResponse
    {
        return new JsonResponse(['data' => $data], 200, ETag::privateHeaders());
    }
}
