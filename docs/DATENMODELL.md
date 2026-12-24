# Datenmodell – EduKSX-Intranet

Massgebend sind die Migrationen in `database/migrations/`. Datenklasse und Bezeichnung jeder Spalte stehen in
`app/Data/Dictionary.php`; ein Test vergleicht sie mit der Datenbank.

## Regeln für alle Fachtabellen

- UUID als Schlüssel, `organization_id` in jeder Zeile. Der globale Filter im Modell trennt die Organisationen.
- `lock_version` gegen gleichzeitiges Überschreiben: Wer einen veralteten Stand speichert, erhält einen Hinweis.
- CHECK-Regeln für alle festen Wertelisten, auf SQLite und PostgreSQL gleich (`StrictSchema::harden`).
- Änderungen stehen in `data_changes` (wer, wann, alt, neu) und verschwinden mit der endgültigen Löschung des Eintrags.
- `deleted_at`, `deleted_by_id` bei Hauptobjekten (`App\Models\TrashableModel`): im Papierkorb. Der globale Filter blendet sie aus;
  `DB::table()` sieht sie. Eindeutige Namen gelten nur unter den vorhandenen Einträgen. Endgültig löscht nur `App\Privacy\Purge`.
- `audience`: Gruppen, die einen Inhalt sehen; leer heisst alle. Geprüft wird auf dem Server (`App\Models\Concerns`).

## Tabellen

| Tabelle | Zweck | Datenklasse | Löschfrist (Vorgabe) |
| --- | --- | --- | --- |
| `audience_groups`, `categories`, `locations` | Gruppen, Kategorien mit Farbe, Standorte | intern | bleibt |
| `announcements` | Mitteilungen mit Zielgruppe, Anheften, Start und Ende | intern (Verfasser:in: Personendaten) | 365 Tage nach Veröffentlichung, dann Archivangebot und Entscheid |
| `announcement_confirmations` | Bestätigung «Gelesen» je Konto und Weisung, ohne Änderungsverlauf | vertraulich (Personendaten) | mit dem Archivangebot, der Mitteilung oder dem Konto |
| `calendar_events` | Termine, eigene und solche aus EduKSX-Planner (`external_id`) | intern | 365 Tage nach dem Termin |
| `pins`, `pin_comments` | Pinnwand und Kommentare | intern (Personendaten) | 30 Tage nach Ablauf |
| `polls`, `poll_options`, `poll_participations` | Umfragen, Summe je Antwort, Teilnahme je Konto | vertraulich (Personendaten) | 365 Tage nach Schluss |
| `documents` | Dateien und Links; die Datei liegt in `storage/app/private` | intern | bleibt, von Hand |
| `handbook_pages`, `handbook_versions` | Handbuch mit allen Fassungen | intern | bleibt, von Hand |
| `contacts` | Personen, Stellen und Notfallnummern | intern (Personendaten) | bleibt, von Hand |
| `resources` | Räume und Geräte (Modell `Bookable`) | intern | bleibt |
| `reservations` | Reservationen und Anfragen | intern (Personendaten); Zweck vertraulich | 365 Tage nach Ende |
| `apps` | Fachanwendungen (nur Adressen, keine Zugangsdaten) | intern | bleibt |
| `modules` | verbundene EduKSX-Module mit Menü aus dem Steckbrief | intern | bleibt |
| `users` | lokale Konten mit Rolle und Gruppen, Zeitpunkt «Glocke gesehen», Hash der Adresse des Kalender-Abos | vertraulich (Personendaten) | von Hand durch die Administration |
| `archive_offers` | Archivangebote; das Paket liegt bis zum Entscheid in `storage/app/private/archivangebote` | vertraulich (Paket: Personendaten) | Paket mit dem Entscheid, Eintrag bleibt als Nachweis |
| `service_accounts` und Tokens | Zugänge anderer Module, Token nur als Hash | intern | von Hand |
| `security_events`, `data_changes`, `settings` und weitere aus `eduksx/core` | Sicherheitsprotokoll, Änderungen, Einstellungen | vertraulich | nach Vorgabe des Core |

Die Fristen stehen unter Administration › Einstellungen. `intranet:aufraeumen` löscht täglich, leert den Papierkorb
(30 Tage nach dem Löschen) und bietet Mitteilungen an.
Endgültig Gelöschtes steht mit Art, Kennung, Zeitpunkt und Grund im Löschregister (`App\Privacy\Erasure`), ausserhalb der Datenbank.

## Besonderheiten

| Punkt | Umsetzung | Grund | Status |
| --- | --- | --- | --- |
| Anonyme Umfrage | `poll_participations` ohne Antwort, Summe in `poll_options.vote_count` | Wer wie gestimmt hat, ist nirgends gespeichert | Im Test |
| Lesebestätigung | nur bei Weisungen und nur der Klick auf «Gelesen»; das Öffnen speichert nichts, die Glocke kennt je Konto einen Zeitpunkt | keine Überwachung (Konzept E4) | Im Test |
| Doppelte Reservation | Prüfung in einer Transaktion mit Sperre auf dem Raum bzw. Gerät | zwei gleichzeitige Reservationen | Im Test |
