<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { parcelaService } from '@/services/parcelaService'
import { resumenService } from '@/services/resumenService'
import AppButton  from '@/components/ui/AppButton.vue'
import ErrorCarga from '@/components/ui/ErrorCarga.vue'
import ParcelaMap from '@/components/parcelas/ParcelaMap.vue'
import type { Parcela } from '@/types/parcela'

const route  = useRoute()
const router = useRouter()

const parcela      = ref<Parcela | null>(null)
const horasInvertidas = ref<number | null>(null)
const loading = ref(true)
const fallo   = ref(false)

async function cargar() {
  const id = Number(route.params['id'])
  loading.value = true
  fallo.value   = false
  try {
    const [resParcela, resResumen] = await Promise.all([
      parcelaService.getOne(id),
      resumenService.porParcela(id),
    ])
    parcela.value         = resParcela.data
    horasInvertidas.value = resResumen.total_horas_dedicadas
  } catch (error: any) {
    // Un 404 es "no encontrada"; el resto se puede reintentar
    fallo.value = error?.response?.status !== 404
  } finally {
    loading.value = false
  }
}

onMounted(cargar)

const hasUbicacion = computed(() =>
  parcela.value?.latitud != null && parcela.value?.longitud != null
)

const antiguedad = computed(() => {
  if (!parcela.value?.anio_plantacion) return null
  return new Date().getFullYear() - parcela.value.anio_plantacion
})

const fechaAlta = computed(() => {
  if (!parcela.value?.created_at) return '—'
  return new Intl.DateTimeFormat('es-ES', {
    day: 'numeric', month: 'long', year: 'numeric',
  }).format(new Date(parcela.value.created_at))
})

function irAEditar() {
  router.push({ name: 'parcela-editar', params: { id: route.params['id'] } })
}
</script>

<template>
  <div>

    <!-- ── Volver ──────────────────────────────────────────────────── -->
    <button
      class="inline-flex items-center gap-1.5 text-sm text-ink-muted
             hover:text-ink transition-colors mb-5"
      @click="router.push({ name: 'parcelas' })"
    >
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="w-4 h-4">
        <path fill-rule="evenodd" d="M9.78 4.22a.75.75 0 010 1.06L7.06 8l2.72 2.72a.75.75 0 11-1.06 1.06L5.47 8.53a.75.75 0 010-1.06l3.25-3.25a.75.75 0 011.06 0z" clip-rule="evenodd"/>
      </svg>
      Volver a parcelas
    </button>

    <!-- ── Carga ────────────────────────────────────────────────────── -->
    <div v-if="loading" class="space-y-4">
      <!-- Skeleton cabecera -->
      <div class="flex items-start justify-between gap-4 animate-pulse">
        <div class="space-y-2 flex-1">
          <div class="h-6 bg-border-strong rounded w-1/3"></div>
          <div class="h-4 bg-border rounded w-2/3"></div>
        </div>
        <div class="h-9 w-32 bg-border rounded-[var(--radius-btn)] hidden md:block"></div>
      </div>
      <!-- Skeleton layout -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 animate-pulse">
        <div class="bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden"
             style="box-shadow: var(--shadow-card);">
          <div class="h-[220px] lg:h-64 bg-border"></div>
          <div class="p-4 space-y-2">
            <div class="h-3 bg-border rounded w-4/5"></div>
            <div class="h-3 bg-border rounded w-3/5"></div>
          </div>
        </div>
        <div class="bg-surface rounded-[var(--radius-card)] border border-border divide-y divide-border"
             style="box-shadow: var(--shadow-card);">
          <div v-for="i in 5" :key="i" class="flex justify-between px-5 py-3.5">
            <div class="h-3 bg-border rounded w-1/3"></div>
            <div class="h-3 bg-border-strong rounded w-1/4"></div>
          </div>
        </div>
      </div>
    </div>

    <ErrorCarga v-else-if="fallo" @reintentar="cargar" />

    <!-- ── Sin resultado ──────────────────────────────────────────────── -->
    <div
      v-else-if="!parcela"
      class="flex flex-col items-center justify-center py-16 text-center
             bg-surface rounded-[var(--radius-card)] border border-border"
      style="box-shadow: var(--shadow-card);"
    >
      <div class="w-14 h-14 rounded-full bg-primary-light flex items-center justify-center mb-3">
        <span class="text-2xl">🌳</span>
      </div>
      <p class="font-semibold text-ink mb-1">Parcela no encontrada</p>
      <p class="text-sm text-ink-muted mb-4">Es posible que haya sido eliminada.</p>
      <AppButton variant="secondary" size="sm" @click="router.push('/parcelas')">
        Volver al listado
      </AppButton>
    </div>

    <!-- ── Contenido ──────────────────────────────────────────────────── -->
    <template v-else>

      <!-- Cabecera: título + editar (desktop) -->
      <div class="flex items-start justify-between gap-4 mb-5">
        <div class="min-w-0">
          <h1 class="text-xl font-semibold text-ink leading-snug truncate">
            {{ parcela.nombre }}
          </h1>
          <p v-if="parcela.descripcion" class="text-sm text-ink-muted mt-1 leading-relaxed">
            {{ parcela.descripcion }}
          </p>
        </div>
        <!-- Solo visible en desktop — en móvil hay sticky footer -->
        <!-- !hidden / !md:inline-flex: AppButton ya trae "inline-flex" fijo en su
             clase base, que empata en especificidad con "hidden" y puede ganarle
             en la cascada — el ! fuerza que este override sí se aplique. -->
        <AppButton
          class="!hidden md:!inline-flex flex-shrink-0"
          variant="secondary"
          @click="irAEditar"
        >
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="w-3.5 h-3.5">
            <path d="M13.488 2.513a1.75 1.75 0 00-2.475 0L6.75 6.774a2.75 2.75 0 00-.596.892l-.79 2.291a.75.75 0 00.95.95l2.291-.79a2.75 2.75 0 00.892-.596l4.261-4.263a1.75 1.75 0 000-2.475zM4.75 13.25a.75.75 0 000 1.5h6.5a.75.75 0 000-1.5h-6.5z"/>
          </svg>
          Editar parcela
        </AppButton>
      </div>

      <button
        type="button"
        class="w-full flex items-center justify-between gap-3 mb-5 px-4 py-3 text-left
               bg-surface border border-border rounded-[var(--radius-card)] hover:border-primary/40"
        style="box-shadow: var(--shadow-card);"
        @click="router.push({ name: 'parcela-historial', params: { id: parcela.id } })"
      >
        <span>
          <span class="block text-sm font-semibold text-ink">Historial de tratamientos</span>
          <span class="block text-xs text-ink-subtle">Todo lo que se ha hecho, en una línea temporal</span>
        </span>
        <span class="text-primary text-lg">→</span>
      </button>

      <!-- Grid: 1 columna en móvil, 2 en desktop -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

        <!-- ── CARD: Ubicación ──────────────────────────────────────── -->
        <div
          class="bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden"
          style="box-shadow: var(--shadow-card); isolation: isolate;"
        >
          <!-- Cabecera de sección -->
          <div class="flex items-center gap-2 px-5 py-3 border-b border-white/20"
               style="background: linear-gradient(135deg, var(--color-primary-dark) 0%, var(--color-primary) 100%);">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor"
                 class="w-4 h-4 text-white/70 flex-shrink-0">
              <path fill-rule="evenodd" d="M8 1.5A4.5 4.5 0 003.5 6c0 1.455.524 2.553 1.27 3.555.737.99 1.7 1.905 2.666 2.876l.564.576.564-.576c.967-.97 1.93-1.886 2.666-2.876C11.975 8.553 12.5 7.455 12.5 6A4.5 4.5 0 008 1.5zm0 5.25a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd"/>
            </svg>
            <h2 class="text-sm font-semibold text-white">Ubicación</h2>
          </div>

          <!-- Mapa: 220px en móvil, 256px en desktop -->
          <div v-if="hasUbicacion" class="h-[220px] lg:h-64">
            <ParcelaMap
              :lat="parcela.latitud"
              :lng="parcela.longitud"
              :nombre="parcela.nombre"
              :perimetro="parcela.perimetro"
            />
          </div>

          <!-- Sin ubicación -->
          <div
            v-else
            class="h-[220px] lg:h-64 flex flex-col items-center justify-center gap-3
                   text-ink-subtle bg-surface-subtle"
          >
            <div class="w-12 h-12 rounded-full bg-border flex items-center justify-center">
              <span class="text-2xl">🗺️</span>
            </div>
            <p class="text-sm">Sin ubicación registrada</p>
            <AppButton variant="secondary" size="sm" @click="irAEditar">
              Añadir ubicación
            </AppButton>
          </div>

          <!-- Dirección debajo del mapa -->
          <div v-if="hasUbicacion" class="px-5 py-4 border-t border-border space-y-1">
            <p v-if="parcela.via" class="text-sm font-medium text-ink">
              {{ parcela.via }}
            </p>
            <p class="text-sm text-ink-muted">
              <template v-if="parcela.localidad && parcela.localidad !== parcela.municipio">
                {{ parcela.localidad }},
              </template>
              <template v-if="parcela.municipio">{{ parcela.municipio }}</template>
            </p>
            <p class="text-sm text-ink-muted">
              <template v-if="parcela.codigo_postal">{{ parcela.codigo_postal }} — </template>
              <template v-if="parcela.provincia">{{ parcela.provincia }}</template>
            </p>
            <p class="text-xs text-ink-subtle pt-0.5 font-mono">
              {{ parcela.latitud }}, {{ parcela.longitud }}
            </p>
          </div>
        </div>

        <!-- ── CARD: Detalles ───────────────────────────────────────── -->
        <div
          class="bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden"
          style="box-shadow: var(--shadow-card);"
        >
          <!-- Cabecera de sección -->
          <div class="flex items-center gap-2 px-5 py-3 border-b border-white/20"
               style="background: linear-gradient(135deg, var(--color-primary-dark) 0%, var(--color-primary) 100%);">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor"
                 class="w-4 h-4 text-white/70 flex-shrink-0">
              <path fill-rule="evenodd" d="M4 1.75a.75.75 0 01.75-.75h6.5a.75.75 0 01.75.75V3h.25A1.75 1.75 0 0114 4.75v8.5A1.75 1.75 0 0112.25 15H3.75A1.75 1.75 0 012 13.25v-8.5A1.75 1.75 0 013.75 3H4V1.75zm1.5.75V3h5V2.5h-5zM3.5 4.5v8.75c0 .138.112.25.25.25h8.5a.25.25 0 00.25-.25V4.5h-9zM6 7a.75.75 0 000 1.5h4a.75.75 0 000-1.5H6zm-.75 3.25a.75.75 0 01.75-.75h4a.75.75 0 010 1.5H6a.75.75 0 01-.75-.75z" clip-rule="evenodd"/>
            </svg>
            <h2 class="text-sm font-semibold text-white">Ficha de parcela</h2>
          </div>

          <!-- Filas de datos: label muted a la izquierda, valor a la derecha -->
          <div class="divide-y divide-border">

            <!-- Superficie -->
            <div class="flex items-center justify-between gap-4 px-5 py-3.5">
              <span class="text-sm text-ink-muted">Superficie</span>
              <span class="text-sm font-medium text-ink text-right">
                <template v-if="parcela.hectareas || parcela.fanegas">
                  <span v-if="parcela.hectareas">{{ parcela.hectareas }} ha</span>
                  <span v-if="parcela.hectareas && parcela.fanegas" class="text-ink-subtle"> · </span>
                  <span v-if="parcela.fanegas">{{ parcela.fanegas }} fan.</span>
                </template>
                <span v-else class="text-ink-subtle">—</span>
              </span>
            </div>

            <!-- Tipo de tierra -->
            <div class="flex items-center justify-between gap-4 px-5 py-3.5">
              <span class="text-sm text-ink-muted">Tipo de tierra</span>
              <span
                v-if="parcela.tipo_tierra"
                class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium
                       bg-primary-light text-primary-dark"
              >
                {{ parcela.tipo_tierra }}
              </span>
              <span v-else class="text-sm text-ink-subtle">—</span>
            </div>

            <!-- Año de plantación -->
            <div class="flex items-center justify-between gap-4 px-5 py-3.5">
              <span class="text-sm text-ink-muted">Plantación</span>
              <span class="text-sm font-medium text-ink text-right">
                <template v-if="parcela.anio_plantacion">
                  {{ parcela.anio_plantacion }}
                  <span class="text-ink-subtle font-normal"> · {{ antiguedad }} años</span>
                </template>
                <span v-else class="text-ink-subtle font-normal">—</span>
              </span>
            </div>

            <!-- Perímetro registrado -->
            <div class="flex items-center justify-between gap-4 px-5 py-3.5">
              <span class="text-sm text-ink-muted">Perímetro</span>
              <span
                v-if="parcela.perimetro && parcela.perimetro.length >= 3"
                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium
                       bg-primary-light text-primary-dark"
              >
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 12 12" fill="currentColor" class="w-3 h-3">
                  <path d="M6 1a5 5 0 100 10A5 5 0 006 1zm0 9A4 4 0 116 2a4 4 0 010 8z"/>
                </svg>
                {{ parcela.perimetro.length }} vértices
              </span>
              <span v-else class="text-sm text-ink-subtle">Sin dibujar</span>
            </div>

            <!-- Horas invertidas -->
            <div class="flex items-center justify-between gap-4 px-5 py-3.5">
              <span class="text-sm text-ink-muted">Horas invertidas</span>
              <span class="text-sm font-semibold text-ink">
                {{ horasInvertidas != null ? `${horasInvertidas}h` : '—' }}
              </span>
            </div>

            <!-- Alta en sistema -->
            <div class="flex items-center justify-between gap-4 px-5 py-3.5">
              <span class="text-sm text-ink-muted">Registrada</span>
              <span class="text-sm text-ink-subtle">{{ fechaAlta }}</span>
            </div>

          </div>
        </div>

      </div>

      <!-- ── Editar (móvil): botón normal al final del contenido ──────── -->
      <button
        class="md:hidden w-full mt-5 flex items-center justify-center gap-2 py-3 text-sm font-medium
               text-white bg-primary hover:bg-primary-dark active:bg-primary-dark
               rounded-[var(--radius-btn)] transition-colors"
        @click="irAEditar"
      >
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="w-4 h-4">
          <path d="M13.488 2.513a1.75 1.75 0 00-2.475 0L6.75 6.774a2.75 2.75 0 00-.596.892l-.79 2.291a.75.75 0 00.95.95l2.291-.79a2.75 2.75 0 00.892-.596l4.261-4.263a1.75 1.75 0 000-2.475zM4.75 13.25a.75.75 0 000 1.5h6.5a.75.75 0 000-1.5h-6.5z"/>
        </svg>
        Editar parcela
      </button>
    </template>

  </div>
</template>
