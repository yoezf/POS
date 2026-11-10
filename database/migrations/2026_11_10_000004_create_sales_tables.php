<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Shifts (cash drawer per cashier), sales, their items (a topping is its own line under its menu line)
 * and payments (a sale can be paid with more than one method).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->decimal('opening_cash', 14, 2);
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->decimal('expected_cash', 14, 2)->nullable(); // opening + cash taken, at closing
            $table->decimal('counted_cash', 14, 2)->nullable();  // what the cashier counted (blind)
            $table->string('note', 255)->nullable();
            $table->index(['outlet_id', 'user_id', 'closed_at']);
        });

        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            // Sent by the POS so a sale retried after a dropped connection (offline queue) is saved once.
            $table->uuid('client_uuid')->nullable()->unique();
            $table->foreignId('outlet_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('shift_id')->nullable()->constrained();
            $table->string('status', 10)->index();         // open (bill not paid yet), paid, void
            $table->string('label', 60)->nullable();       // open bill name: "Meja 3", "Pak Budi"
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('discount', 14, 2)->default(0); // bill discount in rupiah
            $table->decimal('total', 14, 2)->default(0);
            $table->decimal('paid', 14, 2)->default(0);
            $table->decimal('change', 14, 2)->default(0);
            $table->string('note', 255)->nullable();
            $table->timestamp('paid_at')->nullable()->index();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason', 255)->nullable();
            $table->timestamps();
            $table->index(['outlet_id', 'status', 'paid_at']);
        });

        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('parent_id')->nullable()->constrained('sale_items')->cascadeOnDelete(); // topping -> its menu line
            $table->string('name', 120);       // as sold, kept even if the product is renamed later
            $table->decimal('qty', 12, 3);
            $table->decimal('price', 14, 2);   // unit price at the time of sale
            $table->decimal('cost', 14, 2)->default(0); // HPP per unit at the time of sale
            $table->decimal('total', 14, 2);
            $table->string('note', 191)->nullable(); // "tidak pedas"
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->string('method', 20)->index();
            $table->decimal('amount', 14, 2);  // what this method covers of the total (cash: after change)
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
        Schema::dropIfExists('shifts');
    }
};
