<?php

namespace Tests\Feature;

use App\Access\Accounts;
use App\Content\Handbook;
use App\Models\Announcement;
use App\Models\CalendarEvent;
use App\Models\Pin;
use App\Models\Poll;
use App\Models\PollParticipation;
use App\Models\User;
use App\Privacy\PersonExport;
use App\Support\BaseData;
use App\Support\Today;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Mitteilungen, Termine, Pinnwand, Umfragen. */
final class CommunicationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(BaseData::class)->install();
    }

    /** @param  array<string, mixed>  $data */
    private function announce(array $data = []): Announcement
    {
        return Announcement::query()->create(['title' => 'Titel', 'body' => 'Text', 'audience' => [], 'is_pinned' => false, 'published_at' => now()->subHour(), ...$data]);
    }

    public function test_audience_limits_who_sees_an_announcement(): void
    {
        $all = $this->announce(['title' => 'Für alle']);
        $teachers = $this->announce(['title' => 'Nur Lehrpersonen', 'audience' => ['lehrpersonen']]);
        $this->signIn('reader', ['hausdienst']);
        $this->get('/mitteilungen')->assertInertia(fn ($page) => $page->has('announcements', 1)->where('announcements.0.id', $all->id));
        $this->get("/mitteilungen/{$teachers->id}")->assertNotFound();
        $this->getJson("/api/v1/announcements/{$teachers->id}")->assertNotFound();
        $this->get('/suche?q=lehrpersonen')->assertInertia(fn ($page) => $page->where('results', fn ($results) => ! str_contains((string) json_encode($results), 'Nur Lehrpersonen')));

        $this->signIn('reader', ['lehrpersonen']);
        $this->get('/mitteilungen')->assertInertia(fn ($page) => $page->has('announcements', 2));
    }

    public function test_drafts_planned_and_expired_stay_with_the_editorial(): void
    {
        $this->announce(['published_at' => null]);
        $this->announce(['published_at' => now()->addDay()]);
        $this->announce(['expires_on' => Carbon::parse(Today::date())->subDay()->toDateString()]);
        $this->signIn('reader');
        $this->get('/mitteilungen')->assertInertia(fn ($page) => $page->has('announcements', 0));
        $this->signIn('editor');
        $this->get('/mitteilungen')->assertInertia(fn ($page) => $page->has('announcements', 3));
    }

    public function test_staff_writes_and_changes_only_its_own(): void
    {
        $foreign = $this->announce([]);
        $event = CalendarEvent::query()->create(['title' => 'Fremd', 'starts_on' => Today::date(), 'ends_on' => Today::date(), 'audience' => []]);
        $page = Handbook::save(null, ['parent_id' => null, 'title' => 'Fremd', 'body' => 'Text', 'position' => 0, 'responsible' => null, 'review_on' => null], null);
        $this->signIn('reader');
        $input = ['title' => 'Eigene', 'body' => 'Text', 'audience' => ['lehrpersonen'], 'is_pinned' => true, 'publish' => 'draft'];
        $this->post('/mitteilungen', $input)->assertSessionHasNoErrors();
        $own = Announcement::query()->where('title', 'Eigene')->firstOrFail();
        // Anheften bleibt der Redaktion; Entwurf und fremde Zielgruppe sieht die Verfasser:in trotzdem
        $this->assertFalse($own->is_pinned);
        $this->get("/mitteilungen/{$own->id}")->assertInertia(fn ($p) => $p->where('announcement.editable', true));
        $this->get("/mitteilungen/{$foreign->id}")->assertInertia(fn ($p) => $p->where('announcement.editable', false));
        $this->put("/mitteilungen/{$own->id}", [...$input, 'title' => 'Geändert', 'lock_version' => $own->lock_version])->assertSessionHasNoErrors();
        $this->assertSame('Geändert', $own->refresh()->title);
        $this->post('/termine', ['title' => 'Mein Termin', 'starts_on' => Today::date(), 'audience' => []])->assertSessionHasNoErrors();
        $this->post('/handbuch', ['title' => 'Meine Seite', 'body' => 'Text', 'parent_id' => $page->id])->assertSessionHasNoErrors();

        foreach (["/mitteilungen/{$foreign->id}" => $input, "/termine/{$event->id}" => ['title' => 'x', 'starts_on' => Today::date(), 'audience' => []], "/handbuch/{$page->id}" => ['title' => 'x', 'body' => 'x']] as $path => $data) {
            $this->put($path, [...$data, 'lock_version' => 1])->assertSessionHasErrors('action');
            $this->delete($path)->assertSessionHasErrors('action');
        }
        $this->assertModelExists($foreign);
        $this->assertSame(['Fremd', 'Fremd'], [$event->refresh()->title, $page->refresh()->title]);

        $this->signIn('reader');
        $this->get("/mitteilungen/{$own->id}")->assertNotFound();
        $this->signIn('editor');
        $this->put("/mitteilungen/{$own->id}", [...$input, 'publish' => 'now', 'lock_version' => $own->lock_version])->assertSessionHasNoErrors();
        $this->assertTrue($own->refresh()->is_pinned);
    }

    public function test_directive_is_confirmed_by_click_and_names_stay_with_the_editorial(): void
    {
        $teacher = User::factory()->role('reader')->groups(['lehrpersonen'])->create(['name' => 'Lena Muster']);
        User::factory()->role('reader')->groups(['hausdienst'])->create(['name' => 'Hans Beispiel']);
        $model = $this->announce(['title' => 'Weisung', 'audience' => ['lehrpersonen'], 'needs_confirmation' => true]);
        $url = "/mitteilungen/{$model->id}";

        $reader = $this->signIn('reader', ['lehrpersonen']);
        $this->get('/mitteilungen')->assertInertia(fn ($p) => $p->where('announcements.0.to_confirm', true));
        $this->get($url)->assertInertia(fn ($p) => $p->where('announcement.confirmation.expected', true)->where('announcement.confirmation.confirmed_at', null)->where('announcement.confirmation.people', null));
        // Öffnen allein speichert nichts, zweimal klicken zählt einmal
        $this->assertDatabaseCount('announcement_confirmations', 0);
        $this->post("{$url}/gelesen")->assertSessionHasNoErrors();
        $this->post("{$url}/gelesen")->assertSessionHasNoErrors();
        $this->assertDatabaseCount('announcement_confirmations', 1);
        $this->get('/mitteilungen')->assertInertia(fn ($p) => $p->where('announcements.0.to_confirm', false));
        $this->post('/mitteilungen', ['title' => 'Eigene', 'body' => 'x', 'audience' => [], 'publish' => 'now', 'needs_confirmation' => true]);
        $this->assertFalse(Announcement::query()->where('title', 'Eigene')->firstOrFail()->needs_confirmation);
        $this->assertStringContainsString('Weisung', (string) json_encode(app(PersonExport::class)->for($reader->name)));

        $this->signIn('reader', ['hausdienst']);
        $this->post("{$url}/gelesen")->assertNotFound();
        $plain = $this->announce();
        $this->post("/mitteilungen/{$plain->id}/gelesen")->assertSessionHasErrors('action');

        $this->signIn('editor');
        $this->get($url)->assertInertia(fn ($p) => $p->where('announcement.confirmation.expected', false)->where('announcement.confirmation.people.confirmed.0.name', $reader->name)->where('announcement.confirmation.people.missing', [$teacher->name]));
        $this->put($url, ['title' => 'Weisung neu', 'body' => 'x', 'audience' => ['lehrpersonen'], 'publish' => 'now', 'needs_confirmation' => true, 'reset_confirmations' => true, 'lock_version' => $model->refresh()->lock_version])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('announcement_confirmations', 0);

        $this->actingAs($reader);
        $this->post("{$url}/gelesen")->assertSessionHasNoErrors();
        $reader->forceFill(['disabled_at' => now()])->save();
        app(Accounts::class)->delete($reader);
        $this->assertDatabaseCount('announcement_confirmations', 0);
    }

    public function test_publishing_keeps_the_date_and_detects_parallel_changes(): void
    {
        $this->signIn('editor');
        $input = ['title' => 'Neu', 'body' => '**Text**', 'category_id' => null, 'audience' => [], 'is_pinned' => true, 'publish' => 'now'];
        $this->post('/mitteilungen', $input)->assertSessionHasNoErrors();
        $model = Announcement::query()->firstOrFail();
        $before = $model->published_at;
        $this->travel(2)->hours();
        $this->put("/mitteilungen/{$model->id}", [...$input, 'title' => 'Korrigiert', 'lock_version' => $model->lock_version])->assertSessionHasNoErrors();
        $this->assertTrue($before?->equalTo($model->refresh()->published_at));
        $this->put("/mitteilungen/{$model->id}", [...$input, 'title' => 'Veraltet', 'lock_version' => $model->lock_version - 1]);
        $this->assertSame('Korrigiert', $model->refresh()->title);
        $this->post('/mitteilungen', [...$input, 'audience' => ['gibt-es-nicht']])->assertSessionHasErrors('audience.0');
    }

    public function test_events_check_times_and_planner_events_are_read_only(): void
    {
        $this->signIn('editor');
        $day = now()->addDays(3)->toDateString();
        $input = ['title' => 'Sitzung', 'category_id' => null, 'audience' => [], 'starts_on' => $day, 'start_time' => '10:00', 'end_time' => '09:00'];
        $this->post('/termine', $input)->assertSessionHasErrors('end_time');
        $this->post('/termine', [...$input, 'end_time' => '11:00'])->assertSessionHasNoErrors();
        $event = CalendarEvent::query()->firstOrFail();
        $this->assertSame($day, $event->ends_on);
        $event->update(['external_id' => (string) Str::uuid7()]);
        $this->delete("/termine/{$event->id}")->assertSessionHasErrors('action');
        $this->assertSame(1, CalendarEvent::query()->count());
    }

    public function test_calendar_subscription_shows_only_events_for_everyone(): void
    {
        $user = $this->signIn('reader');
        $this->travelTo('2027-06-01 10:00:00');
        $event = ['starts_on' => '2027-07-05', 'ends_on' => '2027-07-05'];
        CalendarEvent::query()->create([...$event, 'title' => 'Ausflug, Gruppe; «Süd» '.str_repeat('ä', 60), 'start_time' => '08:00', 'end_time' => '11:30', 'place' => 'Aula', 'description' => 'Interner Hinweis', 'audience' => []]);
        CalendarEvent::query()->create([...$event, 'title' => 'Ganztägig', 'audience' => []]);
        CalendarEvent::query()->create([...$event, 'title' => 'Nur Leitung', 'audience' => ['schulleitung']]);
        $this->post('/termine/abo')->assertRedirect();
        $url = (string) session('calendar_url');
        $this->assertStringNotContainsString(basename($url, '.ics'), (string) json_encode(DB::table('users')->get()));
        $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'text/calendar; charset=utf-8')->assertCookieMissing(config('session.cookie'));
        $body = (string) $response->getContent();
        foreach (explode("\r\n", $body) as $line) {
            $this->assertLessThanOrEqual(75, strlen($line));
            $this->assertTrue(mb_check_encoding($line, 'UTF-8'));
        }
        $text = str_replace("\r\n ", '', $body);
        // Sommerzeit: 08:00 in Zürich ist 06:00 UTC
        $this->assertStringContainsString("DTSTART:20270705T060000Z\r\nDTEND:20270705T093000Z", $text);
        $this->assertStringContainsString("DTSTART;VALUE=DATE:20270705\r\nDTEND;VALUE=DATE:20270706", $text);
        $this->assertStringContainsString('SUMMARY:Ausflug\\, Gruppe\\; «Süd»', $text);
        $this->assertStringNotContainsString('Nur Leitung', $text);
        $this->assertStringNotContainsString('Interner Hinweis', $text);

        $this->post('/termine/abo');
        $this->get($url)->assertNotFound();
        $new = (string) session('calendar_url');
        $user->refresh()->forceFill(['disabled_at' => now()])->save();
        $this->get($new)->assertNotFound();
        $user->forceFill(['disabled_at' => null])->save();
        $this->get($new)->assertOk();
        $this->delete('/termine/abo')->assertSessionHasNoErrors();
        $this->get($new)->assertNotFound();
    }

    public function test_pins_belong_to_their_author(): void
    {
        $this->signIn('reader');
        $input = ['title' => 'Suche Fahrrad', 'body' => 'Text', 'category_id' => null, 'location_id' => null, 'expires_on' => now()->addDays(10)->toDateString()];
        $this->post('/pinnwand', $input)->assertSessionHasNoErrors();
        $this->post('/pinnwand', [...$input, 'expires_on' => now()->addYear()->toDateString()])->assertSessionHasErrors('expires_on');
        $pin = Pin::query()->firstOrFail();

        $this->signIn('reader');
        $this->put("/pinnwand/{$pin->id}", [...$input, 'title' => 'Fremd', 'lock_version' => $pin->lock_version])->assertSessionHasErrors('action');
        $this->delete("/pinnwand/{$pin->id}")->assertSessionHasErrors('action');
        $this->post("/pinnwand/{$pin->id}/kommentare", ['comment' => 'Ich habe eines.'])->assertSessionHasNoErrors();
        $this->get('/pinnwand')->assertInertia(fn ($page) => $page->has('pins.0.comments', 1)->where('pins.0.own', false));

        $this->signIn('editor');
        $this->delete("/pinnwand/{$pin->id}")->assertSessionHasNoErrors();
        $this->get('/pinnwand')->assertInertia(fn ($page) => $page->where('pins', []));
    }

    public function test_anonymous_poll_never_links_person_and_answer(): void
    {
        $this->signIn('editor');
        $this->post('/umfragen', ['title' => 'Thema?', 'options' => "A\nB\nA", 'is_anonymous' => true, 'is_multiple' => false, 'closes_on' => now()->addDays(5)->toDateString(), 'audience' => []])->assertSessionHasNoErrors();
        $poll = Poll::query()->with('options')->firstOrFail();
        $this->assertCount(2, $poll->options);
        $option = $poll->options->firstOrFail();

        $voter = $this->signIn('reader');
        $this->post("/umfragen/{$poll->id}/stimme", ['options' => $poll->options->pluck('id')->all()])->assertSessionHasErrors('options');
        $this->post("/umfragen/{$poll->id}/stimme", ['options' => [$option->id]])->assertSessionHasNoErrors();
        $this->post("/umfragen/{$poll->id}/stimme", ['options' => [$option->id]])->assertSessionHasErrors('action');

        $this->assertSame(1, $option->refresh()->vote_count);
        $this->assertNull(PollParticipation::query()->where('user_id', $voter->id)->firstOrFail()->option_ids);
        $traces = (string) json_encode([DB::table('poll_participations')->get(), DB::table('data_changes')->where('subject_type', 'poll_participations')->get()]);
        $this->assertStringNotContainsString($option->id, $traces);
        $this->assertSame(0, DB::table('data_changes')->where('subject_type', 'poll_options')->where('action', 'updated')->count());
        $this->assertSame(1, $option->lock_version);

        // offen: niemand sieht das Ergebnis; geschlossen: erst ab drei Teilnahmen
        $this->get("/umfragen/{$poll->id}")->assertInertia(fn ($page) => $page->has('poll.results.hidden'));
        $this->signIn('editor');
        $this->get("/umfragen/{$poll->id}")->assertInertia(fn ($page) => $page->has('poll.results.hidden'));
        $this->post("/umfragen/{$poll->id}/schliessen")->assertSessionHasNoErrors();
        $this->get("/umfragen/{$poll->id}")->assertInertia(fn ($page) => $page->has('poll.results.hidden'));
        User::factory()->count(2)->create()->each(fn (User $u) => PollParticipation::query()->create(['poll_id' => $poll->id, 'user_id' => $u->id, 'option_ids' => null]));
        $this->get("/umfragen/{$poll->id}")->assertInertia(fn ($page) => $page->where('poll.results.options.0.votes', 1)->where('poll.results.options.0.names', null));
    }

    public function test_named_poll_shows_names_to_the_editorial_only(): void
    {
        $this->signIn('editor');
        $this->post('/umfragen', ['title' => 'Tag?', 'options' => "Freitag\nSamstag", 'is_anonymous' => false, 'is_multiple' => true, 'closes_on' => now()->addDays(5)->toDateString(), 'audience' => []]);
        $poll = Poll::query()->with('options')->firstOrFail();
        $this->signIn('reader');
        $this->get("/umfragen/{$poll->id}")->assertInertia(fn ($page) => $page->has('poll.results.hidden'));
        $this->post("/umfragen/{$poll->id}/stimme", ['options' => $poll->options->pluck('id')->all()])->assertSessionHasNoErrors();
        $this->get("/umfragen/{$poll->id}")->assertInertia(fn ($page) => $page->where('poll.results.options.1.votes', 1)->where('poll.results.options.1.names', null));
        $this->signIn('editor');
        $this->get("/umfragen/{$poll->id}")->assertInertia(fn ($page) => $page->has('poll.results.options.1.names', 1));
    }

    public function test_bell_counts_until_it_is_opened(): void
    {
        $this->announce();
        $user = $this->signIn('reader');
        $this->get('/')->assertInertia(fn ($page) => $page->where('auth.notifications.0.unread', true));
        $this->travel(1)->minutes();
        $this->post('/benachrichtigungen/gesehen');
        $user->refresh();
        $this->get('/')->assertInertia(fn ($page) => $page->where('auth.notifications.0.unread', false));
    }
}
