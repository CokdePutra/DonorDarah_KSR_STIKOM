<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen bg-gray-50 font-sans text-gray-800 antialiased">
<header x-data="{menu:false}" class="sticky top-0 z-40 border-b border-gray-100 bg-white/90 backdrop-blur">
    <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5">
            @include('partials.logo')
            <div class="leading-tight">
                <div class="text-sm font-extrabold text-gray-900">Donor Darah</div>
                <div class="text-[11px] text-gray-500">ITB STIKOM Bali</div>
            </div>
        </a>

        @php
            $nav = auth()->check() && ! auth()->user()->isAdmin()
                ? [['user.dashboard','Dashboard'],['user.events','Event'],['user.qr','QR Code'],['user.history','Riwayat'],['user.certificates','Sertifikat']]
                : [['home','Beranda'],['certificate.lookup','Cek Sertifikat']];
        @endphp
        <nav class="hidden items-center gap-1 md:flex">
            @foreach ($nav as [$r, $label])
                <a href="{{ route($r) }}" class="rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs($r) ? 'bg-brand-50 text-brand-700' : 'text-gray-600 hover:bg-gray-100' }}">{{ $label }}</a>
            @endforeach
        </nav>

        <div class="flex items-center gap-2">
            @auth
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-dark btn-sm">Panel Admin</a>
                @else
                    <div x-data="{o:false}" class="relative hidden md:block">
                        <button @click="o=!o" class="flex items-center gap-2 rounded-full border border-gray-200 py-1 pl-1 pr-3 text-sm hover:bg-gray-50">
                            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-700">{{ strtoupper(substr(auth()->user()->name,0,1)) }}</span>
                            {{ \Illuminate\Support\Str::words(auth()->user()->name, 1, '') }}
                        </button>
                        <div x-cloak x-show="o" @click.outside="o=false" class="absolute right-0 mt-2 w-44 rounded-xl border border-gray-100 bg-white py-1 shadow-lg">
                            <a href="{{ route('user.profile') }}" class="block px-4 py-2 text-sm hover:bg-gray-50">Profil Saya</a>
                            <form method="POST" action="{{ route('logout') }}">@csrf<button class="block w-full px-4 py-2 text-left text-sm text-red-600 hover:bg-gray-50">Logout</button></form>
                        </div>
                    </div>
                @endif
            @else
                <a href="{{ route('login') }}" class="btn btn-light btn-sm">Masuk</a>
                <a href="{{ route('register') }}" class="btn btn-primary btn-sm hidden sm:inline-flex">Daftar Akun</a>
            @endauth
            <button @click="menu=!menu" class="rounded-lg p-2 hover:bg-gray-100 md:hidden" aria-label="Menu">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>
    </div>
    <div x-cloak x-show="menu" class="border-t border-gray-100 px-4 py-2 md:hidden">
        @foreach ($nav as [$r, $label])
            <a href="{{ route($r) }}" class="block rounded-lg px-3 py-2 text-sm {{ request()->routeIs($r) ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-gray-700' }}">{{ $label }}</a>
        @endforeach
        @auth
            @unless (auth()->user()->isAdmin())
                <a href="{{ route('user.profile') }}" class="block rounded-lg px-3 py-2 text-sm text-gray-700">Profil Saya</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="block w-full rounded-lg px-3 py-2 text-left text-sm text-red-600">Logout</button></form>
            @endunless
        @endauth
    </div>
</header>

<main class="mx-auto max-w-6xl px-4 py-6 sm:py-8">
    @include('partials.flash')
    @yield('content')
</main>

<footer class="mt-10 border-t border-gray-100 bg-white">
    <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-2 px-4 py-6 text-xs text-gray-500 sm:flex-row">
        <div>&copy; {{ date('Y') }} {{ config('app.name') }}. Setetes darah Anda, harapan bagi sesama.</div>
        <a href="{{ route('admin.login') }}" class="hover:text-gray-700">Login Panitia</a>
    </div>
</footer>
@include('partials.confirm-modal')
@stack('scripts')
</body>
</html>
