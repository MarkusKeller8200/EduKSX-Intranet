<?php

namespace App\Http\Controllers;

use App\Content\ContentView;
use App\Models\App;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Inertia\Inertia;
use Inertia\Response;

/** Fachanwendungen öffnen; gepflegt werden sie in der Administration. */
class AppController extends Controller
{
    public function index(#[CurrentUser] User $user): Response
    {
        return Inertia::render('apps/index', ['apps' => App::query()->with('category')->visibleTo($user)->where('is_active', true)->orderBy('position')->orderBy('name')->get()->map(ContentView::app(...))]);
    }

    public function show(#[CurrentUser] User $user, string $app): Response
    {
        return Inertia::render('apps/show', ['app' => ContentView::app(App::query()->visibleTo($user)->where('is_active', true)->whereIn('open_mode', ['embed', 'both'])->findOrFail($app))]);
    }
}
