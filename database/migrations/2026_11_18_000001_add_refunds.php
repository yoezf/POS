<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A refund is stored as a sale with negative amounts that points at the original, so every
        // report, shift count and stock figure that adds up sales nets it out without special cases.
        Schema::table('sales', function (Blueprint $table) {
            $table->foreignId('refund_of')->nullable()->after('shift_id')->constrained('sales')->nullOnDelete();
        });
        Schema::table('sale_items', function (Blueprint $table) {
            $table->foreignId('refund_item_id')->nullable()->after('parent_id')->constrained('sale_items')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sale_items', fn (Blueprint $table) => $table->dropConstrainedForeignId('refund_item_id'));
        Schema::table('sales', fn (Blueprint $table) => $table->dropConstrainedForeignId('refund_of'));
    }
};
