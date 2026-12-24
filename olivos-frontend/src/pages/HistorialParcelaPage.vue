<script setup lang="ts">
import { computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useTratamientosStore } from '@/stores/tratamientos'
import { useParcelasStore }     from '@/stores/parcelas'
import LineaTemporal from '@/components/tratamientos/LineaTemporal.vue'
import ErrorCarga    from '@/components/ui/ErrorCarga.vue'

const route  = useRoute()
const router = useRouter()
const tratamientosStore = useTratamientosStore()
const parcelasStore     = useParcelasStore()

const id = Number(route.params['id'])
const parcela = computed(() => parcelasStore.parcelas.find(p => p.id === id))
const items   = computed(() => tratamientosStore.tratamientos.filter(t => t.parcela_id === id))

function cargar() {
  tratamientosStore.fetchAll()
  parcelasStore.fetchAll()
}
onMounted(cargar)
</script>

<template>
  <div class="max-w-2xl mx-auto">
    <button type="button" class="text-sm text-ink-muted hover:text-ink mb-4"
            @click="router.push({ name: 'parcela-detalle', params: { id } })">
      ← Volver a la parcela
    </button>
    <h1 class="text-2xl font-bold text-ink tracking-tight">Historial</h1>
    <p class="text-sm text-ink-muted mb-4">{{ parcela?.nombre }}</p>

    <ErrorCarga v-if="tratamientosStore.error" @reintentar="cargar" />
    <p v-else-if="tratamientosStore.loading && !items.length" class="text-sm text-ink-subtle text-center py-10">
      Cargando…
    </p>
    <LineaTemporal v-else :tratamientos="items" />
  </div>
</template>
