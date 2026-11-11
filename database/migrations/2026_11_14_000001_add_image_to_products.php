<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Path on the public disk (products/<uuid>.jpg). No photo: the screens show an icon instead.
        Schema::table('products', function (Blueprint $table) {
            $table->string('image', 120)->nullable()->after('sku');
        });
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('image'));
    }
};
