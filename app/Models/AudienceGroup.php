<?php

namespace App\Models;

/**
 * Gruppe von Mitarbeitenden, an die sich Inhalte richten können.
 *
 * @property string $code
 * @property string $name
 * @property int $position
 * @property bool $is_active
 */
class AudienceGroup extends IntranetModel
{
    protected $table = 'audience_groups';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['position' => 'integer', 'is_active' => 'boolean'];
    }
}
