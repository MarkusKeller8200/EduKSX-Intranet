<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Beitrag an der Pinnwand; verschwindet nach dem Ablaufdatum.
 *
 * @property string $title
 * @property string $body
 * @property string|null $category_id
 * @property Category|null $category
 * @property string|null $location_id
 * @property Location|null $location
 * @property string|null $created_by_id
 * @property User|null $author
 * @property string $expires_on
 * @property Collection<int, PinComment> $comments
 */
class Pin extends TrashableModel
{
    protected $table = 'pins';

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /** @return BelongsTo<Location, $this> */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    /** @return HasMany<PinComment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(PinComment::class, 'pin_id')->orderBy('created_at');
    }
}
