<script setup lang="ts">
import { onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useParcelasStore } from '@/stores/parcelas'
import { useConfirm } from '@/composables/useConfirm'
import type { Parcela } from '@/types/parcela'
import AppEmptyState from '@/components/ui/AppEmptyState.vue'
import { useToast } from '@/composables/useToast'

const { show: toast } = useToast()
const router        = useRouter()
const parcelasStore = useParcelasStore()
const { confirm }   = useConfirm()

onMounted(() => parcelasStore.fetchAll())

function abrirCrear() {
  router.push({ name: 'parcela-nueva' })
}

function abrirEditar(p: Parcela) {
  router.push({ name: 'parcela-editar', params: { id: p.id } })
}

function abrirDetalle(p: Parcela) {
  router.push({ name: 'parcela-detalle', params: { id: p.id } })
}

async function handleDelete(id: number) {
  const ok = await confirm({
    title:   '¿Eliminar parcela?',
    message: 'Se borrarán también todos sus tratamientos y cosechas. Esta acción no se puede deshacer.',
  })
  if (!ok) return
  await parcelasStore.remove(id)
  toast('Parcela eliminada')
}

function parcelaMeta(p: Parcela): string[] {
  const tags: string[] = []
  if (p.hectareas)  tags.push(`${p.hectareas} ha`)
  if (p.fanegas)    tags.push(`${p.fanegas} fan.`)
  if (p.tipo_tierra) tags.push(p.tipo_tierra)
  if (p.localidad || p.municipio) tags.push(p.localidad ?? p.municipio ?? '')
  return tags
}
</script>

<template>
  <div>

    <!-- ── Cabecera de página ─────────────────────────────────────── -->
    <div class="flex items-center justify-between gap-3 mb-6">
      <div>
        <h1 class="text-2xl font-bold text-ink tracking-tight">Parcelas</h1>
        <p class="text-sm text-ink-muted mt-0.5">
          {{ parcelasStore.parcelas.length }}
          {{ parcelasStore.parcelas.length === 1 ? 'parcela registrada' : 'parcelas registradas' }}
        </p>
      </div>
      <button
        class="hidden md:flex items-center gap-2 px-4 h-10 text-sm font-semibold text-white
               bg-primary hover:bg-primary-dark rounded-[var(--radius-btn)] transition-colors flex-shrink-0
               btn-spring"
        @click="abrirCrear"
      >
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4">
          <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z"/>
        </svg>
        Nueva parcela
      </button>
    </div>

    <!-- ── Estado de carga (shimmer) ─────────────────────────────── -->
    <div v-if="parcelasStore.loading" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
      <div
        v-for="i in 4" :key="i"
        class="bg-white rounded-[var(--radius-card)] border border-border overflow-hidden"
        style="box-shadow: var(--shadow-card);"
      >
        <div class="h-1.5 skeleton"></div>
        <div class="p-4">
          <div class="flex items-start justify-between mb-3">
            <div class="w-10 h-10 rounded-xl skeleton"></div>
          </div>
          <div class="skeleton h-5 w-3/5 rounded mb-2"></div>
          <div class="skeleton h-3.5 w-4/5 rounded mb-4"></div>
          <div class="flex gap-1.5">
            <div class="skeleton h-6 w-14 rounded-full"></div>
            <div class="skeleton h-6 w-20 rounded-full"></div>
          </div>
        </div>
        <div class="px-4 pb-4">
          <div class="skeleton h-9 w-full rounded-[var(--radius-btn)]"></div>
        </div>
      </div>
    </div>

    <!-- ── Error ──────────────────────────────────────────────────── -->
    <div
      v-else-if="parcelasStore.error"
      class="flex items-start gap-3 bg-danger-light border border-red-200
             rounded-[var(--radius-card)] p-4 text-sm text-danger"
    >
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4 flex-shrink-0 mt-0.5">
        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-5a.75.75 0 01.75.75v4.5a.75.75 0 01-1.5 0v-4.5A.75.75 0 0110 5zm0 10a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/>
      </svg>
      {{ parcelasStore.error }}
    </div>

    <!-- ── Grid de parcelas (cards ricas) ─────────────────────────── -->
    <div
      v-else-if="parcelasStore.parcelas.length"
      class="grid grid-cols-1 sm:grid-cols-2 gap-3"
    >
      <div
        v-for="(p, i) in parcelasStore.parcelas"
        :key="p.id"
        class="group bg-white rounded-[var(--radius-card)] border border-border overflow-hidden
               cursor-pointer stagger-item
               hover:border-primary/40 hover:-translate-y-0.5
               transition-all duration-200"
        :style="{ '--i': Math.min(i, 7), boxShadow: 'var(--shadow-card)' }"
        @click="abrirDetalle(p)"
      >
        <!-- Banda superior de color -->
        <div
          class="h-1.5"
          style="background: linear-gradient(90deg, var(--color-primary-dark), var(--color-primary-muted));"
        ></div>

        <div class="p-4">
          <!-- Header: avatar + acciones -->
          <div class="flex items-start justify-between mb-3">
            <div
              class="w-11 h-11 rounded-xl flex items-center justify-center flex-shrink-0 select-none"
              style="background: var(--color-primary-light);"
            >
              <span class="text-[17px] font-black" style="color: var(--color-primary-dark);">
                {{ p.nombre.charAt(0).toUpperCase() }}
              </span>
            </div>
            <div class="flex items-center gap-0.5 md:opacity-0 md:group-hover:opacity-100 transition-opacity">
              <button
                class="w-8 h-8 flex items-center justify-center rounded-[var(--radius-btn)]
                       text-ink-subtle hover:text-primary hover:bg-primary-light transition-colors"
                title="Editar parcela"
                @click.stop="abrirEditar(p)"
              >
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="w-3.5 h-3.5">
                  <path d="M13.488 2.513a1.75 1.75 0 00-2.475 0L6.75 6.774a2.75 2.75 0 00-.596.892l-.79 2.291a.75.75 0 00.95.95l2.291-.79a2.75 2.75 0 00.892-.596l4.261-4.263a1.75 1.75 0 000-2.475zM4.75 13.25a.75.75 0 000 1.5h6.5a.75.75 0 000-1.5h-6.5z"/>
                </svg>
              </button>
              <button
                class="w-8 h-8 flex items-center justify-center rounded-[var(--radius-btn)]
                       text-ink-subtle hover:text-danger hover:bg-danger-light transition-colors"
                title="Eliminar parcela"
                @click.stop="handleDelete(p.id)"
              >
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="w-3.5 h-3.5">
                  <path fill-rule="evenodd" d="M5 3.25V4H2.75a.75.75 0 000 1.5h.3l.815 8.15A1.5 1.5 0 005.357 15h5.285a1.5 1.5 0 001.493-1.35l.815-8.15h.3a.75.75 0 000-1.5H11v-.75A2.25 2.25 0 008.75 1h-1.5A2.25 2.25 0 005 3.25zm2.25-.75a.75.75 0 00-.75.75V4h3v-.75a.75.75 0 00-.75-.75h-1.5zM6.05 6a.75.75 0 01.787.713l.275 5.5a.75.75 0 01-1.498.075l-.275-5.5A.75.75 0 016.05 6zm3.9 0a.75.75 0 01.712.787l-.275 5.5a.75.75 0 01-1.498-.075l.275-5.5a.75.75 0 01.786-.711z" clip-rule="evenodd"/>
                </svg>
              </button>
            </div>
          </div>

          <!-- Nombre -->
          <h3 class="text-[15px] font-bold text-ink leading-tight mb-1 truncate">{{ p.nombre }}</h3>

          <!-- Descripción -->
          <p class="text-xs text-ink-muted line-clamp-1 mb-3 min-h-[16px]">
            {{ p.descripcion || 'Sin descripción' }}
          </p>

          <!-- Pills de metadatos -->
          <div v-if="parcelaMeta(p).length" class="flex flex-wrap gap-1.5">
            <span
              v-for="tag in parcelaMeta(p)"
              :key="tag"
              class="px-2 py-0.5 rounded-full text-[11px] font-semibold
                     bg-primary-light text-primary-dark"
            >
              {{ tag }}
            </span>
          </div>
        </div>

        <!-- CTA footer -->
        <div class="px-4 pb-4">
          <div
            class="w-full flex items-center justify-center gap-1.5 py-2 text-sm font-semibold
                   text-primary bg-primary-light rounded-[var(--radius-btn)]
                   group-hover:bg-primary group-hover:text-white
                   transition-colors duration-200"
          >
            <span>Ver parcela</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="w-3.5 h-3.5">
              <path fill-rule="evenodd" d="M6.22 4.22a.75.75 0 011.06 0l3.25 3.25a.75.75 0 010 1.06l-3.25 3.25a.75.75 0 01-1.06-1.06L8.94 8 6.22 5.28a.75.75 0 010-1.06z" clip-rule="evenodd"/>
            </svg>
          </div>
        </div>

      </div>
    </div>

    <!-- ── Estado vacío ───────────────────────────────────────────── -->
    <AppEmptyState
      v-else
      icon="parcelas"
      title="Sin parcelas aún"
      description="Añade tu primera parcela para empezar a registrar tratamientos y cosechas."
    >
      <button
        class="inline-flex items-center gap-2 px-4 h-10 text-sm font-semibold
               text-white bg-primary hover:bg-primary-dark
               rounded-[var(--radius-btn)] transition-colors btn-spring"
        @click="abrirCrear"
      >
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4">
          <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z"/>
        </svg>
        Añadir primera parcela
      </button>
    </AppEmptyState>

    <!-- ── FAB móvil ──────────────────────────────────────────────── -->
    <button
      class="md:hidden fixed bottom-24 right-4 z-30
             w-14 h-14 rounded-full bg-primary text-white
             flex items-center justify-center
             shadow-[0_4px_20px_rgba(74,104,53,0.4)]
             hover:bg-primary-dark active:scale-95 hover:scale-110
             transition-all"
      style="transition-timing-function: cubic-bezier(0.34, 1.56, 0.64, 1); transition-duration: 200ms;"
      aria-label="Nueva parcela"
      @click="abrirCrear"
    >
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-6 h-6">
        <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z"/>
      </svg>
    </button>

  </div>
</template>
