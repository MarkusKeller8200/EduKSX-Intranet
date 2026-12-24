<?php

use App\Content\Trash;
use App\Http\Controllers\Admin\AppController as AdminAppController;
use App\Http\Controllers\Admin\ArchiveController;
use App\Http\Controllers\Admin\CatalogController;
use App\Http\Controllers\Admin\DisclosureController;
use App\Http\Controllers\Admin\ModuleController;
use App\Http\Controllers\Admin\OverviewController;
use App\Http\Controllers\Admin\ServiceAccountController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AppController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\CalendarFeedController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\HandbookController;
use App\Http\Controllers\OwnDataController;
use App\Http\Controllers\PinController;
use App\Http\Controllers\PollController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\StartController;
use App\Http\Controllers\TrashController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// ---- Öffentlich: ohne Anmeldung, ohne Personendaten ----------------------------------------------------------------------
foreach (PublicPageController::PAGES as $path => $page) {
    Route::get("/{$path}", [PublicPageController::class, 'show'])->defaults('page', $page)->name("public.{$page}");
}
Route::get('/versionen', [PublicPageController::class, 'versions'])->name('public.versions');
Route::get('/api/docs', [PublicPageController::class, 'api'])->middleware('web')->name('public.api');
Route::get('/openapi/intranet-v1.json', [PublicPageController::class, 'openapi'])->name('public.openapi');

// Kalender-Abo: Die geheime Adresse ersetzt die Anmeldung, ohne Sitzung und Cookies; das Zugriffsprotokoll lässt sie aus
Route::get('/kalender-abo/{token}.ics', [CalendarFeedController::class, 'show'])->where('token', '[A-Za-z0-9]{40}')->withoutMiddleware('web')->middleware(['throttle:300,1', 'feature:events'])->name('calendar.feed');

// ---- Anmeldung -----------------------------------------------------------------------------------------------------------
Route::middleware('guest')->group(function (): void {
    Route::get('/anmelden', [LoginController::class, 'create'])->name('login');
    Route::post('/anmelden', [LoginController::class, 'store'])->middleware('throttle:20,1');
    Route::get('/anmelden/code', [TwoFactorController::class, 'challenge'])->name('login.code');
    Route::post('/anmelden/code', [TwoFactorController::class, 'verify'])->middleware('throttle:20,1');
    Route::post('/anmelden/abbrechen', [TwoFactorController::class, 'cancel'])->name('login.cancel');
    Route::get('/anmelden/zwei-faktor', [TwoFactorController::class, 'setup'])->name('two-factor.setup');
    Route::post('/anmelden/zwei-faktor', [TwoFactorController::class, 'confirm'])->middleware('throttle:20,1');
});

Route::middleware(['auth', 'two-factor', 'can:content.read'])->group(function (): void {
    Route::post('/abmelden', [LoginController::class, 'destroy'])->name('logout')->withoutMiddleware('can:content.read');
    Route::get('/anmelden/wiederherstellungscodes', [TwoFactorController::class, 'codes'])->name('two-factor.codes');
    Route::get('/passwort', [PasswordController::class, 'edit'])->name('password');
    Route::post('/passwort', [PasswordController::class, 'update'])->middleware('throttle:10,1')->name('password.update');
    Route::get('/bestaetigen', [TwoFactorController::class, 'stepUp'])->name('step-up');
    Route::post('/bestaetigen', [TwoFactorController::class, 'confirmStepUp'])->middleware('throttle:10,1');
    Route::get('/meine-daten', OwnDataController::class)->middleware(['two-factor.fresh', 'throttle:20,1'])->name('own-data');
    Route::get('/sitemap', fn () => Inertia::render('sitemap'))->name('sitemap');

    Route::get('/', StartController::class)->name('start');
    Route::get('/suche', [SearchController::class, 'index'])->middleware('throttle:120,1')->name('search');
    Route::post('/benachrichtigungen/gesehen', [SearchController::class, 'seen'])->name('notifications.seen');

    // ---- Kommunikation ---------------------------------------------------------------------------------------------------
    Route::prefix('mitteilungen')->group(function (): void {
        Route::get('/', [AnnouncementController::class, 'index'])->name('announcements.index');
        Route::get('/{announcement}', [AnnouncementController::class, 'show'])->whereUuid('announcement')->name('announcements.show');
        Route::post('/{announcement}/gelesen', [AnnouncementController::class, 'confirm'])->whereUuid('announcement')->middleware('can:participation.write');
        Route::middleware('can:content.create')->group(function (): void {
            Route::post('/', [AnnouncementController::class, 'store']);
            Route::put('/{announcement}', [AnnouncementController::class, 'update'])->whereUuid('announcement');
            Route::delete('/{announcement}', [AnnouncementController::class, 'destroy'])->whereUuid('announcement');
        });
    });
    Route::prefix('termine')->middleware('feature:events')->group(function (): void {
        Route::get('/', [EventController::class, 'index'])->name('events');
        Route::post('/abo', [CalendarFeedController::class, 'store'])->middleware('throttle:10,1');
        Route::delete('/abo', [CalendarFeedController::class, 'destroy']);
        Route::middleware('can:content.create')->group(function (): void {
            Route::post('/', [EventController::class, 'store']);
            Route::put('/{event}', [EventController::class, 'update'])->whereUuid('event');
            Route::delete('/{event}', [EventController::class, 'destroy'])->whereUuid('event');
        });
    });
    Route::prefix('pinnwand')->middleware('feature:pins')->group(function (): void {
        Route::get('/', [PinController::class, 'index'])->name('pins');
        Route::middleware('can:participation.write')->group(function (): void {
            Route::post('/', [PinController::class, 'store']);
            Route::put('/{pin}', [PinController::class, 'update'])->whereUuid('pin');
            Route::delete('/{pin}', [PinController::class, 'destroy'])->whereUuid('pin');
            Route::post('/{pin}/kommentare', [PinController::class, 'comment'])->whereUuid('pin')->middleware('throttle:30,1');
            Route::delete('/kommentare/{comment}', [PinController::class, 'removeComment'])->whereUuid('comment');
        });
    });
    Route::prefix('umfragen')->middleware('feature:polls')->group(function (): void {
        Route::get('/', [PollController::class, 'index'])->name('polls.index');
        Route::get('/{poll}', [PollController::class, 'show'])->whereUuid('poll')->name('polls.show');
        Route::post('/{poll}/stimme', [PollController::class, 'vote'])->whereUuid('poll')->middleware('can:participation.write');
        Route::middleware('can:content.write')->group(function (): void {
            Route::post('/', [PollController::class, 'store']);
            Route::post('/{poll}/schliessen', [PollController::class, 'close'])->whereUuid('poll');
            Route::delete('/{poll}', [PollController::class, 'destroy'])->whereUuid('poll');
        });
    });

    // ---- Wissen ----------------------------------------------------------------------------------------------------------
    Route::prefix('dokumente')->middleware('feature:documents')->group(function (): void {
        Route::get('/', [DocumentController::class, 'index'])->name('documents');
        Route::get('/{document}/datei', [DocumentController::class, 'file'])->whereUuid('document')->name('documents.file');
        Route::middleware('can:content.write')->group(function (): void {
            Route::post('/', [DocumentController::class, 'store']);
            // POST statt PUT: PHP liest hochgeladene Dateien nur bei POST
            Route::post('/{document}', [DocumentController::class, 'update'])->whereUuid('document');
            Route::delete('/{document}', [DocumentController::class, 'destroy'])->whereUuid('document');
        });
    });
    Route::prefix('handbuch')->middleware('feature:handbook')->group(function (): void {
        Route::get('/', [HandbookController::class, 'index'])->name('handbook');
        Route::get('/{page}', [HandbookController::class, 'show'])->whereUuid('page')->name('handbook.show');
        Route::get('/{page}/fassungen/{number}', [HandbookController::class, 'version'])->whereUuid('page')->whereNumber('number')->name('handbook.version');
        Route::middleware('can:content.create')->group(function (): void {
            Route::post('/', [HandbookController::class, 'store']);
            Route::put('/{page}', [HandbookController::class, 'update'])->whereUuid('page');
            Route::delete('/{page}', [HandbookController::class, 'destroy'])->whereUuid('page');
        });
    });
    Route::prefix('verzeichnis')->middleware('feature:contacts')->group(function (): void {
        Route::get('/', [ContactController::class, 'index'])->name('contacts');
        Route::get('/datei', [ContactController::class, 'export'])->middleware('throttle:10,1')->name('contacts.export');
        Route::middleware('can:content.write')->group(function (): void {
            Route::post('/', [ContactController::class, 'store']);
            Route::put('/{contact}', [ContactController::class, 'update'])->whereUuid('contact');
            Route::delete('/{contact}', [ContactController::class, 'destroy'])->whereUuid('contact');
        });
    });

    // ---- Ressourcen und Anwendungen --------------------------------------------------------------------------------------
    Route::prefix('reservationen')->middleware('feature:reservations')->group(function (): void {
        Route::get('/', [ReservationController::class, 'index'])->name('reservations');
        Route::get('/eigene', [ReservationController::class, 'own'])->name('reservations.own');
        Route::middleware('can:participation.write')->group(function (): void {
            Route::post('/', [ReservationController::class, 'store'])->middleware('throttle:60,1');
            Route::post('/{reservation}/absagen', [ReservationController::class, 'cancel'])->whereUuid('reservation');
        });
        Route::middleware('can:resources.write')->group(function (): void {
            Route::get('/anfragen', [ReservationController::class, 'requests'])->name('reservations.requests');
            Route::post('/{reservation}/entscheid', [ReservationController::class, 'decide'])->whereUuid('reservation');
            Route::get('/ressourcen', [ReservationController::class, 'resources'])->name('reservations.resources');
            Route::post('/ressourcen', [ReservationController::class, 'storeResource']);
            Route::put('/ressourcen/{resource}', [ReservationController::class, 'updateResource'])->whereUuid('resource');
            Route::delete('/ressourcen/{resource}', [ReservationController::class, 'destroyResource'])->whereUuid('resource');
        });
    });
    Route::prefix('anwendungen')->middleware('feature:apps')->group(function (): void {
        Route::get('/', [AppController::class, 'index'])->name('apps');
        Route::get('/{app}', [AppController::class, 'show'])->whereUuid('app')->name('apps.show');
    });

    // ---- Papierkorb ------------------------------------------------------------------------------------------------------
    Route::prefix('papierkorb')->middleware('can:trash.restore')->group(function (): void {
        Route::get('/', [TrashController::class, 'index'])->name('trash');
        Route::post('/{kind}/{id}', [TrashController::class, 'restore'])->whereIn('kind', array_keys(Trash::KINDS))->whereUuid('id');
        Route::delete('/{kind}/{id}', [TrashController::class, 'purge'])->whereIn('kind', array_keys(Trash::KINDS))->whereUuid('id')->middleware(['can:trash.purge', 'two-factor.fresh']);
    });

    // ---- Administration --------------------------------------------------------------------------------------------------
    Route::prefix('admin')->name('admin.')->middleware('can:administration.access')->group(function (): void {
        Route::get('/', [OverviewController::class, 'index'])->name('overview');
        Route::get('/system', [OverviewController::class, 'system'])->name('system');
        Route::get('/sicherheitsprotokoll', [OverviewController::class, 'securityLog'])->name('security-log');
        Route::middleware('can:users.manage')->group(function (): void {
            Route::get('/konten', [UserController::class, 'index'])->name('users');
            Route::get('/modulzugaenge', [ServiceAccountController::class, 'index'])->name('service-accounts');
            Route::middleware('two-factor.fresh')->group(function (): void {
                Route::post('/konten', [UserController::class, 'store'])->name('users.store');
                Route::put('/konten/{user}', [UserController::class, 'update'])->whereUuid('user')->name('users.update');
                Route::post('/konten/{user}/{action}', [UserController::class, 'act'])->whereUuid('user')->whereIn('action', ['reset', 'lock', 'unlock', 'delete'])->name('users.act');
                Route::post('/modulzugaenge', [ServiceAccountController::class, 'store'])->name('service-accounts.store');
                Route::post('/modulzugaenge/{account}/token', [ServiceAccountController::class, 'token'])->whereUuid('account')->name('service-accounts.token');
                Route::post('/modulzugaenge/{account}/status', [ServiceAccountController::class, 'toggle'])->whereUuid('account')->name('service-accounts.toggle');
                Route::delete('/modulzugaenge/{account}/token/{token}', [ServiceAccountController::class, 'revoke'])->whereUuid(['account', 'token'])->name('service-accounts.revoke');
            });
        });
        Route::middleware('can:apps.write')->group(function (): void {
            Route::get('/anwendungen', [AdminAppController::class, 'index'])->name('apps');
            Route::post('/anwendungen', [AdminAppController::class, 'store']);
            Route::put('/anwendungen/{app}', [AdminAppController::class, 'update'])->whereUuid('app');
            Route::delete('/anwendungen/{app}', [AdminAppController::class, 'destroy'])->whereUuid('app');
            Route::get('/module', [ModuleController::class, 'index'])->name('modules');
            Route::middleware('two-factor.fresh')->group(function (): void {
                Route::post('/module', [ModuleController::class, 'store'])->middleware('throttle:20,1');
                Route::post('/module/{module}/{action}', [ModuleController::class, 'act'])->whereUuid('module')->whereIn('action', ['pruefen', 'umschalten'])->middleware('throttle:20,1');
                Route::delete('/module/{module}', [ModuleController::class, 'destroy'])->whereUuid('module');
            });
        });
        Route::middleware('can:catalogs.write')->prefix('grundlagen/{catalog}')->whereIn('catalog', array_keys(CatalogController::CATALOGS))->group(function (): void {
            Route::get('/', [CatalogController::class, 'index'])->name('catalogs');
            Route::post('/', [CatalogController::class, 'store']);
            Route::put('/{id}', [CatalogController::class, 'update'])->whereUuid('id');
            Route::delete('/{id}', [CatalogController::class, 'destroy'])->whereUuid('id');
        });
        Route::middleware('can:settings.write')->group(function (): void {
            Route::get('/einstellungen', [SettingsController::class, 'index'])->name('settings');
            Route::put('/einstellungen', [SettingsController::class, 'update'])->middleware('two-factor.fresh')->name('settings.update');
        });
        Route::middleware(['can:archive.decide', 'two-factor.fresh'])->group(function (): void {
            Route::get('/archiv', [ArchiveController::class, 'index'])->name('archive');
            Route::get('/archiv/{offer}/datei', [ArchiveController::class, 'download'])->whereUuid('offer')->middleware('throttle:20,1')->name('archive.download');
            Route::post('/archiv/{offer}/entscheid', [ArchiveController::class, 'decide'])->whereUuid('offer');
        });
        Route::middleware(['can:persons.read_sensitive', 'two-factor.fresh'])->group(function (): void {
            Route::get('/auskunft', [DisclosureController::class, 'index'])->name('disclosure');
            Route::post('/auskunft', [DisclosureController::class, 'search'])->name('disclosure.search');
        });
    });
});

Route::fallback(fn () => abort(404));
