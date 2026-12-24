<?php

namespace App\Models;

/**
 * Kategorie eines Bereichs mit Farbe.
 *
 * @property string $area
 * @property string $name
 * @property string $color
 * @property int $position
 */
class Category extends TrashableModel
{
    protected $table = 'categories';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['position' => 'integer'];
    }

    public const AREAS = ['announcement' => 'Mitteilungen', 'event' => 'Termine', 'document' => 'Dokumente', 'pin' => 'Pinnwand', 'app' => 'Fachanwendungen'];
}
