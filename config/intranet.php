<?php

return [
    /*
    | Organisation (Mandant) dieser Instanz: UUID aus EduKSX-Ident; leer = fester Entwicklungswert (nur ausserhalb Produktion).
    */
    'organization_id' => env('EDUKSX_ORGANIZATION_ID') ?: '01937a00-0000-7000-8000-00000000f10e',

    /*
    | Dokumente: Höchstgrösse (auch docker/php.ini und Webserver) und erlaubte Dateitypen. Dateien werden immer heruntergeladen,
    | nie im Browser angezeigt.
    */
    'documents' => [
        'max_kilobytes' => 100 * 1024,
        'types' => ['pdf', 'docx', 'xlsx', 'pptx', 'dotx', 'xltx', 'potx', 'odt', 'ods', 'odp', 'txt', 'csv', 'png', 'jpg', 'jpeg', 'webp', 'zip'],
    ],

    /*
    | Module im internen Netz (private Adressen, http): Vorgabe nur ausserhalb der Produktion.
    */
    'modules_private_network' => (bool) env('INTRANET_MODULES_PRIVATE_NETWORK', env('APP_ENV') !== 'production'),

    'step_up_minutes' => 10,

    'footer' => [
        'repository' => env('INTRANET_REPOSITORY_URL', 'https://github.com/MarkusKeller8200/EduKSX-Intranet'),
        'build' => env('APP_BUILD', ''),
        'stage' => env('APP_STUFE', 'dev'),
    ],
];
