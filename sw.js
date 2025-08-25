const SERVICE_WORKER_VERSION = `v4.0.${new Date().toISOString().slice(0, 10).replace(/-/g, '')}`;

self.addEventListener('install', event => {
    console.log('Service Worker Installed - Version:', SERVICE_WORKER_VERSION);
    self.skipWaiting();
});

self.addEventListener('activate', event => {
    console.log('Service Worker Activated - Version:', SERVICE_WORKER_VERSION);
    event.waitUntil(
        caches.keys().then(cacheNames => {
            return Promise.all(cacheNames.map(cache => caches.delete(cache)));
        }).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', event => {
    event.respondWith(fetch(event.request));
});

self.addEventListener('controllerchange', () => {
    self.clients.matchAll().then(clients => {
        clients.forEach(client => client.navigate(client.url));
    });
});

self.addEventListener('push', function(event) {
  if (!event.data) {
    console.warn('[SW] Push event has no data.');
    return;
  }

  const data = event.data.json();
  const { title, body, icon, url } = data;

  event.waitUntil(
    self.registration.showNotification(title, {
      body,
      icon,
      badge: icon,
      actions: data.actions || [],
      data: { url: url || '/' }
    })
  );
});

self.addEventListener('notificationclick', function (event) {
  event.notification.close();

  // Fallback to index if no URL is passed
  const targetUrl = event.notification.data?.url || 'https://batcanteen.com/bat_pwa/index.php';

  event.waitUntil(
    clients.matchAll({ type: 'window', includeUncontrolled: true }).then(windowClients => {
      for (const client of windowClients) {
        if (client.url === targetUrl && 'focus' in client) {
          return client.focus();
        }
      }
      if (clients.openWindow) {
        return clients.openWindow(targetUrl);
      }
    })
  );
});
