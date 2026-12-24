<?php

namespace Tests\Feature;

use App\Access\Accounts;
use App\Models\Announcement;
use App\Models\AnnouncementConfirmation;
use App\Models\Contact;
use App\Models\Pin;
use App\Models\User;
use App\Support\Today;
use EduKSX\Core\Archive\ArchiveOffer;
use EduKSX\Core\Erasure\ErasureRegister;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

/** Anbieten, dann löschen, und das Löschregister gegen wiederkehrende Einträge. */
final class ArchiveTest extends TestCase
{
    use RefreshDatabase;

    private string $register;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->register = sys_get_temp_dir().'/loeschregister-'.bin2hex(random_bytes(6));
        config(['eduksx.erasure.key' => ErasureRegister::generateKey(), 'eduksx.erasure.path' => $this->register]);
        ErasureRegister::initialize();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->register);
        parent::tearDown();
    }

    public function test_old_announcements_are_offered_and_deleted_only_after_the_decision(): void
    {
        $admin = $this->signIn();
        $reader = User::factory()->create(['name' => 'Beat Beispiel']);
        $old = $this->announcement('Weisung <Schlüssel>', 400, true);
        AnnouncementConfirmation::query()->create(['announcement_id' => $old->id, 'user_id' => $reader->id]);
        $recent = $this->announcement('Neu', 3);

        $this->artisan('intranet:aufraeumen', ['--vorschau' => true])->assertSuccessful();
        $this->assertSame(0, ArchiveOffer::query()->count());
        $this->artisan('intranet:aufraeumen')->assertSuccessful();
        $offer = ArchiveOffer::query()->sole();
        $this->assertSame([[$old->id], 'offered', 2], [$offer->subject_ids, $offer->status, Announcement::query()->count()]);
        $this->assertSame(0, AnnouncementConfirmation::query()->count());

        // Ein weiterer Lauf bietet weder dieselbe noch in diesem Monat eine andere Mitteilung an
        $later = $this->announcement('Auch alt', 380);
        $this->artisan('intranet:aufraeumen')->assertSuccessful();
        $this->assertSame(1, ArchiveOffer::query()->count());
        $this->delete("/mitteilungen/{$old->id}")->assertSessionHasErrors('action');

        $this->get('/admin/archiv')->assertOk();
        $response = $this->get("/admin/archiv/{$offer->id}/datei")->assertOk();
        $zip = new ZipArchive;
        $zip->open($response->baseResponse->getFile()->getPathname());
        $names = array_map(fn (int $i): string => (string) $zip->getNameIndex($i), range(0, $zip->numFiles - 1));
        sort($names);
        $day = $old->published_at?->format('Y-m-d');
        $this->assertSame(["mitteilung-{$day}-001.pdf", 'mitteilungen.csv', 'pruefsummen.sha256', 'verzeichnis.csv'], $names);
        $csv = (string) $zip->getFromName('mitteilungen.csv');
        $this->assertStringContainsString('"Weisung <Schlüssel>"', $csv);
        $this->assertStringContainsString('"ja";"1"', $csv);
        $this->assertStringNotContainsString('Beat', $csv);
        $this->assertStringContainsString('GTS_PDFA1', (string) $zip->getFromName("mitteilung-{$day}-001.pdf"));

        $this->post("/admin/archiv/{$offer->id}/entscheid", ['decision' => ''])->assertSessionHasErrors('decision');
        $this->post("/admin/archiv/{$offer->id}/entscheid", ['decision' => 'taken_over', 'note' => 'Ablieferung 7'])->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing([$recent->id, $later->id], Announcement::query()->pluck('id')->all());
        $this->assertSame(0, DB::table('data_changes')->where('subject_id', $old->id)->count());
        $this->assertSame([], Storage::disk('local')->allFiles('archivangebote'));
        $this->assertSame($admin->id, $offer->refresh()->decided_by_id);
        $this->assertSame(['announcements' => 1], ErasureRegister::verify()['kinds']);
        $this->post("/admin/archiv/{$offer->id}/entscheid", ['decision' => 'taken_over'])->assertSessionHasErrors('action');

        // Nach einem Monat folgt das nächste Angebot
        $this->travel(31)->days();
        $this->artisan('intranet:aufraeumen')->assertSuccessful();
        $this->assertSame([$later->id], ArchiveOffer::query()->where('status', 'offered')->sole()->subject_ids);
    }

    public function test_a_changed_package_is_not_taken_over(): void
    {
        $this->signIn();
        $this->announcement('Alt', 400);
        $this->artisan('intranet:aufraeumen')->assertSuccessful();
        $offer = ArchiveOffer::query()->sole();
        Storage::disk('local')->put($offer->package_path.'/mitteilungen.csv', 'verändert');
        $this->get("/admin/archiv/{$offer->id}/datei")->assertSessionHasErrors('action');
        $this->post("/admin/archiv/{$offer->id}/entscheid", ['decision' => 'taken_over'])->assertSessionHasErrors('action');
        $this->assertSame(1, Announcement::query()->count());
    }

    public function test_only_the_administration_reaches_the_archive(): void
    {
        $this->signIn('editor');
        $this->get('/admin/archiv')->assertForbidden();
    }

    public function test_a_restored_backup_does_not_bring_back_what_was_deleted(): void
    {
        $this->signIn();
        $person = User::factory()->create(['disabled_at' => now()]);
        $pin = Pin::query()->create(['title' => 'Zettel', 'body' => 'x', 'expires_on' => Today::date()]);
        DB::table('pins')->where('id', $pin->id)->update(['created_by_id' => $person->id]);
        $contact = Contact::query()->create(['kind' => 'person', 'name' => 'Beat Beispiel', 'groups' => [], 'position' => 1]);
        $kept = Contact::query()->create(['kind' => 'person', 'name' => 'Bleibt', 'groups' => [], 'position' => 2]);
        $before = [];
        foreach (['users' => $person->id, 'pins' => $pin->id, 'contacts' => $contact->id] as $table => $id) {
            $before[$table] = (array) DB::table($table)->where('id', $id)->first();
        }

        app(Accounts::class)->delete($person);
        $this->delete("/verzeichnis/{$contact->id}")->assertSessionHasNoErrors();
        $this->assertSame(['account' => 1], ErasureRegister::verify()['kinds'], 'Der Papierkorb ist noch keine endgültige Löschung.');
        $this->delete("/papierkorb/contacts/{$contact->id}")->assertSessionHasNoErrors();
        $this->assertSame(['account' => 1, 'contacts' => 1], ErasureRegister::verify()['kinds']);

        foreach ($before as $table => $row) {
            DB::table($table)->insert($row);
        }
        $this->artisan('eduksx:loeschregister', ['--anwenden' => true])->assertSuccessful();
        foreach ($before as $table => $row) {
            $this->assertDatabaseMissing($table, ['id' => $row['id']]);
        }
        $this->assertDatabaseHas('contacts', ['id' => $kept->id]);
    }

    private function announcement(string $title, int $days, bool $confirm = false): Announcement
    {
        return Announcement::query()->create(['title' => $title, 'body' => "**Wichtig** für alle.\n\n<script>x</script> ![Bild](https://fremd.example/x.png)", 'audience' => [], 'is_pinned' => false, 'needs_confirmation' => $confirm, 'published_at' => now()->subDays($days)]);
    }
}
