<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // RIMOSSO IL CONTROLLO 'if (Schema::hasTable...)' PER FAR FUNZIONARE IL FRESH

        Schema::create('price_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('station_id')->constrained()->cascadeOnDelete();
            $table->string('fuel_type', 30);
            $table->decimal('price', 6, 3);
            $table->boolean('is_self')->default(true);
            $table->date('reference_date');
            $table->timestamps();

            $table->unique(
                ['station_id', 'fuel_type', 'is_self', 'reference_date'],
                'ph_unique'
            );
            $table->index(['fuel_type', 'is_self', 'reference_date'], 'ph_fuel_date');
            $table->index(['station_id', 'fuel_type', 'is_self'],     'ph_station_fuel');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_history');
    }
};
