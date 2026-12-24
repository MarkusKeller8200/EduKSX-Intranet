<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * Hauptobjekt mit Papierkorb (DB-Standard B3): Gelöschtes bleibt bis zum Ablauf der Frist wiederherstellbar. Endgültig
 * löscht nur App\Privacy\Purge, denn dabei verschwinden auch Unterdaten, Datei und Historie.
 *
 * @property Carbon|null $deleted_at
 * @property string|null $deleted_by_id
 * @property User|null $deletedBy
 */
abstract class TrashableModel extends IntranetModel
{
    use SoftDeletes;

    protected static function booted(): void
    {
        parent::booted();
        static::restoring(function (self $model): void {
            $model->setAttribute('deleted_by_id', null);
        });
    }

    /** @return BelongsTo<User, $this> */
    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by_id');
    }

    /** Bearbeitungsstand und Änderungszeit bleiben, wie sie beim Löschen waren (API-Standard B4). */
    protected function runSoftDelete(): void
    {
        $this->forceFill(['deleted_at' => $this->freshTimestamp(), 'deleted_by_id' => Auth::id()]);
        $values = array_intersect_key($this->getAttributes(), ['deleted_at' => true, 'deleted_by_id' => true]);
        $this->setKeysForSaveQuery($this->newModelQuery())->toBase()->update($values);
        $this->syncOriginalAttributes(array_keys($values));
        $this->fireModelEvent('trashed', false);
    }
}
