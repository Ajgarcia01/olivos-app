<script setup lang="ts">
import { ref, computed } from 'vue'
import { usePushNotifications } from '@/composables/usePushNotifications'
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/composables/useToast'
import { fechaIso } from '@/utils/fecha'

const props = defineProps<{
  tipo?: string | null
  fechaActual?: string | null
}>()

const emit = defineEmits<{
  confirm: [fecha: string]
  clear:   []
  skip:    []
}>()

const { activo: pushActivo, isSupported: pushSupported, subscribe: subscribePush, sincronizar } = usePushNotifications()
const auth = useAuthStore()
const { show: toast } = useToast()

// Solo si no hay ningún canal activo; mientras se comprueba no se muestra
const sinAvisos = computed(() =>
  pushSupported && pushActivo.value === false && !auth.user?.avisos_correo)

function defaultFecha(): string {
  const d = new Date()
  d.setDate(d.getDate() + 7)
  return fechaIso(d)
}

const fecha      = ref(props.fechaActual ?? defaultFecha())
const pushLoading = ref(false)

const hoy = fechaIso()

const fechaLabel = computed(() => {
  const [y, m, d] = fecha.value.split('-')
  return `${d}/${m}/${y}`
})

sincronizar()

async function activarPush() {
  pushLoading.value = true
  try {
    const r = await subscribePush()
    if (r === 'denied') toast('El navegador tiene bloqueadas las notificaciones', 'error')
    else if (r === 'error') toast('No se pudieron activar las notificaciones', 'error')
  } finally {
    pushLoading.value = false
  }
}
</script>

<template>
  <Teleport to="body">
    <div class="fixed inset-0 z-[300] flex items-end justify-center sm:items-center"
         style="background: rgba(0,0,0,0.45);"
         @click.self="emit('skip')">
      <div class="w-full max-w-md bg-white rounded-t-[28px] sm:rounded-[24px] p-6 space-y-5"
           style="padding-bottom: max(1.5rem, env(safe-area-inset-bottom)); box-shadow: 0 -4px 40px rgba(0,0,0,0.15);">

        <!-- Cabecera -->
        <div class="flex items-start gap-3">
          <div class="w-10 h-10 rounded-full bg-primary-light flex items-center justify-center flex-shrink-0">
            <svg viewBox="0 0 20 20" fill="currentColor" class="w-5 h-5 text-primary">
              <path d="M10 2a6 6 0 00-6 6v3.586l-.707.707A1 1 0 004 14h12a1 1 0 00.707-1.707L16 11.586V8a6 6 0 00-6-6zM10 18a3 3 0 01-2.83-2h5.66A3 3 0 0110 18z"/>
            </svg>
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-base font-bold text-ink leading-snug">
              ¿Te avisamos para el próximo{{ tipo ? ` ${tipo}` : '' }}?
            </p>
            <p class="text-sm text-ink-subtle mt-0.5">Elige el día y te avisaremos</p>
          </div>
        </div>

        <!-- Date picker -->
        <div>
          <label class="block text-xs font-semibold text-ink-subtle uppercase tracking-wide mb-1.5">
            Fecha del aviso
          </label>
          <input
            v-model="fecha"
            type="date"
            :min="hoy"
            class="w-full border border-border rounded-[var(--radius-input)] px-3 py-2.5
                   text-sm text-ink bg-surface
                   focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary"
          />
        </div>

        <!-- Aviso push si no está activo -->
        <div v-if="sinAvisos"
             class="flex items-center gap-3 bg-amber-50 border border-amber-200
                    rounded-[var(--radius-input)] px-3 py-2.5">
          <svg viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4 text-amber-600 flex-shrink-0">
            <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/>
          </svg>
          <p class="text-xs text-amber-700 flex-1">
            Activa las notificaciones push para recibir el aviso
          </p>
          <button type="button" :disabled="pushLoading"
                  class="text-xs font-bold text-amber-700 underline flex-shrink-0"
                  @click="activarPush">
            {{ pushLoading ? '…' : 'Activar' }}
          </button>
        </div>

        <!-- Botones -->
        <div class="space-y-3">
          <button type="button" :disabled="!fecha"
                  class="disabled:opacity-50 w-full h-12 flex items-center justify-center gap-2
                         text-sm font-semibold text-white rounded-[var(--radius-btn)]
                         active:scale-[0.98] transition-transform"
                  style="background: linear-gradient(135deg, var(--color-primary-dark) 0%, var(--color-primary) 100%);
                         box-shadow: 0 2px 10px rgba(74,104,53,0.3);"
                  @click="emit('confirm', fecha)">
            <svg viewBox="0 0 16 16" fill="currentColor" class="w-4 h-4 flex-shrink-0">
              <path d="M8 1a5 5 0 0 0-5 5v2.586l-.707.707A1 1 0 0 0 3 11h10a1 1 0 0 0 .707-1.707L13 8.586V6A5 5 0 0 0 8 1zM8 15a2 2 0 0 1-1.732-1h3.464A2 2 0 0 1 8 15z"/>
            </svg>
            <span class="truncate">Avisarme el {{ fechaLabel }}</span>
          </button>

          <div class="flex items-center justify-center gap-4">
            <button type="button"
                    class="h-9 px-2 rounded-[var(--radius-btn)] text-sm font-medium
                           text-ink-muted hover:text-ink hover:bg-surface-subtle transition-colors"
                    @click="emit('skip')">
              No, gracias
            </button>

            <span v-if="fechaActual" class="text-border-strong select-none">·</span>

            <button v-if="fechaActual" type="button"
                    class="h-9 px-2 rounded-[var(--radius-btn)] text-sm font-medium
                           text-danger hover:bg-danger-light transition-colors"
                    @click="emit('clear')">
              Quitar aviso
            </button>
          </div>
        </div>

      </div>
    </div>
  </Teleport>
</template>
