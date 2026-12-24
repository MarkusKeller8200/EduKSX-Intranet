<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Document;
use App\Models\HandbookPage;
use App\Models\Location;
use App\Support\BaseData;
use EduKSX\Core\Spreadsheet\SpreadsheetReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Dokumente, Handbuch, Verzeichnis und Suche. */
final class KnowledgeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake();
        app(BaseData::class)->install();
    }

    /** Echte Datei: Der Typ kommt aus dem Inhalt, nicht aus dem Namen. */
    private function upload(string $name, string $content): UploadedFile
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'upload');
        file_put_contents($path, $content);

        return new UploadedFile($path, $name, null, null, true);
    }

    public function test_document_is_stored_replaced_and_removed(): void
    {
        $this->signIn('editor');
        $input = ['title' => 'Merkblatt', 'kind' => 'file', 'category_id' => null, 'audience' => ['lehrpersonen'], 'is_template' => false];
        $this->post('/dokumente', [...$input, 'file' => $this->upload('Merk/blatt.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF")])->assertSessionHasNoErrors();
        $document = Document::query()->firstOrFail();
        $first = (string) $document->file_path;
        Storage::assertExists($first);
        $this->get("/dokumente/{$document->id}/datei")->assertOk()->assertHeader('Content-Type', 'application/octet-stream')->assertHeader('X-Content-Type-Options', 'nosniff')->assertDownload();

        $this->post("/dokumente/{$document->id}", [...$input, 'title' => 'Neu', 'lock_version' => $document->lock_version, 'file' => $this->upload('neu.txt', 'Text')])->assertSessionHasNoErrors();
        Storage::assertMissing($first);
        $this->assertSame('neu.txt', $document->refresh()->file_name);

        $this->signIn('reader', ['hausdienst']);
        $this->get("/dokumente/{$document->id}/datei")->assertNotFound();
        $this->signIn('reader', ['lehrpersonen']);
        $this->get("/dokumente/{$document->id}/datei")->assertOk();

        $this->signIn('editor');
        $this->delete("/dokumente/{$document->id}")->assertSessionHasNoErrors();
        $this->get("/dokumente/{$document->id}/datei")->assertNotFound();
        Storage::assertExists((string) $document->file_path);
        $this->signIn();
        $this->delete("/papierkorb/documents/{$document->id}")->assertSessionHasNoErrors();
        Storage::assertMissing((string) $document->file_path);
    }

    public function test_dangerous_files_and_addresses_are_refused(): void
    {
        $this->signIn('editor');
        $input = ['title' => 'X', 'kind' => 'file', 'category_id' => null, 'audience' => [], 'is_template' => false];
        foreach ([['a.exe', 'MZ'], ['a.html', '<html></html>'], ['a.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'], ['bild.pdf', '<?php echo 1;'], ['a.php.pdf', '<html><script>1</script></html>']] as [$name, $content]) {
            $this->post('/dokumente', [...$input, 'file' => $this->upload($name, $content)])->assertSessionHasErrors('file');
        }
        foreach (['http://schule.example', 'javascript:alert(1)', 'keine-adresse'] as $url) {
            $this->post('/dokumente', [...$input, 'kind' => 'link', 'url' => $url])->assertSessionHasErrors('url');
        }
        $this->assertSame(0, Document::query()->count());
        $this->assertSame([], Storage::allFiles());
    }

    public function test_handbook_keeps_every_version_and_prevents_cycles(): void
    {
        $this->signIn('editor');
        $this->post('/handbuch', ['title' => 'Kapitel', 'body' => 'Eins', 'parent_id' => null])->assertSessionHasNoErrors();
        $chapter = HandbookPage::query()->where('title', 'Kapitel')->firstOrFail();
        $this->post('/handbuch', ['title' => 'Unterseite', 'body' => 'x', 'parent_id' => $chapter->id])->assertSessionHasNoErrors();
        $child = HandbookPage::query()->where('title', 'Unterseite')->firstOrFail();

        $this->put("/handbuch/{$chapter->id}", ['title' => 'Kapitel', 'body' => 'Zwei', 'parent_id' => null, 'change_note' => 'Ergänzt', 'lock_version' => $chapter->lock_version])->assertSessionHasNoErrors();
        $this->put("/handbuch/{$chapter->id}", ['title' => 'Kapitel', 'body' => 'Zwei', 'parent_id' => null, 'responsible' => 'Schulleitung', 'lock_version' => $chapter->refresh()->lock_version])->assertSessionHasNoErrors();
        $this->assertSame(2, $chapter->refresh()->version_number);
        $this->get("/handbuch/{$chapter->id}/fassungen/1")->assertInertia(fn ($page) => $page->where('version.body', 'Eins')->has('versions', 2)->where('versions.0.change_note', 'Ergänzt'));

        $this->put("/handbuch/{$chapter->id}", ['title' => 'Kapitel', 'body' => 'Zwei', 'parent_id' => $child->id, 'lock_version' => $chapter->lock_version])->assertSessionHasErrors('parent_id');
        $this->delete("/handbuch/{$chapter->id}")->assertSessionHasErrors('action');
        $this->delete("/handbuch/{$child->id}")->assertSessionHasNoErrors();
        $this->delete("/handbuch/{$chapter->id}")->assertSessionHasNoErrors();
        $this->assertNull(HandbookPage::query()->find($chapter->id));
    }

    public function test_contacts_are_exported_with_a_trace_and_without_formulas(): void
    {
        $this->signIn('editor');
        $this->post('/verzeichnis', ['kind' => 'person', 'name' => '=1+1', 'phone' => '044 000 00 00', 'groups' => ['lehrpersonen'], 'location_id' => Location::query()->firstOrFail()->id])->assertSessionHasNoErrors();
        $this->post('/verzeichnis', ['kind' => 'person', 'name' => 'B', 'phone' => 'abc', 'groups' => []])->assertSessionHasErrors('phone');
        $content = (string) $this->get('/verzeichnis/datei')->assertOk()->getContent();
        $this->assertStringContainsString('Lehrpersonen', $content);
        $this->assertDoesNotMatchRegularExpression('/(^|[;,\t"])=1\+1/m', $content);
        $this->assertSame(1, DB::table('security_events')->where('action', 'contacts.exported')->count());

        $excel = $this->get('/verzeichnis/datei?format=xlsx')->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $path = (string) tempnam(sys_get_temp_dir(), 'test');
        file_put_contents($path, (string) $excel->getContent());
        $rows = SpreadsheetReader::read($path, 'verzeichnis.xlsx', ['Name', 'Telefon']);
        unlink($path);
        $this->assertStringContainsString('044 000 00 00', (string) json_encode($rows));
        $this->assertSame(2, DB::table('security_events')->where('action', 'contacts.exported')->count());
        $this->get('/verzeichnis/datei?format=exe')->assertSessionHasErrors('format');
    }

    public function test_search_finds_umlauts_and_treats_wildcards_as_text(): void
    {
        Contact::query()->create(['kind' => 'person', 'name' => 'Änne Über', 'groups' => [], 'position' => 1]);
        $this->signIn('reader');
        $this->get('/suche?q='.rawurlencode('änne über'))->assertInertia(fn ($page) => $page->where('results.0.items.0.title', 'Änne Über'));
        $this->get('/suche?q='.rawurlencode('%%'))->assertInertia(fn ($page) => $page->where('results', []));
        $this->getJson('/api/v1/search?q=notfall')->assertOk()->assertJsonPath('data.0.items.0.external', false);
    }
}
