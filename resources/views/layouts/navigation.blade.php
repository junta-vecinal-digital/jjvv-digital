@php
    $usuario = Auth::user();
    $gestiona = $usuario->hasRole('presidente', 'secretario');
    $socioActivo = $usuario->esSocioActivo();
    $enFinanzas = request()->routeIs('ingresos.*', 'egresos.*', 'finanzas.*') || (request()->routeIs('arriendos.show') && request('desde') === 'finanzas');
    $enReservas = request()->routeIs('reservas.*', 'insumos.*') || (request()->routeIs('arriendos.*') && ! $enFinanzas);
@endphp
<div x-cloak x-show="sidebarOpen" class="fixed inset-0 z-30 bg-gray-900/50 xl:hidden" @click="sidebarOpen = false" aria-hidden="true"></div>
<aside x-cloak id="sidebar" aria-label="Menú principal" class="fixed inset-y-0 left-0 z-40 flex w-[220px] flex-col border-r border-gray-200 bg-white transition-transform xl:translate-x-0" :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" :inert="!sidebarOpen && !desktop">
    <div class="flex h-20 shrink-0 items-center justify-between px-5">
        <a href="{{ url('/') }}" class="text-lg font-semibold tracking-tight">JJVV Digital</a>
        <button type="button" @click="sidebarOpen = false; $refs.menuButton.focus()" class="p-2 xl:hidden" aria-label="Cerrar menú">✕</button>
    </div>
    <nav class="flex-1 space-y-1 overflow-y-auto px-3 pb-6">
        <x-sidebar-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">Panel de inicio</x-sidebar-link>
        @if($gestiona || $socioActivo)
            <p class="ui-menu-label border-b border-gray-200">Atención a vecinos</p>
            @if($gestiona)
                <x-sidebar-link :href="route('agenda.index')" :active="request()->routeIs('agenda.*')">Agenda de firmas</x-sidebar-link>
                <x-sidebar-link :href="route('socios.index')" :active="request()->routeIs('socios.*', 'grupos.*') && !request()->routeIs('socios.create')">Socios y agrupaciones @if($pendientesMenu['socios'])<x-pendiente-dot />@endif</x-sidebar-link>
                <x-sidebar-link :href="route('admin.certificados.index')" :active="request()->routeIs('admin.certificados.*')">Certificados @if($pendientesMenu['certificados'])<x-pendiente-dot />@endif</x-sidebar-link>
            @elseif($usuario->hasRole('vecino') && $socioActivo)
                <x-sidebar-link :href="route('certificados.index')" :active="request()->routeIs('certificados.*')">Certificados</x-sidebar-link>
            @endif
            <x-sidebar-link :href="route($gestiona ? 'reservas.index' : 'arriendos.index')" :active="$enReservas">Reservas @if($pendientesMenu['arriendos'] || $pendientesMenu['insumos'] || $pendientesMenu['prestamos'])<x-pendiente-dot />@endif</x-sidebar-link>
            <x-sidebar-link :href="route('calendario.index')" :active="request()->routeIs('calendario.*')">Calendario</x-sidebar-link>
        @endif
        @if($usuario->esDirigente())
            <p class="ui-menu-label border-b border-gray-200">Gestión directiva</p>
            @if($gestiona)<x-sidebar-link :href="route('inventario.index')" :active="request()->routeIs('inventario.*')">Inventario</x-sidebar-link>@endif
            @if($usuario->hasRole('presidente', 'tesorero'))
                <x-sidebar-link :href="route('ingresos.index')" :active="$enFinanzas">Ingresos y egresos</x-sidebar-link>
            @endif
            <x-sidebar-link :href="route('reportes.index')" :active="request()->routeIs('reportes.*')">Reportes</x-sidebar-link>
        @endif
        @if($usuario->hasRole('admin'))
            <p class="ui-menu-label">Administración</p>
            <x-sidebar-link :href="route('usuarios.index')" :active="request()->routeIs('usuarios.*')">Usuarios</x-sidebar-link>
            <x-sidebar-link :href="route('parametros.index')" :active="request()->routeIs('parametros.*')">Parámetros y catálogos</x-sidebar-link>
            <x-sidebar-link :href="route('auditoria.index')" :active="request()->routeIs('auditoria.*')">Auditoría</x-sidebar-link>
        @endif
        <p class="ui-menu-label border-b border-gray-200">Informaciones</p>
        @if($gestiona)<x-sidebar-link :href="route('atencion.index')" :active="request()->routeIs('atencion.*')">Horarios de atención</x-sidebar-link>@endif
        <x-sidebar-link :href="route($gestiona ? 'noticias.gestion' : 'noticias.panel')" :active="request()->routeIs('noticias.*', 'proyectos.*')">Noticias</x-sidebar-link>
        @if($usuario->esDirigente() || $socioActivo)<x-sidebar-link :href="route('actas.index')" :active="request()->routeIs('actas.*')">Actas</x-sidebar-link>@endif
    </nav>
</aside>
