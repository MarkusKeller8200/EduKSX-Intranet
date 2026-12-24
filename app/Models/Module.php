<?php

namespace App\Models;

use Illuminate\Support\Carbon;

/**
 * Verbundenes EduKSX-Modul mit den Angaben aus seinem Steckbrief.
 *
 * @property string $module_key
 * @property string $name
 * @property string $base_url
 * @property bool $is_active
 * @property list<array{title: string, url: string}> $menu
 * @property string|null $module_version
 * @property Carbon|null $checked_at
 * @property string|null $last_error
 */
class Module extends IntranetModel
{
    protected $table = 'modules';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'menu' => 'array', 'checked_at' => 'datetime'];
    }
}
