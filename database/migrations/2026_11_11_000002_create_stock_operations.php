<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stock operations: suppliers and purchases (stock in, latest buying price), transfers between
 * outlets (sent, then received with what really arrived), blind stock counts, and waste.
 * Every change of stock goes through App\Services\StockService.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('phone', 30)->nullable();
            $table->string('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('outlet_id')->constrained();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->date('purchased_on')->index();
            $table->decimal('total', 14, 2)->default(0);
            $table->string('note', 255)->nullable();
            $table->string('status', 10)->default('posted'); // posted, void
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained();
            $table->decimal('qty', 14, 4);            // as bought, in unit_id
            $table->foreignId('unit_id')->constrained('units');
            $table->decimal('qty_stock', 16, 4);      // the same in the product's own unit
            $table->decimal('price', 14, 2);          // per unit_id
            $table->decimal('total', 14, 2);
        });

        Schema::create('transfers', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('from_outlet_id')->constrained('outlets');
            $table->foreignId('to_outlet_id')->constrained('outlets');
            $table->foreignId('user_id')->constrained();
            $table->string('status', 10)->index();    // sent, received, cancelled
            $table->string('note', 255)->nullable();
            $table->timestamp('received_at')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('transfer_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transfer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained();
            $table->decimal('qty', 16, 4);            // sent, in the product's unit
            $table->decimal('qty_received', 16, 4)->nullable();
        });

        Schema::create('stock_counts', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('outlet_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->string('note', 255)->nullable();
            $table->decimal('value_difference', 14, 2)->default(0); // sum of difference x cost
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('stock_count_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_count_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained();
            $table->decimal('system_qty', 16, 4);     // what the system had when the count was saved
            $table->decimal('counted_qty', 16, 4);
            $table->decimal('cost', 14, 2);           // unit cost at that moment, for the value of the difference
        });

        Schema::create('wastes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->decimal('qty', 16, 4);            // in the product's unit
            $table->string('reason', 20)->index();    // rusak, basi, tumpah, dicicip, lain
            $table->string('note', 255)->nullable();
            $table->decimal('value', 14, 2);          // qty x cost at that moment
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        foreach (['wastes', 'stock_count_items', 'stock_counts', 'transfer_items', 'transfers', 'purchase_items', 'purchases', 'suppliers'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
