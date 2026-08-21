<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 - Halaman Tidak Ditemukan | {{ config('app.name', 'Noteds') }}</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('favicon.jpeg') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=roboto:400,500,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css'])
</head>
<body class="bg-gray-50 dark:bg-gray-900 font-sans antialiased flex items-center justify-center min-h-screen">
    <a href="#error-content" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:top-2 focus:left-2 focus:bg-blue-600 focus:text-white focus:px-4 focus:py-2 focus:rounded-lg focus:font-medium focus:shadow-lg">
        Lewati ke konten utama
    </a>
    <div id="error-content" class="text-center px-4">
        <div class="mb-6">
            <svg class="w-24 h-24 text-gray-300 dark:text-gray-600 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </div>
        <h1 class="text-6xl font-bold text-gray-900 dark:text-white mb-2">404</h1>
        <h2 class="text-xl font-semibold text-gray-700 dark:text-gray-200 mb-4">Halaman Tidak Ditemukan</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400 mb-6 max-w-md mx-auto">
            Sepertinya halaman yang kamu cari sudah dipindahkan, dihapus, atau tidak tersedia.
        </p>
        <div class="flex flex-col sm:flex-row items-center justify-center gap-3 mb-8">
            <a href="{{ url('/') }}" class="w-full sm:w-auto px-6 py-2.5 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition duration-150 inline-flex items-center justify-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                Kembali ke Beranda
            </a>
            <button onclick="history.back()" class="w-full sm:w-auto px-6 py-2.5 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-sm font-medium rounded-lg border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-150 inline-flex items-center justify-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                Halaman Sebelumnya
            </button>
        </div>
        <div class="border-t border-gray-200 dark:border-gray-700 pt-6 max-w-sm mx-auto">
            <p class="text-xs text-gray-400 dark:text-gray-500 mb-3">Atau kunjungi halaman populer:</p>
            <div class="flex flex-wrap justify-center gap-2">
                <a href="{{ url('/') }}" class="text-xs text-blue-600 dark:text-blue-400 hover:underline">Beranda</a>
                <span class="text-gray-300 dark:text-gray-600">&middot;</span>
                <a href="{{ url('/simulations/explore') }}" class="text-xs text-blue-600 dark:text-blue-400 hover:underline">Jelajahi</a>
                <span class="text-gray-300 dark:text-gray-600">&middot;</span>
                <a href="{{ url('/leaderboard') }}" class="text-xs text-blue-600 dark:text-blue-400 hover:underline">Leaderboard</a>
                <span class="text-gray-300 dark:text-gray-600">&middot;</span>
                <a href="{{ url('/forum') }}" class="text-xs text-blue-600 dark:text-blue-400 hover:underline">Forum</a>
            </div>
        </div>
    </div>
</body>
</html>
