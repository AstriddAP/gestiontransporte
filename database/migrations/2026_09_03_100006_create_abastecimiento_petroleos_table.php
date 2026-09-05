<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('abastecimiento_petroleos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conductor_id')->nullable()->constrained('conductores')->onDelete('set null');
            $table->dateTime('fecha_hora_abastecimiento');
            $table->decimal('cantidad_galones', 8, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('abastecimiento_petroleos');
    }
};
