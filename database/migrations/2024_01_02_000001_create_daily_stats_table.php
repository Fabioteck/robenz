<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabella aggregati giornalieri pre-calcolati.
 * Evita query pesanti AVG/MIN/MAX real-time sulla pagina statistiche.
 * Popolata dal command: php artisan stats:compute
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_stats', function (Blueprint $table) {
            $table->id();
            $table->string('province', 2)->default('RO');
            $table->string('fuel_type', 30);
            $table->boolean('is_self')->default(true);
            $table->date('reference_date');

            // Aggregati
            $table->decimal('price_min',  6, 3)->nullable();
            $table->decimal('price_max',  6, 3)->nullable();
            $table->decimal('price_avg',  6, 3)->nullable();
            $table->decimal('price_med',  6, 3)->nullable(); // mediana approssimata
            $table->unsignedSmallInteger('station_count')->default(0);

            $table->timestamps();

            $table->unique(['province', 'fuel_type', 'is_self', 'reference_date'], 'ds_unique');
            $table->index(['fuel_type', 'is_self', 'reference_date'], 'ds_fuel_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_stats');
    }
};
