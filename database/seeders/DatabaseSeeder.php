<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Vehiculo;
use App\Models\Conductor;
use App\Models\PrecioCartavio;
use App\Models\PrecioPetroleo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Usuario Administrador
        $admin = User::firstOrCreate(
            ['email' => 'lencar@sistema.com'],
            [
                'name' => 'lencar',
                'password' => Hash::make('password'),
            ]
        );

        // 2. Usuario Conductor
        $conductorUser = User::firstOrCreate(
            ['email' => 'ricardo@gmail.com'],
            [
                'name' => 'Ricardo',
                'password' => Hash::make('password'),
            ]
        );

        // 3. Vehículo Base
        $vehiculo = Vehiculo::firstOrCreate(
            ['placa' => 'T1S853'],
            [
                'modelo' => 'Volvo',
                'estado_operativo' => 'Activo',
            ]
        );

        // 4. Perfil de Conductor
        Conductor::firstOrCreate(
            ['dni' => '12345678'],
            [
                'user_id' => $conductorUser->id,
                'vehiculo_id' => $vehiculo->id,
                'nombres_apellidos' => 'Ricardo Roman Solano',
                'estado' => 'Activo',
            ]
        );

        // 5. Precios Configurados
        PrecioCartavio::firstOrCreate(
            ['fecha_inicio_vigencia' => '2026-04-01'],
            [
                'precio_por_tonelada' => 6.04,
                'fecha_fin_vigencia' => null,
            ]
        );

        PrecioPetroleo::firstOrCreate(
            [
                'empresa_id' => 1,
                'fecha_inicio_vigencia' => '2026-08-10',
            ],
            [
                'precio_por_galon' => 25.69,
                'fecha_fin_vigencia' => null,
            ]
        );
    }
}

