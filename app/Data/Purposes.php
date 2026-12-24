<?php

namespace App\Data;

use EduKSX\Core\Data\Purposes as CorePurposes;

/** Zwecke, Grundlagen und Fristen der Bearbeitung (IDG Kanton Zürich); Vorschlag, die Organisation prüft und bestätigt ihn. */
final class Purposes
{
    public static function register(): void
    {
        CorePurposes::define([
            'communication' => [
                'purpose' => 'Mitarbeitende informieren, Austausch und Umfragen',
                'basis' => '§ 8 IDG, Organisation der Schule (VSG, LPG, GG) – ZU PRÜFEN',
                'scope' => 'organization',
                'subjects' => 'Mitarbeitende; Personen, die ein Text nennt',
                'recipients' => 'Mitarbeitende der Organisation, je nach Zielgruppe; zuständiges Archiv',
                'retention' => 'Nach Einstellung: Mitteilungen 1 Jahr, danach bis zum Entscheid über das Archivangebot (ohne Bestätigungen), Termine 1 Jahr, Pinnwand 30 Tage nach Ablauf, Umfragen 1 Jahr nach Schluss (intranet:aufraeumen, täglich)',
                'tables' => ['announcements', 'announcement_confirmations', 'archive_offers', 'calendar_events', 'pins', 'pin_comments', 'polls', 'poll_options', 'poll_participations'],
                'operations' => ['announcements.publish', 'announcements.confirm', 'polls.vote'],
            ],
            'knowledge' => [
                'purpose' => 'Wissen, Dokumente und Erreichbarkeit bereitstellen',
                'basis' => '§ 8 IDG, Organisation der Schule (VSG, LPG, GG) – ZU PRÜFEN',
                'scope' => 'organization',
                'subjects' => 'Mitarbeitende im Verzeichnis; Personen, die ein Text nennt',
                'recipients' => 'Mitarbeitende der Organisation, je nach Zielgruppe',
                'retention' => 'Solange der Inhalt gebraucht wird; Verzeichnis bis zum Austritt',
                'tables' => ['documents', 'handbook_pages', 'handbook_versions', 'contacts'],
                'operations' => ['documents.download', 'contacts.export'],
            ],
            'reservations' => [
                'purpose' => 'Räume und Geräte ohne Doppelbelegung nutzen',
                'basis' => '§ 8 IDG, Organisation der Schule (VSG, LPG, GG) – ZU PRÜFEN',
                'scope' => 'organization',
                'subjects' => 'Mitarbeitende, die reservieren',
                'recipients' => 'Mitarbeitende der Organisation (Zweck nur eigene und Redaktion)',
                'retention' => '1 Jahr nach dem Ende, einstellbar',
                'tables' => ['resources', 'reservations'],
                'operations' => ['reservations.create', 'reservations.decide'],
            ],
            'structure' => [
                'purpose' => 'Inhalte ordnen und Anwendungen verlinken',
                'basis' => '§ 8 IDG, Organisation der Schule (VSG, LPG, GG) – ZU PRÜFEN',
                'scope' => 'organization',
                'subjects' => 'Keine',
                'recipients' => 'Mitarbeitende der Organisation',
                'retention' => 'Solange gebraucht',
                'tables' => ['audience_groups', 'categories', 'locations', 'apps', 'modules'],
                'operations' => ['modules.check'],
            ],
            'accounts' => [
                'purpose' => 'Zugang nur für Berechtigte und Nachweis der Zugriffe',
                'basis' => '§ 7 IDG (Informationssicherheit)',
                'scope' => 'organization',
                'subjects' => 'Mitarbeitende mit Konto',
                'recipients' => 'Administration der Organisation',
                'retention' => 'Konto bis zum Austritt; Sicherheitsprotokoll 1 Jahr',
                'tables' => ['users', 'service_accounts', 'service_account_tokens', 'service_account_audit'],
                'operations' => ['users.manage', 'auth.login'],
            ],
        ]);
    }
}
