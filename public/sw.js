// Penginapan Kelapa Sawit — Service Worker Cleanup (Offline Mode Disabled)
// Mencopot Service Worker lama dan membersihkan seluruh cache agar website selalu terhubung langsung ke server.

self.addEventListener('install', () => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.map((key) => caches.delete(key))))
            .then(() => self.registration.unregister())
            .then(() => self.clients.matchAll({ type: 'window' }))
            .then((clients) => {
                clients.forEach((client) => {
                    if (client.url && client.url.includes('offline.html')) {
                        client.navigate('/');
                    }
                });
            })
            .catch(() => {})
    );
});
