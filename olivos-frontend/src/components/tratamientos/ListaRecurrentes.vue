<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useRecurrentesStore } from '@/stores/recurrentes'
import TarjetaRecurrente    from './TarjetaRecurrente.vue'
import ResponderRecurrente  from './ResponderRecurrente.vue'
import ErrorCarga from '@/components/ui/ErrorCarga.vue'
import type { Recurrente } from '@/types/recurrente'

const router = useRouter()
const store  = useRecurrentesStore()

// El servidor los ordena por fecha: los atrasados salen primero
const activos     = computed(() => store.recurrentes.filter(r => r.activo))
const finalizados = computed(() => store.recurrentes.filter(r => !r.activo))

// La misma rejilla que los tratamientos
const rejilla = 'grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3'

const verFinalizados = ref(false)
const respondiendo   = ref<Recurrente | null>(null)

function abrir(r: Recurrente) {
  router.push({ name: 'recurrente', params: { id: r.id } })
}

onMounted(() => store.fetchAll())
</script>

<template>
  <ErrorCarga v-if="store.error" @reintentar="store.fetchAll()" />
  <p v-else-if="store.loading && !store.recurrentes.length" class="text-sm text-ink-subtle text-center py-10">Cargando…</p>

  <div v-else class="space-y-3">
    <h2 class="inline-flex items-center gap-2 pl-4 pr-1.5 py-1.5 rounded-full bg-primary text-white text-sm font-bold">
      Activos
      <span class="min-w-6 h-6 px-1.5 inline-flex items-center justify-center rounded-full bg-white text-primary-dark text-xs">{{ activos.length }}</span>
    </h2>
    <p v-if="!activos.length" class="text-sm text-ink-muted py-4">No hay ninguno activo.</p>
    <div :class="rejilla">
      <TarjetaRecurrente v-for="r in activos" :key="r.id" :recurrente="r"
                         @abrir="abrir(r)" @responder="respondiendo = r" />
    </div>

    <template v-if="finalizados.length">
      <div class="pt-3">
        <button type="button" :aria-expanded="verFinalizados"
                class="inline-flex items-center gap-2 pl-4 pr-1.5 py-1.5 rounded-full bg-ink-muted text-white text-sm font-bold"
                @click="verFinalizados = !verFinalizados">
          Finalizados {{ verFinalizados ? '▾' : '▸' }}
          <span class="min-w-6 h-6 px-1.5 inline-flex items-center justify-center rounded-full bg-white text-ink text-xs">{{ finalizados.length }}</span>
        </button>
      </div>
      <div v-if="verFinalizados" :class="rejilla">
        <TarjetaRecurrente v-for="r in finalizados" :key="r.id" :recurrente="r" @abrir="abrir(r)" />
      </div>
    </template>

    <ResponderRecurrente v-if="respondiendo" :recurrente="respondiendo" @close="respondiendo = null" />
  </div>
</template>
