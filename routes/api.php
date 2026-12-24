<?php

use App\Http\Controllers\Api\ContentApiController;
use App\Http\Controllers\Api\ModuleApiController;
use Illuminate\Support\Facades\Route;

/*
| API von EduKSX-Intranet: nur /api/v1 (API-Standard A1), beschrieben in openapi/intranet-v1.json. Personen nutzen sie mit
| ihrer Sitzung und sehen dasselbe wie in der Oberfläche; andere Module nutzen ein Servicekonto. Der Empfang signierter
| Ereignisse (/api/v1/platform-events) kommt aus eduksx/core.
*/
Route::prefix('v1')->group(function (): void {
    Route::middleware(['web', 'auth', 'two-factor', 'can:content.read', 'throttle:240,1'])->controller(ContentApiController::class)->group(function (): void {
        Route::get('/announcements', 'announcements');
        Route::get('/announcements/{announcement}', 'announcement')->whereUuid('announcement');
        Route::get('/events', 'events')->middleware('feature:events');
        Route::get('/documents', 'documents')->middleware('feature:documents');
        Route::get('/handbook-pages', 'handbook')->middleware('feature:handbook');
        Route::get('/handbook-pages/{page}', 'handbookPage')->whereUuid('page')->middleware('feature:handbook');
        Route::get('/contacts', 'contacts')->middleware('feature:contacts');
        Route::get('/reservations', 'reservations')->middleware('feature:reservations');
        Route::get('/search', 'search');
    });

    Route::get('/module/events', [ModuleApiController::class, 'events'])->middleware(['eduksx.service-token:intranet:events.read', 'feature:events']);
    Route::post('/module/announcements', [ModuleApiController::class, 'announce'])->middleware('eduksx.service-token:intranet:announcements.write');
});
