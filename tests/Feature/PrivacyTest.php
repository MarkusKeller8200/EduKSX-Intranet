<?php

namespace Tests\Feature;

use App\Listeners\ReceivePlannerEvent;
use App\Models\Announcement;
use App\Models\CalendarEvent;
use App\Models\Contact;
use App\Models\Pin;
use App\Models\PinComment;
use App\Models\Poll;
use App\Models\PollParticipation;
use App\Privacy\PersonExport;
use App\Support\Today;
use EduKSX\Core\Events\PlatformEventReceived;
use EduKSX\Core\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Aufbewahrung und Auskunft. */
final class PrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_old_content_disappears_with_its_history(): void
    {
        $user = $this->signIn();
        $old = Carbon::parse(Today::date())->subDays(800)->toDateString();
        $soon = Carbon::parse(Today::date())->addDay()->toDateString();
        foreach ([$old, $soon] as $day) {
            Announcement::query()->create(['title' => 'M', 'body' => 'x', 'audience' => [], 'is_pinned' => false, 'published_at' => "{$day} 08:00:00"]);
            CalendarEvent::query()->create(['title' => 'T', 'audience' => [], 'starts_on' => $day, 'ends_on' => $day]);
            $pin = Pin::query()->create(['title' => 'P', 'body' => 'x', 'expires_on' => $day]);
            PinComment::query()->create(['pin_id' => $pin->id, 'body' => 'k']);
            $poll = Poll::query()->create(['title' => 'U', 'audience' => [], 'is_multiple' => false, 'is_anonymous' => true, 'closes_on' => $day]);
            PollParticipation::query()->create(['poll_id' => $poll->id, 'user_id' => $user->id, 'option_ids' => null]);
        }
        $this->artisan('intranet:aufraeumen')->assertSuccessful();
        foreach (['announcements', 'calendar_events', 'pins', 'pin_comments', 'polls', 'poll_participations'] as $table) {
            $this->assertSame(1, DB::table($table)->count(), $table);
            $this->assertSame(1, DB::table('data_changes')->where('subject_type', $table)->distinct()->count('subject_id'), $table);
        }
    }

    public function test_disclosure_collects_and_logs_without_the_name(): void
    {
        app(Settings::class)->set(['operator.name' => 'Schule Beispiel'], null);
        Contact::query()->create(['kind' => 'person', 'name' => 'Örsi Beispiel', 'phone' => '044 000 00 00', 'groups' => [], 'position' => 1]);
        Announcement::query()->create(['title' => 'Willkommen', 'body' => 'Wir begrüssen örsi beispiel.', 'audience' => [], 'is_pinned' => false, 'published_at' => now()]);
        $this->signIn();
        $this->postJson('/admin/auskunft', ['name' => 'Örsi Beispiel', 'reference' => 'G-12'])->assertOk()->assertJsonPath('sections.1.items.0.phone', '044 000 00 00')->assertJsonPath('sections.7.items.0.title', 'Willkommen');
        // Wer etwas erfasst hat, gehört zur Auskunft: das angemeldete Konto selbst
        $this->post('/mitteilungen', ['title' => 'Aus eigener Feder', 'body' => 'Text', 'audience' => [], 'publish' => 'now']);
        $this->assertStringContainsString('Aus eigener Feder', (string) json_encode(app(PersonExport::class)->for((string) auth()->user()?->name), JSON_UNESCAPED_UNICODE));
        $log = (string) json_encode(DB::table('security_events')->where('action', 'persons.disclosed')->get(), JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('G-12', $log);
        $this->assertStringNotContainsString('Beispiel', $log);
        $this->signIn('editor');
        $this->postJson('/admin/auskunft', ['name' => 'Örsi', 'reference' => 'G-12'])->assertForbidden();
    }

    public function test_planner_event_is_taken_over_changed_and_removed(): void
    {
        $id = '0193b0a0-0000-7000-8000-000000000001';
        $send = fn (array $data) => app(ReceivePlannerEvent::class)->handle(new PlatformEventReceived('1', 'planner.event.changed', 'planner', now()->toIso8601String(), null, ['event_id' => $id, ...$data]));
        $send(['title' => 'Konvent', 'starts_on' => '2027-03-01', 'start_time' => '13:30']);
        $send(['title' => 'Konvent neu', 'starts_on' => '2027-03-02', 'ends_on' => '2027-03-01', 'start_time' => 'abc']);
        $event = CalendarEvent::query()->sole();
        $this->assertSame(['Konvent neu', '2027-03-02', '2027-03-02', null], [$event->title, $event->starts_on, $event->ends_on, $event->start_time]);
        $send(['starts_on' => 'kaputt']);
        $this->assertSame(1, CalendarEvent::query()->count());
        $send(['starts_on' => '2027-03-02', 'cancelled' => true]);
        $this->assertSame(0, CalendarEvent::query()->count());
    }
}
