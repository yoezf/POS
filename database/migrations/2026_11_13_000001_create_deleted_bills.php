<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // An open bill that was deleted leaves this trace: food made by the kitchen and then a bill
        // that disappears is a common way cash goes missing.
        Schema::create('deleted_bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();    // who deleted it
            $table->foreignId('cashier_id')->nullable()->constrained('users')->nullOnDelete(); // who opened it
            $table->string('number', 30);
            $table->string('label', 60)->nullable();
            $table->decimal('total', 14, 2)->default(0);
            $table->json('items');
            $table->boolean('kitchen')->default(false);   // already sent to the kitchen
            $table->timestamp('bill_created_at')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deleted_bills');
    }
};
