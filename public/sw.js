const CACHE_NAME = 'assetcore-v4'; // Tăng version để trình duyệt cập nhật Service Worker mới
const ASSETS_TO_CACHE = [
    'favicon.png',
    'manifest.json',
    'icons/icon-1024x1024.png',
    'icons/icon-logo.png'
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.addAll(ASSETS_TO_CACHE);
        })
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((cacheNames) => {
            return Promise.all(
                cacheNames.filter((name) => name !== CACHE_NAME).map((name) => caches.delete(name))
            );
        })
    );
});

self.addEventListener('fetch', (event) => {
    // Chỉ xử lý các request GET
    if (event.request.method !== 'GET') {
        return;
    }

    const url = new URL(event.request.url);

    // KHÔNG cache các trang HTML động (chuyển hướng), Livewire và các URL thuộc hệ thống panel
    if (
        event.request.mode === 'navigate' || 
        url.pathname.includes('/livewire/') || 
        url.pathname.includes('/admin') || 
        url.pathname.includes('/app')
    ) {
        return; // Để trình duyệt tải trực tiếp qua mạng bình thường
    }

    // Các tài nguyên tĩnh (js, css, images, fonts, icons, v.v.)
    const isStaticAsset = 
        url.pathname.endsWith('.js') ||
        url.pathname.endsWith('.css') ||
        url.pathname.endsWith('.webp') ||
        url.pathname.endsWith('.png') ||
        url.pathname.endsWith('.jpg') ||
        url.pathname.endsWith('.jpeg') ||
        url.pathname.endsWith('.svg') ||
        url.pathname.endsWith('.woff') ||
        url.pathname.endsWith('.woff2') ||
        url.pathname.endsWith('.ttf') ||
        url.pathname.endsWith('.ico') ||
        url.pathname.includes('/build/') || 
        url.pathname.includes('/assets/') ||
        url.pathname.includes('/vendor/');

    if (isStaticAsset) {
        event.respondWith(
            caches.open(CACHE_NAME).then((cache) => {
                return cache.match(event.request).then((cachedResponse) => {
                    const fetchPromise = fetch(event.request).then((networkResponse) => {
                        if (networkResponse && networkResponse.status === 200) {
                            cache.put(event.request, networkResponse.clone());
                        }
                        return networkResponse;
                    }).catch(() => {
                        // Trả về offline nếu lỗi mạng
                    });
                    // Trả về cache cũ lập tức (nếu có), đồng thời cập nhật cache ngầm
                    return cachedResponse || fetchPromise;
                });
            })
        );
    } else {
        event.respondWith(
            caches.match(event.request).then((response) => {
                return response || fetch(event.request);
            })
        );
    }
});
