<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Only what every install needs; the first outlet and owner come from php artisan pos:install. */
    public function run(): void
    {
        $this->call(RolesSeeder::class);
    }
}
