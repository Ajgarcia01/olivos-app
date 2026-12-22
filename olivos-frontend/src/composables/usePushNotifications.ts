import { ref } from 'vue'
import api from '@/services/api'

const VAPID_PUBLIC_KEY = import.meta.env.VITE_VAPID_PUBLIC_KEY as string | undefined

function urlBase64ToUint8Array(base64: string): Uint8Array<ArrayBuffer> {
  const padding = '='.repeat((4 - (base64.length % 4)) % 4)
  const b64 = (base64 + padding).replace(/-/g, '+').replace(/_/g, '/')
  const raw = atob(b64)
  return new Uint8Array([...raw].map(c => c.charCodeAt(0)))
}

// null = aún sin comprobar; compartido para que todas las pantallas coincidan
const activo = ref<boolean | null>(null)

async function registrar(sub: PushSubscription): Promise<void> {
  const json = sub.toJSON() as { endpoint: string; keys: { p256dh: string; auth: string } }
  await api.post('/push-subscriptions', {
    endpoint:   json.endpoint,
    public_key: json.keys.p256dh,
    auth_token: json.keys.auth,
  })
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

      await registrar(sub)
      activo.value = true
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
      activo.value = false
    } catch (err) {
      console.error('[Push] Error al desuscribirse:', err)
    }
  }

  /**
   * Comprueba si este dispositivo ya está suscrito y lo vuelve a registrar en
   * el servidor, por si un intento anterior se quedó solo en el navegador.
   */
  async function sincronizar(): Promise<void> {
    if (!isSupported) return
    const sub = Notification.permission === 'granted' ? await getSubscription() : null
    if (!sub) {
      activo.value = false
      return
    }
    try {
      await registrar(sub)
      activo.value = true
    } catch (err) {
      console.error('[Push] No se pudo registrar la suscripción:', err)
      activo.value = false
    }
  }

  return { activo, isSupported, getPermission, getSubscription, subscribe, unsubscribe, sincronizar }
}
