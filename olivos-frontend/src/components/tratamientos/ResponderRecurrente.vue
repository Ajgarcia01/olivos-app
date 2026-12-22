<script setup lang="ts">
import AppSelect from '@/components/ui/AppSelect.vue'
import { ref, computed, onMounted } from 'vue'
import { useRecurrentesStore }  from '@/stores/recurrentes'
import { useResponsablesStore } from '@/stores/responsables'
import { useToast } from '@/composables/useToast'
import { useTipoTratamientoMeta } from '@/composables/useTipoTratamientoMeta'
import { fechaIso, fechaRelativa, estaAplazado, cuandoAviso } from '@/utils/fecha'
import type { Recurrente } from '@/types/recurrente'

const props = defineProps<{ recurrente: Recurrente }>()
const emit  = defineEmits<{ close: [] }>()

const store        = useRecurrentesStore()
const responsables = useResponsablesStore()
const { show: toast } = useToast()
const { meta } = useTipoTratamientoMeta()

const paso        = ref<'preguntar' | 'hecho' | 'aplazar'>('preguntar')
const fecha       = ref(fechaIso())
const responsable = ref(props.recurrente.plantilla.responsable ?? '')
const horas       = ref<number | ''>('')
const guardando   = ref(false)

const aplazado = computed(() => estaAplazado(props.recurrente))

const hoy    = fechaIso()
const manana = fechaRelativa(1)

const nombres = computed(() => {
  const lista = responsables.responsables.map(r => r.nombre)
  return responsable.value && !lista.includes(responsable.value) ? [...lista, responsable.value] : lista
})

onMounted(() => responsables.fetchAll())

function elegir(opcion: 'hecho' | 'aplazar') {
  paso.value  = opcion
  fecha.value = opcion === 'hecho' ? hoy : manana
}

async function confirmar() {
  guardando.value = true
  try {
    if (paso.value === 'hecho') {
      await store.hecho(props.recurrente.id, {
        fecha:           fecha.value,
        responsable:     responsable.value || null,
        tiempo_dedicado: horas.value === '' ? null : horas.value,
      })
      toast('Apuntado')
    } else {
      await store.posponer(props.recurrente.id, fecha.value)
      toast('Te lo recordaremos')
    }
    emit('close')
  } catch {
    // El aviso lo muestra el interceptor de api.ts
  } finally {
    guardando.value = false
  }
}

const inputCls = `w-full border border-border rounded-[var(--radius-input)] px-3 py-2.5
  text-sm text-ink bg-surface focus:outline-none focus:ring-2 focus:ring-primary/30`
</script>

<template>
  <Teleport to="body">
    <div class="fixed inset-0 z-[300] flex items-end justify-center sm:items-center"
         style="background: rgba(0,0,0,0.45);" @click.self="emit('close')">
      <div class="w-full max-w-md bg-white rounded-t-[28px] sm:rounded-[24px] p-6 space-y-4"
           style="padding-bottom: max(1.5rem, env(safe-area-inset-bottom));">
        <div>
          <p class="text-base font-bold text-ink">
            {{ meta(recurrente.plantilla.tipo).label }} · {{ recurrente.parcela?.nombre }}
          </p>
          <p class="text-sm text-ink-subtle">
            {{ paso === 'preguntar' ? (aplazado ? `Aplazado: te aviso ${cuandoAviso(recurrente.aviso_desde)}` : '¿Lo has echado?') : paso === 'hecho' ? '¿Qué día lo echaste?' : '¿Cuándo te aviso?' }}
          </p>
        </div>

        <template v-if="paso === 'preguntar'">
          <button type="button" class="w-full h-12 text-sm font-semibold text-white bg-primary rounded-[var(--radius-btn)]"
                  @click="elegir('hecho')">{{ aplazado ? 'Ya lo he echado' : 'Lo he echado' }}</button>
          <button type="button" class="w-full h-12 text-sm font-semibold text-ink border border-border-strong rounded-[var(--radius-btn)]"
                  @click="elegir('aplazar')">{{ aplazado ? 'Cambiar el día del aviso' : 'Todavía no' }}</button>
        </template>

        <template v-else>
          <input v-model="fecha" type="date" aria-label="Fecha" :class="inputCls"
                 :min="paso === 'aplazar' ? manana : undefined"
                 :max="paso === 'hecho' ? hoy : undefined" />
          <label v-if="paso === 'hecho'" class="block">
            <span class="block text-xs font-semibold text-ink-subtle mb-1">Responsable</span>
            <AppSelect v-model="responsable" label="Responsable"
                       :options="[{ value: '', label: 'Sin asignar' }, ...nombres.map(n => ({ value: n, label: n }))]" />
          </label>
          <label v-if="paso === 'hecho'" class="block">
            <span class="block text-xs font-semibold text-ink-subtle mb-1">Tiempo dedicado (horas)</span>
            <input v-model.number="horas" type="number" inputmode="decimal" min="0" max="999" step="0.25"
                   placeholder="Ej. 2,5" :class="inputCls" />
          </label>
          <button type="button" :disabled="!fecha || guardando"
                  class="w-full h-12 text-sm font-semibold text-white bg-primary rounded-[var(--radius-btn)] disabled:opacity-50"
                  @click="confirmar">{{ guardando ? 'Guardando…' : 'Confirmar' }}</button>
        </template>

        <button type="button" class="w-full h-9 text-sm text-ink-muted"
                @click="paso === 'preguntar' ? emit('close') : (paso = 'preguntar')">
          {{ paso === 'preguntar' ? 'Cerrar' : 'Atrás' }}
        </button>
      </div>
    </div>
  </Teleport>
</template>
