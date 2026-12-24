# Rollen und Rechte – intranet

> Erzeugt mit `php artisan eduksx:rollen-rechte` aus `config/eduksx.php` (`access`) – nicht von Hand ändern.
> Regeln: EduKSX-Architektur KONZEPT-ROLLEN (RO1–RO3). Geprüft wird immer das Recht, nie der Rollenname.

| Recht | Bezeichnung | Scope | Schutzklasse | `reader` | `editor` | `admin` | Super-Admin |
| --- | --- | --- | --- | :---: | :---: | :---: | :---: |
| `administration.access` | Administration öffnen | `intranet:administration.admin` | privileged |  |  | ✓ | ✓ |
| `announcements.write` | Mitteilungen veröffentlichen (andere Module) | `intranet:announcements.write` | normal |  | ✓ | ✓ | ✓ |
| `apps.write` | Fachanwendungen und EduKSX-Module verbinden | `intranet:apps.admin` | privileged |  |  | ✓ | ✓ |
| `archive.decide` | Archivangebote herunterladen und entscheiden | `intranet:archive.admin` | privileged |  |  | ✓ | ✓ |
| `catalogs.write` | Gruppen, Kategorien und Standorte pflegen | `intranet:catalogs.admin` | privileged |  |  | ✓ | ✓ |
| `content.create` | Mitteilungen, Termine und Handbuchseiten schreiben, eigene ändern | `intranet:content.write` | normal | ✓ | ✓ | ✓ | ✓ |
| `content.read` | Inhalte der eigenen Zielgruppen lesen | `intranet:content.read` | normal | ✓ | ✓ | ✓ | ✓ |
| `content.write` | Alle Inhalte pflegen: Mitteilungen, Termine, Umfragen, Dokumente, Handbuch und Verzeichnis | `intranet:content.write` | normal |  | ✓ | ✓ | ✓ |
| `events.read` | Termine ohne Zielgruppe lesen (andere Module) | `intranet:events.read` | normal | ✓ | ✓ | ✓ | ✓ |
| `participation.write` | Pinnwand, Umfragen und Reservationen nutzen | `intranet:participation.write` | normal | ✓ | ✓ | ✓ | ✓ |
| `persons.read_sensitive` | Auskunft: Angaben zu einer Person zusammenstellen | `intranet:persons.read` | privileged, besonders schützenswert |  |  | ✓ | – |
| `resources.write` | Räume und Geräte pflegen, Anfragen entscheiden | `intranet:resources.write` | normal |  | ✓ | ✓ | ✓ |
| `settings.write` | Einstellungen ändern | `intranet:settings.admin` | privileged |  |  | ✓ | ✓ |
| `trash.purge` | Einträge im Papierkorb sofort endgültig löschen | `intranet:trash.admin` | privileged |  |  | ✓ | ✓ |
| `trash.restore` | Gelöschte Inhalte aus dem Papierkorb zurückholen | `intranet:trash.write` | normal |  | ✓ | ✓ | ✓ |
| `users.manage` | Konten, Rollen und Gruppen verwalten | `intranet:users.admin` | privileged |  |  | ✓ | ✓ |

Schutzklassen: `normal`; `privileged` verlangt den zweiten Faktor; `system` nur Super-Admin.
Super-Admin: alle Rechte ausser besonders schützenswerten (–); dafür braucht auch er eine Rolle (RO3) oder den
protokollierten Notfallzugriff: je Organisation höchstens 60 Minuten, mit Step-up und Grund, Meldung an die Admins (#66).
