# Datenschutz – EduKSX-Intranet

Arbeitsgrundlage für den Datenschutz in diesem Projekt (aus der Start-Checkliste des GitHub-Blueprints). Sie hält
fest, was zu klären ist – sie ist **keine Aussage, dass das Projekt datenschutzkonform ist**. Jeder Punkt startet mit
Status **OFFEN** und wird erst nach Klärung durch Projektverantwortliche:r auf **BESCHLOSSEN** gesetzt (mit Datum und
Quelle bzw. Entscheid). «Vorschlag» beschreibt, was die Anwendung heute tut.

| Grundlage         | Wert                |
| ----------------- | ------------------- |
| Daten             | Personendaten       |
| Schutzbedarf      | vertraulich         |
| Anwendbares Recht | IDG (Kanton Zürich) |

Werte ändern: `[datenschutz]` in `.github/blueprint.toml`.

> **DSFA bzw. Vorabkontrolle:** Ob eine Datenschutz-Folgenabschätzung bzw. Vorabkontrolle nötig ist, klärt Issue #2.

Ausgearbeitet in [DATENSCHUTZ-VERZEICHNIS](DATENSCHUTZ-VERZEICHNIS.md),
[DATENSCHUTZ-FOLGENABSCHAETZUNG](DATENSCHUTZ-FOLGENABSCHAETZUNG.md) und [NACHWEIS-ISMS](NACHWEIS-ISMS.md) (Entwürfe vom
24.12.2026, nicht durch eine Fachperson geprüft).

## 1. Datenfluss

**Status: OFFEN**

Vorschlag: Mitarbeitende erfassen Inhalte im Browser → Anwendung → Datenbank und Dateiablage im eigenen Docker-Volume →
angemeldete Mitarbeitende nach Zielgruppe. Nach aussen geht nichts von selbst. Wer den Kalender abonniert, gibt Termine für alle
(Titel, Zeit, Ort) an den eigenen Kalender weiter. Andere EduKSX-Module erhalten nur mit einem
Token der Administration Termine ohne Zielgruppe.

## 2. Aufbewahrung und Löschung

**Status: OFFEN**

Vorschlag: Fristen nach [DATENMODELL](DATENMODELL.md), tägliche Löschung samt Änderungsverlauf. Dokumente, Handbuch und
Verzeichnis pflegt die Redaktion von Hand. Mitteilungen gehen vor dem Löschen als Paket an die Administration, die sie dem Archiv
anbietet (#39). Zu klären: Fristen je Schule, zuständiges Archiv, welche weiteren Inhalte Unterlagen sind.
Von Hand Gelöschtes liegt 30 Tage im Papierkorb (#42), sichtbar mit Titel für Redaktion und Administration; verlangt eine Person die
Löschung, geht es sofort. Zu klären: ob eine von Hand gelöschte Mitteilung zuerst dem Archiv anzubieten ist; heute geschieht das nicht.

## 3. Zugriffskonzept

**Status: OFFEN**

Vorschlag: drei Rollen und Gruppen, siehe [ROLLEN-RECHTE](ROLLEN-RECHTE.md); zweiter Faktor für alle; erneute Bestätigung für
heikle Aktionen. Die Redaktion sieht alle Inhalte, auch solche für fremde Zielgruppen.

## 4. Drittanbieter und KI-Dienste

**Status: OFFEN**

Vorschlag: keine externen Dienste, keine KI-Dienste, keine Schriften oder Scripts fremder Server. Eine im Portal geöffnete
Fachanwendung lädt die fremde Seite im Browser der Person; deren Anbieter erhält dabei die IP-Adresse.

## 5. Backups und Wiederherstellung

**Status: OFFEN**

Vorschlag: Kopie der SQLite-Datenbank vor jedem Update, siehe [BETRIEB](BETRIEB.md). Ein Löschregister in eigenem Volume verhindert,
dass gelöschte Personen mit einer Sicherung zurückkommen (#41). Eine verschlüsselte Sicherung ausserhalb des
Rechners, auch der hochgeladenen Dokumente, ist Aufgabe des Betriebs und noch nicht eingerichtet.

## 6. Rechte der betroffenen Personen

**Status: OFFEN**

Vorschlag: «Meine Daten» für das eigene Konto (#40), weitergehend auf Gesuch über Administration › Auskunft an Personen. Die Seite «Datenschutz» in der Anwendung informiert die Mitarbeitenden.

## Entscheide

| Datum | Punkt | Entscheid | Quelle |
| ----- | ----- | --------- | ------ |
| 2026-12-24 | Echtbetrieb | vorerst nur erfundene Daten; Klärung der DSFA bzw. Vorabkontrolle bleibt offen (#2) | Projektverantwortliche:r, F1 |
| 2026-12-24 | Schutzbedarf | «vertraulich» | Projektverantwortliche:r, F2 |
| 2026-12-24 | Anmeldung | Echtbetrieb erst mit EduKSX-Ident (#26) | Projektverantwortliche:r, F3 |
| 2026-12-24 | Kalender-Abo | nur Termine für alle, geheime und widerrufbare Adresse je Konto (#24) | Projektverantwortliche:r, F12 |
| 2026-12-24 | Schreibrechte | alle Mitarbeitenden veröffentlichen Mitteilungen, Termine und Handbuchseiten (#32) | Projektverantwortliche:r, F13 |
| 2026-12-24 | Lesebestätigung | nur bei Weisungen, für Test mit erfundenen Daten umgesetzt; Zweck und Grundlage vor dem Echtbetrieb klären (#34, #2) | Projektverantwortliche:r, F14 |
| 2026-12-24 | Umfragen, Reservationen | anonym als Vorgabe; alle sehen Name und Zeit einer Reservation, nicht den Zweck | Projektverantwortliche:r, F15 und F16 |
| 2026-12-24 | Aufbewahrung | Mitteilungen und Termine 365 Tage (#33) | Projektverantwortliche:r, F17 |
| 2026-12-24 | Dateien | bis 100 MB, ohne Virenscanner (#33) | Projektverantwortliche:r, F21 |
