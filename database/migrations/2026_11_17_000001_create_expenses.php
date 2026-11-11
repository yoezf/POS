<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->timestamps();
        });
        foreach (['Listrik dan air', 'Gaji', 'Sewa', 'Gas dan BBM', 'Ongkir', 'Perawatan', 'Lainnya'] as $name) {
            DB::table('expense_categories')->insert(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
        }

        // Running costs that are not stock: rent, wages, power... (buying ingredients is a Pembelian, already in HPP).
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained();
            $table->foreignId('category_id')->constrained('expense_categories');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('shift_id')->nullable()->constrained()->nullOnDelete(); // set when the money came out of the drawer
            $table->date('spent_on')->index();
            $table->decimal('amount', 14, 2);
            $table->string('note', 255)->nullable();
            $table->boolean('from_drawer')->default(false);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('expense_categories');
    }
};
