<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Catalog: units (with conversion to a base unit), categories, products (menu / topping / bahan),
 * the toppings a menu offers, and recipes (what one unit of a product uses up).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('name', 30)->unique();
            // 1 of this unit = factor x base unit (Gram: base Kg, factor 0.001). A base unit has no base_id.
            $table->foreignId('base_id')->nullable()->constrained('units')->nullOnDelete();
            $table->decimal('factor', 16, 6)->default(1);
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('sku', 40)->nullable()->unique();
            // menu: sold at the POS; topping: sold only as an extra on a menu; bahan: ingredient, never sold.
            $table->string('type', 10)->default('menu')->index();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('unit_id')->constrained('units');
            $table->decimal('price', 14, 2)->default(0);
            // Purchase cost per unit for bahan, or a hand-set cost for a menu without a recipe.
            $table->decimal('cost', 14, 2)->default(0);
            // Off for things never counted (a service, a drink made from a recipe is tracked through its bahan).
            $table->boolean('track_stock')->default(true);
            $table->decimal('min_stock', 14, 4)->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('product_toppings', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('topping_id')->constrained('products')->cascadeOnDelete();
            $table->primary(['product_id', 'topping_id']);
        });

        Schema::create('recipe_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained('products')->restrictOnDelete();
            $table->decimal('qty', 14, 4);
            // The unit the qty is written in (e.g. Gram), converted to the ingredient's own unit when used.
            $table->foreignId('unit_id')->constrained('units');
            $table->unique(['product_id', 'ingredient_id']);
        });

        $now = now();
        DB::table('units')->insert([
            ['id' => 1, 'name' => 'Pcs', 'base_id' => null, 'factor' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'name' => 'Kg', 'base_id' => null, 'factor' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'name' => 'Gram', 'base_id' => 2, 'factor' => 0.001, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 4, 'name' => 'Liter', 'base_id' => null, 'factor' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 5, 'name' => 'ML', 'base_id' => 4, 'factor' => 0.001, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 6, 'name' => 'Porsi', 'base_id' => null, 'factor' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 7, 'name' => 'Cup', 'base_id' => null, 'factor' => 1, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('recipe_items');
        Schema::dropIfExists('product_toppings');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('units');
    }
};
