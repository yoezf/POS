<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Reports the assistant made as PDF or Excel. Only the person who asked can download, until it expires.
        Schema::create('ai_files', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);       // what the download is called
            $table->string('format', 10);      // pdf | xlsx
            $table->string('path', 160);       // on the local disk
            $table->unsignedInteger('size')->default(0);
            $table->timestamp('expires_at')->index();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_files');
    }
};
