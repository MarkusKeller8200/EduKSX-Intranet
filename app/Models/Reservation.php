<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Reservation einer Ressource für eine Zeitspanne (Ende gehört nicht mehr dazu).
 *
 * @property string $resource_id
 * @property Bookable $resource
 * @property string $user_id
 * @property User|null $user
 * @property string|null $series_id
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property string $purpose
 * @property string $status
 * @property string|null $decision_note
 * @property Carbon|null $decided_at
 */
class Reservation extends IntranetModel
{
    protected $table = 'reservations';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'decided_at' => 'datetime'];
    }

    /** Diese Zustände belegen die Ressource. */
    public const BLOCKING = ['requested', 'approved'];

    /** @return BelongsTo<Bookable, $this> */
    public function resource(): BelongsTo
    {
        // Vergangene Reservationen behalten den Namen, auch wenn der Raum im Papierkorb liegt
        return $this->belongsTo(Bookable::class, 'resource_id')->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
