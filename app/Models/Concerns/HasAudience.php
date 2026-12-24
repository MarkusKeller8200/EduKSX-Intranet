<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Zielgruppe eines Inhalts: Liste von Gruppenkürzeln, leer = alle. Wer Inhalte pflegt, sieht alles.
 *
 * @property list<string> $audience
 */
trait HasAudience
{
    /** @param  Builder<static>  $query */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->can('content.write')) {
            return;
        }
        $query->where(function (Builder $q) use ($user): void {
            $q->whereJsonLength('audience', 0);
            foreach ($user->groups as $group) {
                $q->orWhereJsonContains('audience', $group);
            }
        });
    }
}
