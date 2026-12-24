<?php

namespace App\Http\Controllers\Api;

use App\Content\ContentView;
use App\Content\Lists;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\CalendarEvent;
use App\Support\Today;
use EduKSX\Core\Http\ETag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Für andere Module mit Servicekonto: Termine ohne Zielgruppe lesen, Mitteilungen veröffentlichen. */
class ModuleApiController extends Controller
{
    public function events(): JsonResponse
    {
        $events = CalendarEvent::query()->with('category')->whereJsonLength('audience', 0)->where('ends_on', '>=', Today::date())->orderBy('starts_on')->limit(1000)->get();

        return new JsonResponse(['data' => $events->map(fn (CalendarEvent $e): array => array_diff_key(ContentView::event($e), array_flip(['description', 'category_id', 'audience', 'read_only', 'lock_version'])))], 200, ETag::privateHeaders());
    }

    public function announce(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'], 'body' => ['required', 'string', 'max:20000'], 'module' => ['required', 'string', 'regex:/^[a-z][a-z0-9]{1,15}$/'], 'expires_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'], ...Lists::audienceRules(),
        ]);
        $announcement = Announcement::query()->create(['title' => $data['title'], 'body' => $data['body'], 'audience' => $data['audience'], 'is_pinned' => false, 'published_at' => now(), 'expires_on' => $data['expires_on'] ?? null, 'source_module' => $data['module']]);

        return new JsonResponse(['data' => ['id' => $announcement->id]], 201, ETag::privateHeaders());
    }
}
