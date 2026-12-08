<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen bg-gray-50 font-sans text-gray-800 antialiased" x-data="{side:false}">
@php
    $menu = [
        ['admin.dashboard', 'Dashboard', 'M3 12l9-9 9 9M5 10v10h14V10', 'admin.dashboard'],
        ['admin.events.index', 'Event Donor', 'M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z', 'admin.events.*'],
        ['admin.donors.index', 'Data Pendonor', 'M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z', 'admin.donors.*'],
        ['admin.users.index', 'User / Mahasiswa', 'M17 20h5v-2a3 3 0 00-5.36-1.86M9 20H2v-2a3 3 0 015.36-1.86M15 7a3 3 0 11-6 0 3 3 0 016 0z', 'admin.users.*'],
        ['admin.guests.index', 'Guest', 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z', 'admin.guests.*'],
        ['admin.certificates.index', 'Sertifikat', 'M9 12l2 2 4-4M7 3h10a2 2 0 012 2v16l-7-3-7 3V5a2 2 0 012-2z', 'admin.certificates.*'],
    ];
@endphp
<div x-cloak x-show="side" @click="side=false" class="fixed inset-0 z-40 bg-black/30 lg:hidden"></div>
<aside :class="side ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
       class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-gray-900 text-gray-300 transition-transform">
    <div class="flex items-center gap-2.5 px-5 py-5">
        @include('partials.logo')
        <div class="leading-tight">
            <div class="text-sm font-extrabold text-white">Panel Panitia</div>
            <div class="text-[11px] text-gray-400">Donor Darah STIKOM Bali</div>
        </div>
    </div>
    <nav class="flex-1 space-y-1 px-3">
        @foreach ($menu as [$route, $label, $icon, $pattern])
            <a href="{{ route($route) }}"
               class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium {{ request()->routeIs($pattern) ? 'bg-brand-600 text-white' : 'hover:bg-gray-800 hover:text-white' }}">
                <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                {{ $label }}
            </a>
        @endforeach
    </nav>
    <div class="border-t border-gray-800 p-4">
        <div class="mb-3 text-xs">
            <div class="font-semibold text-white">{{ auth()->user()->name }}</div>
            <div class="text-gray-400">{{ auth()->user()->email }}</div>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('home') }}" target="_blank" class="flex-1 rounded-lg bg-gray-800 px-3 py-2 text-center text-xs hover:bg-gray-700">Lihat Situs</a>
            <form method="POST" action="{{ route('logout') }}" class="flex-1">@csrf
                <button class="w-full rounded-lg bg-gray-800 px-3 py-2 text-xs text-red-300 hover:bg-gray-700">Logout</button>
            </form>
        </div>
    </div>
</aside>

<div class="lg:pl-64">
    <header class="sticky top-0 z-30 flex items-center gap-3 border-b border-gray-100 bg-white/90 px-4 py-3 backdrop-blur sm:px-6">
        <button @click="side=true" class="rounded-lg p-2 hover:bg-gray-100 lg:hidden" aria-label="Menu">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <h1 class="flex-1 truncate text-lg font-bold text-gray-900">{{ $title ?? 'Dashboard' }}</h1>
        @yield('actions')
    </header>
    <main class="p-4 sm:p-6">
        @include('partials.flash')
        @yield('content')
    </main>
</div>
@include('partials.confirm-modal')
@stack('scripts')
</body>
</html>
