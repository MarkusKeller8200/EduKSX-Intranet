# Übergabe an einen neuen Chat – EduKSX-Intranet

Stand: **2026-12-24 (23:00)** – alle Bereiche auf `main` und im Beta-Test, Papierkorb im Pull Request, noch kein Release.
[PROJEKTSTAND.md](PROJEKTSTAND.md) (aktuell), [PROJEKTSTAND-ARCHIV.md](PROJEKTSTAND-ARCHIV.md) (Verlauf), Konzepte in
`docs/KONZEPT-*.md`. Bei jeder Übergabe nachführen, spätestens wenn in einem Chat oder Thread alles erledigt ist –
danach wird er geschlossen.

## Start nächster Chat (Übergabe 2026-12-24, 23:00)

**Zuerst lesen:** CLAUDE.md → AGENTS.md → dieser Abschnitt → PROJEKTSTAND.md → [KONZEPT-INTRANET.md](KONZEPT-INTRANET.md).

**Stand Code und CI**

- `main` = `cf546aa` (Portal PR 28, Kalender-Abo PR 30, Schreibrechte und Fristen PR 37, Weisungen und Excel PR 38,
  Archivangebot, «Meine Daten» und Löschregister PR 44). Der Zweig `claude/project-thread-5f21j6` enthält #42.
- Kein Release. Nächstes nur auf ausdrückliche Freigabe.
- Prüfen: `composer ci:check`; Image und Barrierefreiheit laufen in GitHub Actions, sobald der Pull Request «Bereit zur Prüfung» ist.

**Offene Issues und ihr Status**

| Issue | Meilenstein | Status | Inhalt / Testliste |
| --- | --- | --- | --- |
| #4 bis #18 | 0.1.0 bis 0.5.0 | Im Test | Umfang aus dem Konzept, Testliste je Issue |
| #2 | 0.1.0 – Grundgerüst | `triage` | DSFA bzw. Vorabkontrolle klären |
| #26 | 0.5.0 – Betrieb | `triage` | Anmeldung über EduKSX-Ident vor dem Echtbetrieb |
| #24 | Verbesserungen | Im Test | Kalender-Abo, Testliste im Issue |
| #32, #33 | Verbesserungen | Im Test | Schreibrechte; Löschfrist und Dateigrösse |
| #34, #35 | Funktionen, Verbesserungen | Im Test | Lesebestätigung bei Weisungen; Verzeichnis als Excel-Datei |
| #39, #40, #41 | Funktionen, Verbesserungen | Im Test | Archivangebot; «Meine Daten»; Löschregister |
| #42 | Funktionen | in Arbeit, nach dem Merge Im Test | Papierkorb |
| #43 | Verbesserungen | `triage` | eingeschränkte Bearbeitung (rechtliche Fragen offen) |
| #36 | Funktionen | `triage` | Suche über Module (mit EduKSX-Ident) |
| #19 bis #22 | Funktionen | `triage` | entschieden: nicht im Intranet; bleiben offen, #22 ausdrücklich |
| #23 | Verbesserungen | `triage` | weitere Sprachen, bleibt als Idee |

Schliessen erst nach «getestet ok» bzw. abgehakter Testliste, ohne Status-Label und mit Versions-Meilenstein.

**Aufgaben für die nächste Version:** #43 nach Freigabe, #36 nach EduKSX-Ident. Alle Fragen F1 bis F21 sind entschieden.

**Abgelegte Dateien aus Chats:** [entscheide/2026-12-24-offene-fragen.md](entscheide/2026-12-24-offene-fragen.md)

**Einstellungen auf GitHub**

- Secret `BLUEPRINT_ADMIN_TOKEN` ist eingetragen, «Einstellungen anwenden» läuft, die Einstellungen von Hand sind erledigt (#25, PR 27).
- Bei Fehler 403 zuerst prüfen, ob das Token EduKSX-Intranet noch unter «Repository access» hat.
- Noch ohne Wert: `APP_URL` (test, produktion), `DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_PFAD`; nötig erst beim Ausrollen.

**Hinweise für die Arbeit**

- Nur erfundene Daten. sek-intranet ist privat: keine Namen, Adressen oder Links daraus übernehmen.
- Das Modell für Räume und Geräte heisst `Bookable`, die Tabelle `resources` («Resource» stört phpstan).
- Neue Seite: Eintrag in `resources/js/lib/pages.json`, sonst schlägt der Test der Sitemap fehl.
- Neue Spalte: Eintrag in `app/Data/Dictionary.php` mit Datenklasse.
- Neue Spalte in einer Tabelle von Core oder Fachtabelle: `StrictSchema::addColumns`, sonst scheitert SQLite (STRICT).
- Migrationen auf `main` laufen schon auf einem Testrechner: Änderungen nur als neue Migration.
- Neues Recht: `config/eduksx.php`, danach `php artisan eduksx:rollen-rechte`.
- Neues Recht auch in `App\Access\Permissions::ABILITIES` und `types/shared.ts`, sonst fehlt die Seite im Menü (Test in `TrashTest`).
- Neues Hauptobjekt: `TrashableModel`, Eintrag in `App\Content\Trash::KINDS`; endgültig löschen nur über `App\Privacy\Purge`.
- Neue Tabelle mit Personenbezug: in `App\Privacy\Erasure` eintragen, sonst kommt Gelöschtes mit einer Sicherung zurück.
- `scripts/intranet-aktualisieren.ps1` braucht die BOM am Anfang, sonst liest Windows PowerShell Umlaute falsch.

**Arbeitsregeln** (siehe AGENTS.md)

- Jedes Thema aus dem Chat → Issue mit Testliste; Status `_1 bereit` → `_2 in Arbeit` → `_3 Beta-Test`.
- Verbesserungen aus dem Test nur als Issue anlegen; umsetzen erst nach Freigabe.
- Releases nur nach ausdrücklicher Freigabe; `VERSION`, Tags und Releases nicht anfassen.
- Löschen nur nach Rückfrage.

## Sitzungen

### Sitzung 2026-12-24 (01:00–) – Konzept und Umsetzung

- Architektur und sek-intranet gelesen, Blueprint angewendet, Konzept, Meilensteine und Issues angelegt.
- #4 bis #18 umgesetzt; im Container mit Browser geprüft (Abläufe, Handy, dunkel, Barrierefreiheit), Script mit PowerShell 7 geprüft.
- PR 28 gemergt, erster Start auf Windows bestätigt. Fragen F1 bis F12 entschieden, Kalender-Abo (#24) umgesetzt.
- PR 30 gemergt. F13 bis F21 entschieden, #32 bis #35 umgesetzt, Update auf Windows mit dem Script bestätigt.
- PR 37 und 38 gemergt. Abgleich mit der Architektur: #39 bis #43 angelegt, #39 bis #41 umgesetzt.
- PR 44 gemergt und auf Windows aktualisiert, Volume des Löschregisters bestätigt. Papierkorb (#42) umgesetzt.

## Entscheide

- Entscheid 2026-12-24: Umfang nach Konzept freigegeben, offene Fragen vorläufig selbst entscheiden und sammeln (Auftrag).
