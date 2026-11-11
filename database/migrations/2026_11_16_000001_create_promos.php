<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promos', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('type', 10);                          // percent | amount
            $table->decimal('value', 14, 2);
            $table->decimal('min_spend', 14, 2)->default(0);
            $table->decimal('max_discount', 14, 2)->nullable();  // cap for a percent promo
            $table->string('code', 30)->nullable();              // typed by the cashier to find a voucher
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->json('days')->nullable();                    // ISO weekdays 1..7; null = every day
            $table->string('time_from', 5)->nullable();          // HH:MM window (happy hour)
            $table->string('time_to', 5)->nullable();
            $table->foreignId('outlet_id')->nullable()->constrained()->cascadeOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->foreignId('promo_id')->nullable()->after('discount')->constrained()->nullOnDelete();
            $table->string('discount_label', 60)->nullable()->after('promo_id');   // shown on the receipt
            $table->string('discount_reason', 120)->nullable()->after('discount_label');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('promo_id');
            $table->dropColumn(['discount_label', 'discount_reason']);
        });
        Schema::dropIfExists('promos');
    }
};
