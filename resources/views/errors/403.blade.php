<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 Akses Ditolak - Libro Space</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="min-h-screen bg-slate-50 flex items-center justify-center p-6 font-sans text-slate-800">
    @php
        $user = auth()->user();
        $homeRoute = route('login');
        $homeLabel = 'Kembali ke Halaman Login';
        if ($user) {
            if ($user->role === 'admin') {
                $homeRoute = route('dashboard');
                $homeLabel = 'Kembali ke Dashboard Admin';
            } elseif ($user->role === 'penjaga') {
                $homeRoute = route('penjaga.portal');
                $homeLabel = 'Kembali ke Portal Penjaga';
            } elseif ($user->role === 'anggota') {
                $homeRoute = route('anggota.portal');
                $homeLabel = 'Kembali ke Portal Anggota';
            }
        }
    @endphp
    <div class="max-w-md w-full bg-white rounded-3xl shadow-xl border border-slate-100 p-8 text-center">
        <div class="w-16 h-16 mx-auto rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-3xl mb-5">
            <i class="bi bi-shield-exclamation"></i>
        </div>
        <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-700 mb-3">Error 403 · RBAC</span>
        <h1 class="text-2xl font-extrabold text-slate-900 mb-2">Akses Ditolak</h1>
        <p class="text-sm text-slate-500 mb-6">
            {{ $exception->getMessage() ?: 'Anda tidak memiliki hak akses untuk membuka halaman ini.' }}
            @if ($user)
                <br><span class="text-xs text-slate-400 mt-1 inline-block">Login saat ini: <strong>{{ $user->name }}</strong> (Peran: <strong class="uppercase">{{ $user->role }}</strong>)</span>
            @endif
        </p>
        <div class="flex flex-col sm:flex-row gap-3 justify-center">
            <a href="{{ $homeRoute }}" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold transition-colors">
                <i class="bi bi-arrow-left"></i>
                <span>{{ $homeLabel }}</span>
            </a>
            @if ($user)
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 text-sm font-semibold transition-colors">
                    <i class="bi bi-box-arrow-right"></i>
                    <span>Keluar</span>
                </button>
            </form>
            @endif
        </div>
    </div>
</body>
</html>
