<?php

namespace App\Models;

/**
 * Antwort einer Umfrage mit der Summe der Stimmen.
 *
 * @property string $poll_id
 * @property string $label
 * @property int $position
 * @property int $vote_count
 */
class PollOption extends IntranetModel
{
    protected $table = 'poll_options';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['position' => 'integer', 'vote_count' => 'integer'];
    }
}
