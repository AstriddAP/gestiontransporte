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


