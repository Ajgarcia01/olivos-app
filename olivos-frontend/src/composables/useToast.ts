import { reactive } from 'vue'
import { useHaptic } from './useHaptic'

export type ToastType = 'success' | 'error' | 'info'

export interface ToastAction {
  label:   string
  onClick: () => void
}

interface Toast {
  id:       number
  message:  string
  type:     ToastType
  duration: number
  action?:  ToastAction
}

const toasts  = reactive<Toast[]>([])
const timers  = new Map<number, ReturnType<typeof setTimeout>>()
let   nextId  = 0

const { success: hapticOk, error: hapticErr } = useHaptic()

export function useToast() {
  function show(
    message:  string,
    type:     ToastType    = 'success',
    duration: number       = 3200,
    action?:  ToastAction,
  ) {
    const id = nextId++
    toasts.push({ id, message, type, duration, action })
    timers.set(id, setTimeout(() => dismiss(id), duration))
    if (type === 'success') hapticOk()
    else if (type === 'error') hapticErr()
  }

  function dismiss(id: number) {
    const idx = toasts.findIndex(t => t.id === id)
    if (idx !== -1) toasts.splice(idx, 1)
    const timer = timers.get(id)
    if (timer !== undefined) { clearTimeout(timer); timers.delete(id) }
  }

  return { toasts, show, dismiss }
}
