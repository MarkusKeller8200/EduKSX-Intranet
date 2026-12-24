<?php

/*
| Einstellungen von eduksx/core für dieses Modul. Was hier fehlt, gilt nach vendor/eduksx/core/config/eduksx.php.
*/
return [
    'module' => 'intranet',

    'version' => env('EDUKSX_VERSION'),

    'manifest' => [
        'name' => 'EduKSX-Intranet',
        'operation_mode' => 'isolated',
        'api_versions' => ['v1'],
        'scopes_offered' => ['intranet:events.read', 'intranet:announcements.write'],
        'scopes_required' => [],
        'roles' => [],
        'events_emitted' => [],
        'events_consumed' => ['planner.event.changed'],
        'classification' => 'confidential',
        'standards' => ['db' => '1.5', 'api' => '1.3'],
        'data_license' => null,
        'urls' => [
            'openapi' => '/openapi/intranet-v1.json',
            'docs' => '/api/docs',
            'security_contact' => 'https://github.com/MarkusKeller8200/EduKSX-Intranet/security',
        ],
        'ui' => ['menu' => [['title' => 'Intranet', 'url' => '/']]],
    ],

    /*
    | Rechte je Rolle. Welche Inhalte eine Person sieht, hängt zusätzlich von ihren Gruppen ab (App\Models\Concerns\HasAudience).
    */
    'access' => [
        'abilities' => [
            'content.read' => ['scope_action' => 'read', 'label' => 'Inhalte der eigenen Zielgruppen lesen'],
            'events.read' => ['scope_action' => 'read', 'label' => 'Termine ohne Zielgruppe lesen (andere Module)'],
            'participation.write' => ['scope_action' => 'write', 'label' => 'Pinnwand, Umfragen und Reservationen nutzen'],
            'content.create' => ['scope_action' => 'write', 'label' => 'Mitteilungen, Termine und Handbuchseiten schreiben, eigene ändern'],
            'content.write' => ['scope_action' => 'write', 'label' => 'Alle Inhalte pflegen: Mitteilungen, Termine, Umfragen, Dokumente, Handbuch und Verzeichnis'],
            'announcements.write' => ['scope_action' => 'write', 'label' => 'Mitteilungen veröffentlichen (andere Module)'],
            'resources.write' => ['scope_action' => 'write', 'label' => 'Räume und Geräte pflegen, Anfragen entscheiden'],
            'catalogs.write' => ['scope_action' => 'admin', 'label' => 'Gruppen, Kategorien und Standorte pflegen'],
            'apps.write' => ['scope_action' => 'admin', 'label' => 'Fachanwendungen und EduKSX-Module verbinden'],
            'administration.access' => ['scope_action' => 'admin', 'label' => 'Administration öffnen'],
            'users.manage' => ['scope_action' => 'admin', 'label' => 'Konten, Rollen und Gruppen verwalten'],
            'settings.write' => ['scope_action' => 'admin', 'label' => 'Einstellungen ändern'],
            'archive.decide' => ['scope_action' => 'admin', 'label' => 'Archivangebote herunterladen und entscheiden'],
            'trash.restore' => ['scope_action' => 'write', 'label' => 'Gelöschte Inhalte aus dem Papierkorb zurückholen'],
            'trash.purge' => ['scope_action' => 'admin', 'label' => 'Einträge im Papierkorb sofort endgültig löschen'],
            'persons.read_sensitive' => ['scope_action' => 'read', 'label' => 'Auskunft: Angaben zu einer Person zusammenstellen', 'class' => 'privileged', 'sensitive' => true],
        ],
        'roles' => [
            'reader' => ['content.read', 'events.read', 'participation.write', 'content.create'],
            'editor' => ['reader', 'content.write', 'announcements.write', 'resources.write', 'trash.restore'],
            'admin' => ['editor', 'catalogs.write', 'apps.write', 'administration.access', 'users.manage', 'settings.write', 'archive.decide', 'trash.purge', 'persons.read_sensitive'],
        ],
    ],

    'service_accounts' => [
        'ident' => ['enabled' => false, 'audience' => null, 'per_minute' => 120, 'organizations' => null, 'platform' => false],
        'technical_scopes' => [],
        'check_responsible' => (bool) env('EDUKSX_SERVICE_ACCOUNTS_CHECK_RESPONSIBLE', false),
        'privileged_scopes' => null,
        'scopes' => [],
        'scope_abilities' => [],
        'ability' => 'users.manage',
        'manage_all_ability' => 'users.manage',
        'legacy_prefixes' => [],
        'legacy_scopes' => [],
        'stored_aliases' => [],
        'models' => ['account' => null, 'token' => null, 'audit' => null],
        'tables' => ['accounts' => 'service_accounts', 'tokens' => 'service_account_tokens', 'audit' => 'service_account_audit'],
    ],

    'logging' => [
        // Texte, Verzeichnis und Reservationen nennen Personen
        'mask_keys' => ['email', 'name', 'token', 'code', 'title', 'body', 'description', 'phone', 'mobile', 'note', 'purpose', 'decision_note', 'function_title', 'q', 'text', 'values'],
        'package' => [
            'public_key' => env('EDUKSX_SUPPORT_PUBLIC_KEY'),
            'sources' => null,
            'directory' => null,
            'max_days' => 31,
            'max_bytes' => 20 * 1024 * 1024,
            'retention_days' => 30,
        ],
    ],

    /*
    | Anbieten, dann löschen: Mitteilungen gehen nach Ablauf der Frist zuerst ans Archiv (App\Privacy\AnnouncementArchive).
    */
    'archive_offers' => ['enabled' => true, 'disk' => 'local', 'path' => 'archivangebote', 'reminder_days' => 90, 'table' => 'archive_offers'],
    'auth' => [
        'local' => (bool) env('EDUKSX_AUTH_LOCAL', true),
        'admin_paths' => ['admin', 'admin/*'],
        'login_path' => '/anmelden',
        'password_blocklist' => env('EDUKSX_PASSWORD_BLOCKLIST'),
        'step_up_minutes' => 10,
        'passkeys' => ['rp_id' => null, 'rp_name' => null, 'origins' => []],
    ],

    /*
    | Prüfungen der Seite «System». Ohne «mail»: Intranet versendet keine E-Mails (KONZEPT-INTRANET, E11).
    */
    'system' => [
        'checks' => ['app_key', 'debug', 'url', 'secure_cookies', 'database', 'storage', 'queue', 'health', 'backup', 'erasure', 'ident_reconciliation', 'platform_audit'],
        'environment' => [],
        'update_check' => (bool) env('EDUKSX_UPDATE_CHECK', false),
        'update_repo' => env('EDUKSX_UPDATE_REPO'),
    ],

    /*
    | Suchmaschinen: nur öffentliche Seiten, nur in Produktion und nur, wenn die Administration es einschaltet.
    */
    'search_index' => [
        'enabled' => true,
        'public_paths' => ['/hilfe', '/rechtliches', '/datenschutz', '/impressum', '/versionen', '/entwickler', '/ki-hinweise'],
        'asset_paths' => ['/build/'],
        'setting' => 'search_index.enabled',
    ],
];
