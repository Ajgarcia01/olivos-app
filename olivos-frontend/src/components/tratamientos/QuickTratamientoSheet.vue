<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useTratamientosStore }     from '@/stores/tratamientos'
import { useParcelasStore }         from '@/stores/parcelas'
import { useTiposTratamientoStore } from '@/stores/tiposTratamiento'
import SugerirRecurrente            from './SugerirRecurrente.vue'
import { useToast }                 from '@/composables/useToast'
import { fechaIso } from '@/utils/fecha'
import type { Tratamiento } from '@/types/tratamiento'
import { useHaptic }                from '@/composables/useHaptic'
import { useTipoTratamientoMeta, hexToRgba } from '@/composables/useTipoTratamientoMeta'

const emit = defineEmits<{ close: [] }>()

const router             = useRouter()
const tratamientosStore  = useTratamientosStore()
const parcelasStore      = useParcelasStore()
const tiposStore         = useTiposTratamientoStore()
const { show: toast }    = useToast()
const { tap, success: hapticOk } = useHaptic()
const { meta: tipoMeta } = useTipoTratamientoMeta()

const saving    = ref(false)
const parcelaId = ref<number | null>(null)
const tipo      = ref<string | null>(null)
const fecha     = ref(fechaIso())

onMounted(() => {
  tiposStore.fetchAll()
})

const err = reactive({ parcela: false, tipo: false })

// Sugerencia tras guardar: se pregunta una sola vez
const sugerirPara  = ref<Tratamiento | null>(null)
const abrirDespues = ref(false)

function terminar(enRecurrentes: boolean) {
  const { id } = sugerirPara.value!
  emit('close')
  if (abrirDespues.value) {
    router.push({ name: 'tratamiento-editar', params: { id } })
  } else if (enRecurrentes) {
    router.push({ name: 'tratamientos', query: { tab: 'recurrentes' } })
  } else {
    toast('Tratamiento guardado', 'success', 6000, {
      label:   'Completar',
      onClick: () => router.push({ name: 'tratamiento-editar', params: { id } }),
    })
  }
}

async function guardar(irAEditar = false) {
  err.parcela = !parcelaId.value
  err.tipo    = !tipo.value
  if (err.parcela || err.tipo) return
  saving.value = true
  try {
    const created = await tratamientosStore.create({
      parcela_id: parcelaId.value!,
      tipo:       tipo.value!,
      productos:  [],
      fecha:      fecha.value,
      coste: null, notas: null, responsable: null,
      tiempo_dedicado: null,
      recordatorio_activo: false, frecuencia: null,
      proxima_fecha: null, avisar_dia_antes: true,
    })
    hapticOk()
    // Se sugiere hacerlo recurrente antes de cerrar
    abrirDespues.value = irAEditar
    sugerirPara.value  = created
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <SugerirRecurrente v-if="sugerirPara" :tratamiento="sugerirPara" @fin="terminar" />

  <Teleport v-else to="body">
    <div class="fixed inset-0 z-[400] flex flex-col justify-end">
      <!-- Overlay -->
      <div class="absolute inset-0 bg-black/50 backdrop-blur-[2px]" @click="emit('close')"></div>

      <!-- Sheet -->
      <div
        class="relative bg-surface rounded-t-[22px] flex flex-col max-h-[94dvh]"
        style="box-shadow: 0 -8px 40px rgba(0,0,0,0.22);"
      >
        <!-- Handle -->
        <div class="flex justify-center pt-3 pb-1 flex-shrink-0">
          <div class="w-10 h-1 rounded-full bg-border"></div>
        </div>

        <!-- Header -->
        <div class="px-5 pt-1 pb-3 flex items-center justify-between flex-shrink-0">
          <div>
            <h3 class="text-base font-bold text-ink">Registro rápido</h3>
            <p class="text-xs text-ink-subtle mt-0.5">Parcela · Tipo · Fecha</p>
          </div>
          <button
            class="w-8 h-8 flex items-center justify-center rounded-full
                   text-ink-subtle hover:bg-surface-subtle transition-colors"
            @click="emit('close')"
          >
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="w-4 h-4">
              <path d="M3.72 3.72a.75.75 0 011.06 0L8 6.94l3.22-3.22a.75.75 0 111.06 1.06L9.06 8l3.22 3.22a.75.75 0 11-1.06 1.06L8 9.06l-3.22 3.22a.75.75 0 01-1.06-1.06L6.94 8 3.72 4.78a.75.75 0 010-1.06z"/>
            </svg>
          </button>
        </div>

        <!-- Body scrollable -->
        <div class="overflow-y-auto flex-1 px-5 pb-4 space-y-5">

          <!-- Parcela -->
          <div>
            <div class="flex items-center gap-2 mb-2">
              <p class="text-[11px] font-bold text-ink-subtle uppercase tracking-wider">
                Parcela <span class="text-danger">*</span>
              </p>
              <span v-if="err.parcela" class="text-[11px] text-danger font-medium">Selecciona una</span>
            </div>
            <div class="grid grid-cols-2 gap-2">
              <button
                v-for="p in parcelasStore.parcelas"
                :key="p.id"
                class="h-11 px-3 rounded-[var(--radius-input)] border-2 text-sm font-semibold
                       transition-all text-left truncate"
                :class="parcelaId === p.id
                  ? 'border-primary bg-primary-light text-primary-dark'
                  : 'border-border text-ink-muted hover:border-primary/30'"
                @click="tap(); parcelaId = p.id; err.parcela = false"
              >{{ p.nombre }}</button>
            </div>
          </div>

          <!-- Tipo -->
          <div>
            <div class="flex items-center gap-2 mb-2">
              <p class="text-[11px] font-bold text-ink-subtle uppercase tracking-wider">
                Tipo <span class="text-danger">*</span>
              </p>
              <span v-if="err.tipo" class="text-[11px] text-danger font-medium">Selecciona uno</span>
            </div>
            <div class="grid grid-cols-2 gap-2">
              <button
                v-for="t in tiposStore.tipos"
                :key="t.id"
                class="h-11 px-3 rounded-[var(--radius-input)] border-2 text-sm font-semibold transition-all"
                :style="tipo === t.nombre
                  ? { borderColor: tipoMeta(t.nombre).color, background: hexToRgba(tipoMeta(t.nombre).color, 0.08), color: tipoMeta(t.nombre).color }
                  : {}"
                :class="tipo === t.nombre ? '' : 'border-border text-ink-muted hover:border-primary/30'"
                @click="tap(); tipo = t.nombre; err.tipo = false"
              >{{ tipoMeta(t.nombre).label }}</button>
            </div>
          </div>

          <!-- Fecha -->
          <div>
            <p class="text-[11px] font-bold text-ink-subtle uppercase tracking-wider mb-2">Fecha</p>
            <input
              v-model="fecha"
              type="date"
              class="w-full border border-border rounded-[var(--radius-input)] px-3 py-2.5
                     text-sm text-ink bg-surface
                     focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition-colors"
            />
          </div>

        </div>

        <!-- Footer -->
        <div
          class="px-5 py-4 border-t border-border flex flex-col gap-2 flex-shrink-0 bg-surface"
          style="padding-bottom: calc(env(safe-area-inset-bottom) + 1rem);"
        >
          <button
            :disabled="saving"
            class="w-full h-12 flex items-center justify-center gap-2
                   text-sm font-bold text-white rounded-[var(--radius-btn)]
                   disabled:opacity-50 transition-all active:scale-[0.98]"
            style="background: linear-gradient(135deg, var(--color-primary-dark), var(--color-primary));
                   box-shadow: 0 2px 10px rgba(74,104,53,0.35);"
            @click="guardar(false)"
          >
            <svg v-if="saving" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            <svg v-else xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4">
              <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd"/>
            </svg>
            {{ saving ? 'Guardando…' : 'Guardar' }}
          </button>
          <button
            class="w-full h-10 text-sm font-medium text-ink-muted hover:text-primary transition-colors"
            @click="guardar(true)"
          >
            Guardar y añadir detalles →
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>
