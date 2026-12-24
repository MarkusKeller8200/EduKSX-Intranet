<?php

namespace App\Http\Middleware;

use App\Access\Permissions;
use App\Content\Notifications;
use App\Models\App;
use App\Models\Module;
use App\Models\User;
use App\Support\Appearance;
use App\Support\AppVersion;
use Closure;
use EduKSX\Core\Settings\Settings;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Symfony\Component\HttpFoundation\Response;

class HandleInertiaRequests extends Middleware
{
    /** @var string */
    protected $rootView = 'app';

    /** Seiten mit Anmeldung nie zwischenspeichern: «Zurück» nach dem Abmelden zeigte sonst die alte Seite. */
    public function handle(Request $request, Closure $next): Response
    {
        $signedIn = $request->user() !== null;
        if ($signedIn) {
            $this->allowFrames();
        }
        $response = parent::handle($request, $next);
        if ($signedIn && ($response->headers->has('X-Inertia') || str_starts_with((string) $response->headers->get('Content-Type'), 'text/html'))) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    /** Eingebettete Fachanwendungen: genau ihre Adressen in frame-src (Content-Security-Policy), sonst nichts Fremdes. */
    private function allowFrames(): void
    {
        $origins = App::query()->where('is_active', true)->whereIn('open_mode', ['embed', 'both'])->pluck('url')->map(function (string $url): ?string {
            $host = (string) parse_url($url, PHP_URL_HOST);
            $port = parse_url($url, PHP_URL_PORT);

            return preg_match('/^[A-Za-z0-9.-]+$/', $host) === 1 ? "https://{$host}".($port ? ":{$port}" : '') : null;
        })->filter()->unique()->values()->all();
        config(['eduksx.security_headers.frame_src' => ["'self'", ...$origins]]);
    }

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => $user instanceof User ? fn (): array => $this->auth($user) : null,
            'flash' => ['status' => $request->hasSession() ? $request->session()->get('status') : null],
            'footer' => fn (): array => self::footer(),
            'appearance' => fn (): array => Appearance::current(),
            'organization' => fn (): string => $user instanceof User ? app(Settings::class)->string('operator.name') : '',
        ];
    }

    /** @return array<string, mixed> */
    private function auth(User $user): array
    {
        return [
            'user' => ['name' => $user->name, 'role' => User::ROLES[$user->role] ?? $user->role],
            'can' => Permissions::map($user),
            'features' => Permissions::features(),
            'notifications' => Notifications::for($user),
            'modules' => Module::query()->where('is_active', true)->orderBy('name')->get()->map(fn (Module $m): array => ['key' => $m->module_key, 'name' => $m->name, 'menu' => $m->menu]),
        ];
    }

    /** @return array<string, mixed> Angaben für AppFooter aus @eduksx/ui */
    public static function footer(): array
    {
        $settings = app(Settings::class);
        $version = AppVersion::current();
        $repository = rtrim((string) config('intranet.footer.repository'), '/');
        $links = [
            ['label' => 'Impressum', 'href' => '/impressum'],
            ['label' => 'KI-Hinweise', 'href' => '/ki-hinweise'],
            ['label' => 'Entwickler', 'href' => '/entwickler'],
            ['label' => 'API', 'href' => '/api/docs'],
            ['label' => 'Sitemap', 'href' => '/sitemap'],
        ];
        foreach (['links.pages' => 'GitHub Pages', 'links.donate' => 'Spenden'] as $key => $label) {
            $href = $settings->string($key);
            if ($href !== '') {
                $links[] = ['label' => $label, 'href' => $href, 'external' => true];
            }
        }
        $issues = $settings->string('links.issues');

        return [
            'version' => $version['version'],
            'stage' => $version['stage'],
            'build' => $version['stage'] === 'stabil' || $version['build'] === null ? null : substr($version['build'], 0, 7),
            'versionHref' => '/versionen',
            'helpHref' => '/hilfe',
            'privacyHref' => '/datenschutz',
            'legalHref' => '/rechtliches',
            'sourceUrl' => $repository.'/tree/'.AppVersion::ref(),
            'issuesUrl' => $issues !== '' ? $issues : null,
            'links' => $links,
        ];
    }
}
