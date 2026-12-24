# EduKSX-Intranet

Interne Plattform einer Schule: Mitteilungen, Handbuch, Dokumente, Verzeichnis, Reservationen und Fachanwendungen an einem Ort, dazu der Einstieg in die übrigen EduKSX-Module. Für Mitarbeitende und Lehrpersonen.

![Startseite mit erfundenen Daten](public/hilfe-bilder/start.png)

Stand: Entwicklung, nur mit erfundenen Daten. Ein Echtbetrieb ist noch nicht freigegeben.

## Bereiche

| Bereich | Inhalt |
| --- | --- |
| Start | Neues, nächste Termine, offene Umfragen, eigene Reservationen, Anwendungen |
| Kommunikation | Mitteilungen, Termine (auch als Kalender-Abo), Pinnwand, Umfragen |
| Wissen | Handbuch mit Fassungen, Dokumente und Links, Verzeichnis mit Notfallnummern |
| Reservationen | Räume und Geräte, wöchentlich wiederholt, mit oder ohne Freigabe |
| Anwendungen | Fachanwendungen und verbundene EduKSX-Module |
| Administration | Konten, Gruppen, Bereiche, Aufbewahrung, Auskunft, Sicherheitsprotokoll |

Was das Intranet bewusst anderen Modulen überlässt, steht im [Konzept](docs/KONZEPT-INTRANET.md).

## Im eigenen Docker starten

Windows: `scripts\intranet-aktualisieren.cmd` doppelklicken. Das Script mergt nach Rückfrage, holt `main`, baut das Image und
startet den Container `eduksx-intranet` auf <http://localhost:8090>. Beim ersten Mal legt es ein Konto an.

Linux und macOS:

```sh
cd docker && docker compose up -d --build
docker exec -it -u www-data eduksx-intranet php artisan intranet:konto-anlegen name@schule.example --rolle=admin
docker exec -u www-data eduksx-intranet php artisan intranet:demo   # Beispielinhalte, freiwillig
```

Einstellungen, Sicherung und Echtbetrieb: [docs/BETRIEB.md](docs/BETRIEB.md).

## Entwickeln

PHP 8.5, Node 26, Composer. `composer setup`, danach `composer dev`; alle Prüfungen mit `composer ci:check`.
Dokumente: [Projektstand](docs/PROJEKTSTAND.md), [Datenmodell](docs/DATENMODELL.md), [Datenschutz](docs/DATENSCHUTZ.md),
[Rollen und Rechte](docs/ROLLEN-RECHTE.md), [API](openapi/intranet-v1.json).

## Mitmachen

Fehler, Verbesserungen und Ideen bitte über die Issue-Formulare melden. Wie Meldungen freigegeben und umgesetzt
werden, steht in [CONTRIBUTING.md](CONTRIBUTING.md) und [docs/GITHUB-ABLAUF.md](docs/GITHUB-ABLAUF.md).
Sicherheitslücken bitte nicht öffentlich melden, sondern wie in [SECURITY.md](SECURITY.md) beschrieben.

## Versionen

Änderungen stehen im [CHANGELOG.md](CHANGELOG.md). Releases entstehen nach Freigabe automatisch (`VERSION`,
Workflow `release.yml`).

## Unterstützen

[![GitHub Sponsors](docs/unterstuetzen-github-sponsors.svg)](https://github.com/sponsors/MarkusKeller8200)
[![Unterstützen auf Ko-fi](docs/unterstuetzen-ko-fi.svg)](https://ko-fi.com/markussxch)

Weitere Wege, auch ohne Geld: [docs/UNTERSTUETZEN.md](docs/UNTERSTUETZEN.md)
