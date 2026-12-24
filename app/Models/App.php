<?php

namespace App\Models;

use App\Models\Concerns\HasAudience;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Fachanwendung: Verweis mit Zielgruppe, ohne Zugangsdaten.
 *
 * @property string $name
 * @property string|null $description
 * @property string $url
 * @property string|null $category_id
 * @property Category|null $category
 * @property string $open_mode
 * @property bool $is_active
 * @property int $position
 */
class App extends TrashableModel
{
    use HasAudience;

    protected $table = 'apps';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['audience' => 'array', 'is_active' => 'boolean', 'position' => 'integer'];
    }

    public const MODES = ['tab' => 'in neuem Tab', 'embed' => 'im Intranet', 'both' => 'beides'];

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }
}
