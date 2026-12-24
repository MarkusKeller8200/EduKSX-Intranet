<?php

namespace App\Access;

use App\Content\Trash;
use App\Models\User;
use App\Support\IntranetSettings;
use Illuminate\Support\Facades\Gate;

/** Was die Oberfläche der angemeldeten Person zeigt. Geprüft wird bei jeder Anfrage auf dem Server. */
final class Permissions
{
    public const ABILITIES = ['content.read', 'participation.write', 'content.create', 'content.write', 'resources.write', 'catalogs.write', 'apps.write', 'administration.access', 'users.manage', 'settings.write', 'archive.decide', 'trash.restore', 'trash.purge', 'persons.read_sensitive'];

    /** @return array<string, bool> */
    public static function map(User $user): array
    {
        $map = [];
        foreach (self::ABILITIES as $ability) {
            $map[$ability] = Gate::forUser($user)->allows($ability);
        }

        $map['trash.restore'] = Trash::allows($user);

        return $map;
    }

    /** @return array<string, bool> eingeschaltete Bereiche */
    public static function features(): array
    {
        $map = [];
        foreach (array_keys(IntranetSettings::FEATURES) as $feature) {
            $map[$feature] = IntranetSettings::enabled($feature);
        }

        return $map;
    }
}
