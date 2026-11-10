<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stock per outlet, and the ledger (kartu stok): every change with its reason, who did it and the
 * balance after it. The stock table is only ever changed through App\Services\StockService.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stocks', function (Blueprint $table) {
            $table->foreignId('outlet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->decimal('qty', 16, 4)->default(0); // in the product's own unit
            $table->timestamps();
            $table->primary(['outlet_id', 'product_id']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->decimal('qty', 16, 4);            // + in, - out, in the product's own unit
            $table->decimal('balance', 16, 4);        // stock right after this movement
            $table->string('type', 20)->index();      // opening, adjust, sale, purchase, transfer_in, transfer_out, count, waste
            $table->string('reference', 60)->nullable()->index(); // e.g. the sale number
            $table->string('note', 255)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->useCurrent()->index();
            $table->index(['outlet_id', 'product_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stocks');
    }
};
