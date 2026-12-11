<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f7f8fa">
    <meta name="description" content="Beranda anggota, katalog buku, dan pinjaman perpustakaan Libro Space.">
    <title>Beranda Anggota | Libro Space</title>
    <link rel="stylesheet" href="{{ asset('web-anggota/base.css') }}">
    <link rel="stylesheet" href="{{ asset('web-anggota/styles.css') }}">
    <script>
        window.__LIBRO_DB_STATE__ = @json($portalState ?? null);
        window.__LIBRO_MEMBER_ID__ = @json($memberCode ?? 'AGT-DEMO-001');
    </script>
    <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js" defer></script>
    <script src="{{ asset('web-anggota/demo-store.js') }}" defer></script>
    <script src="{{ asset('web-anggota/app.js') }}" defer></script>
</head>
<body>
    <a class="skip-link" href="#konten">Langsung ke konten</a>
    <div id="app"></div>
    <dialog id="dialog" aria-labelledby="dialog-title"></dialog>
    <div id="toast" class="toast" role="status" hidden></div>
    <noscript>Aktifkan JavaScript untuk memakai portal Libro Space.</noscript>
</body>
</html>
