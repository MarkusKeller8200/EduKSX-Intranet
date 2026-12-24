<?php

namespace Tests\Feature;

use App\Models\Bookable;
use App\Models\Reservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Räume und Geräte reservieren. */
final class ReservationTest extends TestCase
{
    use RefreshDatabase;

    private function room(bool $approval = false): Bookable
    {
        return Bookable::query()->create(['kind' => 'room', 'name' => 'Raum '.uniqid(), 'needs_approval' => $approval, 'is_active' => true]);
    }

    /** @return array<string, string> */
    private function input(Bookable $room, string $from = '10:00', string $until = '11:00', int $days = 7): array
    {
        return ['resource_id' => $room->id, 'date' => now()->addDays($days)->toDateString(), 'from' => $from, 'until' => $until, 'purpose' => 'Sitzung'];
    }

    public function test_no_double_booking(): void
    {
        $this->signIn('reader');
        $room = $this->room();
        $this->post('/reservationen', $this->input($room))->assertSessionHasNoErrors();
        foreach ([['10:30', '11:30'], ['09:00', '10:01'], ['10:15', '10:45'], ['09:00', '12:00']] as [$from, $until]) {
            $this->post('/reservationen', $this->input($room, $from, $until))->assertSessionHasErrors();
        }
        // direkt anschliessend ist frei
        $this->post('/reservationen', $this->input($room, '11:00', '12:00'))->assertSessionHasNoErrors();
        $this->post('/reservationen', $this->input($room, '12:00', '11:00'))->assertSessionHasErrors('until');
        $this->post('/reservationen', $this->input($room, days: -3))->assertSessionHasErrors('date');
        $this->assertSame(2, Reservation::query()->count());
    }

    public function test_series_is_booked_completely_or_not_at_all(): void
    {
        $user = $this->signIn('reader');
        $room = $this->room();
        $this->post('/reservationen', $this->input($room, days: 21))->assertSessionHasNoErrors();
        $series = [...$this->input($room), 'repeat_until' => now()->addDays(28)->toDateString()];
        $this->post('/reservationen', $series)->assertSessionHasErrors();
        $this->assertSame(1, Reservation::query()->count());

        $this->post('/reservationen', [...$series, 'from' => '14:00', 'until' => '15:00'])->assertSessionHasNoErrors();
        $this->assertSame(4, Reservation::query()->whereNotNull('series_id')->count());
        $first = Reservation::query()->whereNotNull('series_id')->orderBy('starts_at')->firstOrFail();
        $this->post("/reservationen/{$first->id}/absagen", ['series' => true])->assertSessionHasNoErrors();
        $this->assertSame(4, Reservation::query()->where('user_id', $user->id)->where('status', 'cancelled')->count());
    }

    public function test_approval_and_privacy_of_the_purpose(): void
    {
        $this->signIn('reader');
        $room = $this->room(true);
        $this->post('/reservationen', $this->input($room))->assertSessionHasNoErrors();
        $reservation = Reservation::query()->firstOrFail();
        $this->assertSame('requested', $reservation->status);
        $this->post("/reservationen/{$reservation->id}/entscheid", ['approve' => true])->assertSessionHasErrors('action');

        $this->signIn('reader');
        $this->get('/reservationen?tag='.$reservation->starts_at->toDateString())->assertInertia(fn ($page) => $page->has('reservations', 1)->where('reservations.0.purpose', null));
        $this->post("/reservationen/{$reservation->id}/absagen")->assertSessionHasErrors('action');

        $this->signIn('editor');
        $this->post("/reservationen/{$reservation->id}/entscheid", ['approve' => false])->assertSessionHasErrors('note');
        $this->post("/reservationen/{$reservation->id}/entscheid", ['approve' => false, 'note' => 'Umbau'])->assertSessionHasNoErrors();
        $this->assertSame('declined', $reservation->refresh()->status);
        $this->post('/reservationen', $this->input($room))->assertSessionHasNoErrors();
        $this->delete("/reservationen/ressourcen/{$room->id}")->assertSessionHasErrors('action');
    }
}
