<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRecurrentesStore } from '@/stores/recurrentes'
import { useToast } from '@/composables/useToast'
import { useTipoTratamientoMeta } from '@/composables/useTipoTratamientoMeta'
import type { Recurrente } from '@/types/recurrente'
import type { Tratamiento } from '@/types/tratamiento'

/**
 * Se muestra tras guardar un tratamiento nuevo. Si ya hay un recurrente igual
 * pregunta si cuenta para él; si no lo hay, ofrece crearlo.
 */
const props = defineProps<{ tratamiento: Tratamiento }>()
const emit  = defineEmits<{ fin: [enRecurrentes: boolean] }>()

const store = useRecurrentesStore()
const { show: toast } = useToast()
const { meta } = useTipoTratamientoMeta()

const visible   = ref(false)
const existente = ref<Recurrente | null>(null)
const cadaDias  = ref<number | ''>(20)
const guardando = ref(false)
const valido = computed(() => typeof cadaDias.value === 'number' && cadaDias.value >= 1 && cadaDias.value <= 365)

onMounted(async () => {
  await store.fetchAll()
  if (store.error) return emit('fin', false)

  const { parcela_id, tipo, fecha } = props.tratamiento
  const igual = store.recurrentes.find(r => r.activo && r.parcela_id === parcela_id && r.plantilla.tipo === tipo)

  // Si ya tiene apuntada esa fecha o una posterior, no hay nada que preguntar
  if (igual?.ultima_fecha && fecha <= igual.ultima_fecha) return emit('fin', false)

  existente.value = igual ?? null
  visible.value = true
})

async function guardar(accion: () => Promise<void>, mensaje: string) {
  guardando.value = true
  try {
    await accion()
    toast(mensaje)
    emit('fin', true)
  } catch {
    // El aviso lo muestra el interceptor de api.ts
  } finally {
    guardando.value = false
  }
}

function aceptar() {
  const { id } = props.tratamiento
  if (existente.value) {
    guardar(() => store.vincular(id, existente.value!.id), 'Apuntado en el recurrente')
  } else if (valido.value) {
    guardar(() => store.desdeTratamiento(id, cadaDias.value as number), 'Recurrente creado')
  }
}
</script>

<template>
  <Teleport to="body">
    <div v-if="visible" class="fixed inset-0 z-[300] flex items-end justify-center sm:items-center"
         style="background: rgba(0,0,0,0.45);">
      <div class="w-full max-w-md bg-white rounded-t-[28px] sm:rounded-[24px] p-6 space-y-4"
           style="padding-bottom: max(1.5rem, env(safe-area-inset-bottom));">
        <div v-if="existente">
          <p class="text-base font-bold text-ink">Ya tienes un recurrente igual</p>
          <p class="text-sm text-ink-subtle">
            {{ meta(existente.plantilla.tipo).label }} en {{ existente.parcela?.nombre }},
            cada {{ existente.cada_dias }} días. ¿Cuenta este como esa aplicación?
          </p>
        </div>
        <template v-else>
          <div>
            <p class="text-base font-bold text-ink">¿Quieres que sea recurrente?</p>
            <p class="text-sm text-ink-subtle">Te avisaremos cuando toque volver a echarlo</p>
          </div>
          <label class="flex items-center gap-2 text-sm text-ink-muted">
            Cada
            <input v-model.number="cadaDias" type="number" inputmode="numeric" min="1" max="365"
                   class="w-24 px-3 py-2 text-sm border border-border-strong rounded-[var(--radius-input)] bg-surface text-ink" />
            días
          </label>
        </template>
        <button type="button" :disabled="guardando || (!existente && !valido)"
                class="w-full h-12 text-sm font-semibold text-white bg-primary rounded-[var(--radius-btn)] disabled:opacity-50"
                @click="aceptar">
          {{ guardando ? 'Guardando…' : existente ? 'Sí, apuntarlo en él' : 'Sí, hacerlo recurrente' }}
        </button>
        <button type="button" class="w-full h-9 text-sm text-ink-muted" @click="emit('fin', false)">
          {{ existente ? 'No, es aparte' : 'No' }}
        </button>
      </div>
    </div>
  </Teleport>
</template>
