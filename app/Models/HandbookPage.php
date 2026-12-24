<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Seite des Handbuchs; Kapitel entstehen durch untergeordnete Seiten.
 *
 * @property string|null $parent_id
 * @property string $title
 * @property string $body
 * @property int $position
 * @property string|null $responsible
 * @property string|null $review_on
 * @property int $version_number
 */
class HandbookPage extends TrashableModel
{
    protected $table = 'handbook_pages';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['position' => 'integer', 'version_number' => 'integer'];
    }

    /** @return HasMany<HandbookVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(HandbookVersion::class, 'page_id')->orderByDesc('version_number');
    }
}
