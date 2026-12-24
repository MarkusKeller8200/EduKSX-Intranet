<?php

namespace App\Models;

use App\Models\Concerns\HasAudience;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Termin der Schule. Mit external_id stammt er aus EduKSX-Planner und ist hier nur lesbar.
 *
 * @property string $title
 * @property string|null $description
 * @property string|null $place
 * @property string|null $category_id
 * @property Category|null $category
 * @property string $starts_on
 * @property string $ends_on
 * @property string|null $start_time
 * @property string|null $end_time
 * @property string|null $external_id
 */
class CalendarEvent extends TrashableModel
{
    use HasAudience;

    protected $table = 'calendar_events';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['audience' => 'array'];
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }
}
