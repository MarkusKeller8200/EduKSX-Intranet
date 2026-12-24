# Betrieb – EduKSX-Intranet

## Im eigenen Docker (Test mit erfundenen Daten)

Voraussetzungen unter Windows: Git, Docker Desktop, dazu die [GitHub CLI](https://cli.github.com) (einmal `gh auth login`) zum
Mergen aus dem Script.

`scripts\intranet-aktualisieren.cmd` doppelklicken. Das Script

1. zeigt die offenen Pull Requests und mergt den gewählten nach Rückfrage, sofern alle Prüfungen bestanden sind,
2. holt `main` und bricht ab, wenn es eigene, nicht eingecheckte Änderungen gibt,
3. baut das Image `eduksx-intranet:local`,
4. ersetzt den Container `eduksx-intranet`; dabei entsteht zuerst eine Sicherung der Datenbank,
5. legt beim ersten Mal das Administrationskonto an, schreibt das Einmal-Passwort nach `docker\einmal-passwort.txt` und bietet
   Beispielinhalte an. Die Datei bleibt auf dem Rechner (steht in `.gitignore`); nach der ersten Anmeldung löschen.
   Dort richtet man den zweiten Faktor ein und ersetzt das Einmal-Passwort durch ein eigenes.

Startet der neue Stand nicht, läuft danach wieder der vorherige.

Noch kein Klon auf dem Rechner? Die beiden Dateien `intranet-aktualisieren.cmd` und `intranet-aktualisieren.ps1` in einen Ordner
legen und die `.cmd` starten: Der Klon entsteht daneben im Ordner `EduKSX-Intranet`.

| Aufruf | Wirkung |
| --- | --- |
| `intranet-aktualisieren.cmd -PullRequest 28` | diesen Pull Request vorschlagen |
| `intranet-aktualisieren.cmd -OhneMerge` | nur `main` holen und ausrollen |
| `intranet-aktualisieren.cmd -Konto name@schule.example` | Konto ohne Rückfrage anlegen; besteht es, neues Einmal-Passwort |
| `intranet-aktualisieren.cmd -Beispiele` | mit `-Konto` beim ersten Mal: Beispielinhalte ohne Rückfrage |
| `intranet-aktualisieren.cmd -Zweig <name>` | einen anderen Zweig ansehen, ohne zu mergen |

Ohne Script, zum Beispiel unter Linux: `cd docker && docker compose up -d --build`, danach
`docker exec -it -u www-data eduksx-intranet php artisan intranet:konto-anlegen name@schule.example --rolle=admin`.
Beispielinhalte: `docker exec -u www-data eduksx-intranet php artisan intranet:demo`.

## Einstellungen in `docker/.env`

Die Datei entsteht beim ersten Start und kommt nie ins Repository. `NAME_FILE=/pfad` liest jeden Wert aus einer Datei.

| Name | Vorgabe | Bedeutung |
| --- | --- | --- |
| `INTRANET_PORT`, `INTRANET_BIND` | 8090, 127.0.0.1 | Adresse auf diesem Rechner; das Script nimmt den ersten freien Port ab 8090 |
| `APP_URL` | http://localhost:8090 | öffentliche Adresse |
| `APP_ENV` | staging | `production` im Echtbetrieb: keine Beispieldaten, Module nur über öffentliche Adressen |
| `APP_STUFE` | dev | Stempel der Version: dev, beta, rc, stabil |
| `APP_KEY` | im Volume erzeugt | Schlüssel der Anwendung; geht er verloren, sind die zweiten Faktoren verloren |
| `SESSION_SECURE_COOKIE` | false lokal, sonst true | Cookies nur über HTTPS |
| `EDUKSX_ORGANIZATION_ID` | Entwicklungswert | UUID der Schule, Pflicht im Echtbetrieb |
| `EDUKSX_ERASURE_KEY` | im Volume erzeugt | Schlüssel des Löschregisters; im Echtbetrieb getrennt setzen und aufbewahren |
| `INTRANET_MODULES_PRIVATE_NETWORK` | ausserhalb der Produktion an | EduKSX-Module auch über `http` und interne Adressen verbinden |

Betreiber, Bereiche, Aufbewahrung und Verweise der Fusszeile stehen in der Anwendung unter Administration › Einstellungen.

## Module verbinden

Administration › EduKSX-Module › «Modul verbinden» mit der Adresse des Moduls. Läuft es auf demselben Rechner in Docker, lautet
sie `http://host.docker.internal:<port>`; damit sie auch im Browser stimmt, muss dieser Name auf dem Rechner auflösen
(Docker Desktop richtet das ein). Das Intranet liest nur den Steckbrief `/.well-known/eduksx-module.json`.

Der umgekehrte Weg: Administration › Modulzugänge legt ein Token an. Damit liest ein Modul Termine
(`GET /api/v1/module/events`) oder veröffentlicht Mitteilungen (`POST /api/v1/module/announcements`).

### Grosse Dateien

Dokumente dürfen bis 100 MB gross sein (`docker/php.ini`, `config/intranet.php`). Ein vorgeschalteter Reverse-Proxy muss Anfragen bis
108 MB durchlassen, z. B. `client_max_body_size 108m` bei nginx. Speicherplatz und Sicherung des Volumes entsprechend planen.

### Kalender-Abo

Kalender rufen `/kalender-abo/<geheim>.ics` ohne Anmeldung ab. Der Container protokolliert diese Abrufe nicht. Ein vorgeschalteter
Reverse-Proxy muss den Pfad `/kalender-abo/` ebenfalls aus seinem Protokoll ausnehmen. Dienste wie Outlook im Web brauchen eine
aus dem Internet erreichbare HTTPS-Adresse; lokal unter `localhost` funktioniert das Abo nur mit einem Kalender auf demselben Rechner.

## Echtbetrieb

Ein Echtbetrieb ist noch nicht freigegeben, siehe [DATENSCHUTZ](DATENSCHUTZ.md) und Issues #2 und #26. Vorgesehen sind
PostgreSQL 18 (`docker/compose.postgres.yaml`), ein Reverse Proxy mit HTTPS davor und `APP_ENV=production`. Das Intranet vertraut
den Kopfzeilen des Proxys; der Port des Containers darf darum nie direkt aus dem Netz erreichbar sein.

## Sicherung

| Was | Was geschieht | Wiederherstellen |
| --- | --- | --- |
| SQLite | vor jedem Start des Containers eine Kopie in `storage/app/backups` (die letzten zehn) | Container stoppen, Kopie über `storage/app/database/intranet.sqlite` legen, starten |
| PostgreSQL | nichts von selbst; der Betrieb sichert mit `pg_dump` | `pg_restore` in eine leere Datenbank |
| Hochgeladene Dokumente | nichts von selbst; sie liegen in `storage/app/private` | Ordner zurückkopieren, passend zum Stand der Datenbank |
| Schlüssel `storage/app/.app_key` | nichts von selbst | getrennt und geschützt aufbewahren |

### Löschregister

Damit eine zurückgespielte Sicherung keine gelöschten Personen wiederbringt, hält das Intranet jede endgültige Löschung verschlüsselt
in einem eigenen Volume fest (`eduksx-intranet_intranet-loeschregister`). Beim Start wendet es das Register an, bevor es antwortet;
lässt sich das Register nicht lesen, startet der Container nicht.

- Eine Sicherung nur in das Volume der Datenbank zurückspielen, nie in das des Löschregisters.
- `storage/app/.erasure_key` gehört zum Register: Geht der Schlüssel verloren, ist es nicht mehr lesbar.
- Sicherungen aus der Zeit vor dem Stichtag kennt das Register nicht; ihn nennt
  `docker exec eduksx-intranet php artisan eduksx:loeschregister --pruefen`.
- Was nur im Papierkorb liegt, steht noch nicht im Register: Eine ältere Sicherung bringt es als vorhandenen Eintrag zurück.
- Dateien von Dokumenten löscht das Register nicht: Wer das ganze Volume `intranet-storage` zurückspielt, entfernt seither gelöschte
  Dateien von Hand.

Die Kopien liegen im selben Volume wie die Datenbank und sind nicht verschlüsselt. Sie schützen vor einem misslungenen Update,
nicht vor dem Verlust des Rechners. Das ganze Volume heisst `eduksx-intranet_intranet-storage`; `docker compose down -v` löscht es
mit allen Daten, auch dem Löschregister.

## Laufende Arbeiten

Der Container `eduksx-intranet-scheduler` führt aus: `intranet:aufraeumen` täglich um 03:20 (Löschfristen, Papierkorb, Archivangebote) und
`intranet:module-pruefen` stündlich (Steckbriefe der verbundenen Module), dazu die Aufgaben von `eduksx/core`.

Überwachen: `/up` (läuft die Anwendung), `/health` (Datenbank und Prüfungen), Administration › System und Sicherungen.
