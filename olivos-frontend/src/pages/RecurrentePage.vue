<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useRecurrentesStore }  from '@/stores/recurrentes'
import { useTratamientosStore } from '@/stores/tratamientos'
import { useToast } from '@/composables/useToast'
import { useConfirm } from '@/composables/useConfirm'
import TarjetaRecurrente   from '@/components/tratamientos/TarjetaRecurrente.vue'
import ResponderRecurrente from '@/components/tratamientos/ResponderRecurrente.vue'
import LineaTemporal from '@/components/tratamientos/LineaTemporal.vue'
import ErrorCarga    from '@/components/ui/ErrorCarga.vue'

const route  = useRoute()
const router = useRouter()
const store  = useRecurrentesStore()
const tratamientos = useTratamientosStore()
const { show: toast } = useToast()
const { confirm } = useConfirm()

const id = Number(route.params['id'])
const serie = computed(() => store.recurrentes.find(r => r.id === id))
const items = computed(() => tratamientos.tratamientos.filter(t => t.recurrente_id === id))

const dias = ref(1)
const respondiendo = ref(false)
watch(() => serie.value?.cada_dias, v => { if (v) dias.value = v }, { immediate: true })

function cargar() {
  store.fetchAll()
  tratamientos.fetchAll()
}
onMounted(cargar)

async function guardar(datos: { cada_dias?: number; activo?: boolean }, mensaje: string) {
  try {
    await store.update(id, datos)
    toast(mensaje)
  } catch {
    // El aviso lo muestra el interceptor de api.ts
  }
}

async function finalizar() {
  const ok = await confirm({
    title: '¿Finalizar este recurrente?',
    message: 'No habrá más avisos. El historial se conserva y podrás reactivarlo.',
    confirmLabel: 'Finalizar',
    variant: 'warning',
  })
  if (ok) await guardar({ activo: false }, 'Recurrente finalizado')
}
</script>

<template>
  <div class="max-w-2xl mx-auto">
    <button type="button" class="text-sm text-ink-muted hover:text-ink mb-4"
            @click="router.push({ name: 'tratamientos', query: { tab: 'recurrentes' } })">
      ← Volver a recurrentes
    </button>

    <ErrorCarga v-if="store.error || tratamientos.error" @reintentar="cargar" />
    <template v-else-if="serie">
      <TarjetaRecurrente :recurrente="serie" class="mb-3" @responder="respondiendo = true" />

      <div class="flex flex-wrap items-center gap-2 mb-6">
        <label class="flex items-center gap-2 text-sm text-ink-muted">
          Cada
          <input v-model.number="dias" type="number" inputmode="numeric" min="1" max="365"
                 class="w-20 px-2 py-2 text-sm border border-border-strong rounded-[var(--radius-input)] bg-surface text-ink" />
          días
        </label>
        <button v-if="dias !== serie.cada_dias && dias >= 1" type="button"
                class="h-9 px-3 text-sm font-semibold text-primary border border-primary rounded-[var(--radius-btn)]"
                @click="guardar({ cada_dias: dias }, 'Frecuencia actualizada')">Guardar</button>
        <button v-if="serie.activo" type="button"
                class="ml-auto h-9 px-3 text-sm font-medium text-danger rounded-[var(--radius-btn)] hover:bg-danger-light"
                @click="finalizar">Finalizar</button>
        <button v-else type="button"
                class="ml-auto h-9 px-3 text-sm font-semibold text-white bg-primary rounded-[var(--radius-btn)]"
                @click="guardar({ activo: true }, 'Recurrente reactivado')">Reactivar</button>
      </div>

      <LineaTemporal :tratamientos="items" />
      <ResponderRecurrente v-if="respondiendo" :recurrente="serie" @close="respondiendo = false" />
    </template>
    <p v-else class="text-sm text-ink-subtle text-center py-10">
      {{ store.loading ? 'Cargando…' : 'No se ha encontrado.' }}
    </p>
  </div>
</template>
