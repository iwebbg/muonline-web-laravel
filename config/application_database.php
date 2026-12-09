<?php

return [
    'bootstrap' => [
        'enabled' => env('APP_DB_BOOTSTRAP', false),
        'admin_connection' => env('DB_CONNECTION') === 'pgsql' ? 'application_admin_pgsql' : 'application_admin',
    ],

    'application_role' => 'muonline_web_application',
];
