# EduKSX-Intranet – Projektstand

> Stand 2026-12-24 (23:00): Alle Bereiche der Meilensteine 0.1.0 bis 0.5.0 sind auf `main` und im Beta-Test durch
> Projektverantwortliche:r. Kein Release, kein Echtbetrieb.

## Umgesetzt

| Bereich | Stand | Seit Version | Konzept |
| --- | --- | --- | --- |
| Grundgerüst, Anmeldung mit zweitem Faktor (#4) | im Beta-Test | 0.1.0 | [KONZEPT-INTRANET](KONZEPT-INTRANET.md) |
| Start, Mitteilungen, Termine, Pinnwand, Umfragen (#5 bis #9) | im Beta-Test | 0.1.0 | Kapitel 3 |
| Dokumente, Handbuch, Verzeichnis, Suche und Glocke (#10, #11, #12, #15) | im Beta-Test | 0.1.0 | Kapitel 3 |
| Reservationen, Fachanwendungen, EduKSX-Module (#13, #14, #16) | im Beta-Test | 0.1.0 | Kapitel 3 |
| Administration, API v1, Docker, Script für Windows (#17, #18) | im Beta-Test | 0.1.0 | Kapitel 3 und 5 |
| Kalender-Abo (#24) | im Beta-Test | 0.1.0 | E13 |
| Weisungen (#34), Verzeichnis als Excel (#35) | im Beta-Test | 0.1.0 | E4, E18 |
| Schreibrechte (#32), Löschfrist und Dateigrösse (#33) | im Beta-Test | 0.1.0 | E15, E16, E8 |
| Archivangebot (#39), «Meine Daten» (#40), Löschregister (#41) | im Beta-Test | 0.1.0 | E19 bis E21 |
| Papierkorb (#42) | im Beta-Test nach dem Merge | 0.1.0 | E22, E23 |

## Offen bzw. geplant

- Datenschutz: DSFA bzw. Vorabkontrolle (#2), Anmeldung über EduKSX-Ident (#26), beide vor dem Echtbetrieb
- Entschieden, nicht im Intranet: Geräteausgabe (#19), Inspektion und Defekte (#20), Kurse (#21), Serienbriefe (#22)
- Aus der Architektur, noch ohne Freigabe: eingeschränkte Bearbeitung einer Person (#43)
- Mit EduKSX-Ident: Suche über Module (#36)
- Idee: weitere Sprachen (#23)
- Fragen, alle entschieden: [entscheide/2026-12-24-offene-fragen.md](entscheide/2026-12-24-offene-fragen.md)

## Technik

- Laravel 13, Inertia 3, React 19, `@eduksx/ui`, `eduksx/core`; SQLite lokal, PostgreSQL im Betrieb
- Seiten: `resources/js/pages/`, Menü und Sitemap aus `resources/js/lib/pages.json`
- Fachlogik: `app/Http/Controllers`, `app/Modules` (Steckbriefe), `app/Privacy` (Löschfristen, Auskunft), `app/Data` (Datenklassen)
- API: `openapi/intranet-v1.json`, Steckbrief `/.well-known/eduksx-module.json`
- Prüfen: `composer ci:check`; Oberfläche: `node scripts/barrierefreiheit.mjs <adresse> <e-mail> <passwort>`
