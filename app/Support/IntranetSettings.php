<?php

namespace App\Support;

use EduKSX\Core\Settings\Settings;

/** Einstellungen der Administration (Baustein Settings von eduksx/core): gespeichert nur Abweichungen von der Vorgabe. */
final class IntranetSettings
{
    /** Bereich → [Bezeichnung, Hinweis]; ausgeschaltete Bereiche fehlen in Menü, Start, Suche und API. */
    public const FEATURES = [
        'events' => ['Termine', 'Ausschalten, sobald EduKSX-Planner die Termine führt.'],
        'pins' => ['Pinnwand', ''],
        'polls' => ['Umfragen', ''],
        'documents' => ['Dokumente', ''],
        'handbook' => ['Handbuch', ''],
        'contacts' => ['Verzeichnis', 'Ausschalten, sobald ein anderes Modul das Verzeichnis führt.'],
        'reservations' => ['Reservationen', ''],
        'apps' => ['Fachanwendungen', ''],
    ];

    /** Aufbewahrung in Tagen: Schlüssel → [Bezeichnung, Vorgabe, Mindestwert] */
    public const RETENTION = [
        'announcements' => ['Mitteilungen dem Archiv anbieten nach (Tage seit Veröffentlichung)', 365, 30],
        'events' => ['Termine löschen nach (Tage seit dem Termin)', 365, 30],
        'pins' => ['Beiträge der Pinnwand löschen nach (Tage seit Ablauf)', 30, 0],
        'polls' => ['Umfragen löschen nach (Tage seit Schluss)', 365, 30],
        'reservations' => ['Reservationen löschen nach (Tage seit dem Ende)', 365, 30],
        'trash' => ['Papierkorb leeren nach (Tage seit dem Löschen)', 30, 1],
    ];

    /** Fristen und Recht zum Wiederherstellen legt die Administration fest (DB-Standard B3). */
    public const TRASH_EDITORS = 'trash.editors';

    public const SEARCH_INDEX = 'search_index.enabled';

    public const OPERATOR = ['operator.name', 'operator.address', 'operator.postal', 'operator.email', 'operator.website', 'operator.privacy_contact', 'operator.privacy_url'];

    public const LINKS = ['links.pages', 'links.donate', 'links.issues'];

    public static function enabled(string $feature): bool
    {
        return app(Settings::class)->bool("features.{$feature}");
    }

    /** @return list<string> alle Schlüssel für die Seite «Einstellungen» */
    public static function keys(): array
    {
        return [
            ...self::OPERATOR,
            ...array_map(fn (string $k): string => "features.{$k}", array_keys(self::FEATURES)),
            ...array_map(fn (string $k): string => "retention.{$k}_days", array_keys(self::RETENTION)),
            self::TRASH_EDITORS, self::SEARCH_INDEX, ...self::LINKS,
            Appearance::DEFAULT_THEME, ...array_map(fn (string $k): string => Appearance::THEME_PREFIX.$k, array_values(array_diff(array_keys(Appearance::THEMES), [Appearance::STANDARD]))),
        ];
    }

    public static function define(Settings $settings): void
    {
        $text = fn (string $label, string $group, string $hint = '', string $default = '', int $max = 200): array => ['type' => 'text', 'label' => $label, 'group' => $group, 'hint' => $hint, 'default' => $default, 'max' => $max];
        $url = fn (string $label, string $group, string $hint, string $default = ''): array => [...$text($label, $group, $hint, $default), 'pattern' => '#^(https://[^\s<>"]+)?$#', 'pattern_hint' => 'nur Adressen mit https://'];

        $settings->define('operator.name', $text('Name der Organisation', 'Betreiber', 'Erscheint im Impressum und in der Seitenleiste.'));
        $settings->define('operator.address', $text('Strasse', 'Betreiber'));
        $settings->define('operator.postal', $text('PLZ und Ort', 'Betreiber'));
        $settings->define('operator.email', [...$text('E-Mail (Funktionsadresse)', 'Betreiber', 'Keine persönliche Adresse.'), 'pattern' => '/^([^@\s]+@[^@\s]+\.[^@\s]+)?$/', 'pattern_hint' => 'keine gültige E-Mail-Adresse']);
        $settings->define('operator.website', $url('Website', 'Betreiber', ''));
        $settings->define('operator.privacy_contact', $text('Kontakt für Datenschutz', 'Betreiber', 'Stelle oder Funktionsadresse für Auskunft, Berichtigung und Löschung.'));
        $settings->define('operator.privacy_url', $url('Datenschutzerklärung der Organisation', 'Betreiber', 'Ergänzt die Angaben zur Software unter «Datenschutz».'));

        foreach (self::FEATURES as $key => [$label, $hint]) {
            $settings->define("features.{$key}", ['type' => 'bool', 'label' => $label, 'default' => true, 'group' => 'Bereiche', 'hint' => $hint]);
        }
        foreach (self::RETENTION as $key => [$label, $default, $min]) {
            $settings->define("retention.{$key}_days", ['type' => 'int', 'label' => $label, 'default' => $default, 'min' => $min, 'max' => 3650, 'group' => 'Aufbewahrung', 'hint' => '']);
        }

        $settings->define(self::TRASH_EDITORS, ['type' => 'bool', 'label' => 'Redaktion darf den Papierkorb nutzen', 'default' => true, 'group' => 'Aufbewahrung', 'hint' => 'Ausgeschaltet stellt nur die Administration Gelöschtes wieder her.']);

        $settings->define('links.pages', $url('Projektseite', 'Verweise', 'Link «GitHub Pages» in der Fusszeile; leer = kein Link.', ''));
        $settings->define('links.donate', $url('Spendenlink', 'Verweise', 'Einfacher Link ohne eingebettete Inhalte; leer = kein Link.', 'https://ko-fi.com/markussxch'));
        $settings->define('links.issues', $url('Fehler melden', 'Verweise', 'Adresse für Fehlermeldungen; leer = kein Link.', 'https://github.com/MarkusKeller8200/EduKSX-Intranet/issues'));
        $settings->define(self::SEARCH_INDEX, ['type' => 'bool', 'label' => 'Öffentliche Seiten in Suchmaschinen', 'default' => false, 'group' => 'Suchmaschinen', 'hint' => 'Betrifft nur Hilfe, Rechtliches und ähnliche Seiten, nie interne Inhalte.']);

        Appearance::define($settings);
    }
}
