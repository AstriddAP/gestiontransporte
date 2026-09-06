@php
    $user = filament()->auth()->user();
@endphp

@if ($user)
<div class="hidden sm:flex flex-col text-right mr-3 select-none">
    <span class="text-[11px] font-medium text-gray-500 dark:text-gray-400 leading-tight">Bienvenido</span>
    <span class="text-sm font-semibold text-gray-900 dark:text-white leading-tight capitalize">{{ $user->nombre_mostrar }}</span>
</div>
@endif
