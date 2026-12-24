<?php

namespace App\Models;

use App\Models\Concerns\HasAudience;
use App\Support\Today;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Mitteilung: Entwurf ohne Zeitpunkt, geplant mit Zeitpunkt in der Zukunft.
 *
 * @property string $title
 * @property string $body
 * @property string|null $category_id
 * @property Category|null $category
 * @property string|null $created_by_id
 * @property User|null $author
 * @property bool $is_pinned
 * @property bool $needs_confirmation
 * @property Carbon|null $published_at
 * @property string|null $expires_on
 * @property string|null $source_module
 */
class Announcement extends TrashableModel
{
    use HasAudience;

    protected $table = 'announcements';

    /** @var array<string, mixed> */
    protected $attributes = ['lock_version' => 1, 'needs_confirmation' => false];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['audience' => 'array', 'is_pinned' => 'boolean', 'needs_confirmation' => 'boolean', 'published_at' => 'datetime'];
    }

    /** @param  Builder<static>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('published_at', '<=', now())->where(fn (Builder $q) => $q->whereNull('expires_on')->orWhere('expires_on', '>=', Today::date()));
    }

    /**
     * Entwürfe, geplante und abgelaufene Mitteilungen sehen nur die Verfasser:in und die Redaktion.
     *
     * @param  Builder<static>  $query
     */
    public function scopePublishedFor(Builder $query, User $user): void
    {
        if (! $user->can('content.write')) {
            $query->where(fn (Builder $q) => $q->where(fn (Builder $p) => $p->published())->orWhere('created_by_id', $user->id));
        }
    }

    /** @return 'draft'|'planned'|'published'|'expired' */
    public function state(): string
    {
        return match (true) {
            $this->published_at === null => 'draft',
            $this->published_at->isFuture() => 'planned',
            $this->expires_on !== null && $this->expires_on < Today::date() => 'expired',
            default => 'published',
        };
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }
}
