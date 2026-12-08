<?php

return [
    'enabled' => env('TENANCY_ENABLED', false),
    'domain' => env('TENANCY_DOMAIN', 'pos.test'),
    'origin' => env('TENANCY_ORIGIN', 'https://admin.pos.test'),
    'ip_preview' => env('TENANCY_IP_PREVIEW', false),
    'ip_tenants' => env('TENANCY_IP_TENANTS', ''),
    'ip_port_range' => env('TENANCY_IP_PORT_RANGE', ''),
    'sqlite_path' => env('TENANCY_SQLITE_PATH', storage_path('app/tenant-databases')),
];
