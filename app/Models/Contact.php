<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Eintrag im Verzeichnis: Person, Stelle oder Notfallnummer.
 *
 * @property string $kind
 * @property string $name
 * @property string|null $function_title
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $mobile
 * @property string|null $note
 * @property list<string> $groups
 * @property string|null $location_id
 * @property Location|null $location
 * @property int $position
 */
class Contact extends TrashableModel
{
    protected $table = 'contacts';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['groups' => 'array', 'position' => 'integer'];
    }

    public const KINDS = ['person' => 'Person', 'service' => 'Stelle', 'emergency' => 'Notfall'];

    /** @return BelongsTo<Location, $this> */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }
}
