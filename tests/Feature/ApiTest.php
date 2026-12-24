<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\HandbookPage;
use App\Support\BaseData;
use App\Support\DemoData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Antworten der API gegen ihre Beschreibung in openapi/intranet-v1.json. */
final class ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_answers_match_the_description(): void
    {
        app(BaseData::class)->install();
        $this->signIn('reader', ['lehrpersonen']);
        app(DemoData::class)->install();
        $spec = json_decode((string) file_get_contents(base_path('openapi/intranet-v1.json')), true);
        $checked = 0;
        foreach ($spec['paths'] as $path => $operations) {
            if (! isset($operations['get']) || str_starts_with($path, '/api/v1/module/')) {
                continue;
            }
            $schema = $operations['get']['responses']['200']['content']['application/json']['schema']['properties']['data'];
            $url = str_replace(['{announcement}', '{page}'], [Announcement::query()->firstOrFail()->id, HandbookPage::query()->firstOrFail()->id], $path);
            $data = $this->getJson($url.($path === '/api/v1/search' ? '?q=schule' : ''))->assertOk()->assertHeader('Cache-Control')->json('data');
            $isList = isset($schema['items']);
            $this->assertNotEmpty($data, $path);
            $definition = $spec['components']['schemas'][basename($isList ? $schema['items']['$ref'] : $schema['$ref'])];
            foreach ($isList ? $data : [$data] as $entry) {
                $this->assertSame([], array_values(array_diff($definition['required'], array_keys($entry))), "{$path}: fehlende Felder");
                $this->assertSame([], array_values(array_diff(array_keys($entry), array_keys($definition['properties']))), "{$path}: nicht beschriebene Felder");
                $checked++;
            }
        }
        $this->assertGreaterThan(20, $checked);
    }

    public function test_period_is_checked(): void
    {
        $this->signIn('reader');
        $this->getJson('/api/v1/events?from=gestern')->assertUnprocessable();
        $this->getJson('/api/v1/search')->assertUnprocessable();
    }
}
