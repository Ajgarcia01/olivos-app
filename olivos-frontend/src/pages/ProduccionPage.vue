<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useProduccionStore } from '@/stores/produccion'
import { useParcelasStore }   from '@/stores/parcelas'
import { useConfirm }         from '@/composables/useConfirm'
import { useToast }           from '@/composables/useToast'
import type { Produccion } from '@/types/produccion'
import { formatFecha }    from '@/utils/fecha'
import AppEmptyState      from '@/components/ui/AppEmptyState.vue'
import SwipeToDelete      from '@/components/ui/SwipeToDelete.vue'

const { show: toast } = useToast()
const router          = useRouter()
const produccionStore = useProduccionStore()
const parcelasStore   = useParcelasStore()
const { confirm }     = useConfirm()

const filtroCampana = ref('')
const filtroParcela = ref<number | ''>('')

onMounted(() => {
  produccionStore.fetchAll()
  parcelasStore.fetchAll()
})

const campanas = computed(() =>
  [...new Set(produccionStore.producciones.map((p: Produccion) => p.campana))].sort().reverse()
)

const produccionesFiltradas = computed(() =>
  produccionStore.producciones.filter((p: Produccion) => {
    const porCampana = !filtroCampana.value || p.campana    === filtroCampana.value
    const porParcela = !filtroParcela.value || p.parcela_id === Number(filtroParcela.value)
    return porCampana && porParcela
  })
)

const totalKg = computed(() =>
  produccionesFiltradas.value.reduce((sum: number, p: Produccion) => sum + Number(p.kg), 0)
)

const hayFiltrosActivos = computed(() => !!filtroCampana.value || !!filtroParcela.value)

function abrirCrear() {
  router.push({ name: 'produccion-nueva' })
}

function abrirEditar(p: Produccion) {
  router.push({ name: 'produccion-editar', params: { id: p.id } })
}

async function handleDelete(id: number) {
  const ok = await confirm({
    title:   '¿Eliminar registro de cosecha?',
    message: 'Los kg registrados en esta campaña se perderán. Esta acción no se puede deshacer.',
  })
  if (!ok) return
  await produccionStore.remove(id)
  toast('Registro eliminado')
}
</script>

<template>
  <div>

    <!-- ── Cabecera de página ───────────────────────────────────────── -->
    <div class="flex items-center justify-between gap-3 mb-5">
      <div class="min-w-0">
        <h1 class="text-2xl font-bold text-ink tracking-tight">Producción</h1>
        <p class="text-sm text-ink-muted mt-0.5">
          {{ produccionesFiltradas.length }}
          {{ produccionesFiltradas.length === 1 ? 'registro' : 'registros' }}
        </p>
      </div>
      <button
        class="hidden md:flex items-center gap-2 px-4 h-10 text-sm font-semibold
               text-white bg-primary hover:bg-primary-dark
               rounded-[var(--radius-btn)] transition-colors flex-shrink-0"
        @click="abrirCrear"
      >
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4">
          <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z"/>
        </svg>
        Registrar cosecha
      </button>
    </div>

    <!-- ── Filtros + Total KG ──────────────────────────────────────── -->
    <div class="flex flex-col sm:flex-row gap-2 mb-5">
      <!-- Filtro campaña -->
      <select
        v-model="filtroCampana"
        class="w-full sm:w-auto border border-border rounded-[var(--radius-input)] px-3 py-2
               text-sm text-ink bg-surface
               focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary
               transition-colors"
      >
        <option value="">Todas las campañas</option>
        <option v-for="c in campanas" :key="c" :value="c">{{ c }}</option>
      </select>

      <!-- Filtro parcela -->
      <select
        v-model="filtroParcela"
        class="w-full sm:w-auto border border-border rounded-[var(--radius-input)] px-3 py-2
               text-sm text-ink bg-surface
               focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary
               transition-colors"
      >
        <option value="">Todas las parcelas</option>
        <option v-for="p in parcelasStore.parcelas" :key="p.id" :value="p.id">{{ p.nombre }}</option>
      </select>

      <!-- Total KG -->
      <div
        v-if="produccionesFiltradas.length"
        class="sm:ml-auto flex items-center gap-1.5 px-4 py-2
               bg-primary-light border border-primary-muted
               rounded-[var(--radius-btn)] text-sm"
      >
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4 text-primary-muted flex-shrink-0">
          <path d="M10 1a.75.75 0 01.75.75v1.5a.75.75 0 01-1.5 0v-1.5A.75.75 0 0110 1zM5.05 3.05a.75.75 0 011.06 0l1.062 1.06A.75.75 0 116.11 5.173L5.05 4.11a.75.75 0 010-1.06zm9.9 0a.75.75 0 010 1.06L13.887 5.172a.75.75 0 01-1.061-1.061l1.062-1.061a.75.75 0 011.06 0zM3 8a.75.75 0 01.75-.75h1.5a.75.75 0 010 1.5H3.75A.75.75 0 013 8zm11 0a.75.75 0 01.75-.75h1.5a.75.75 0 010 1.5h-1.5A.75.75 0 0114 8zM10 15a5 5 0 100-10 5 5 0 000 10z"/>
        </svg>
        <span class="text-ink-muted">Total:</span>
        <span class="font-bold text-primary-dark">{{ totalKg.toFixed(2) }} kg</span>
      </div>
    </div>

    <!-- ── Estado de carga (shimmer) ──────────────────────────────── -->
    <div v-if="produccionStore.loading" class="space-y-3">
      <!-- Skeleton móvil -->
      <div class="md:hidden space-y-3">
        <div
          v-for="i in 4" :key="i"
          class="bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden"
          style="box-shadow: var(--shadow-card);"
        >
          <div class="px-4 pt-3 pb-2.5 border-b border-border" style="background: rgba(254,243,199,0.4);">
            <div class="skeleton h-5 w-20 rounded-full mb-1.5"></div>
            <div class="skeleton h-4 w-32 rounded"></div>
          </div>
          <div class="px-4 py-3 space-y-2">
            <div class="skeleton h-7 w-24 rounded"></div>
            <div class="skeleton h-3 w-40 rounded"></div>
          </div>
        </div>
      </div>
      <!-- Skeleton tabla desktop -->
      <div class="hidden md:block bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden"
           style="box-shadow: var(--shadow-card);">
        <div class="h-10 bg-surface-subtle border-b border-border"></div>
        <div v-for="i in 4" :key="i" class="px-4 py-3.5 border-b border-border last:border-0 flex gap-4">
          <div class="skeleton h-4 rounded w-20"></div>
          <div class="skeleton h-4 rounded w-32"></div>
          <div class="skeleton h-4 rounded w-16 ml-auto"></div>
        </div>
      </div>
    </div>

    <!-- ── Error ────────────────────────────────────────────────────── -->
    <div
      v-else-if="produccionStore.error"
      class="flex items-start gap-3 bg-danger-light border border-red-200
             rounded-[var(--radius-card)] p-4 text-sm text-danger"
    >
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4 flex-shrink-0 mt-0.5">
        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-5a.75.75 0 01.75.75v4.5a.75.75 0 01-1.5 0v-4.5A.75.75 0 0110 5zm0 10a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/>
      </svg>
      {{ produccionStore.error }}
    </div>

    <template v-else-if="produccionesFiltradas.length">

      <!-- ── Cards móvil ──────────────────────────────────────────── -->
      <div class="md:hidden space-y-3">
        <SwipeToDelete
          v-for="(p, i) in produccionesFiltradas"
          :key="p.id"
          class="stagger-item"
          :style="{ '--i': Math.min(i, 7) }"
          @delete="handleDelete(p.id)"
        >
        <div
          class="bg-surface border border-border overflow-hidden rounded-[var(--radius-card)]
                 cursor-pointer active:opacity-80 transition-opacity"
          style="box-shadow: var(--shadow-card);"
          @click="abrirEditar(p)"
        >
          <!-- Cabecera: campaña + parcela -->
          <div class="flex items-start justify-between gap-2 px-4 pt-3 pb-2.5 border-b border-border bg-amber-50/60">
            <div class="min-w-0">
              <span class="inline-flex items-center px-2.5 py-0.5 rounded-full
                           text-xs font-bold bg-amber-100 text-amber-800 mb-1.5">
                {{ p.campana }}
              </span>
              <p class="text-sm font-semibold text-ink truncate">{{ p.parcela?.nombre ?? '—' }}</p>
            </div>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor"
                 class="w-4 h-4 text-ink-subtle flex-shrink-0 mt-1">
              <path fill-rule="evenodd" d="M6.22 4.22a.75.75 0 011.06 0l3.25 3.25a.75.75 0 010 1.06l-3.25 3.25a.75.75 0 01-1.06-1.06L8.94 8 6.22 5.28a.75.75 0 010-1.06z" clip-rule="evenodd"/>
            </svg>
          </div>

          <!-- Cuerpo: kg prominente + fecha + notas -->
          <div class="px-4 py-3">
            <p class="text-2xl font-extrabold text-amber-700 tracking-tight leading-none mb-1">
              {{ Number(p.kg).toLocaleString('es-ES', { minimumFractionDigits: 2 }) }}
              <span class="text-base font-semibold text-amber-600/70 ml-0.5">kg</span>
            </p>
            <div class="flex flex-wrap gap-x-3 gap-y-0.5 text-xs text-ink-muted mt-1.5">
              <span v-if="p.fecha_recogida">Recogida: {{ formatFecha(p.fecha_recogida) }}</span>
              <span v-if="p.notas" class="text-ink-subtle italic line-clamp-1">{{ p.notas }}</span>
            </div>
          </div>
        </div>
        </SwipeToDelete>
      </div>

      <!-- ── Tabla desktop ─────────────────────────────────────────── -->
      <div
        class="hidden md:block bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden"
        style="box-shadow: var(--shadow-card);"
      >
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-border bg-surface-subtle">
              <th class="px-4 py-3 text-left text-xs font-medium text-ink-muted uppercase tracking-wide">Campaña</th>
              <th class="px-4 py-3 text-left text-xs font-medium text-ink-muted uppercase tracking-wide">Parcela</th>
              <th class="px-4 py-3 text-right text-xs font-medium text-ink-muted uppercase tracking-wide">Kg</th>
              <th class="px-4 py-3 text-left text-xs font-medium text-ink-muted uppercase tracking-wide">Fecha recogida</th>
              <th class="px-4 py-3 text-left text-xs font-medium text-ink-muted uppercase tracking-wide">Notas</th>
              <th class="px-4 py-3 w-20"></th>
            </tr>
          </thead>
          <tbody class="divide-y divide-border">
            <tr
              v-for="p in produccionesFiltradas"
              :key="p.id"
              class="hover:bg-surface-subtle transition-colors"
            >
              <td class="px-4 py-3.5 whitespace-nowrap">
                <span
                  class="inline-flex items-center px-2 py-0.5 rounded-full
                         text-xs font-medium bg-primary-light text-primary-dark"
                >
                  {{ p.campana }}
                </span>
              </td>
              <td class="px-4 py-3.5 text-ink">{{ p.parcela?.nombre ?? '—' }}</td>
              <td class="px-4 py-3.5 text-right font-semibold text-primary-dark whitespace-nowrap">
                {{ Number(p.kg).toFixed(2) }} kg
              </td>
              <td class="px-4 py-3.5 text-ink-muted whitespace-nowrap">
                {{ formatFecha(p.fecha_recogida) }}
              </td>
              <td class="px-4 py-3.5 text-ink-subtle italic max-w-xs truncate">
                {{ p.notas ?? '—' }}
              </td>
              <td class="px-4 py-3.5">
                <div class="flex items-center gap-1 justify-end">
                  <button
                    class="w-8 h-8 flex items-center justify-center rounded-[var(--radius-btn)]
                           text-ink-subtle hover:text-primary hover:bg-primary-light
                           transition-colors"
                    title="Editar"
                    @click="abrirEditar(p)"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4">
                      <path d="M5.433 13.917l1.262-3.155A4 4 0 017.58 9.42l6.92-6.918a2.121 2.121 0 013 3l-6.92 6.918c-.383.383-.84.685-1.343.886l-3.154 1.262a.5.5 0 01-.65-.65z"/>
                      <path d="M3.5 5.75c0-.69.56-1.25 1.25-1.25H10A.75.75 0 0010 3H4.75A2.75 2.75 0 002 5.75v9.5A2.75 2.75 0 004.75 18h9.5A2.75 2.75 0 0017 15.25V10a.75.75 0 00-1.5 0v5.25c0 .69-.56 1.25-1.25 1.25h-9.5c-.69 0-1.25-.56-1.25-1.25v-9.5z"/>
                    </svg>
                  </button>
                  <button
                    class="w-8 h-8 flex items-center justify-center rounded-[var(--radius-btn)]
                           text-ink-subtle hover:text-danger hover:bg-danger-light
                           transition-colors"
                    title="Eliminar"
                    @click="handleDelete(p.id)"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4">
                      <path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 006 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 10.23 1.482l.149-.022.841 10.518A2.75 2.75 0 007.596 19h4.807a2.75 2.75 0 002.742-2.53l.841-10.52.149.023a.75.75 0 00.23-1.482A41.03 41.03 0 0014 4.193v-.443A2.75 2.75 0 0011.25 1h-2.5zM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4zM8.58 7.72a.75.75 0 00-1.5.06l.3 7.5a.75.75 0 101.5-.06l-.3-7.5zm4.34.06a.75.75 0 10-1.5-.06l-.3 7.5a.75.75 0 101.5.06l.3-7.5z" clip-rule="evenodd"/>
                    </svg>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

    </template>

    <!-- ── Estado vacío ─────────────────────────────────────────────── -->
    <AppEmptyState
      v-else
      icon="produccion"
      :title="hayFiltrosActivos ? 'Sin resultados' : 'Sin producción registrada'"
      :description="hayFiltrosActivos
        ? 'No hay cosechas que coincidan con los filtros seleccionados.'
        : 'Registra tu primera cosecha para llevar el control de producción.'"
    >
      <button
        v-if="!hayFiltrosActivos"
        class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium
               text-white bg-primary hover:bg-primary-dark
               rounded-[var(--radius-btn)] transition-colors"
        @click="abrirCrear"
      >
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4">
          <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z"/>
        </svg>
        Registrar primera cosecha
      </button>
      <button
        v-else
        class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium
               text-ink-muted bg-surface border border-border hover:border-border-strong
               rounded-[var(--radius-btn)] transition-colors"
        @click="filtroCampana = ''; filtroParcela = ''"
      >
        Limpiar filtros
      </button>
    </AppEmptyState>

    <!-- ── FAB móvil ────────────────────────────────────────────────── -->
    <button
      class="md:hidden fixed bottom-24 right-4 z-30
             w-14 h-14 rounded-full bg-primary text-white
             flex items-center justify-center
             shadow-[0_4px_20px_rgba(74,104,53,0.4)]
             hover:bg-primary-dark active:scale-95 hover:scale-110
             transition-all"
      style="transition-timing-function: cubic-bezier(0.34,1.56,0.64,1); transition-duration: 200ms;"
      aria-label="Registrar cosecha"
      @click="abrirCrear"
    >
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-6 h-6">
        <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z"/>
      </svg>
    </button>

  </div>
</template>
