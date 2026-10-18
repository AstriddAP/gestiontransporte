<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Las rutas principales son gestionadas directamente por el panel de Filament en la raíz ('/')

Route::middleware('auth')->group(function () {
    // Ver foto del ticket de forma segura con verificación estricta de permisos
    Route::get('/viajes/{viaje}/ticket-foto', function (\App\Models\Viaje $viaje) {
        $user = auth()->user();

        // 1. Si es conductor, solo puede ver los tickets de sus propios viajes
        if ($user->esConductor() && $user->conductor?->id !== $viaje->conductor_id) {
            abort(403, 'No tienes permiso para ver este ticket.');
        }

        // 2. Si no es de Sistemas, solo puede ver tickets de su propia empresa
        if (!$user->esSistemas() && $user->empresa_id !== $viaje->empresa_id) {
            abort(403, 'No tienes permiso para ver este ticket.');
        }

        if (empty($viaje->foto_ticket_path)) {
            abort(404, 'Este viaje no tiene ninguna foto de ticket registrada.');
        }

        // Compatible con fotos en storage/app/public o en storage/app/
        $path = storage_path('app/public/' . $viaje->foto_ticket_path);
        if (!file_exists($path)) {
            $path = storage_path('app/' . $viaje->foto_ticket_path);
        }

        if (!file_exists($path)) {
            abort(404, 'El archivo físico del ticket no fue encontrado en el servidor.');
        }

        $mime = mime_content_type($path) ?: 'image/jpeg';

        return response()->file($path, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="ticket_' . $viaje->id . '.jpg"',
            'Cache-Control' => 'private, no-cache, no-store, must-revalidate',
        ]);
    })->name('viajes.ticket-foto');

    Route::get('/manual-usuario/descargar', function () {
        $path = public_path('manuales/Manual_de_Usuario_Flotify.pdf');
        if (! file_exists($path)) {
            abort(404, 'El archivo del manual de usuario no fue encontrado.');
        }

        return response()->download($path, 'Manual de Usuario - Flotify.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    })->name('manual.descargar');

    Route::get('/manual-usuario/ver', function () {
        $path = public_path('manuales/Manual_de_Usuario_Flotify.pdf');
        if (! file_exists($path)) {
            abort(404, 'El archivo del manual de usuario no fue encontrado.');
        }

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Manual de Usuario - Flotify.pdf"',
        ]);
    })->name('manual.ver');
});


