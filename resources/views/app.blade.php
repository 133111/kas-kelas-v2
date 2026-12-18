<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="theme-color" content="#0d9488">
        <meta name="apple-mobile-web-app-title" content="Kas Kelas">
        <meta name="application-name" content="Kas Kelas">

        <title inertia>{{ config('app.name', 'Kas Kelas') }}</title>

        <!-- PWA Manifest & Icons -->
        <link rel="manifest" href="/manifest.json">
        <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=2">
        <link rel="icon" type="image/png" sizes="48x48" href="/favicon-48x48.png?v=2">
        <link rel="shortcut icon" href="/favicon.ico?v=2">
        <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png?v=2">

        <!-- Fonts (non-render-blocking) -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" onload="this.onload=null;this.rel='stylesheet'">
        <noscript><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet"></noscript>

        <!-- Early PWA Install Prompt Capture & Service Worker Registration -->
        <script>
            window.__pwaDeferredPrompt = null;
            window.addEventListener('beforeinstallprompt', function (event) {
                event.preventDefault();
                window.__pwaDeferredPrompt = event;
                window.dispatchEvent(new CustomEvent('pwa-prompt-available'));
            });
            window.addEventListener('appinstalled', function () {
                window.__pwaDeferredPrompt = null;
                window.dispatchEvent(new CustomEvent('pwa-app-installed'));
            });
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', function () {
                    navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {
                        // Ignore SW registration failure on unsupported/insecure contexts
                    });
                });
            }
        </script>

        <!-- Scripts -->
        @routes
        @viteReactRefresh
        @vite(['resources/js/app.jsx', "resources/js/Pages/{$page['component']}.jsx"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
