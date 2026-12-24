<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\TracksEditor;
use App\Privacy\Erasure;
use EduKSX\Core\Data\RecordsDataChanges;
use EduKSX\Core\Eloquent\OptimisticLocking;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Basis der Fachdaten: UUID, Mandant, Bearbeitungsstand und Historie (DB-Standard A3a, A6, A7).
 *
 * @property string $id
 * @property string $organization_id
 * @property string|null $created_by_id
 * @property int $lock_version
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
abstract class IntranetModel extends Model
{
    use BelongsToOrganization, HasUuids, OptimisticLocking, RecordsDataChanges, TracksEditor;

    protected $guarded = [];

    /** @var array<string, mixed> */
    protected $attributes = ['lock_version' => 1];

    protected static function booted(): void
    {
        static::deleting(function (self $model): void {
            // Erst die endgültige Löschung gehört ins Löschregister, nicht der Weg in den Papierkorb
            if (! $model instanceof TrashableModel || $model->isForceDeleting()) {
                Erasure::record($model->getTable(), [$model->id], 'request');
            }
        });
    }

    /** Eigene Beiträge ändert die Person selbst, fremde nur die Redaktion. */
    public function isEditableBy(User $user): bool
    {
        return $this->created_by_id === $user->id || $user->can('content.write');
    }

    public function assertEditableBy(User $user): void
    {
        if (! $this->isEditableBy($user)) {
            throw new AuthorizationException('Diesen Beitrag kann nur ändern, wer ihn verfasst hat, oder die Redaktion.');
        }
    }
}
