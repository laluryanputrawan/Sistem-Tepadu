<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Login Admin — Sistem Desa Terpadu</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex items-center justify-center p-6" style="background: linear-gradient(135deg, #0f4c2a 0%, #166534 100%); font-family: 'Inter', sans-serif;">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl p-8 space-y-6">
        <div class="text-center space-y-2">
            <div class="w-14 h-14 mx-auto rounded-2xl flex items-center justify-center shadow" style="background:#eab308">
                <svg width="28" height="28" viewBox="0 0 20 20" fill="#15803d"><path d="M10.394 2.08a1 1 0 00-.788 0l-7 3a1 1 0 000 1.84L5.25 8.051a.999.999 0 01.356-.257l4-1.714a1 1 0 11.788 1.838L7.667 9.088l1.94.831a1 1 0 00.787 0l7-3a1 1 0 000-1.838l-7-3z"/></svg>
            </div>
            <h1 class="text-xl font-extrabold text-gray-900">Portal Admin &amp; Kepala Desa</h1>
            <p class="text-xs text-gray-500">Sistem Layanan Surat Karombo &amp; Manajemen Data Warga</p>
        </div>

        @if ($errors->any())
            <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs text-red-700 font-semibold">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-xs font-bold text-gray-600 uppercase tracking-wider mb-1">Email Petugas / Kades</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                       placeholder="admin@desa.com / kades@desa.com"
                       class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-green-600 focus:border-green-600 outline-none">
            </div>

            <div>
                <label for="password" class="block text-xs font-bold text-gray-600 uppercase tracking-wider mb-1">Password</label>
                <input id="password" type="password" name="password" required
                       placeholder="••••••••"
                       class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-green-600 focus:border-green-600 outline-none">
            </div>

            <div class="flex items-center justify-between text-xs text-gray-600">
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded border-gray-300 text-green-700">
                    <span>Ingat saya</span>
                </label>
            </div>

            <button type="submit" class="w-full py-3 rounded-xl text-white font-bold text-sm transition shadow-sm" style="background:#166534">
                Masuk ke Panel Admin
            </button>
        </form>
    </div>
</body>
</html>
