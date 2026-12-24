<?php

namespace App\Models;

/**
 * Teilnahme an einer Umfrage; option_ids nur bei namentlichen Umfragen.
 *
 * @property string $poll_id
 * @property string $user_id
 * @property list<string>|null $option_ids
 */
class PollParticipation extends IntranetModel
{
    protected $table = 'poll_participations';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['option_ids' => 'array'];
    }
}
