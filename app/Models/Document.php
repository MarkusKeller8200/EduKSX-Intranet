<?php

namespace App\Models;

use App\Models\Concerns\HasAudience;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Dokument (Datei) oder Link. Dateien liegen ausserhalb des Webordners.
 *
 * @property string $title
 * @property string|null $description
 * @property string|null $category_id
 * @property Category|null $category
 * @property string $kind
 * @property bool $is_template
 * @property string|null $url
 * @property string|null $file_path
 * @property string|null $file_name
 * @property string|null $file_type
 * @property int|null $file_size
 */
class Document extends TrashableModel
{
    use HasAudience;

    protected $table = 'documents';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['audience' => 'array', 'is_template' => 'boolean', 'file_size' => 'integer'];
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }
}
