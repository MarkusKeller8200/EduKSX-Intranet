<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\CatalogController;
use App\Http\Controllers\PublicPageController;
use App\Models\Announcement;
use App\Models\App;
use App\Models\HandbookPage;
use App\Models\Poll;
use App\Models\User;
use App\Support\BaseData;
use App\Support\DemoData;
use App\Support\Organization;
use EduKSX\Core\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Seiten und Berechtigungen über HTTP. */
final class WebAccessTest extends TestCase
{
    use RefreshDatabase;

    private const INTERNAL = ['/', '/mitteilungen', '/termine', '/pinnwand', '/umfragen', '/dokumente', '/handbuch', '/verzeichnis', '/reservationen', '/reservationen/eigene', '/anwendungen', '/suche?q=schule', '/sitemap'];

    private const EDITORIAL = ['/reservationen/anfragen', '/reservationen/ressourcen'];

    private const ADMIN = ['/admin', '/admin/system', '/admin/sicherheitsprotokoll', '/admin/konten', '/admin/modulzugaenge', '/admin/einstellungen', '/admin/anwendungen', '/admin/module', '/admin/auskunft'];

    protected function setUp(): void
    {
        parent::setUp();
        app(BaseData::class)->install();
    }

    public function test_public_pages_need_no_account(): void
    {
        foreach ([...array_keys(PublicPageController::PAGES), 'versionen', 'api/docs', 'anmelden'] as $path) {
            $this->get("/{$path}")->assertOk();
        }
        $this->get('/openapi/intranet-v1.json')->assertOk()->assertJsonPath('info.x-eduksx-module', 'intranet');
    }

    public function test_internal_pages_need_an_account(): void
    {
        foreach ([...self::INTERNAL, ...self::EDITORIAL, ...self::ADMIN] as $path) {
            $this->get($path)->assertRedirect('/anmelden');
        }
        $this->getJson('/api/v1/announcements')->assertUnauthorized();
        $this->getJson('/api/v1/contacts')->assertUnauthorized();
    }

    public function test_every_page_opens_for_the_administration(): void
    {
        $this->signIn();
        app(DemoData::class)->install();
        $catalogs = array_map(fn (string $c): string => "/admin/grundlagen/{$c}", array_keys(CatalogController::CATALOGS));
        $details = [
            ...Announcement::query()->pluck('id')->map(fn (string $id): string => "/mitteilungen/{$id}"), ...Poll::query()->pluck('id')->map(fn (string $id): string => "/umfragen/{$id}"),
            ...HandbookPage::query()->pluck('id')->flatMap(fn (string $id): array => ["/handbuch/{$id}", "/handbuch/{$id}/fassungen/1"]), ...App::query()->where('open_mode', '!=', 'tab')->pluck('id')->map(fn (string $id): string => "/anwendungen/{$id}"),
        ];
        foreach ([...self::INTERNAL, ...self::EDITORIAL, ...self::ADMIN, ...$catalogs, ...$details] as $path) {
            $this->assertSame(200, $this->get($path)->getStatusCode(), $path);
        }
    }

    public function test_staff_reads_and_takes_part_but_does_not_edit(): void
    {
        $this->signIn('reader');
        foreach (self::INTERNAL as $path) {
            $this->get($path)->assertOk();
        }
        foreach ([...self::EDITORIAL, ...self::ADMIN, '/admin/grundlagen/gruppen'] as $path) {
            $this->get($path)->assertForbidden();
        }
        foreach (['/mitteilungen', '/termine', '/umfragen', '/dokumente', '/handbuch', '/verzeichnis', '/reservationen/ressourcen'] as $path) {
            $this->post($path, ['title' => 'x', 'name' => 'x', 'body' => 'x'])->assertRedirect()->assertSessionHasErrors('action');
        }
        $this->assertSame(0, Announcement::query()->count());
    }

    public function test_editorial_has_no_administration(): void
    {
        $this->signIn('editor');
        $this->get('/reservationen/ressourcen')->assertOk();
        foreach (self::ADMIN as $path) {
            $this->get($path)->assertForbidden();
        }
    }

    public function test_changes_to_accounts_need_a_fresh_second_factor(): void
    {
        $this->signIn();
        $this->withSession(['intranet.two_factor.step_up_at' => null])->travel(30)->minutes();
        $this->post('/admin/konten', ['name' => 'Neu', 'email' => 'neu@schule.example', 'role' => 'reader', 'groups' => []])->assertRedirect('/bestaetigen');
        $this->assertSame(0, User::query()->where('email', 'neu@schule.example')->count());
    }

    public function test_temporary_password_must_be_replaced(): void
    {
        $user = $this->signIn('reader');
        $user->forceFill(['password' => 'einmal-passwort-123', 'password_is_temporary' => true])->save();
        $this->get('/')->assertRedirect('/passwort');
        $this->getJson('/api/v1/events')->assertForbidden();
        $this->get('/passwort')->assertOk();
        $new = ['password' => 'mein eigener langer Satz', 'password_confirmation' => 'mein eigener langer Satz'];
        $this->post('/passwort', ['current_password' => 'falsch', ...$new])->assertSessionHasErrors('current_password');
        $this->post('/passwort', ['current_password' => 'einmal-passwort-123', 'password' => 'kurz', 'password_confirmation' => 'kurz'])->assertSessionHasErrors('password');
        $this->post('/passwort', ['current_password' => 'einmal-passwort-123', 'password' => 'einmal-passwort-123', 'password_confirmation' => 'einmal-passwort-123'])->assertSessionHasErrors('password');
        $this->post('/passwort', ['current_password' => 'einmal-passwort-123', ...$new])->assertRedirect('/');
        $this->get('/')->assertOk();
    }

    public function test_account_is_created_locked_and_deleted(): void
    {
        $this->signIn();
        $this->post('/admin/konten', ['name' => 'Neu', 'email' => 'neu@schule.example', 'role' => 'reader', 'groups' => ['lehrpersonen']])->assertSessionHasNoErrors();
        $account = User::query()->where('email', 'neu@schule.example')->firstOrFail();
        $this->assertSame(['lehrpersonen'], $account->groups);
        $this->post("/admin/konten/{$account->id}/delete")->assertSessionHasErrors('action');
        $this->post("/admin/konten/{$account->id}/lock")->assertSessionHasNoErrors();
        $this->post("/admin/konten/{$account->id}/delete")->assertSessionHasNoErrors();
        $this->assertNull(User::query()->find($account->id));
    }

    public function test_switched_off_areas_do_not_exist(): void
    {
        $this->signIn();
        foreach (['events' => '/termine', 'pins' => '/pinnwand', 'polls' => '/umfragen', 'documents' => '/dokumente', 'handbook' => '/handbuch', 'contacts' => '/verzeichnis', 'reservations' => '/reservationen', 'apps' => '/anwendungen'] as $feature => $path) {
            app(Settings::class)->set(["features.{$feature}" => false], null);
            $this->get($path)->assertNotFound();
        }
        $this->get('/')->assertOk()->assertInertia(fn ($page) => $page->where('events', null)->where('auth.features.events', false));
        $this->get('/suche?q=notruf')->assertInertia(fn ($page) => $page->where('results', []));
        $this->getJson('/api/v1/events')->assertNotFound();
    }

    public function test_other_organisation_stays_invisible(): void
    {
        $this->signIn();
        app(DemoData::class)->install();
        $count = Announcement::query()->count();
        $foreign = Organization::run('01937a00-0000-7000-8000-0000000000ff', function (): string {
            app(BaseData::class)->install();
            $this->assertSame(0, Announcement::query()->count());
            app(DemoData::class)->install();

            return Announcement::query()->firstOrFail()->id;
        });
        $this->get("/mitteilungen/{$foreign}")->assertNotFound();
        $this->getJson("/api/v1/announcements/{$foreign}")->assertNotFound();
        $this->assertSame($count, Announcement::query()->count());
    }
}
