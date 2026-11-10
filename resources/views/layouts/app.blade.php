<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>JJVV Digital</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="app-shell antialiased {{ request()->routeIs('calendario.*') ? 'calendar-page' : '' }}">
        <div x-data="appShell" @keydown.escape.window="sidebarOpen = false" class="min-h-screen">
            @include('layouts.navigation')
            <div class="min-w-0 xl:ml-[220px]">
                <header class="relative z-20 flex min-h-20 items-center justify-between gap-4 border-b border-gray-200 bg-white px-4 sm:px-6 dark:border-gray-800 dark:bg-gray-900">
                    <div class="flex items-center gap-3">
                        <button x-ref="menuButton" type="button" @click="sidebarOpen = !sidebarOpen" :aria-expanded="sidebarOpen" aria-controls="sidebar" aria-label="Abrir menú" class="rounded-lg border border-gray-200 p-2.5 xl:hidden dark:border-gray-700">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16" /></svg>
                        </button>
                        <span class="text-sm font-medium text-gray-500">Gestión de la junta de vecinos</span>
                    </div>
                    <div class="relative" x-data="{ cuentaAbierta: false }" @click.outside="cuentaAbierta = false" @keydown.escape.stop="cuentaAbierta = false">
                        <button type="button" class="flex items-center gap-2 rounded-md px-3 py-2 text-sm font-semibold" @click="cuentaAbierta = !cuentaAbierta" :aria-expanded="cuentaAbierta" aria-controls="menu-sesion">
                            {{ Auth::user()->name }} <span aria-hidden="true">▾</span>
                        </button>
                        <div id="menu-sesion" x-cloak x-show="cuentaAbierta" class="absolute right-0 top-full z-50 mt-2 w-52 rounded-lg border border-gray-200 bg-white p-2 shadow-lg">
                            <p class="px-3 py-2 text-xs text-gray-500">{{ Auth::user()->nombreRol() }}</p>
                            <a href="{{ route('profile.edit') }}" class="menu-item menu-item-inactive">Mi perfil</a>
                            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="menu-item menu-item-inactive">Cerrar sesión</button></form>
                        </div>
                    </div>
                </header>
                @include('layouts.ubicacion')
                @isset($header)
                    <div class="ui-page-header mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">{{ $header }}</div>
                @endisset
                <main id="main-content" class="app-content">
                    @if (Auth::user()->esDirigente() && ! Auth::user()->esSocioActivo())
                        <div role="status" class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
                            <div class="ui-panel p-4">Completa tu ficha para realizar trámites personales. <a class="font-semibold underline" href="{{ route('socios.create') }}">Mi ficha de socio</a>.</div>
                        </div>
                    @endif
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
