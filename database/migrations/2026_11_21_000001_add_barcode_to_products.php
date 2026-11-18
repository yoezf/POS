<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The code printed on the package or label; the kasir scans it with the phone camera. Apart from the SKU.
        Schema::table('products', function (Blueprint $table) {
            $table->string('barcode', 40)->nullable()->unique()->after('sku');
        });
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('barcode'));
    }
};
