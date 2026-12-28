{{-- Khung cho /be (document/11-goc-cua-con.md BE-23): không font, thống kê hay liên kết ra ngoài. --}}
<!DOCTYPE html>
<html lang="vi">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="robots" content="noindex">
        <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
        <link rel="manifest" href="/manifest.webmanifest">
        <meta name="theme-color" content="#0369a1">
        <link rel="icon" type="image/png" href="/icons/favicon-48.png">
        <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="mobile-web-app-capable" content="yes">
        @vite(['resources/css/app.css', 'resources/js/kids.js'])
    </head>
    <body class="min-h-dvh touch-manipulation select-none bg-sky-100 font-sans text-slate-900 antialiased">
        <main class="mx-auto flex min-h-dvh max-w-5xl flex-col px-4 pb-6 pt-4 sm:px-6" style="padding-bottom: max(1.5rem, env(safe-area-inset-bottom)); padding-top: max(1rem, env(safe-area-inset-top))">
            {{ $slot }}
        </main>
    </body>
</html>
