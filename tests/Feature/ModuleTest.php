<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\App;
use App\Models\CalendarEvent;
use App\Models\Module;
use App\Modules\ModuleConnector;
use App\Support\BaseData;
use EduKSX\Core\Service\ServiceAccounts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** EduKSX-Module, Servicekonten und Fachanwendungen. */
final class ModuleTest extends TestCase
{
    use RefreshDatabase;

    /** @param  list<array<string, mixed>>  $menu */
    private function manifest(array $menu = [['title' => 'Aufgaben', 'url' => '/aufgaben']]): void
    {
        Http::fake(['*'.ModuleConnector::PATH => Http::response(['module' => 'flow', 'name' => 'EduKSX-Flow', 'version' => '0.1.0', 'ui' => ['menu' => $menu]])]);
    }

    public function test_addresses_are_checked(): void
    {
        config(['intranet.modules_private_network' => false]);
        foreach (['http://flow.example', 'https://user:pw@flow.example', 'ftp://flow.example', 'https://', 'flow', 'https://[::1]'] as $url) {
            $this->assertNull(ModuleConnector::normalize($url), $url);
        }
        $this->assertSame('https://flow.example', ModuleConnector::normalize('https://Flow.example/pfad?x=1'));
    }

    public function test_private_network_is_refused_in_production(): void
    {
        config(['intranet.modules_private_network' => false]);
        Http::fake();
        $this->signIn();
        foreach (['https://127.0.0.1', 'https://169.254.169.254', 'https://10.0.0.5', 'https://[::1]'] as $url) {
            $this->post('/admin/module', ['base_url' => $url])->assertSessionHasErrors('base_url');
        }
        // Metadatendienste bleiben auch im internen Netz gesperrt
        config(['intranet.modules_private_network' => true]);
        $this->post('/admin/module', ['base_url' => 'http://169.254.169.254'])->assertSessionHasErrors('base_url');
        Http::assertNothingSent();
    }

    public function test_module_is_connected_and_appears_in_the_menu(): void
    {
        config(['intranet.modules_private_network' => true]);
        $this->manifest();
        $this->signIn();
        $this->post('/admin/module', ['base_url' => 'https://127.0.0.1:8080'])->assertSessionHasNoErrors();
        $module = Module::query()->firstOrFail();
        $this->assertSame('flow', $module->module_key);
        $this->get('/')->assertInertia(fn ($page) => $page->where('auth.modules.0.menu.0.title', 'Aufgaben'));
        $this->post('/admin/module', ['base_url' => 'https://127.0.0.1:8080'])->assertSessionHasErrors('base_url');
        $this->post("/admin/module/{$module->id}/umschalten")->assertSessionHasNoErrors();
        $this->get('/')->assertInertia(fn ($page) => $page->has('auth.modules', 0));
        $this->delete("/admin/module/{$module->id}")->assertSessionHasNoErrors();
        $this->assertSame(0, Module::query()->count());
    }

    public function test_menu_of_a_module_cannot_smuggle_foreign_addresses(): void
    {
        config(['intranet.modules_private_network' => true]);
        $this->manifest([['title' => 'Böse', 'url' => 'javascript:alert(1)'], ['title' => 'Fremd', 'url' => '//fremd.example'], ['title' => 'Fremd', 'url' => 'https://fremd.example'], ['title' => 'Gut', 'url' => '/gut']]);
        $this->signIn();
        $this->post('/admin/module', ['base_url' => 'https://127.0.0.1:8080'])->assertSessionHasNoErrors();
        $menu = (string) json_encode(Module::query()->firstOrFail()->menu, JSON_UNESCAPED_SLASHES);
        $this->assertStringContainsString('/gut', $menu);
        $this->assertStringNotContainsString('javascript', $menu);
        $this->assertStringNotContainsString('fremd.example', $menu);
    }

    public function test_service_account_reads_events_and_publishes(): void
    {
        app(BaseData::class)->install();
        $day = now()->addDays(2)->toDateString();
        CalendarEvent::query()->create(['title' => 'Offen', 'description' => 'intern', 'audience' => [], 'starts_on' => $day, 'ends_on' => $day]);
        CalendarEvent::query()->create(['title' => 'Nur Schulleitung', 'audience' => ['schulleitung'], 'starts_on' => $day, 'ends_on' => $day]);
        $this->getJson('/api/v1/module/events')->assertUnauthorized();
        $token = $this->token(['intranet:events.read']);
        $this->getJson('/api/v1/module/events', $token)->assertOk()->assertJsonCount(1, 'data')->assertJsonMissingPath('data.0.description');
        $body = ['title' => 'Neue Kurse', 'body' => 'Text', 'module' => 'course', 'audience' => []];
        $this->postJson('/api/v1/module/announcements', $body, $token)->assertForbidden();
        $this->postJson('/api/v1/module/announcements', $body, $this->token(['intranet:announcements.write']))->assertCreated();
        $this->assertSame('course', Announcement::query()->firstOrFail()->source_module);
    }

    public function test_apps_only_with_https_and_frames_only_for_them(): void
    {
        $this->signIn();
        $input = ['name' => 'Karten', 'url' => 'https://karten.example/start', 'open_mode' => 'embed', 'audience' => [], 'is_active' => true, 'category_id' => null];
        foreach (['http://karten.example', 'https://ich:geheim@karten.example'] as $url) {
            $this->post('/admin/anwendungen', [...$input, 'url' => $url])->assertSessionHasErrors('url');
        }
        $this->post('/admin/anwendungen', $input)->assertSessionHasNoErrors();
        $app = App::query()->firstOrFail();
        $csp = (string) $this->get("/anwendungen/{$app->id}")->assertOk()->headers->get('Content-Security-Policy');
        $this->assertMatchesRegularExpression("/frame-src 'self' https:\/\/karten\.example(;|$)/", $csp);
    }

    /**
     * @param  list<string>  $scopes
     * @return array<string, string>
     */
    private function token(array $scopes): array
    {
        $admin = $this->signIn();
        $accounts = app(ServiceAccounts::class);
        $account = $accounts->create($admin, 'Testmodul', 'Test', $scopes, $admin->organization_id);
        $token = $accounts->createToken($admin, $account, 'Test', 30);
        auth()->guard('web')->logout();

        return ['Authorization' => 'Bearer '.$token['plain']];
    }

    private function runWithCall(string $operation): Run
    {
        $this->signIn('editor');
        $template = Template::query()->where('code', 'onboarding')->firstOrFail();
        $step = [...$template->content['steps'][0], 'code' => 'ruf', 'title' => 'Aufruf', 'type' => 'call', 'operation' => $operation, 'parameters' => ['person' => '{person}'], 'automatic' => true, 'offset_days' => -60, 'predecessors' => [], 'condition' => null];
        TemplateVersion::query()->where('template_id', $template->id)->orderByDesc('version_number')->firstOrFail()->update(['content' => [...$template->content, 'steps' => [$step]]]);
        $template->update(['content' => [...$template->content, 'steps' => [$step]]]);
        $id = $this->postJson('/api/v1/runs', ['template' => 'onboarding', 'context' => ['person' => 'Lea Muster', 'stichtag' => now()->addDays(60)->toDateString(), 'funktion' => 'Klassenlehrperson', 'pensum' => 80]])->assertCreated()->json('data.id');
        auth()->guard('web')->logout();

        return Run::query()->findOrFail($id);
    }
}
