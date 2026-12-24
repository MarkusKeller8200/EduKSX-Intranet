<?php

namespace Tests\Feature;

use App\Access\Permissions;
use App\Auth\TwoFactor;
use App\Content\Trash;
use App\Models\Announcement;
use App\Models\Bookable;
use App\Models\Category;
use App\Models\Document;
use App\Models\HandbookPage;
use App\Models\Pin;
use App\Models\PinComment;
use App\Models\Reservation;
use App\Models\User;
use App\Privacy\PersonExport;
use App\Support\IntranetSettings;
use App\Support\Today;
use EduKSX\Core\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Papierkorb (#42). */
final class TrashTest extends TestCase
{
    use RefreshDatabase;

    private function announcement(string $title = 'Sporttag'): Announcement
    {
        return Announcement::query()->create(['title' => $title, 'body' => 'Text', 'audience' => [], 'is_pinned' => false, 'published_at' => now()->subHour()]);
    }

    public function test_a_deleted_announcement_comes_back_unchanged(): void
    {
        $user = $this->signIn('editor');
        $model = $this->announcement();
        $this->delete("/mitteilungen/{$model->id}")->assertRedirect('/mitteilungen');
        $this->get("/mitteilungen/{$model->id}")->assertNotFound();
        $this->get('/mitteilungen')->assertInertia(fn (Assert $page) => $page->where('announcements', []));
        $this->get('/suche?q=Sporttag')->assertInertia(fn (Assert $page) => $page->where('results', []));
        $row = DB::table('announcements')->where('id', $model->id)->first();
        $this->assertSame([$user->id, 1], [$row?->deleted_by_id, (int) $row?->lock_version]);

        $this->get('/papierkorb')->assertInertia(fn (Assert $page) => $page->component('trash')->where('days', 30)->has('entries', 1)->where('entries.0.title', 'Sporttag')->where('entries.0.deleted_by', $user->name)->missing('entries.0.body'));
        $this->post("/papierkorb/announcements/{$model->id}")->assertSessionHasNoErrors()->assertSessionHas('status', '«Sporttag» ist wieder da.');
        $this->get("/mitteilungen/{$model->id}")->assertOk();
        $this->assertNull($model->refresh()->deleted_by_id);
        $this->assertSame(['created', 'deleted', 'restored'], DB::table('data_changes')->where('subject_id', $model->id)->orderBy('occurred_at')->orderBy('event_id')->pluck('action')->all());
        $this->post("/papierkorb/announcements/{$model->id}")->assertNotFound();
    }

    public function test_after_the_period_everything_is_gone(): void
    {
        Storage::fake();
        $this->signIn();
        $pin = Pin::query()->create(['title' => 'P', 'body' => 'x', 'expires_on' => Today::date()]);
        PinComment::query()->create(['pin_id' => $pin->id, 'body' => 'k']);
        Storage::put('documents/a.txt', 'x');
        $document = Document::query()->create(['title' => 'D', 'audience' => [], 'kind' => 'file', 'is_template' => false, 'file_path' => 'documents/a.txt', 'file_name' => 'a.txt', 'file_type' => 'txt', 'file_size' => 1]);
        $parent = HandbookPage::query()->create(['title' => 'Kapitel', 'body' => 'x', 'position' => 1, 'version_number' => 1]);
        $child = HandbookPage::query()->create(['title' => 'Unterseite', 'body' => 'x', 'position' => 1, 'version_number' => 1, 'parent_id' => $parent->id]);
        $parent->delete();
        $this->travel(10)->days();
        // Die Unterseite liegt kürzer im Papierkorb als ihr Kapitel
        $child->delete();
        $pin->delete();
        $document->delete();

        $this->travel(19)->days();
        $this->artisan('intranet:aufraeumen')->assertSuccessful();
        $this->assertSame(1, HandbookPage::onlyTrashed()->whereKey($parent->id)->count());
        $this->travel(2)->days();
        $this->artisan('intranet:aufraeumen', ['--vorschau' => true])->expectsOutputToContain('Einträge aus dem Papierkorb: 1');
        $this->artisan('intranet:aufraeumen')->assertSuccessful();
        $this->assertNull(HandbookPage::withTrashed()->find($parent->id));
        $this->assertNull(HandbookPage::withTrashed()->findOrFail($child->id)->parent_id);
        Storage::assertExists('documents/a.txt');

        $this->travel(10)->days();
        $this->artisan('intranet:aufraeumen')->assertSuccessful();
        foreach (['pins', 'pin_comments', 'documents', 'handbook_pages'] as $table) {
            $this->assertSame(0, DB::table($table)->count(), $table);
            $this->assertSame(0, DB::table('data_changes')->where('subject_type', $table)->count(), $table);
        }
        Storage::assertMissing('documents/a.txt');
    }

    public function test_who_may_restore_and_who_may_purge(): void
    {
        $model = $this->announcement();
        $model->delete();
        $category = Category::query()->create(['area' => 'pin', 'name' => 'Biete', 'color' => 'sky', 'position' => 1]);
        $category->delete();

        $this->signIn('reader');
        $this->get('/papierkorb')->assertForbidden();
        $this->post("/papierkorb/announcements/{$model->id}")->assertSessionHasErrors('action');

        $editor = $this->signIn('editor');
        $this->get('/papierkorb')->assertInertia(fn (Assert $page) => $page->has('entries', 1)->where('auth.can', fn ($can): bool => $can['trash.restore'] && ! $can['trash.purge']));
        $this->post("/papierkorb/categories/{$category->id}")->assertSessionHasErrors('action');
        $this->delete("/papierkorb/announcements/{$model->id}")->assertSessionHasErrors('action');
        app(Settings::class)->set([IntranetSettings::TRASH_EDITORS => false], null);
        $this->assertFalse(Permissions::map($editor)['trash.restore']);
        $this->get('/papierkorb')->assertForbidden();
        $this->post("/papierkorb/announcements/{$model->id}")->assertSessionHasErrors('action');

        $this->signIn();
        $this->get('/papierkorb')->assertInertia(fn (Assert $page) => $page->has('entries', 2));
        $this->withSession([TwoFactor::SESSION_CONFIRMED => now()->subHour()->getTimestamp()])->delete("/papierkorb/announcements/{$model->id}")->assertRedirect('/bestaetigen');
        $this->withSession([TwoFactor::SESSION_CONFIRMED => now()->getTimestamp()])->delete("/papierkorb/announcements/{$model->id}")->assertSessionHasNoErrors();
        $this->assertSame(0, DB::table('announcements')->count());
        $this->assertSame(0, DB::table('data_changes')->where('subject_id', $model->id)->count());
        $this->assertSame(1, DB::table('security_events')->where('action', 'trash.purged')->count());
        // Nur was im Papierkorb liegt, lässt sich so löschen
        $present = $this->announcement();
        $this->delete("/papierkorb/announcements/{$present->id}")->assertNotFound();
    }

    public function test_names_are_free_again_and_block_only_the_restore(): void
    {
        $this->signIn();
        $input = ['kind' => 'room', 'name' => 'Aula', 'needs_approval' => false, 'is_active' => true];
        $this->post('/reservationen/ressourcen', $input)->assertSessionHasNoErrors();
        $old = Bookable::query()->sole();
        $user = User::factory()->create();
        Reservation::query()->create(['resource_id' => $old->id, 'user_id' => $user->id, 'starts_at' => now()->subDay(), 'ends_at' => now()->subHours(20), 'purpose' => 'Probe', 'status' => 'approved']);
        $this->delete("/reservationen/ressourcen/{$old->id}")->assertSessionHasNoErrors();
        $this->assertSame('Aula', Reservation::query()->sole()->resource->name);
        $this->post('/reservationen/ressourcen', $input)->assertSessionHasNoErrors();
        $this->post('/reservationen/ressourcen', $input)->assertSessionHasErrors('name');
        $this->post("/papierkorb/resources/{$old->id}")->assertSessionHasErrors('action');
        Bookable::query()->sole()->update(['name' => 'Aula neu']);
        $this->post("/papierkorb/resources/{$old->id}")->assertSessionHasNoErrors();
        $this->assertSame(2, Bookable::query()->count());
    }

    public function test_a_category_keeps_its_content_while_in_the_trash(): void
    {
        $this->signIn();
        $category = Category::query()->create(['area' => 'announcement', 'name' => 'Sport', 'color' => 'sky', 'position' => 1]);
        $model = $this->announcement();
        $model->update(['category_id' => $category->id]);
        $this->delete("/admin/grundlagen/kategorien/{$category->id}")->assertSessionHasNoErrors();
        $this->get("/mitteilungen/{$model->id}")->assertInertia(fn (Assert $page) => $page->where('announcement.category', null)->where('announcement.category_id', null));
        $this->post("/papierkorb/categories/{$category->id}")->assertSessionHasNoErrors();
        $this->get("/mitteilungen/{$model->id}")->assertInertia(fn (Assert $page) => $page->where('announcement.category.name', 'Sport'));
    }

    public function test_a_page_without_its_chapter_returns_to_the_top_level(): void
    {
        $this->signIn('editor');
        $parent = HandbookPage::query()->create(['title' => 'Kapitel', 'body' => 'x', 'position' => 1, 'version_number' => 1]);
        $child = HandbookPage::query()->create(['title' => 'Unterseite', 'body' => 'x', 'position' => 1, 'version_number' => 1, 'parent_id' => $parent->id]);
        $child->delete();
        $parent->delete();
        $this->post("/papierkorb/handbook_pages/{$child->id}")->assertSessionHasNoErrors();
        $this->assertNull($child->refresh()->parent_id);
        $this->get('/handbuch')->assertInertia(fn (Assert $page) => $page->has('tree', 1));
    }

    public function test_disclosure_and_account_deletion_include_the_trash(): void
    {
        $person = $this->signIn('reader');
        $pin = Pin::query()->create(['title' => 'Mein Zettel', 'body' => 'x', 'expires_on' => Today::date()]);
        $pin->delete();
        $this->assertStringContainsString('in_trash_since', (string) json_encode(app(PersonExport::class)->own($person)));
        $this->signIn();
        $person->forceFill(['disabled_at' => now()])->save();
        $this->post("/admin/konten/{$person->id}/delete")->assertSessionHasNoErrors();
        $this->assertSame(0, DB::table('pins')->count());
        $this->assertSame(0, DB::table('data_changes')->where('subject_type', 'pins')->count());
    }

    /** Fehlt ein Recht in Permissions::ABILITIES, erscheint die Seite nie im Menü. */
    public function test_every_menu_entry_can_become_visible(): void
    {
        $this->signIn();
        $pages = json_decode((string) file_get_contents(resource_path('js/lib/pages.json')), true);
        $this->assertSame([], array_values(array_diff(array_filter(array_column($pages, 'ability')), Permissions::ABILITIES)));
        $this->assertSame([], array_values(array_diff(array_column(Trash::KINDS, 2), Permissions::ABILITIES)));
    }
}
