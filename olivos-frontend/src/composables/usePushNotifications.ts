import api from '@/services/api'

const VAPID_PUBLIC_KEY = import.meta.env.VITE_VAPID_PUBLIC_KEY as string | undefined

function urlBase64ToUint8Array(base64: string): Uint8Array<ArrayBuffer> {
  const padding = '='.repeat((4 - (base64.length % 4)) % 4)
  const b64 = (base64 + padding).replace(/-/g, '+').replace(/_/g, '/')
  const raw = atob(b64)
  return new Uint8Array([...raw].map(c => c.charCodeAt(0)))
}

export function usePushNotifications() {
  const isSupported = typeof window !== 'undefined'
    && 'serviceWorker' in navigator
    && 'PushManager' in window
    && 'Notification' in window

  async function getPermission(): Promise<NotificationPermission> {
    if (!isSupported) return 'denied'
    if (Notification.permission !== 'default') return Notification.permission
    return Notification.requestPermission()
  }

  async function getSubscription(): Promise<PushSubscription | null> {
    if (!isSupported) return null
    try {
      const reg = await navigator.serviceWorker.ready
      return reg.pushManager.getSubscription()
    } catch {
      return null
    }
  }

  async function subscribe(): Promise<'ok' | 'denied' | 'error'> {
    if (!isSupported) return 'error'
    if (!VAPID_PUBLIC_KEY) {
      console.error('[Push] VITE_VAPID_PUBLIC_KEY no configurada')
      return 'error'
    }

    const permission = await getPermission()
    if (permission !== 'granted') return 'denied'

    try {
      const reg = await navigator.serviceWorker.ready
      const sub = await reg.pushManager.subscribe({
        userVisibleOnly:      true,
        applicationServerKey: urlBase64ToUint8Array(VAPID_PUBLIC_KEY),
      })

      const json = sub.toJSON() as { endpoint: string; keys: { p256dh: string; auth: string } }
      await api.post('/push-subscriptions', {
        endpoint:   json.endpoint,
        public_key: json.keys.p256dh,
        auth_token: json.keys.auth,
      })

      return 'ok'
    } catch (err) {
      console.error('[Push] Error al suscribirse:', err)
      return 'error'
    }
  }

  async function unsubscribe(): Promise<void> {
    const existing = await getSubscription()
    if (!existing) return
    try {
      await api.delete('/push-subscriptions', { data: { endpoint: existing.endpoint } })
      await existing.unsubscribe()
    } catch (err) {
      console.error('[Push] Error al desuscribirse:', err)
    }
  }

  return { isSupported, getPermission, getSubscription, subscribe, unsubscribe }
}
