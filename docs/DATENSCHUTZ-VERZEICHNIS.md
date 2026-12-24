# Verzeichnis der Bearbeitungen – Modul `intranet`

Vorlage aus EduKSX-Architektur (Modulvorlage 4.3). Arbeitshilfe, keine Rechtsberatung. Enthält keine Personendaten.

Stand: 2026-12-24 · Modulversion: 0.1.0 (Entwicklung) · Verantwortlich (Modul): Projektverantwortliche:r · Geprüft durch Fachperson: **offen**

## 1. Angaben zum Modul

| Feld | Inhalt | Status |
| --- | --- | --- |
| Modul | `intranet`, EduKSX-Intranet | Im Test |
| Betriebsart | eine Schule je Installation | Im Test |
| Verantwortliche (Datenherrschaft) | die Schule bzw. Gemeinde als öffentliches Organ | Offen |
| Auftragsbearbeitungsvertrag | abzuschliessen vor dem Echtbetrieb, falls Dritte betreiben | Offen |
| Anwendbares Recht | IDG Kanton Zürich | Im Test |
| Höchste Datenklasse | vertraulich | Offen |
| Folgenabschätzung nötig? | zu klären, siehe [DATENSCHUTZ-FOLGENABSCHAETZUNG](DATENSCHUTZ-FOLGENABSCHAETZUNG.md) und Issue #2 | Offen |
| Datenort | heute nur lokale Installation mit erfundenen Daten; Betrieb in der Schweiz vorgesehen | Offen |

## 2. Bearbeitungen

| Zweck | Betroffene | Datenkategorien | Tabellen | Empfänger | Löschfrist | Status |
| --- | --- | --- | --- | --- | --- | --- |
| Informieren (Mitteilungen, Termine) | Mitarbeitende | Verfasser:in, Text | `announcements`, `calendar_events` | Zielgruppe, Verfasser:in, Redaktion | 365 Tage | Im Test |
| Weisungen bestätigen (#34) | Mitarbeitende der Zielgruppe | Name, Zeitpunkt der Bestätigung | `announcement_confirmations` | Redaktion, Administration; eigener Stand die Person selbst | mit der Mitteilung, spätestens 365 Tage | Im Test |
| Austausch im Team (Pinnwand) | Mitarbeitende | Name, Text, Zeit | `pins`, `pin_comments` | alle Mitarbeitenden | 30 Tage nach Ablauf | Im Test |
| Umfragen | Mitarbeitende | Teilnahme; bei namentlichen Umfragen die Antwort | `polls`, `poll_options`, `poll_participations` | Redaktion; Ergebnis für die Zielgruppe | 365 Tage nach Schluss | Im Test |
| Wissen (Dokumente, Handbuch) | Mitarbeitende | wer was geändert hat | `documents`, `handbook_pages`, `handbook_versions` | Zielgruppe bzw. alle | von Hand | Im Test |
| Erreichbarkeit (Verzeichnis) | Mitarbeitende, Stellen | Name, Funktion, Telefon, E-Mail, Standort, Gruppen | `contacts` | alle Mitarbeitenden | von Hand bei Austritt | Im Test |
| Räume und Geräte reservieren | Mitarbeitende | Name, Zeit, Zweck | `reservations` | alle (Name, Zeit), Redaktion (Zweck) | 365 Tage nach Ende | Im Test |
| Anmeldung und Rechte | Mitarbeitende mit Konto | Name, E-Mail, Rolle, Gruppen, Tag der letzten Anmeldung | `users`, `sessions` | Administration | von Hand | Im Test |
| Nachweis und Sicherheit | Mitarbeitende mit Konto | wer was wann geändert hat | `data_changes`, `security_events` | Administration | nach Vorgabe des Core | Im Test |

Die Rechtsgrundlage je Bearbeitung klärt die Schule (Issue #2).

## 3. Bekanntgaben und Unterauftragnehmer

Keine externen Dienste, keine KI-Dienste, keine Schriften oder Scripts von fremden Servern. Fachanwendungen und andere Verweise
öffnen fremde Seiten erst auf Klick.

## 4. Technische und organisatorische Massnahmen

- Anmeldung mit Passwort und zweitem Faktor für alle; heikle Aktionen verlangen eine erneute Bestätigung.
- Rechte je Rolle, Sicht je Zielgruppe; gleich in Oberfläche, Suche, Download und API.
- Trennung der Organisationen in jeder Abfrage.
- Texte als Markdown ohne HTML; Dateien nur als Download, Typ am Inhalt geprüft.
- Protokolle ohne Feldwerte: Das Zugriffsprotokoll enthält weder Abfragen noch Referrer; Abrufe des Kalender-Abos fehlen ganz, weil
  ihre Adresse geheim ist.
- Kalender-Abo (#24): ohne Anmeldung lesbar, darum nur Termine ohne Zielgruppe mit Titel, Zeit und Ort. Geheime Adresse je Konto,
  gespeichert nur als Hash, jederzeit ersetzbar; sie endet mit Sperre oder Löschung des Kontos und beim Zurücksetzen des Zugangs.
- Auskunft an eine Person nur mit Recht, Bestätigung und Geschäftsnummer; protokolliert wird die Zahl der Treffer, nicht der Name.

## 5. Rechte der Betroffenen

| Recht | Umsetzung im Modul | Status |
| --- | --- | --- |
| Auskunft | «Meine Daten» für das eigene Konto; weitergehend Administration › Auskunft an Personen, Datei zum Herausgeben | Im Test |
| Berichtigung | Verzeichnis und Konten durch Redaktion bzw. Administration, eigene Beiträge selbst | Im Test |
| Löschung | nach Frist automatisch, vorzeitig durch Redaktion oder die Person selbst | Im Test |
| Einschränkung | Konto sperren; ein eigenes Merkmal fehlt (#43) | Offen |

## 6. Verlauf

- 2026-12-24: angelegt.
