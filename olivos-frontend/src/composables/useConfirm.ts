import { reactive } from 'vue'
import { useHaptic } from './useHaptic'

// ── Tipos ─────────────────────────────────────────────────────────────────────

export interface ConfirmOptions {
  title:         string
  message?:      string
  confirmLabel?: string
  cancelLabel?:  string
  variant?:      'danger' | 'warning'
}

interface ConfirmState {
  open:         boolean
  title:        string
  message:      string
  confirmLabel: string
  cancelLabel:  string
  variant:      'danger' | 'warning'
}

// ── Estado global ─────────────────────────────────────────────────────────────
//
// Definido FUERA del composable para que sea un singleton compartido
// entre todas las instancias. AppConfirm.vue lo lee directamente.

export const confirmState = reactive<ConfirmState>({
  open:         false,
  title:        '',
  message:      '',
  confirmLabel: 'Eliminar',
  cancelLabel:  'Cancelar',
  variant:      'danger',
})

// Referencia interna al resolve de la Promise pendiente.
// Solo puede haber un diálogo abierto a la vez.
let _resolve: ((value: boolean) => void) | null = null

// ── resolveConfirm ────────────────────────────────────────────────────────────
//
// Llamada por AppConfirm.vue al pulsar cualquiera de los botones.
// Cierra el diálogo y resuelve la Promise con true (confirmar) o false (cancelar).

const { deleted: hapticDelete, tap: hapticTap } = useHaptic()

export function resolveConfirm(value: boolean): void {
  confirmState.open = false
  if (value) hapticDelete()
  else hapticTap()
  _resolve?.(value)
  _resolve = null
}

// ── useConfirm ────────────────────────────────────────────────────────────────
//
// Composable para usar en páginas y componentes.
//
// Uso:
//   const { confirm } = useConfirm()
//   const ok = await confirm({ title: '¿Eliminar parcela?', message: 'No se puede deshacer.' })
//   if (!ok) return

export function useConfirm() {
  function confirm(options: ConfirmOptions): Promise<boolean> {
    // Rellenar el estado global con las opciones recibidas
    confirmState.title        = options.title
    confirmState.message      = options.message      ?? ''
    confirmState.confirmLabel = options.confirmLabel ?? 'Eliminar'
    confirmState.cancelLabel  = options.cancelLabel  ?? 'Cancelar'
    confirmState.variant      = options.variant      ?? 'danger'

    // Abrir el diálogo
    confirmState.open = true

    // Devolver una Promise que se resolverá cuando el usuario pulse un botón
    return new Promise<boolean>((resolve) => {
      _resolve = resolve
    })
  }

  return { confirm }
}
