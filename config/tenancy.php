<?php

return [
    'enabled' => env('TENANCY_ENABLED', false),
    'domain' => env('TENANCY_DOMAIN', 'pos.test'),
    'origin' => env('TENANCY_ORIGIN', 'https://admin.pos.test'),
    'sqlite_path' => env('TENANCY_SQLITE_PATH', storage_path('app/tenant-databases')),
];
