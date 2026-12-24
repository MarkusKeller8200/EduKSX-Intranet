<?php

namespace App\Privacy;

use EduKSX\Core\Data\DataChanges;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Endgültig löschen (DB-Standard B3): Eintrag, Unterdaten, Datei und Historie verschwinden, im Löschregister bleibt die Kennung. */
final class Purge
{
    /** Tabelle → Unterdaten mit ihrem Fremdschlüssel; die Zeilen löscht die Datenbank, ihre Historie dieser Code. */
    private const CHILDREN = [
        'announcements' => ['announcement_confirmations' => 'announcement_id'],
        'pins' => ['pin_comments' => 'pin_id'],
        'polls' => ['poll_options' => 'poll_id', 'poll_participations' => 'poll_id'],
        'handbook_pages' => ['handbook_versions' => 'page_id'],
        'resources' => ['reservations' => 'resource_id'],
    ];

    /**
     * @param  list<string>  $ids  Kennungen der laufenden Organisation
     * @param  string|null  $reason  Grund für das Löschregister; null = anderweitig eingetragen
     */
    public static function entries(string $table, array $ids, ?string $reason = null): void
    {
        DB::transaction(function () use ($table, $ids, $reason): void {
            foreach (array_chunk($ids, 500) as $part) {
                if ($reason !== null) {
                    Erasure::record($table, $part, $reason);
                }
                foreach (self::CHILDREN[$table] ?? [] as $child => $key) {
                    self::forget($child, array_values(DB::table($child)->whereIn($key, $part)->pluck('id')->map(strval(...))->all()));
                }
                if ($table === 'handbook_pages') {
                    // Unterseiten können selbst noch im Papierkorb liegen
                    DB::table($table)->whereIn('parent_id', $part)->update(['parent_id' => null]);
                }
                $files = $table === 'documents' ? DB::table($table)->whereIn('id', $part)->whereNotNull('file_path')->pluck('file_path')->all() : [];
                self::forget($table, $part);
                DB::table($table)->whereIn('id', $part)->delete();
                if ($files !== []) {
                    DB::afterCommit(fn () => Storage::delete($files));
                }
            }
        });
    }

    /** @param  list<string>  $ids */
    private static function forget(string $table, array $ids): void
    {
        foreach (array_chunk($ids, 500) as $part) {
            DB::table(DataChanges::table())->where('subject_type', $table)->whereIn('subject_id', $part)->delete();
        }
    }
}
