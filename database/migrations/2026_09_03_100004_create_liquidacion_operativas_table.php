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
        Schema::create('liquidacion_operativas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehiculo_id')->nullable()->constrained('vehiculos')->onDelete('set null');
            $table->foreignId('conductor_id')->nullable()->constrained('conductores')->onDelete('set null');
            $table->string('nombre_periodo'); 
            $table->date('fecha_inicio_corte');
            $table->date('fecha_fin_corte');
            $table->integer('total_viajes')->default(0);
            $table->integer('viajes_lunes_viernes')->default(0);
            $table->integer('viajes_sabado_domingo')->default(0);
            $table->decimal('total_toneladas', 10, 3)->default(0);
            $table->decimal('total_ingresos_vinaza_tn', 10, 2)->default(0);
            $table->decimal('monto_adicional', 10, 2)->default(0);
            $table->decimal('total_ingreso_final', 10, 2)->default(0);
            $table->decimal('total_pago_conductor', 10, 2)->default(0);
            $table->decimal('total_costo_petroleo', 10, 2)->default(0);
            $table->decimal('total_gastos_maestranza', 10, 2)->default(0);
            $table->integer('dias_viaticos')->default(7);
            $table->decimal('total_viaticos', 10, 2)->default(210.00);
            $table->decimal('utilidad_neta', 10, 2)->default(0);
            $table->text('notas_recordatorio_rojo')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('liquidacion_operativas');
    }
};
