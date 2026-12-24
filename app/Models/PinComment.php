<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Kommentar zu einem Beitrag der Pinnwand.
 *
 * @property string $pin_id
 * @property string $body
 * @property string|null $created_by_id
 * @property User|null $author
 */
class PinComment extends IntranetModel
{
    protected $table = 'pin_comments';

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    /** @return BelongsTo<Pin, $this> */
    public function pin(): BelongsTo
    {
        return $this->belongsTo(Pin::class, 'pin_id');
    }
}
