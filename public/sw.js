const CACHE_VERSION = 'kas-kelas-static-v1';

const PRECACHE_ASSETS = [
    '/manifest.json',
    '/pwa-192x192.png',
    '/pwa-512x512.png',
    '/apple-touch-icon.png',
    '/favicon.svg',
    '/favicon-48x48.png',
    '/favicon.ico',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches
            .open(CACHE_VERSION)
            .then((cache) => cache.addAll(PRECACHE_ASSETS))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(
                    keys
                        .filter((key) => key !== CACHE_VERSION)
                        .map((key) => caches.delete(key))
                )
            )
            .then(() => self.clients.claim())
    );
});

function isStaticAsset(pathname) {
    if (pathname.startsWith('/build/assets/')) {
        return true;
    }

    return PRECACHE_ASSETS.includes(pathname);
}

function offlineFallbackResponse() {
    const html = `<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kas Kelas - Sedang Offline</title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: system-ui, -apple-system, sans-serif;
            background: #f8fafc;
            color: #0f172a;
            padding: 24px;
        }
        .card {
            max-width: 380px;
            width: 100%;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 28px;
            text-align: center;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.08);
        }
        h1 { font-size: 18px; margin: 0 0 8px; }
        p { font-size: 13px; color: #64748b; margin: 0 0 20px; line-height: 1.5; }
        button {
            background: #0d9488;
            color: #ffffff;
            border: 0;
            border-radius: 10px;
            padding: 10px 18px;
            font-weight: 700;
            font-size: 13px;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="card">
        <h1>Koneksi Internet Terputus</h1>
        <p>Kas Kelas membutuhkan koneksi internet untuk memuat data terbaru. Periksa jaringan Anda lalu coba lagi.</p>
        <button onclick="window.location.reload()">Muat Ulang</button>
    </div>
</body>
</html>`;

    return new Response(html, {
        status: 503,
        headers: { 'Content-Type': 'text/html; charset=utf-8' },
    });
}

self.addEventListener('fetch', (event) => {
    const { request } = event;

    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    // Never intercept Inertia XHR, PDF exports, downloads, or deploy endpoints
    if (
        request.headers.has('X-Inertia') ||
        url.pathname.startsWith('/_deploy') ||
        url.pathname.endsWith('/pdf') ||
        url.pathname.endsWith('/download')
    ) {
        return;
    }

    // Cache-first only for immutable hashed Vite bundles & static PWA assets
    if (isStaticAsset(url.pathname)) {
        event.respondWith(
            caches.match(request).then((cached) => {
                if (cached) {
                    return cached;
                }

                return fetch(request).then((networkResponse) => {
                    if (networkResponse && networkResponse.ok) {
                        const copy = networkResponse.clone();
                        caches.open(CACHE_VERSION).then((cache) => cache.put(request, copy));
                    }
                    return networkResponse;
                });
            })
        );
        return;
    }

    // Network-first for HTML page navigations so dynamic data is never stale
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => offlineFallbackResponse())
        );
    }
});
