<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f4f6fa">
    <meta name="description" content="Dashboard operasional sirkulasi perpustakaan Libro Space untuk Penjaga.">
    <title>Dashboard Operasional Penjaga | Libro Space</title>
    <link rel="stylesheet" href="{{ asset('web-penjaga/base.css') }}">
    <link rel="stylesheet" href="{{ asset('web-penjaga/styles.css') }}">
    <script>
        window.__LIBRO_DB_STATE__ = @json($portalState ?? null);
    </script>
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js" defer></script>
    <script src="{{ asset('web-penjaga/demo-store.js') }}" defer></script>
    <script src="{{ asset('web-penjaga/app.js') }}" defer></script>
</head>
<body>
    <a class="skip-link" href="#konten">Langsung ke konten</a>
    <div id="app"></div>
    <dialog id="dialog" aria-labelledby="dialog-title"></dialog>
    <div id="toast" class="toast" role="status" hidden></div>
    <noscript>Aktifkan JavaScript untuk memakai dashboard Libro Space.</noscript>
</body>
</html>
