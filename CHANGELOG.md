# Changelog – EduKSX-Intranet

Format angelehnt an [Keep a Changelog](https://keepachangelog.com/de/), Versionen nach
[Semantic Versioning](https://semver.org/lang/de/) (MAJOR.MINOR.PATCH). Neue Einträge kommen laufend unter
**Unveröffentlicht**; `python3 .github/blueprint/release.py set X.Y.Z --commit` macht daraus eine Version.

## [Unveröffentlicht]

### Geändert

- **Einstellungen auf GitHub (#25):** Das Secret `BLUEPRINT_ADMIN_TOKEN` ist eingetragen, «Einstellungen anwenden» hat
  Rulesets, Actions-Richtlinie, Umgebungen und Dependabot gesetzt. Die Einstellungen von Hand sind erledigt und in
  `.github/blueprint.toml` unter `von_hand_erledigt` festgehalten.
