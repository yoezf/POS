<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kitchen tickets: what the kitchen has to make, one ticket per sending. An open bill sends its
 * items when saved; items added later go as a new ticket with only what is new.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Off for things handed over as they are (packaged snacks, bottled drinks).
            $table->boolean('to_kitchen')->default(true)->after('track_stock');
        });

        Schema::table('sales', function (Blueprint $table) {
            // What already went to the kitchen: {line key: qty}, so a re-saved bill only sends the difference.
            $table->json('kitchen_sent')->nullable()->after('note');
        });

        Schema::create('kitchen_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->string('label', 60);   // sale number or open bill name
            $table->json('items');         // [{name, qty, note, toppings: [names]}], as sent
            $table->timestamp('ready_at')->nullable()->index();
            $table->foreignId('ready_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kitchen_tickets');
        Schema::table('sales', fn (Blueprint $t) => $t->dropColumn('kitchen_sent'));
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('to_kitchen'));
    }
};
