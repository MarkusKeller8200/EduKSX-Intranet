<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\TracksEditor;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Bestätigung «Gelesen» zu einer Weisung. Ohne Änderungsverlauf: Die Zeile ist selbst der Nachweis und verschwindet
 * mit der Mitteilung oder dem Konto ohne Spur (Datenminimierung).
 *
 * @property string $id
 * @property string $announcement_id
 * @property string $user_id
 * @property Carbon|null $created_at
 */
class AnnouncementConfirmation extends Model
{
    use BelongsToOrganization, HasUuids, TracksEditor;

    protected $table = 'announcement_confirmations';

    protected $guarded = [];
}
