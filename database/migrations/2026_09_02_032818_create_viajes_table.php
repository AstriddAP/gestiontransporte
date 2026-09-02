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
        Schema::create('viajes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehiculo_id')->constrained('vehiculos')->onDelete('cascade');
            $table->foreignId('conductor_id')->constrained('conductores')->onDelete('cascade');
            
            // Lo dejamos nullable (vacío) porque primero se hace el viaje y luego, al final de la semana, se le asigna su liquidación
            $table->unsignedBigInteger('liquidacion_operativa_id')->nullable(); 
            
            $table->date('fecha_viaje');
            $table->decimal('peso_vacio_tara', 8, 2)->nullable();
            $table->decimal('peso_lleno_bruto', 8, 2)->nullable();
            $table->decimal('peso_neto', 8, 2); // Toneladas exactas
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('viajes');
    }
};
