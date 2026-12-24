<?php

namespace App\Privacy;

use App\Models\User;
use EduKSX\Core\Erasure\ErasureRegister;

/**
 * Löschregister (DB-Standard B3): Was hier steht, verschwindet nach dem Zurückspielen einer Sicherung wieder, bevor die
 * Anwendung antwortet. Eingetragen sind nur Art, Kennung, Zeitpunkt und Grund.
 */
final class Erasure
{
    /** Tabellen, deren Einträge Personen nennen können; der Name der Tabelle ist die Art im Register. */
    private const TABLES = ['announcements', 'calendar_events', 'pins', 'pin_comments', 'polls', 'documents', 'handbook_pages', 'contacts', 'reservations'];

    /** Mit dem Konto verschwinden dieselben Einträge wie in App\Access\Accounts::delete(). */
    private const ACCOUNT = ['pin_comments.created_by_id', 'pins.created_by_id', 'reservations.user_id', 'announcement_confirmations.user_id', 'poll_participations.user_id', 'users.id'];

    public static function register(): void
    {
        ErasureRegister::targets('account', self::ACCOUNT);
        foreach (self::TABLES as $table) {
            ErasureRegister::targets($table, [$table.'.id']);
        }
    }

    /**
     * Vor dem Löschen aufrufen: Lässt sich das Register nicht schreiben, bleibt der Eintrag bestehen.
     *
     * @param  list<string>  $ids
     */
    public static function record(string $table, array $ids, string $reason): void
    {
        // Ohne Schlüssel (Entwicklung) gibt es kein Register; Administration › System weist darauf hin
        if (! in_array($table, self::TABLES, true) || ! ErasureRegister::enabled()) {
            return;
        }
        foreach ($ids as $id) {
            ErasureRegister::record($table, $id, $reason);
        }
    }

    public static function recordAccount(User $user): void
    {
        if (ErasureRegister::enabled()) {
            ErasureRegister::record('account', $user->id, 'request');
        }
    }
}
