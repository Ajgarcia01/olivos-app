<script setup lang="ts">
import { ref, computed } from 'vue'
import type { Producto as ProductoCatalogo } from '@/types/producto'

const props = defineProps<{
  productos: ProductoCatalogo[]
  excluirIds: number[]
}>()

const emit = defineEmits<{
  select: [producto: ProductoCatalogo]
  close:  []
}>()

const busqueda = ref('')

const disponibles = computed(() => {
  const excluidos = new Set(props.excluirIds)
  const q = busqueda.value.trim().toLowerCase()
  return props.productos
    .filter(p => !excluidos.has(p.id))
    .filter(p => !q || p.nombre.toLowerCase().includes(q))
})
</script>

<template>
  <Teleport to="body">
    <div class="fixed inset-0 z-[300] flex items-end justify-center sm:items-center"
         style="background: rgba(0,0,0,0.45);"
         @click.self="emit('close')">
      <div class="w-full max-w-md bg-white rounded-t-[28px] sm:rounded-[24px] flex flex-col max-h-[85dvh]"
           style="box-shadow: 0 -4px 40px rgba(0,0,0,0.15);">

        <!-- Cabecera -->
        <div class="px-5 pt-5 pb-3 flex-shrink-0">
          <div class="flex items-center justify-between mb-3">
            <p class="text-base font-bold text-ink">Elegir producto del catálogo</p>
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
          <div class="relative">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"
                 class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-ink-subtle pointer-events-none">
              <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd"/>
            </svg>
            <input
              v-model="busqueda"
              type="text"
              placeholder="Buscar producto…"
              autofocus
              class="w-full pl-9 pr-4 py-2.5 text-sm border border-border-strong rounded-[var(--radius-input)]
                     bg-surface text-ink placeholder:text-ink-subtle
                     focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition-colors"
            />
          </div>
        </div>

        <!-- Lista -->
        <div class="overflow-y-auto flex-1 px-5 pb-5" style="padding-bottom: max(1.25rem, env(safe-area-inset-bottom));">
          <div v-if="disponibles.length" class="flex flex-col divide-y divide-border border-t border-border">
            <button
              v-for="p in disponibles"
              :key="p.id"
              type="button"
              class="flex items-center gap-3 py-3 text-left hover:bg-surface-subtle transition-colors -mx-1 px-1 rounded-[var(--radius-input)]"
              @click="emit('select', p)"
            >
              <div class="w-8 h-8 rounded-full bg-primary-light flex items-center justify-center
                          text-xs font-bold text-primary-dark flex-shrink-0 select-none">
                {{ p.nombre[0]?.toUpperCase() ?? '?' }}
              </div>
              <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold text-ink truncate">{{ p.nombre }}</p>
                <p v-if="p.unidad_medida" class="text-xs text-ink-subtle">{{ p.unidad_medida }}</p>
              </div>
            </button>
          </div>
          <p v-else class="text-center text-sm text-ink-subtle py-8">
            {{ busqueda ? 'Sin resultados.' : 'No quedan productos del catálogo por añadir.' }}
          </p>
        </div>

      </div>
    </div>
  </Teleport>
</template>
