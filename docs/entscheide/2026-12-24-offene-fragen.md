# Offene Fragen zum Intranet, gesammelt am 2026-12-24

Auftrag: «Fragen entscheidest du selber und sammelst diese auf, damit ich diese später entscheiden kann.» Jede Frage ist
vorläufig entschieden und so umgesetzt. Ohne Antwort bleibt es dabei. Entscheide trägt Projektverantwortliche:r in die Spalte
«Status» ein: Offen, In Arbeit, Im Test, Erledigt 🟢.

## A. Zuerst entscheiden (vor dem Echtbetrieb)

| Nr. | Frage | Vorläufig so umgesetzt | Andere Möglichkeit | Status |
| --- | --- | --- | --- | --- |
| F1 | Braucht das Intranet eine DSFA bzw. Vorabkontrolle? (#2) | nur erfundene Daten, Entwurf der DSFA liegt bei | mit der Datenschutzstelle klären, dann freigeben | Offen |
| F2 | Welcher Schutzbedarf gilt? | «vertraulich», keine besonderen Personendaten | «intern», dann entfallen einzelne Auflagen | Offen |
| F3 | Anmeldung im Echtbetrieb? (#26) | lokale Konten mit zweitem Faktor | erst mit EduKSX-Ident in Betrieb gehen | Offen |
| F4 | Soll das Repository öffentlich bleiben? | ja, Code unter AGPL-3.0, ohne Angaben aus sek-intranet | privat wie sek-intranet | Offen |

## B. Umfang und Abgrenzung

| Nr. | Frage | Vorläufig so umgesetzt | Andere Möglichkeit | Status |
| --- | --- | --- | --- | --- |
| F5 | Termine im Intranet oder nur in EduKSX-Planner? | übergangsweise im Intranet; Termine aus Planner erscheinen zusätzlich, der Bereich lässt sich ausschalten | nur Planner anzeigen | Offen |
| F6 | Verzeichnis im Intranet oder aus EduKSX-Registry? | übergangsweise im Intranet, abschaltbar | auf Registry warten | Offen |
| F7 | Wohin gehören Geräteausgabe und Rücknahme? (#19) | nicht umgesetzt | Intranet oder eigenes Modul | Offen |
| F8 | Wohin gehören Inspektionsmanager und Defektmeldung? (#20) | nicht umgesetzt | EduKSX-Flow oder Intranet | Offen |
| F9 | Wohin gehören Kurse und Wahlfächer? (#21) | nicht umgesetzt | Portal oder Planner | Offen |
| F10 | Braucht es Serienbriefe? (#22) | nicht umgesetzt, Vorlagen lassen sich als Dokument ablegen | eigenes Modul | Offen |
| F11 | Weitere Sprachen? (#23) | nur Deutsch | Englisch oder Französisch ergänzen | Offen |
| F12 | Kalender abonnieren? (#24) | nicht umgesetzt, weil eine Abo-Adresse ohne Anmeldung lesbar ist | Abo mit geheimer Adresse je Konto | Offen |

## C. Verhalten

| Nr. | Frage | Vorläufig so umgesetzt | Andere Möglichkeit | Status |
| --- | --- | --- | --- | --- |
| F13 | Wer darf Mitteilungen, Termine und Handbuch schreiben? | nur Redaktion und Administration | alle Lehrpersonen | Offen |
| F14 | Soll man sehen, wer eine Mitteilung gelesen hat? | nein | Bestätigung nur bei Weisungen | Offen |
| F15 | Sind Umfragen anonym? | Vorgabe anonym, Ergebnis nach Schluss und ab drei Teilnahmen; namentlich wählbar | immer namentlich | Offen |
| F16 | Wer sieht, wer einen Raum reserviert hat? | alle sehen Name und Zeit, den Zweck nur die Person und die Redaktion | auch den Namen verbergen | Offen |
| F17 | Wie lange bleiben Inhalte? | Mitteilungen und Termine 730 Tage, Umfragen und Reservationen 365, Pinnwand 30 nach Ablauf | andere Fristen in den Einstellungen | Offen |
| F18 | E-Mail bei Neuem? | nein, die Glocke zeigt es | Zusammenfassung per E-Mail | Offen |
| F19 | Verzeichnis als Excel-Datei? | CSV (öffnet in Excel) und Druckansicht | zusätzlich echtes Excel-Format, bräuchte eine weitere Bibliothek | Offen |
| F20 | Soll die Suche auch andere EduKSX-Module durchsuchen? | nein, nur das Intranet; Module erscheinen im Menü | Suche über die API der Module, sobald diese sie anbieten | Offen |
| F21 | Dateigrösse und Dateitypen? | bis 20 MB, Office, PDF, Bilder, Text, ZIP; kein Virenscanner | grössere Dateien oder Virenscanner im Betrieb | Offen |

## D. Hinweise zum Projekt

| Nr. | Punkt | Stand | Status |
| --- | --- | --- | --- |
| H1 | Modulregister in EduKSX-Architektur | Das Register soll auf das Repository EduKSX-Intranet zeigen; gehört dort in ein eigenes Issue | Offen |
| H2 | Kalender aus `@eduksx/ui` | bekannter Befund zur Barrierefreiheit, EduKSX-UI Issue 273; die Prüfung hier nimmt genau ihn aus | Offen |
| H3 | Erster Commit auf `main` | Der Blueprint kam direkt auf den leeren Zweig `main`, seither läuft alles über Pull Requests | Erledigt 🟢 |
