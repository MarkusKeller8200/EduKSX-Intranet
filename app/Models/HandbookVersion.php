<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Frühere Fassung einer Handbuchseite, unveränderlich.
 *
 * @property string $page_id
 * @property int $version_number
 * @property string $title
 * @property string $body
 * @property string|null $change_note
 * @property string|null $created_by_id
 * @property User|null $author
 */
class HandbookVersion extends IntranetModel
{
    protected $table = 'handbook_versions';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['version_number' => 'integer'];
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }
}
