<?php

namespace App\Filament\Pages;

use Filament\Actions\Action;
use Filament\Pages\Page;

class ManualUsuario extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationLabel = 'Manual de Usuario';

    protected static ?string $title = 'Manual de Usuario';

    protected static ?string $slug = 'manual-usuario';

    protected static ?string $navigationGroup = 'Configuración';

    protected static ?int $navigationSort = 10;

    protected static string $view = 'filament.pages.manual-usuario';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user && ($user->esGerencia() || $user->esSistemas());
    }


}
