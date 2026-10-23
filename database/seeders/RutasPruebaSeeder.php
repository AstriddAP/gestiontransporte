<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RutasPruebaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $rutas = [
            ['origen' => 'Lima', 'destino' => 'Huancayo', 'duracion_estimada' => '07:00:00', 'created_at' => now(), 'updated_at' => now()],
            ['origen' => 'Lima', 'destino' => 'Ica', 'duracion_estimada' => '04:30:00', 'created_at' => now(), 'updated_at' => now()],
            ['origen' => 'Lima', 'destino' => 'Trujillo', 'duracion_estimada' => '09:00:00', 'created_at' => now(), 'updated_at' => now()],
        ];

        DB::table('rutas')->insertOrIgnore($rutas);
    }
}
