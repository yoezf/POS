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
        'Admin' => ['pos.sell', 'pos.discount', 'pos.void', 'shift.manage', 'kitchen.view', 'products.manage', 'stock.count',
            'stock.transfer', 'purchases.manage', 'reports.sales', 'reports.finance', 'outlets.manage', 'users.manage', 'settings.manage'],
        'Kasir' => ['pos.sell', 'shift.manage', 'kitchen.view'],
        'Dapur' => ['kitchen.view'],
        'Gudang' => ['stock.count', 'stock.transfer', 'purchases.manage'],
    ],
];
