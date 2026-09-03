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
            $table->foreignId('conductor_id')->constrained('conductores')->onDelete('cascade');
            $table->foreignId('liquidacion_id')->nullable()->constrained('liquidacion_operativas')->onDelete('set null');
            
            $table->string('nro_ticket')->nullable();
            $table->dateTime('fecha_hora_ingreso')->nullable();
            $table->string('tipo_ingreso')->default('CISTERNA - VACIA');
            $table->decimal('peso_ingreso_kg', 10, 3)->nullable(); 
            
            $table->dateTime('fecha_hora_salida')->nullable();
            $table->string('tipo_salida')->default('APLICACION - CAMPO');
            $table->decimal('peso_salida_kg', 10, 3)->nullable(); 
            
            $table->decimal('peso_neto_kg', 10, 3)->nullable(); 
            $table->string('campo_destino')->nullable();
            
            $table->string('foto_ticket_path')->nullable();
            $table->string('estado_ia')->default('Pendiente'); 
            $table->text('observaciones')->nullable();
            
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
