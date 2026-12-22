// Service worker — cachea el app shell (offline) y gestiona notificaciones push.
const CACHE = 'olivos-v5'
const SHELL = ['/', '/index.html', '/manifest.webmanifest', '/pwa-icon.svg', '/favicon.svg']

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE).then((c) => c.addAll(SHELL)).then(() => self.skipWaiting())
  )
})

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  )
})

self.addEventListener('fetch', (event) => {
  const { request } = event
  if (request.method !== 'GET') return

  const url = new URL(request.url)

  // No interceptar llamadas a la API ni a otros orígenes
  if (url.origin !== self.location.origin) return
  if (url.pathname.startsWith('/api') || url.pathname.startsWith('/sanctum')) return

  // Navegación (HTML): network-first con fallback a la shell cacheada
  if (request.mode === 'navigate') {
    event.respondWith(
      fetch(request).catch(() => caches.match('/index.html'))
    )
    return
  }

  // Recursos estáticos: cache-first y rellena la caché en segundo plano
  event.respondWith(
    caches.match(request).then((cached) =>
      cached ||
      fetch(request).then((resp) => {
        // Un 404 o un error no se guarda: quedaría fijo en la caché
        if (resp.ok) {
          const copy = resp.clone()
          caches.open(CACHE).then((c) => c.put(request, copy)).catch(() => {})
        }
        return resp
      })
    )
  )
})

// ── Notificaciones push ───────────────────────────────────────────────────────

self.addEventListener('push', (event) => {
  const data = event.data?.json() ?? {}
  event.waitUntil(
    self.registration.showNotification(data.title ?? 'Recordatorio de tratamiento', {
      body:    data.body ?? '',
      icon:    '/pwa-icon-192.png',
      badge:   '/badge-96.png',
      data:    { url: data.url ?? '/tratamientos' },
      vibrate: [200, 100, 200],
    })
  )
})

self.addEventListener('notificationclick', (event) => {
  event.notification.close()
  event.waitUntil(
    clients
      .matchAll({ type: 'window', includeUncontrolled: true })
      .then((list) => {
        for (const client of list) {
          if ('focus' in client) {
            return client.navigate(event.notification.data?.url ?? '/').then(() => client.focus())
          }
        }
        return clients.openWindow(event.notification.data?.url ?? '/')
      })
  )
})
