# Konzept: EduKSX-Intranet, das Portal der Schule

Stand: 2026-12-24 (Meilensteine 0.1.0 bis 0.5.0) · Status: **IN ARBEIT**

Ein Konzept ist eine Entscheidungsgrundlage. Der Auftrag von Projektverantwortliche:r vom 2026-12-24 («Konzept für ein
Intranet-Portal auf der Basis von sek-intranet … arbeite selbständig bis zum fertigen Produkt, Fragen entscheidest du
selber und sammelst sie») gibt den Umfang in Kapitel 3 frei. Entscheide mit der Stufe **EMPFOHLEN** hat die Umsetzung
vorläufig getroffen; sie stehen gesammelt in [entscheide/2026-12-24-offene-fragen.md](entscheide/2026-12-24-offene-fragen.md).

| Stufe           | Bedeutung                                                    |
| --------------- | ------------------------------------------------------------ |
| **BESCHLOSSEN** | Vorgabe von Projektverantwortliche:r oder EduKSX-Architektur |
| **EMPFOHLEN**   | vorläufig so umgesetzt, Bestätigung ausstehend               |
| **OFFEN**       | nicht umgesetzt, Entscheid nötig                             |

## 1. Ziel

Mitarbeitende und Lehrpersonen öffnen morgens **eine** Seite und sehen, was heute gilt: Mitteilungen, Termine, offene
Umfragen, eigene Reservationen und die Wege zu allen Anwendungen. Das Intranet hält das gemeinsame Wissen der Schule
(Handbuch, Dokumente, Verzeichnis) und führt in die übrigen EduKSX-Module.

Grundlage ist der Prototyp sek-intranet. Übernommen wird, was kein anderes EduKSX-Modul abdeckt.

**Nichtziele**

- keine Fachdaten anderer Module; das Intranet verlinkt sie oder zeigt sie über deren API an
- keine Daten von Schüler:innen, keine Zugänge für Eltern und Externe
- keine direkte Anbindung von Fremdsystemen (dafür `connect`)
- keine Auswertung, wer was wann gelesen hat (Ausnahme: Weisungen, die man selbst bestätigt)

## 2. Abgrenzung

EduKSX-Architektur beschreibt das Modul so: «Einstieg für Mitarbeitende und Lehrpersonen; bringt Module, Schnittstellen,
Wissen und Links zusammen». Daraus folgt für jeden Bereich von sek-intranet:

| Bereich in sek-intranet                                     | Entscheid        | Zuständig                                                             | Stufe       |
| ----------------------------------------------------------- | ---------------- | --------------------------------------------------------------------- | ----------- |
| Start, Mitteilungen, Benachrichtigungen                     | übernehmen       | intranet                                                              | EMPFOHLEN   |
| Dokumente und Links, Vorlagen                               | übernehmen       | intranet                                                              | EMPFOHLEN   |
| Handbuch                                                    | übernehmen       | intranet                                                              | EMPFOHLEN   |
| Pinnwand, Umfragen                                          | übernehmen       | intranet                                                              | EMPFOHLEN   |
| Reservationen (Räume, Geräte)                               | übernehmen       | intranet                                                              | EMPFOHLEN   |
| Fachanwendungen (Links, Einbettung)                         | übernehmen       | intranet, Anmeldedaten bleiben bei ident                              | EMPFOHLEN   |
| Termine                                                     | übergangsweise   | intranet, bis `planner` eingeführt ist                                | BESCHLOSSEN |
| Personen, Telefonliste                                      | übergangsweise   | intranet, bis `registry` sie liefert                                  | BESCHLOSSEN |
| Schüler:innen, Klassen                                      | nicht übernehmen | `registry`                                                            | EMPFOHLEN   |
| Glossar                                                     | nicht übernehmen | `glossary`                                                            | EMPFOHLEN   |
| Zeiterfassung                                               | nicht übernehmen | `time`                                                                | EMPFOHLEN   |
| Beschaffung                                                 | nicht übernehmen | `shop`                                                                | EMPFOHLEN   |
| Abläufe, Checklisten                                        | nicht übernehmen | `flow`                                                                | EMPFOHLEN   |
| Unterschriften                                              | nicht übernehmen | `sign`                                                                | EMPFOHLEN   |
| Lizenzen                                                    | nicht übernehmen | `licence`                                                             | EMPFOHLEN   |
| Abwesenheiten, Stellvertretungen                            | nicht übernehmen | `staffing`                                                            | EMPFOHLEN   |
| Stundenplan                                                 | nicht übernehmen | `timetable`                                                           | EMPFOHLEN   |
| Absenzen, Kontakt zu Eltern                                 | nicht übernehmen | `portal`                                                              | EMPFOHLEN   |
| Sporttag, Anlässe                                           | nicht übernehmen | `planner`                                                             | EMPFOHLEN   |
| Plugins zu Fremdsystemen, API-Recorder, Browser-Erweiterung | nicht übernehmen | `connect`                                                             | EMPFOHLEN   |
| Farbkonzept, Themes, GUI-Prototypen                         | nicht übernehmen | EduKSX-UI                                                             | EMPFOHLEN   |
| Geräteausgabe und Rücknahme                                 | nicht übernehmen | Inventarisierung (z. B. Inventory360), Anbindung über `connect` (#19) | BESCHLOSSEN |
| Inspektionsmanager, Defekt melden                           | nicht übernehmen | `flow`, das Intranet verlinkt (#20)                                   | BESCHLOSSEN |
| Kurse, Wahlfächer                                           | nicht übernehmen | `portal` (#21)                                                        | BESCHLOSSEN |
| Serienbriefe                                                | nicht übernehmen | Vorlagen unter «Dokumente» genügen (#22)                              | BESCHLOSSEN |

«Übergangsweise» heisst: Die Administration schaltet den Bereich unter «Einstellungen» aus, sobald das zuständige Modul
läuft. Menü, Start, Suche und API folgen dem Schalter. Termine aus `planner` übernimmt das Intranet schon heute als
Ereignis (`planner.event.changed`) und zeigt sie nur zum Lesen.

## 3. Umfang und Ablauf

| Bereich         | Was Mitarbeitende tun                                                      | Was die Redaktion zusätzlich tut                                      | Issue | Status  |
| --------------- | -------------------------------------------------------------------------- | --------------------------------------------------------------------- | ----- | ------- |
| Grundgerüst     | anmelden mit zweitem Faktor, Darstellung wählen                            | –                                                                     | #4    | Im Test |
| Start           | Überblick über Neues, Termine, Umfragen, eigene Reservationen, Anwendungen | –                                                                     | #5    | Im Test |
| Mitteilungen    | lesen, filtern, schreiben, planen, an Zielgruppen richten, eigene ändern   | anheften, Weisungen mit Bestätigung, fremde ändern                    | #6    | Im Test |
| Termine         | ansehen, abonnieren (#24), erfassen, eigene ändern                         | fremde ändern                                                         | #7    | Im Test |
| Pinnwand        | Beitrag mit Ablaufdatum aufhängen, kommentieren, eigene ändern und löschen | fremde Beiträge entfernen                                             | #8    | Im Test |
| Umfragen        | abstimmen (eine oder mehrere Antworten)                                    | erstellen, anonym oder namentlich, schliessen, auswerten              | #9    | Im Test |
| Dokumente       | suchen, öffnen, herunterladen                                              | hochladen (bis 100 MB), verlinken, ersetzen, als Vorlage kennzeichnen | #10   | Im Test |
| Handbuch        | lesen, frühere Fassungen ansehen, Seiten schreiben, eigene ändern          | fremde ändern und ordnen, fällige Prüfungen sehen                     | #11   | Im Test |
| Verzeichnis     | Personen, Stellen und Notfallnummern suchen, als Datei speichern, drucken  | pflegen                                                               | #12   | Im Test |
| Reservationen   | freie Zeit suchen, reservieren (auch wöchentlich), absagen                 | Räume und Geräte pflegen, freigeben oder ablehnen                     | #13   | Im Test |
| Fachanwendungen | im Portal oder in neuem Tab öffnen                                         | – (Administration pflegt sie)                                         | #14   | Im Test |
| Suche, Glocke   | alles durchsuchen, was man sehen darf; Neues seit dem letzten Blick        | –                                                                     | #15   | Im Test |
| EduKSX-Module   | aus dem Menü und vom Start ins Modul springen                              | – (Administration verbindet sie)                                      | #16   | Im Test |
| Papierkorb      | –                                                                          | Gelöschtes 30 Tage lang zurückholen                                   | #42   | Im Test |
| Administration  | –                                                                          | Konten, Gruppen, Kategorien, Standorte, Einstellungen, Auskunft       | #17   | Im Test |
| API und Betrieb | –                                                                          | –                                                                     | #18   | Im Test |

### Rollen und Zielgruppen

Drei Rollen: **Mitarbeitende** (`reader`) lesen, beteiligen sich und schreiben
Mitteilungen, Termine und Handbuchseiten, **Redaktion** (`editor`) pflegt alle Inhalte,
**Administration** (`admin`) verwaltet Konten und Einstellungen. Zusätzlich gehört ein Konto zu Gruppen
(z. B. «Lehrpersonen»). Inhalte ohne Zielgruppe sehen alle; mit Zielgruppe nur diese Gruppen, die Verfasser:in und
die Redaktion. Geprüft wird auf dem Server, auch beim Herunterladen, in der Suche und in der API.

## 4. Entscheide

| Nr. | Frage                       | Entscheid                                                                                                                       | Status      |
| --- | --------------------------- | ------------------------------------------------------------------------------------------------------------------------------- | ----------- |
| E1  | Technik                     | Laravel, Inertia, React, `@eduksx/ui`, `eduksx/core`; Gerüst aus EduKSX-Flow                                                    | EMPFOHLEN   |
| E2  | Datenbank                   | SQLite lokal, PostgreSQL im Betrieb mit Personendaten                                                                           | BESCHLOSSEN |
| E3  | Anmeldung                   | lokale Konten mit Pflicht zum zweiten Faktor, bis EduKSX-Ident da ist; Echtbetrieb erst mit EduKSX-Ident (#26)                  | BESCHLOSSEN |
| E4  | Lesebestätigung             | kein Leseprotokoll, die Glocke merkt sich je Konto nur einen Zeitpunkt; bei Weisungen Bestätigung per Klick (#34)               | BESCHLOSSEN |
| E5  | Anonyme Umfragen            | gespeichert wird, wer teilgenommen hat, und getrennt die Summe je Antwort; Ergebnis erst nach Schluss und ab 3 Teilnahmen       | BESCHLOSSEN |
| E6  | Termine und Verzeichnis     | übergangsweise im Intranet, abschaltbar                                                                                         | BESCHLOSSEN |
| E7  | Texte                       | Markdown ohne HTML, Links nur `https:` und `mailto:`                                                                            | EMPFOHLEN   |
| E8  | Dateien                     | Positivliste der Dateitypen, 100 MB, kein Virenscanner (#33), immer als Download, Ablage ausserhalb des Webordners              | BESCHLOSSEN |
| E9  | Fachanwendungen             | nur `https`, Einbettung in abgeschottetem Rahmen; keine Zugangsdaten im Intranet                                                | EMPFOHLEN   |
| E10 | Module verbinden            | nur Administration; abgerufen wird ausschliesslich `/.well-known/eduksx-module.json`, ohne Weiterleitung, max. 256 KB           | EMPFOHLEN   |
| E11 | E-Mail-Versand              | keiner; Neues zeigt die Glocke                                                                                                  | BESCHLOSSEN |
| E12 | Reservationen Dritter sehen | Name und Zeit ja (Absprache), Zweck nur eigene und Redaktion                                                                    | BESCHLOSSEN |
| E13 | Kalender-Abo                | geheime Adresse je Konto, nur Termine ohne Zielgruppe, ohne Beschreibung; ersetzbar und beendbar (#24)                          | BESCHLOSSEN |
| E14 | Sprachen                    | nur Deutsch (Schweiz)                                                                                                           | BESCHLOSSEN |
| E15 | Schreibrechte               | Mitteilungen, Termine und Handbuch schreiben alle; eigene ändert die Person selbst, fremde und Anheften nur die Redaktion (#32) | BESCHLOSSEN |
| E16 | Löschfristen                | Mitteilungen, Termine, Umfragen, Reservationen 365 Tage, Pinnwand 30 Tage nach Ablauf; einstellbar (#33)                        | BESCHLOSSEN |
| E17 | Suche über Module           | später, zusammen mit EduKSX-Ident (#36)                                                                                         | BESCHLOSSEN |
| E18 | Export des Verzeichnisses   | CSV und Druck, zusätzlich Excel (#35)                                                                                           | BESCHLOSSEN |
| E19 | Archiv | anbieten, dann löschen: Mitteilungen gehen nach Ablauf der Frist als Paket (PDF/A, CSV) an die Administration, höchstens ein Angebot je Monat; gelöscht wird erst nach dem Entscheid (#39). Welche Unterlagen archivwürdig sind, klärt #2 | BESCHLOSSEN (Architektur DB B3) |
| E20 | Auskunft an sich selbst | «Meine Daten» für jedes Konto, nur Angaben mit sicherem Bezug zum Konto (#40) | BESCHLOSSEN (Architektur DB B8) |
| E21 | Löschregister | in eigenem Volume, bei jedem Start angewendet; ohne lesbares Register kein Start (#41) | BESCHLOSSEN (Architektur DB B3) |
| E22 | Papierkorb | alle Hauptobjekte ausser Gruppen (nur ausschaltbar), Modulverbindungen und Reservationen (nur absagbar): 30 Tage, einstellbar; zurückholen darf die Redaktion, die Administration kann ihr das entziehen; sofort endgültig löschen nur die Administration (#42) | BESCHLOSSEN (Architektur DB B3) |
| E23 | Konten im Papierkorb | Sperren ist die vorläufige Löschung (Anmeldung zu, Sitzungen beendet, umkehrbar), Löschen ist sofort endgültig; eine automatische Löschung gesperrter Konten nach Frist fehlt und wird mit EduKSX-Ident geklärt (#26) | OFFEN |

## 5. Umsetzung

- **Daten:** [DATENMODELL.md](DATENMODELL.md). Jede Tabelle trägt die Organisation; jede Spalte hat eine Datenklasse.
- **Datenschutz (IDG Kanton Zürich):** [DATENSCHUTZ.md](DATENSCHUTZ.md), [DATENSCHUTZ-VERZEICHNIS.md](DATENSCHUTZ-VERZEICHNIS.md).
  Löschfristen laufen täglich, einstellbar in der Administration. Auskunft zu einer Person auf Knopfdruck.
- **Schnittstellen:** `openapi/intranet-v1.json`; Steckbrief `/.well-known/eduksx-module.json`.
- **Betrieb:** ein Docker-Container `eduksx-intranet` und einer für die täglichen Aufgaben, siehe [BETRIEB.md](BETRIEB.md).
- **Prüfungen:** `composer ci:check`, dazu Bildschirm- und Barrierefreiheitsprüfung mit `scripts/barrierefreiheit.mjs`.

## 6. Issues

Umgesetzt in den Meilensteinen 0.1.0 bis 0.5.0 (Tabelle in Kapitel 3). Kalender-Abo: #24 (Im Test).
Nicht im Intranet, siehe Kapitel 2: #19 bis #22. Weitere Sprachen: #23 (Idee).
Nach Entscheid: Schreibrechte #32, Fristen und Dateigrösse #33, Weisungen #34,
Excel #35 (Im Test); aus dem Abgleich mit der Architektur: Archivangebot #39, «Meine Daten» #40,
Löschregister #41, Papierkorb #42 (Im Test) und eingeschränkte Bearbeitung #43 (`triage`); Suche über Module #36 (`triage`). Vor dem Echtbetrieb: #2 (Datenschutz) und #26 (EduKSX-Ident).

## 7. Verlauf

- 2026-12-24: Konzept angelegt und umgesetzt.
- 2026-12-24: Fragen F1 bis F12 entschieden, Kalender-Abo ergänzt.
- 2026-12-24: Fragen F13 bis F21 entschieden, Schreibrechte, Löschfristen und Dateigrösse angepasst.
- 2026-12-24: Abgleich mit der Architektur, E19 bis E21 ergänzt.
- 2026-12-24: Papierkorb umgesetzt, E22 und E23 ergänzt.
