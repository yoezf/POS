<?php

/*
 | Permissions and the default roles. The role screen shows the groups in this order; seeding
 | (php artisan db:seed --class=RolesSeeder) adds any new permission without touching what an
 | owner already ticked on their own roles.
 */
return [
    'permissions' => [
        'Kasir' => [
            'pos.sell' => 'Jualan di kasir',
            'pos.discount' => 'Beri diskon di kasir',
            'pos.void' => 'Batalkan atau retur penjualan',
            'promos.manage' => 'Kelola promo dan voucher',
            'shift.manage' => 'Buka dan tutup shift kasir',
        ],
        'Dapur' => [
            'kitchen.view' => 'Lihat Layar Dapur dan tandai pesanan siap',
        ],
        'Produk & stok' => [
            'products.manage' => 'Kelola produk, kategori, topping, resep',
            'stock.count' => 'Hitung stok dan catat barang keluar',
            'stock.transfer' => 'Transfer stok antar outlet',
            'purchases.manage' => 'Catat pembelian dan supplier',
        ],
        'Laporan' => [
            'reports.sales' => 'Laporan penjualan',
            'reports.finance' => 'Laba rugi dan laporan shift',
            'expenses.manage' => 'Catat pengeluaran operasional',
            'ai.ask' => 'Tanya AI (laporan dan analisis)',
        ],
        'Pengaturan' => [
            'outlets.manage' => 'Kelola outlet',
            'users.manage' => 'Kelola pengguna',
            'roles.manage' => 'Kelola peran dan izin',
            'settings.manage' => 'Pengaturan usaha, metode bayar, struk',
        ],
    ],

    // Default roles for a new business. 'Pemilik' always has every permission (see AuthServiceProvider gate).
    'roles' => [
        'Pemilik' => '*',
        'Admin' => ['pos.sell', 'pos.discount', 'pos.void', 'promos.manage', 'shift.manage', 'kitchen.view', 'products.manage', 'stock.count',
            'stock.transfer', 'purchases.manage', 'reports.sales', 'reports.finance', 'expenses.manage', 'ai.ask', 'outlets.manage', 'users.manage', 'settings.manage'],
        'Kasir' => ['pos.sell', 'shift.manage', 'kitchen.view'],
        'Dapur' => ['kitchen.view'],
        'Gudang' => ['stock.count', 'stock.transfer', 'purchases.manage'],
    ],

    // The product itself (not the business using it): rename it here once the name is chosen.
    'product' => [
        'name' => env('POS_PRODUCT_NAME', 'Hormone Growth'),
        'vendor_whatsapp' => env('POS_VENDOR_WHATSAPP'), // shown on the package page, e.g. 6281234567890
    ],

    // Packages. outlets/users null = not limited (Pro outlets come from the license).
    'plans' => [
        'gratis' => ['label' => 'Gratis', 'rank' => 0, 'outlets' => 1, 'users' => 2],
        'usaha' => ['label' => 'Usaha', 'rank' => 1, 'outlets' => 1, 'users' => 5],
        'pro' => ['label' => 'Pro', 'rank' => 2, 'outlets' => null, 'users' => null],
    ],
    // Feature => [lowest package, what it is]. Anything not listed is in every package.
    'features' => [
        'open_bill' => ['usaha', 'Open bill & split bill'],
        'kitchen' => ['usaha', 'Layar Dapur & tiket dapur'],
        'recipes' => ['usaha', 'Resep bahan & HPP otomatis'],
        'purchases' => ['usaha', 'Pembelian & supplier'],
        'stock_ops' => ['usaha', 'Hitung stok & barang keluar'],
        'reports' => ['usaha', 'Menu terlaris, laba rugi, laporan lebih dari 30 hari'],
        'tax' => ['usaha', 'Pajak PB1 & service charge'],
        'alerts' => ['usaha', 'Peringatan margin, pengawasan kasir, ringkasan harian WhatsApp'],
        'promos' => ['usaha', 'Promo & voucher'],
        'expenses' => ['usaha', 'Pengeluaran operasional & laba bersih'],
        'ai' => ['pro', 'Asisten AI: tanya laporan lewat chat'],
        'approvals' => ['usaha', 'PIN atasan untuk pembatalan & diskon besar'],
        'transfer' => ['pro', 'Transfer stok antar-outlet'],
        'roles' => ['pro', 'Atur peran & izin sendiri'],
    ],
    'trial_days' => 14,     // a new install runs Pro this long without a license
    'trial_outlets' => 3,
    'grace_days' => 7,      // after a license ends, before falling back to Gratis
    'summary_at' => env('POS_SUMMARY_AT', '23:00'), // daily WhatsApp summary to the owner

    // Checks license codes. The matching private key stays on the seller's laptop (Desktop\pos-lisensi).
    'license_public_key' => env('POS_LICENSE_PUBLIC_KEY', <<<'PEM'
-----BEGIN PUBLIC KEY-----
MFkwEwYHKoZIzj0CAQYIKoZIzj0DAQcDQgAESfvlbQfBuTtwntsYg/hdTldSL2vR
aawzlNyLTG91LfqxtUZuNiAR51+NS0lXNjdeyOvNXRPKcOoiKTZtLMh7sw==
-----END PUBLIC KEY-----
PEM),

    // Daily backup (php artisan pos:backup, scheduled 02:00). backup_disk: a filesystem disk for a second
    // copy off this server, e.g. "s3" for Cloudflare R2 / Backblaze B2 (needs league/flysystem-aws-s3-v3).
    'backup' => [
        'keep' => 14,
        'disk' => env('BACKUP_DISK'),
        'mysqldump' => env('MYSQLDUMP_PATH', 'mysqldump'),
        'mysql' => env('MYSQL_PATH', 'mysql'),
    ],
];
