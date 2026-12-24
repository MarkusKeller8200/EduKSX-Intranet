# Datenschutz-Folgenabschätzung – Modul `intranet`

Entwurf nach der Vorlage der EduKSX-Architektur (Modulvorlage 4.3). Für Schulen im Kanton Zürich gilt zusätzlich die Vorlage
des Kantons. Arbeitshilfe, keine Rechtsberatung. **Noch nicht durch eine Fachperson geprüft**, Issue #2.

Stand: 2026-12-24 · Modulversion: 0.1.0 (Entwicklung)

## 1. Vorhaben

Das Intranet informiert Mitarbeitende einer Schule, hält Wissen fest und verwaltet Reservationen. Welche Daten bearbeitet
werden, steht im [Verzeichnis der Bearbeitungen](DATENSCHUTZ-VERZEICHNIS.md).

## 2. Notwendigkeit und Verhältnismässigkeit

| Frage | Antwort | Status |
| --- | --- | --- |
| Ist jede Angabe nötig? | Konten führen Name, E-Mail, Rolle und Gruppen. Verzeichnis: nur Name ist Pflicht. | Im Test |
| Mildere Lösung? | Kein Leseprotokoll; Bestätigung nur bei Weisungen und nur per Klick, anonyme Umfragen als Vorgabe, Zweck einer Reservation nur für die Person und die Redaktion sichtbar. | Im Test |
| Aufbewahrung | Fristen je Bereich, täglich angewendet, einstellbar | Offen |
| Daten Minderjähriger? | Nicht vorgesehen. Formulare und Hilfe weisen darauf hin; Freitexte und Dateien lassen sich technisch nicht prüfen. | Offen |

## 3. Risiken für die Betroffenen

| Risiko | Wahrscheinlichkeit | Schwere | Massnahmen | Restrisiko | Status |
| --- | --- | --- | --- | --- | --- |
| Heikle Angaben in Texten und Dateien (Personelles, Lernende, Gesundheit) | mittel | hoch | Hinweise in Formularen und Handbuch, Löschen durch Redaktion; Weisung der Schule nötig, zumal alle Mitarbeitenden veröffentlichen (#32) | mittel | Offen |
| Zugriff mit gestohlenem Konto | mittel | mittel | zweiter Faktor für alle, erneute Bestätigung für heikle Aktionen | tief | Im Test |
| Inhalt an falsche Zielgruppe | mittel | mittel | Zielgruppe im Formular und am Inhalt sichtbar, Prüfung auf dem Server, Tests | tief | Im Test |
| Überwachung von Mitarbeitenden | tief | mittel | keine Auswertung je Person, kein Leseprotokoll; bei Weisungen (#34) sehen nur Redaktion und Administration, wer bestätigt hat, und der Hinweis steht vor dem Klick | tief | Im Test |
| Rückschluss bei anonymen Umfragen | mittel | mittel | Ergebnis erst nach Schluss und ab drei Teilnahmen; keine Verbindung zur Antwort gespeichert | mittel in kleinen Gruppen | Offen |
| Schädliche Datei | tief | hoch | feste Liste der Dateitypen, Prüfung des Inhalts, nur Download; kein Virenscanner | mittel | Offen |
| Verlust | tief | mittel | Sicherung der Datenbank vor jedem Update | mittel, bis die Sicherung ausserhalb des Servers eingerichtet ist | Offen |

## 4. Ergebnis

- Restrisiko: **offen**, Beurteilung durch eine Fachperson.
- Vorabkontrolle durch die Datenschutzbeauftragte bzw. den Datenschutzbeauftragten: **zu klären** (Issue #2).
- Freigabe durch die Schule: **offen**.

## 5. Verlauf

- 2026-12-24: Entwurf angelegt.
