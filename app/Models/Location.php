<?php

namespace App\Models;

/**
 * Standort, z. B. ein Schulhaus.
 *
 * @property string $name
 * @property string|null $address
 * @property int $position
 */
class Location extends TrashableModel
{
    protected $table = 'locations';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['position' => 'integer'];
    }
}
