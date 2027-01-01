# Changelog – EduKSX-Intranet

Format angelehnt an [Keep a Changelog](https://keepachangelog.com/de/), Versionen nach
[Semantic Versioning](https://semver.org/lang/de/) (MAJOR.MINOR.PATCH). Neue Einträge kommen laufend unter
**Unveröffentlicht**; `python3 .github/blueprint/release.py set X.Y.Z --commit` macht daraus eine Version.

## [Unveröffentlicht]

### Hinzugefügt

- **Grundgerüst (#4):** Anmeldung mit lokalem Konto und Pflicht zum zweiten Faktor und zum
  Ersetzen des Einmal-Passworts, Rollen und Zielgruppen, Darstellung hell und dunkel.
- **Kommunikation (#5 bis #9):** Start mit Überblick, Mitteilungen, Termine mit Kalender, Pinnwand, Umfragen (anonym oder namentlich).
- **Wissen (#10, #11, #12, #15):** Dokumente und Links, Handbuch mit Fassungen und Prüfdatum, Verzeichnis mit Notfallnummern,
  gemeinsame Suche und Glocke.
- **Ressourcen und Anwendungen (#13, #14, #16):** Räume und Geräte reservieren, Fachanwendungen öffnen oder einbetten, EduKSX-Module
  über ihren Steckbrief verbinden.
- **Administration (#17):** Konten, Gruppen, Kategorien, Standorte, abschaltbare Bereiche, Löschfristen, Auskunft an Personen.
- **Betrieb (#18):** API v1 mit OpenAPI, Docker-Container `eduksx-intranet`, Script für Windows zum Mergen, Bauen und Starten mit
  Rückkehr zum vorherigen Stand.
- **Kalender-Abo (#24):** Termine für alle in Outlook oder auf dem Telefon, über eine geheime Adresse je Konto. Sie lässt sich
  ersetzen und beenden.
- **Weisungen (#34):** Die Redaktion verlangt bei einer Mitteilung eine Bestätigung und sieht, wer noch fehlt. Gespeichert wird
  nur der Klick auf «Gelesen», nie das Öffnen.
- **Verzeichnis als Excel-Datei (#35),** zusätzlich zu CSV und Druck. Das Image enthält dafür die PHP-Erweiterung zip.
- **Archivangebot (#39):** Mitteilungen verschwinden nach Ablauf der Frist nicht mehr von selbst. Das Intranet legt höchstens
  einmal im Monat ein Paket mit PDF/A, CSV und Prüfsummen an; gelöscht wird erst nach dem Entscheid unter Administration › Archiv.
- **Meine Daten (#40):** Jede Person sieht und speichert die Angaben zum eigenen Konto, im Menü beim eigenen Namen.
- **Löschregister (#41):** Gelöschte Konten und Einträge bleiben gelöscht, auch wenn der Betrieb eine ältere Sicherung zurückspielt.
- **Papierkorb (#42):** Gelöschte Inhalte lassen sich 30 Tage lang zurückholen, danach sind sie samt Datei und Verlauf weg. Die
  Administration stellt die Frist ein, löscht auf Wunsch sofort und bestimmt, ob die Redaktion den Papierkorb nutzt.
- **Doku:** Konzept, Datenmodell, Betrieb, Entwürfe zum Datenschutz, gesammelte Fragen.

### Behoben

- **Sicherheit:** PHP-Pakete mit gemeldeten Lücken aktualisiert.
- **Archiv im Menü (#39):** Der Eintrag Administration › Archiv fehlte im Menü; die Seite war nur über die Adresse und das Cockpit
  erreichbar.

### Geändert

- **Schreibrechte (#32):** Alle Mitarbeitenden schreiben Mitteilungen, Termine und Handbuchseiten und ändern die eigenen. Fremde
  Beiträge ändert und anheften darf nur die Redaktion.
- **Löschfrist und Dateigrösse (#33):** Mitteilungen und Termine verschwinden nach 1 Jahr statt nach 2, Dokumente dürfen bis 100 MB
  gross sein.
- **Einstellungen auf GitHub (#25):** Das Secret `BLUEPRINT_ADMIN_TOKEN` ist eingetragen, «Einstellungen anwenden» hat
  Rulesets, Actions-Richtlinie, Umgebungen und Dependabot gesetzt. Die Einstellungen von Hand sind erledigt und in
  `.github/blueprint.toml` unter `von_hand_erledigt` festgehalten.
