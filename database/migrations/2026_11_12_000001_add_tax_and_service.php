<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Per outlet: rates differ per regency, and a takeaway kiosk often charges no service.
        Schema::table('outlets', function (Blueprint $table) {
            $table->string('tax_name', 20)->default('PB1');
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('service_rate', 5, 2)->default(0);
            $table->boolean('prices_include_tax')->default(false);
        });

        // As charged on the sale, so changing the outlet later never rewrites old receipts.
        Schema::table('sales', function (Blueprint $table) {
            $table->boolean('takeaway')->default(false)->after('label');
            $table->decimal('service_rate', 5, 2)->default(0)->after('discount');
            $table->decimal('service', 14, 2)->default(0)->after('service_rate');
            $table->string('tax_name', 20)->nullable()->after('service');
            $table->decimal('tax_rate', 5, 2)->default(0)->after('tax_name');
            $table->decimal('tax', 14, 2)->default(0)->after('tax_rate');
            $table->boolean('tax_included')->default(false)->after('tax');
        });
    }

    public function down(): void
    {
        Schema::table('sales', fn (Blueprint $t) => $t->dropColumn(['takeaway', 'service_rate', 'service', 'tax_name', 'tax_rate', 'tax', 'tax_included']));
        Schema::table('outlets', fn (Blueprint $t) => $t->dropColumn(['tax_name', 'tax_rate', 'service_rate', 'prices_include_tax']));
    }
};
