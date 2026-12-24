<?php

namespace App\Access;

use App\Models\AnnouncementConfirmation;
use App\Models\Pin;
use App\Models\PinComment;
use App\Models\PollParticipation;
use App\Models\Reservation;
use App\Models\User;
use App\Privacy\Erasure;
use App\Privacy\Purge;
use App\Support\Organization;
use EduKSX\Core\Auth\PasswordRules;
use EduKSX\Core\Data\Actor;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Lokale Konten verwalten, für Administration und Befehlszeile. Passwörter entstehen zufällig und erscheinen nur einmal. */
final class Accounts
{
    /**
     * @param  list<string>  $groups
     * @return array{user: User, password: string}
     */
    public function create(string $name, string $email, string $role, array $groups): array
    {
        $password = $this->password();
        $user = User::query()->create(['organization_id' => Organization::id(), 'name' => $name, 'email' => Str::lower(trim($email)), 'password' => $password, 'role' => $role, 'groups' => $groups]);
        $this->log('account.created', $user, ['role' => $role]);

        return ['user' => $user, 'password' => $password];
    }

    /** @param  list<string>  $groups */
    public function update(User $user, string $name, string $role, array $groups): void
    {
        if ($user->role === 'admin' && $role !== 'admin') {
            $this->keepAdministrator($user);
        }
        $previous = $user->role;
        $user->fill(['name' => $name, 'role' => $role, 'groups' => $groups])->save();
        $this->log('roles.changed', $user, ['from' => $previous, 'to' => $role]);
    }

    /** Eigenes Passwort der Person; andere Sitzungen enden, die laufende erneuert der Controller. */
    public function changePassword(User $user, string $password): void
    {
        $user->forceFill(['password' => $password, 'password_is_temporary' => false])->save();
        $this->endSessions($user);
        $this->log('password.changed', $user);
    }

    /** Geheimer Teil der Adresse zum Abonnieren; erscheint nur einmal, eine frühere Adresse gilt nicht mehr. */
    public function createCalendarToken(User $user): string
    {
        $token = Str::random(40);
        $user->forceFill(['calendar_token_hash' => hash('sha256', $token)])->save();
        $this->log('calendar.subscribed', $user);

        return $token;
    }

    public function removeCalendarToken(User $user): void
    {
        $user->forceFill(['calendar_token_hash' => null])->save();
        $this->log('calendar.unsubscribed', $user);
    }

    /** Neues Passwort; der zweite Faktor wird beim nächsten Anmelden neu eingerichtet und alle Sitzungen enden. */
    public function reset(User $user): string
    {
        $password = $this->password();
        $user->forceFill(['password' => $password, 'password_is_temporary' => true, 'two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null, 'two_factor_last_step' => null, 'calendar_token_hash' => null, 'disabled_at' => null])->save();
        $this->endSessions($user);
        $this->log('password.reset', $user);
        $this->log('mfa.reset', $user);

        return $password;
    }

    public function lock(User $user): void
    {
        if ((string) Auth::id() === $user->id) {
            throw ValidationException::withMessages(['action' => 'Das eigene Konto lässt sich nicht sperren.']);
        }
        $this->keepAdministrator($user);
        $user->forceFill(['disabled_at' => now()])->save();
        $this->endSessions($user);
        $this->log('account.locked', $user);
    }

    public function unlock(User $user): void
    {
        $user->forceFill(['disabled_at' => null])->save();
        $this->log('account.unlocked', $user);
    }

    /** Austritt: erst sperren, dann löschen. Eigene Beiträge, Reservationen und Teilnahmen gehen mit; Inhalte der Schule bleiben. */
    public function delete(User $user): void
    {
        if ($user->isActive()) {
            throw ValidationException::withMessages(['action' => 'Bitte das Konto zuerst sperren.']);
        }
        DB::transaction(function () use ($user): void {
            Erasure::recordAccount($user);
            // auch aus dem Papierkorb; im Löschregister steht dafür das Konto
            Purge::entries('pin_comments', array_values(PinComment::query()->where('created_by_id', $user->id)->pluck('id')->all()));
            Purge::entries('pins', array_values(Pin::withTrashed()->where('created_by_id', $user->id)->pluck('id')->all()));
            Purge::entries('reservations', array_values(Reservation::query()->where('user_id', $user->id)->pluck('id')->all()));
            AnnouncementConfirmation::query()->where('user_id', $user->id)->delete();
            PollParticipation::query()->where('user_id', $user->id)->delete();
            $user->delete();
        });
        $this->log('account.deleted', $user);
    }

    private function keepAdministrator(User $user): void
    {
        if ($user->role === 'admin' && ! User::query()->where('organization_id', $user->organization_id)->where('role', 'admin')->whereNull('disabled_at')->whereKeyNot($user->id)->exists()) {
            throw ValidationException::withMessages(['action' => 'Mindestens ein aktives Konto braucht die Rolle Administration.']);
        }
    }

    private function endSessions(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::table((string) config('session.table'))->where('user_id', $user->id)->delete();
        }
    }

    /** @param  array<string, mixed>  $details */
    private function log(string $action, User $user, array $details = []): void
    {
        SecurityLog::step($action, ['type' => 'account', 'id' => $user->id], 'ok', $user->organization_id, $details, null, Auth::id() === null ? null : new Actor('user', (string) Auth::id()));
    }

    private function password(): string
    {
        do {
            $password = Str::password(20, true, true, false);
        } while (PasswordRules::isBlocked($password));

        return $password;
    }
}
