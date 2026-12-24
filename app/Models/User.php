<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\TracksEditor;
use Database\Factories\UserFactory;
use EduKSX\Core\Data\RecordsDataChanges;
use EduKSX\Core\Eloquent\OptimisticLocking;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;

/**
 * Lokales Konto mit Pflicht zum zweiten Faktor. Die Rolle regelt den Zugriff auf die Software (reader, editor, admin), die
 * Gruppen (z. B. Lehrpersonen), welche Inhalte für die Person bestimmt sind; beides vergibt die Administration.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property bool $password_is_temporary
 * @property string $role
 * @property list<string> $groups
 * @property Carbon|null $notifications_seen_at
 * @property string|null $two_factor_secret
 * @property list<string>|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property int|null $two_factor_last_step
 * @property string|null $calendar_token_hash
 * @property string|null $last_login_on
 * @property Carbon|null $disabled_at
 * @property int $lock_version
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use BelongsToOrganization, HasFactory, HasUuids, OptimisticLocking, RecordsDataChanges, TracksEditor;

    public const ROLES = ['reader' => 'Mitarbeitende', 'editor' => 'Redaktion', 'admin' => 'Administration'];

    protected $guarded = ['id'];

    /** @var list<string> */
    protected $hidden = ['password', 'two_factor_secret', 'two_factor_recovery_codes', 'calendar_token_hash', 'remember_token'];

    /** @var array<string, mixed> */
    protected $attributes = ['groups' => '[]', 'password_is_temporary' => true, 'lock_version' => 1];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'password_is_temporary' => 'boolean',
            'groups' => 'array',
            'notifications_seen_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_last_step' => 'integer',
            'disabled_at' => 'datetime',
        ];
    }

    public function hasTwoFactor(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    public function isActive(): bool
    {
        return $this->disabled_at === null;
    }

    /** @return list<string> Rollen für die Rechteprüfung */
    public function roleNames(): array
    {
        return $this->isActive() ? [$this->role] : [];
    }

    /** Keine «Angemeldet bleiben»-Funktion: der zweite Faktor gilt je Sitzung. */
    public function getRememberTokenName(): string
    {
        return '';
    }
}
