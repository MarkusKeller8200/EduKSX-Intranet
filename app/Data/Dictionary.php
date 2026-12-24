<?php

namespace App\Data;

use App\Content\Trash;
use EduKSX\Core\Data\DataClass;
use EduKSX\Core\Data\DataClasses;
use EduKSX\Core\Data\Descriptions;
use EduKSX\Core\Database\TableKind;
use EduKSX\Core\Database\TableKinds;

/**
 * Datenwörterbuch: je Tabelle Art und Zweck, je Spalte Begriff und Datenklasse (DB-Standard A3a, A8, B2). Hieraus entstehen
 * die Kommentare in PostgreSQL, die Maskierung der Historie, das Datenverzeichnis und die Konformitätstests.
 */
final class Dictionary
{
    private const STANDARD = ['id', 'organization_id', 'lock_version', 'created_at', 'updated_at', 'created_by_id', 'updated_by_id'];

    /** @var array<string, array{kind: TableKind, immutable?: bool, about: array{0: string, 1: string, 2: string}, columns: array<string, array{0: string, 1: DataClass, 2?: string}>}> */
    private const TABLES = [
        'users' => [
            'kind' => TableKind::Main,
            'about' => ['Konten', 'Personen mit Zugang zu EduKSX-Intranet', 'Anmeldung, Rolle und Gruppen'],
            'columns' => [
                'name' => ['Name', DataClass::Personal],
                'email' => ['E-Mail-Adresse (Anmeldename)', DataClass::Personal],
                'password' => ['Passwort als Hash', DataClass::Secret],
                'password_is_temporary' => ['Einmal-Passwort, beim ersten Anmelden zu ersetzen', DataClass::Internal],
                'role' => ['Rolle in der Software', DataClass::Internal],
                'groups' => ['Gruppen', DataClass::Personal, 'Bestimmen, welche Inhalte die Person sieht'],
                'notifications_seen_at' => ['Glocke zuletzt geöffnet', DataClass::Personal, 'Nur der Zeitpunkt, keine gelesenen Inhalte'],
                'two_factor_secret' => ['Schlüssel des zweiten Faktors, verschlüsselt', DataClass::Secret],
                'two_factor_recovery_codes' => ['Wiederherstellungscodes als Hash, verschlüsselt', DataClass::Secret],
                'two_factor_confirmed_at' => ['Zweiter Faktor bestätigt am', DataClass::Internal],
                'two_factor_last_step' => ['Zuletzt verwendeter Zeitschritt', DataClass::Secret, 'Verhindert die doppelte Verwendung eines Codes'],
                'calendar_token_hash' => ['Geheime Adresse des Kalender-Abos als Hash', DataClass::Secret, 'Leer = kein Abo'],
                'last_login_on' => ['Letzte Anmeldung (Tag)', DataClass::Personal],
                'disabled_at' => ['Gesperrt am', DataClass::Internal],
            ],
        ],
        'audience_groups' => [
            'kind' => TableKind::Organization,
            'about' => ['Gruppen', 'Gruppen von Mitarbeitenden, z. B. Lehrpersonen', 'Zielgruppen von Inhalten'],
            'columns' => [
                'code' => ['Kürzel', DataClass::Internal],
                'name' => ['Bezeichnung', DataClass::Internal],
                'position' => ['Reihenfolge', DataClass::Internal],
                'is_active' => ['Aktiv', DataClass::Internal],
            ],
        ],
        'categories' => [
            'kind' => TableKind::Organization,
            'about' => ['Kategorien', 'Kategorien je Bereich mit Farbe', 'Ordnen und Filtern'],
            'columns' => [
                'area' => ['Bereich', DataClass::Internal],
                'name' => ['Bezeichnung', DataClass::Internal],
                'color' => ['Farbe', DataClass::Internal],
                'position' => ['Reihenfolge', DataClass::Internal],
            ],
        ],
        'locations' => [
            'kind' => TableKind::Organization,
            'about' => ['Standorte', 'Schulhäuser und weitere Standorte', 'Filter in Verzeichnis, Pinnwand und Reservationen'],
            'columns' => [
                'name' => ['Bezeichnung', DataClass::Internal],
                'address' => ['Adresse', DataClass::Internal],
                'position' => ['Reihenfolge', DataClass::Internal],
            ],
        ],
        'announcements' => [
            'kind' => TableKind::Organization,
            'about' => ['Mitteilungen', 'Mitteilungen der Redaktion', 'Information der Mitarbeitenden'],
            'columns' => [
                'title' => ['Titel', DataClass::Internal],
                'body' => ['Text', DataClass::Personal, 'Kann Namen enthalten'],
                'category_id' => ['Kategorie', DataClass::Internal],
                'audience' => ['Zielgruppen', DataClass::Internal, 'Leer = alle'],
                'is_pinned' => ['Angeheftet', DataClass::Internal],
                'needs_confirmation' => ['Weisung', DataClass::Internal, 'Verlangt eine Bestätigung'],
                'published_at' => ['Veröffentlicht ab', DataClass::Internal, 'Leer = Entwurf'],
                'expires_on' => ['Sichtbar bis', DataClass::Internal],
                'source_module' => ['Meldendes Modul', DataClass::Internal],
            ],
        ],
        'announcement_confirmations' => [
            'kind' => TableKind::Organization,
            'about' => ['Bestätigungen zu Weisungen', 'Wer eine Weisung mit «Gelesen» bestätigt hat', 'Nachweis der Kenntnisnahme'],
            'columns' => [
                'announcement_id' => ['Mitteilung', DataClass::Internal],
                'user_id' => ['Konto', DataClass::Personal],
            ],
        ],
        'calendar_events' => [
            'kind' => TableKind::Organization,
            'about' => ['Termine', 'Termine der Schule', 'Kalender im Intranet'],
            'columns' => [
                'title' => ['Bezeichnung', DataClass::Internal],
                'description' => ['Beschreibung', DataClass::Personal, 'Kann Namen enthalten'],
                'place' => ['Ort', DataClass::Internal],
                'category_id' => ['Kategorie', DataClass::Internal],
                'audience' => ['Zielgruppen', DataClass::Internal, 'Leer = alle'],
                'starts_on' => ['Erster Tag', DataClass::Internal],
                'ends_on' => ['Letzter Tag', DataClass::Internal],
                'start_time' => ['Beginn', DataClass::Internal],
                'end_time' => ['Ende', DataClass::Internal],
                'external_id' => ['Kennung in EduKSX-Planner', DataClass::Internal, 'Gesetzt = nur lesbar'],
            ],
        ],
        'pins' => [
            'kind' => TableKind::Organization,
            'about' => ['Pinnwand', 'Beiträge von Mitarbeitenden', 'Austausch unter Mitarbeitenden'],
            'columns' => [
                'title' => ['Titel', DataClass::Personal],
                'body' => ['Text', DataClass::Personal],
                'category_id' => ['Kategorie', DataClass::Internal],
                'location_id' => ['Standort', DataClass::Internal],
                'expires_on' => ['Sichtbar bis', DataClass::Internal],
            ],
        ],
        'pin_comments' => [
            'kind' => TableKind::Organization,
            'about' => ['Kommentare der Pinnwand', 'Antworten auf Beiträge', 'Austausch unter Mitarbeitenden'],
            'columns' => [
                'pin_id' => ['Beitrag', DataClass::Internal],
                'body' => ['Text', DataClass::Personal],
            ],
        ],
        'polls' => [
            'kind' => TableKind::Organization,
            'about' => ['Umfragen', 'Umfragen unter Mitarbeitenden', 'Meinungen einholen'],
            'columns' => [
                'title' => ['Frage', DataClass::Internal],
                'description' => ['Erläuterung', DataClass::Internal],
                'audience' => ['Zielgruppen', DataClass::Internal, 'Leer = alle'],
                'is_multiple' => ['Mehrere Antworten', DataClass::Internal],
                'is_anonymous' => ['Anonym', DataClass::Internal, 'Antworten nur als Summe'],
                'closes_on' => ['Letzter Tag', DataClass::Internal],
                'closed_at' => ['Vorzeitig geschlossen am', DataClass::Internal],
            ],
        ],
        'poll_options' => [
            'kind' => TableKind::Organization,
            'about' => ['Antworten der Umfragen', 'Mögliche Antworten mit Summe der Stimmen', 'Auswertung'],
            'columns' => [
                'poll_id' => ['Umfrage', DataClass::Internal],
                'label' => ['Antwort', DataClass::Internal],
                'position' => ['Reihenfolge', DataClass::Internal],
                'vote_count' => ['Stimmen', DataClass::Internal],
            ],
        ],
        'poll_participations' => [
            'kind' => TableKind::Organization,
            'about' => ['Teilnahmen an Umfragen', 'Wer teilgenommen hat', 'Verhindert doppelte Stimmen'],
            'columns' => [
                'poll_id' => ['Umfrage', DataClass::Internal],
                'user_id' => ['Konto', DataClass::Personal],
                'option_ids' => ['Gewählte Antworten', DataClass::Personal, 'Nur bei namentlichen Umfragen, sonst leer'],
            ],
        ],
        'documents' => [
            'kind' => TableKind::Organization,
            'about' => ['Dokumente', 'Dateien und Links der Schule', 'Gemeinsame Ablage'],
            'columns' => [
                'title' => ['Bezeichnung', DataClass::Internal],
                'description' => ['Beschreibung', DataClass::Internal],
                'category_id' => ['Kategorie', DataClass::Internal],
                'audience' => ['Zielgruppen', DataClass::Internal, 'Leer = alle'],
                'kind' => ['Art', DataClass::Internal],
                'is_template' => ['Vorlage', DataClass::Internal],
                'url' => ['Adresse', DataClass::Internal],
                'file_path' => ['Ablageort', DataClass::Internal, 'Zufälliger Name ausserhalb des Webordners'],
                'file_name' => ['Dateiname', DataClass::Internal],
                'file_type' => ['Dateityp', DataClass::Internal],
                'file_size' => ['Grösse in Bytes', DataClass::Internal],
            ],
        ],
        'handbook_pages' => [
            'kind' => TableKind::Organization,
            'about' => ['Handbuch', 'Seiten des Handbuchs, gültige Fassung', 'Wissen der Schule'],
            'columns' => [
                'parent_id' => ['Übergeordnete Seite', DataClass::Internal],
                'title' => ['Titel', DataClass::Internal],
                'body' => ['Text', DataClass::Personal, 'Kann Namen enthalten'],
                'position' => ['Reihenfolge', DataClass::Internal],
                'responsible' => ['Zuständige Stelle', DataClass::Internal, 'Funktion, keine Person'],
                'review_on' => ['Nächste Prüfung', DataClass::Internal],
                'version_number' => ['Fassung', DataClass::Internal],
            ],
        ],
        'handbook_versions' => [
            'kind' => TableKind::Organization, 'immutable' => true,
            'about' => ['Fassungen des Handbuchs', 'Alle Fassungen, unveränderlich', 'Nachvollziehbarkeit'],
            'columns' => [
                'page_id' => ['Seite', DataClass::Internal],
                'version_number' => ['Fassung', DataClass::Internal],
                'title' => ['Titel', DataClass::Internal],
                'body' => ['Text', DataClass::Personal, 'Kann Namen enthalten'],
                'change_note' => ['Grund der Änderung', DataClass::Internal],
            ],
        ],
        'contacts' => [
            'kind' => TableKind::Organization,
            'about' => ['Verzeichnis', 'Personen, Stellen und Notfallnummern', 'Erreichbarkeit'],
            'columns' => [
                'kind' => ['Art', DataClass::Internal],
                'name' => ['Name', DataClass::Personal],
                'function_title' => ['Funktion', DataClass::Personal],
                'email' => ['E-Mail', DataClass::Personal],
                'phone' => ['Telefon', DataClass::Personal],
                'mobile' => ['Mobiltelefon', DataClass::Personal],
                'note' => ['Bemerkung', DataClass::Personal],
                'groups' => ['Gruppen', DataClass::Personal],
                'location_id' => ['Standort', DataClass::Internal],
                'position' => ['Reihenfolge', DataClass::Internal],
            ],
        ],
        'resources' => [
            'kind' => TableKind::Organization,
            'about' => ['Räume und Geräte', 'Was sich reservieren lässt', 'Reservationen'],
            'columns' => [
                'kind' => ['Art', DataClass::Internal],
                'name' => ['Bezeichnung', DataClass::Internal],
                'description' => ['Beschreibung', DataClass::Internal],
                'capacity' => ['Plätze', DataClass::Internal],
                'location_id' => ['Standort', DataClass::Internal],
                'needs_approval' => ['Freigabe nötig', DataClass::Internal],
                'is_active' => ['Aktiv', DataClass::Internal],
            ],
        ],
        'reservations' => [
            'kind' => TableKind::Organization,
            'about' => ['Reservationen', 'Belegung von Räumen und Geräten', 'Doppelbelegung verhindern'],
            'columns' => [
                'resource_id' => ['Raum oder Gerät', DataClass::Internal],
                'user_id' => ['Konto', DataClass::Personal],
                'series_id' => ['Serie', DataClass::Internal],
                'starts_at' => ['Beginn', DataClass::Personal],
                'ends_at' => ['Ende', DataClass::Personal],
                'purpose' => ['Zweck', DataClass::Personal],
                'status' => ['Stand', DataClass::Internal],
                'decision_note' => ['Begründung des Entscheids', DataClass::Personal],
                'decided_at' => ['Entschieden am', DataClass::Internal],
            ],
        ],
        'apps' => [
            'kind' => TableKind::Organization,
            'about' => ['Fachanwendungen', 'Verweise auf Anwendungen, ohne Zugangsdaten', 'Einstieg für Mitarbeitende'],
            'columns' => [
                'name' => ['Bezeichnung', DataClass::Internal],
                'description' => ['Beschreibung', DataClass::Internal],
                'url' => ['Adresse', DataClass::Internal],
                'category_id' => ['Kategorie', DataClass::Internal],
                'audience' => ['Zielgruppen', DataClass::Internal, 'Leer = alle'],
                'open_mode' => ['Öffnen', DataClass::Internal],
                'is_active' => ['Aktiv', DataClass::Internal],
                'position' => ['Reihenfolge', DataClass::Internal],
            ],
        ],
        'modules' => [
            'kind' => TableKind::Organization,
            'about' => ['EduKSX-Module', 'Verbundene Module', 'Menü'],
            'columns' => [
                'module_key' => ['Modulschlüssel', DataClass::Internal],
                'name' => ['Name', DataClass::Internal],
                'base_url' => ['Adresse', DataClass::Internal],
                'is_active' => ['Aktiv', DataClass::Internal],
                'menu' => ['Menüpunkte', DataClass::Internal, 'Aus dem Steckbrief des Moduls'],
                'module_version' => ['Version', DataClass::Internal],
                'checked_at' => ['Zuletzt geprüft', DataClass::Internal],
                'last_error' => ['Letzter Fehler', DataClass::Internal],
            ],
        ],
    ];

    public static function register(): void
    {
        /** @var array<string, array{table: array{0: string, 1: string, 2?: string}, columns: array<string, array<int, mixed>|string>}> $descriptions */
        $descriptions = [];
        $classes = $kinds = [];
        foreach (self::tables() as $table => $definition) {
            $columns = $data = [];
            foreach ($definition['columns'] as $column => $about) {
                $columns[$column] = isset($about[2]) ? [$about[0], $about[2]] : $about[0];
                $data[$column] = $about[1];
            }
            foreach (self::STANDARD as $column) {
                $data[$column] ??= in_array($column, ['created_by_id', 'updated_by_id'], true) ? DataClass::Personal : DataClass::Internal;
            }
            if (isset(Trash::KINDS[$table])) {
                $data += ['deleted_at' => DataClass::Internal, 'deleted_by_id' => DataClass::Personal];
            }
            $descriptions[$table] = ['table' => $definition['about'], 'columns' => $columns];
            $classes[$table] = $data;
            $kinds[$table] = ($definition['immutable'] ?? false) ? ['kind' => $definition['kind'], 'immutable' => true] : $definition['kind'];
        }
        Descriptions::define($descriptions);
        DataClasses::define($classes);
        TableKinds::define($kinds);
    }

    /** @return array<string, array{kind: TableKind, immutable?: bool, about: array{0: string, 1: string, 2: string}, columns: array<string, array{0: string, 1: DataClass, 2?: string}>}> */
    private static function tables(): array
    {
        return self::TABLES;
    }
}
