<?php

namespace App\Models;

use App\Models\Concerns\HasAudience;
use App\Support\Today;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Umfrage. Anonym heisst: Es gibt keine Verbindung zwischen Person und Antwort, nur Summen.
 *
 * @property string $title
 * @property string|null $description
 * @property bool $is_multiple
 * @property bool $is_anonymous
 * @property string $closes_on
 * @property Carbon|null $closed_at
 * @property Collection<int, PollOption> $options
 * @property Collection<int, PollParticipation> $participations
 */
class Poll extends TrashableModel
{
    use HasAudience;

    protected $table = 'polls';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['audience' => 'array', 'is_multiple' => 'boolean', 'is_anonymous' => 'boolean', 'closed_at' => 'datetime'];
    }

    /** Anonyme Ergebnisse erscheinen erst ab so vielen Stimmen (Schutz vor Rückschlüssen). */
    public const MINIMUM = 3;

    /** @param  Builder<static>  $query */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('closed_at')->where('closes_on', '>=', Today::date());
    }

    public function isOpen(): bool
    {
        return $this->closed_at === null && $this->closes_on >= Today::date();
    }

    /** @return HasMany<PollOption, $this> */
    public function options(): HasMany
    {
        return $this->hasMany(PollOption::class, 'poll_id')->orderBy('position');
    }

    /** @return HasMany<PollParticipation, $this> */
    public function participations(): HasMany
    {
        return $this->hasMany(PollParticipation::class, 'poll_id');
    }
}
