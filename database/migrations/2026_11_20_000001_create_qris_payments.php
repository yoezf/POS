<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One dynamic QRIS charge asked from the payment provider. A sale can use it once, and only when it is paid.
        Schema::create('qris_payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('outlet_id')->constrained();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sale_id')->nullable()->constrained()->nullOnDelete();   // set when a sale takes it
            $table->string('trx_id', 60)->unique();
            $table->string('mode', 12)->default('production');                          // sandbox | production
            $table->unsignedInteger('requested_amount');                                // the bill part paid by QRIS
            $table->unsignedInteger('unique_code')->default(0);                         // added by the provider to match the payment
            $table->unsignedInteger('amount');                                          // what the customer must pay exactly
            $table->unsignedInteger('fee_amount')->default(0);
            $table->string('fee_bearer', 12)->nullable();
            $table->string('status', 10)->default('pending')->index();                  // pending | paid | expired
            $table->string('provider', 20)->nullable();                                 // e-wallet that paid
            $table->timestamp('matched_at')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qris_payments');
    }
};
