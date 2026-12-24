<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Raum oder Gerät zum Reservieren.
 *
 * @property string $kind
 * @property string $name
 * @property string|null $description
 * @property int|null $capacity
 * @property string|null $location_id
 * @property Location|null $location
 * @property bool $needs_approval
 * @property bool $is_active
 */
class Bookable extends TrashableModel
{
    protected $table = 'resources';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['capacity' => 'integer', 'needs_approval' => 'boolean', 'is_active' => 'boolean'];
    }

    public const KINDS = ['room' => 'Raum', 'device' => 'Gerät'];

    /** @return BelongsTo<Location, $this> */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }
}
