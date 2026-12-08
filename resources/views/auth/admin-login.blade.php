<!DOCTYPE html>
<html lang="id">
<head>
    @php($title = 'Login Panitia')
    @include('partials.head')
</head>
<body class="flex min-h-screen items-center justify-center bg-gray-900 p-4 font-sans">
<div class="w-full max-w-sm">
    <div class="mb-6 flex flex-col items-center text-center">
        @include('partials.logo')
        <h1 class="mt-3 text-xl font-extrabold text-white">Panel Admin / Panitia</h1>
        <p class="text-sm text-gray-400">Donor Darah ITB STIKOM Bali</p>
    </div>
    <div class="rounded-2xl bg-white p-6 shadow-xl">
        @include('partials.flash')
        <form method="POST" action="{{ route('admin.login.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label class="label">Email Admin</label>
                <input type="email" name="login" value="{{ old('login') }}" class="input" required autofocus>
            </div>
            <div>
                <label class="label">Password</label>
                <input type="password" name="password" class="input" required>
            </div>
            <label class="flex items-center gap-2 text-sm text-gray-600"><input type="checkbox" name="remember"> Ingat saya</label>
            <button class="btn btn-primary w-full">Masuk ke Panel</button>
        </form>
    </div>
    <p class="mt-4 text-center text-xs text-gray-500"><a href="{{ route('home') }}" class="hover:text-gray-300">&larr; Kembali ke situs</a></p>
</div>
</body>
</html>
