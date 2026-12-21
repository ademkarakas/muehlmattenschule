<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Legt die Tabelle für dauerhafte 301-Weiterleitungen ehemaliger WordPress-URLs an.
     */
    public function up(): void
    {
        Schema::create('legacy_redirects', function (Blueprint $table): void {
            $table->id();
            $table->string('source_key', 255)->unique();
            $table->string('source_path', 255)->index();
            $table->string('source_query', 191)->nullable();
            $table->string('target_path', 255);
            $table->unsignedSmallInteger('status_code')->default(301);
            $table->unsignedBigInteger('hits')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Entfernt die Tabelle für Alt-URL-Weiterleitungen.
     */
    public function down(): void
    {
        Schema::dropIfExists('legacy_redirects');
    }
};
