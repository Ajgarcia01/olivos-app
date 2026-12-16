<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useTratamientosStore } from '@/stores/tratamientos'
import { useTipoTratamientoMeta } from '@/composables/useTipoTratamientoMeta'
import type { Tratamiento } from '@/types/tratamiento'

const store = useTratamientosStore()
const { meta: tipoMeta } = useTipoTratamientoMeta()

const anioSel = ref<string>('')   // '' = todos los años

onMounted(() => {
  if (!store.tratamientos.length) store.fetchAll()
})

// ── Años disponibles ────────────────────────────────────────────────────────
const anios = computed(() => {
  const set = new Set(store.tratamientos.map(t => t.fecha.slice(0, 4)))
  return [...set].sort().reverse()
})

// ── Lista filtrada por año ──────────────────────────────────────────────────
const lista = computed<Tratamiento[]>(() =>
  anioSel.value
    ? store.tratamientos.filter(t => t.fecha.startsWith(anioSel.value))
    : store.tratamientos
)

const num = (t: Tratamiento) => (t.coste != null ? Number(t.coste) : 0)

// ── Totales ─────────────────────────────────────────────────────────────────
const totales = computed(() => {
  const n      = lista.value.length
  const coste  = lista.value.reduce((s, t) => s + num(t), 0)
  const horas  = lista.value.reduce((s, t) => s + (t.tiempo_dedicado ?? 0), 0)
  const conCoste = lista.value.filter(t => num(t) > 0).length
  return {
    n,
    coste,
    horas,
    medio: conCoste ? coste / conCoste : 0,
  }
})

// ── Ranking por responsable ─────────────────────────────────────────────────
interface RespRow { nombre: string; count: number; horas: number; coste: number }
const porResponsable = computed<RespRow[]>(() => {
  const map = new Map<string, RespRow>()
  for (const t of lista.value) {
    const nombre = t.responsable?.trim() || 'Sin asignar'
    const row = map.get(nombre) ?? { nombre, count: 0, horas: 0, coste: 0 }
    row.count += 1
    row.horas += t.tiempo_dedicado ?? 0
    row.coste += num(t)
    map.set(nombre, row)
  }
  return [...map.values()].sort((a, b) => b.count - a.count)
})
const maxRespCount = computed(() => Math.max(...porResponsable.value.map(r => r.count), 1))

// ── Por tipo de tratamiento ─────────────────────────────────────────────────
interface TipoRow { tipo: string; count: number; coste: number }
const porTipo = computed<TipoRow[]>(() => {
  const map = new Map<string, TipoRow>()
  for (const t of lista.value) {
    if (!t.tipo) continue
    const row = map.get(t.tipo) ?? { tipo: t.tipo, count: 0, coste: 0 }
    row.count += 1
    row.coste += num(t)
    map.set(t.tipo, row)
  }
  return [...map.values()].sort((a, b) => b.count - a.count)
})
const maxTipoCount = computed(() => Math.max(...porTipo.value.map(r => r.count), 1))

// ── Productos: frecuencia + gasto medio ─────────────────────────────────────
interface ProdRow { nombre: string; veces: number; coste: number }
const porProducto = computed<ProdRow[]>(() => {
  const map = new Map<string, ProdRow>()
  for (const t of lista.value) {
    const productos = t.productos ?? []
    if (!productos.length) continue
    // Reparte el coste del tratamiento equitativamente entre sus productos
    const costePorProd = num(t) / productos.length
    for (const p of productos) {
      const nombre = p.nombre.trim()
      if (!nombre) continue
      const row = map.get(nombre) ?? { nombre, veces: 0, coste: 0 }
      row.veces += 1
      row.coste += costePorProd
      map.set(nombre, row)
    }
  }
  return [...map.values()].sort((a, b) => b.veces - a.veces)
})
const maxProdVeces = computed(() => Math.max(...porProducto.value.map(p => p.veces), 1))

// ── Tratamientos por mes ────────────────────────────────────────────────────
const MESES = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic']
const porMes = computed(() => {
  const arr = Array.from({ length: 12 }, (_, i) => ({ mes: MESES[i]!, count: 0 }))
  for (const t of lista.value) {
    const m = parseInt(t.fecha.slice(5, 7)) - 1
    if (m >= 0 && m < 12) arr[m]!.count += 1
  }
  return arr
})
const maxMes = computed(() => Math.max(...porMes.value.map(m => m.count), 1))

// ── Formato ─────────────────────────────────────────────────────────────────
const eur = (v: number) => v.toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' €'
const eur0 = (v: number) => v.toLocaleString('es-ES', { maximumFractionDigits: 0 })
const inicial = (n: string) => (n === 'Sin asignar' ? '—' : n.trim()[0]?.toUpperCase() ?? '?')
</script>

<template>
  <div class="pb-4">

    <!-- ── Cabecera ─────────────────────────────────────────────────── -->
    <div class="flex items-center justify-between gap-3 mb-5">
      <div class="min-w-0">
        <h1 class="text-2xl font-bold text-ink tracking-tight">Informes</h1>
        <p class="text-sm text-ink-muted mt-0.5">Análisis de tratamientos y gastos</p>
      </div>
      <label class="flex flex-col gap-1 flex-shrink-0">
        <span class="text-[11px] font-medium text-ink-subtle px-0.5">Año</span>
        <select
          v-model="anioSel"
          class="px-3 py-2 text-sm border border-border-strong rounded-[var(--radius-input)]
                 bg-surface text-ink focus:outline-none focus:border-primary focus:ring-0"
        >
          <option value="">Todos</option>
          <option v-for="a in anios" :key="a" :value="a">{{ a }}</option>
        </select>
      </label>
    </div>

    <!-- ── Carga ────────────────────────────────────────────────────── -->
    <div v-if="store.loading" class="space-y-4">
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div v-for="i in 4" :key="i"
             class="bg-surface rounded-[var(--radius-card)] border border-border p-5 animate-pulse"
             style="box-shadow: var(--shadow-card);">
          <div class="w-10 h-10 bg-border rounded-full mb-4"></div>
          <div class="h-8 w-16 bg-border-strong rounded mb-2"></div>
          <div class="h-3 w-20 bg-border rounded"></div>
        </div>
      </div>
    </div>

    <!-- ── Vacío ────────────────────────────────────────────────────── -->
    <div v-else-if="!lista.length"
         class="flex flex-col items-center justify-center py-16 px-6 text-center
                bg-surface rounded-[var(--radius-card)] border border-border"
         style="box-shadow: var(--shadow-card);">
      <div class="w-14 h-14 rounded-full bg-primary-light flex items-center justify-center mb-3">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
             stroke-width="1.6" class="w-6 h-6 text-primary">
          <path d="M7.5 14.25v2.25m3-4.5v4.5m3-6.75v6.75m3-9v9M6 20.25h12A2.25 2.25 0 0 0 20.25 18V6A2.25 2.25 0 0 0 18 3.75H6A2.25 2.25 0 0 0 3.75 6v12A2.25 2.25 0 0 0 6 20.25Z"/>
        </svg>
      </div>
      <h3 class="font-semibold text-ink mb-1">Sin datos para informes</h3>
      <p class="text-sm text-ink-muted max-w-xs">
        Registra tratamientos para ver aquí estadísticas, rankings y gráficas.
      </p>
    </div>

    <template v-else>

      <!-- ── Tarjetas resumen ───────────────────────────────────────── -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-surface rounded-[var(--radius-card)] border border-border p-5" style="box-shadow: var(--shadow-card);">
          <div class="w-10 h-10 rounded-full bg-blue-50 flex items-center justify-center mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-5 h-5 text-blue-600">
              <path fill-rule="evenodd" d="M8.5 3.75A.75.75 0 019.25 3h1.5a.75.75 0 01.75.75v.69l1.07-1.07a.75.75 0 111.06 1.06L12.56 5.5h.69a.75.75 0 010 1.5h-.69l1.07 1.07a.75.75 0 11-1.06 1.06l-1.07-1.07V8.75A.75.75 0 0110.75 9h-1.5A.75.75 0 018.5 8.25v-.44l-1.07 1.07a.75.75 0 01-1.06-1.06L7.44 6.75H6.75a.75.75 0 010-1.5h.69L6.37 4.18a.75.75 0 011.06-1.06l1.07 1.07v-.44z" clip-rule="evenodd"/>
            </svg>
          </div>
          <p class="text-3xl font-extrabold text-ink tracking-tight leading-none">{{ totales.n }}</p>
          <p class="text-xs font-medium text-ink-muted uppercase tracking-wider mt-2">Tratamientos</p>
        </div>

        <div class="rounded-[var(--radius-card)] border p-5"
             style="background: var(--color-primary-light); border-color: var(--color-primary-muted); box-shadow: var(--shadow-card);">
          <div class="w-10 h-10 rounded-full bg-white/60 flex items-center justify-center mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-5 h-5 text-primary-dark">
              <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.798 7.45c.512-.67 1.135-1.2 2.342-1.2 1.474 0 2.554.97 2.554 2.218 0 1.291-.921 2.013-1.791 2.458l-.293.15c-.462.236-.835.498-1.086.85H12.5a.75.75 0 010 1.5h-4a.75.75 0 010-1.5h1.34a3.344 3.344 0 011.97-2.063l.294-.15c.574-.293 1.046-.68 1.046-1.245 0-.572-.475-1.218-1.304-1.218-.635 0-1.066.322-1.348.706a.75.75 0 11-1.2-.9z" clip-rule="evenodd"/>
            </svg>
          </div>
          <p class="text-3xl font-extrabold text-primary-dark tracking-tight leading-none">
            {{ eur0(totales.coste) }}<span class="text-xl font-bold"> €</span>
          </p>
          <p class="text-xs font-medium text-primary uppercase tracking-wider mt-2">Coste total</p>
        </div>

        <div class="bg-surface rounded-[var(--radius-card)] border border-border p-5" style="box-shadow: var(--shadow-card);">
          <div class="w-10 h-10 rounded-full bg-violet-50 flex items-center justify-center mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-5 h-5 text-violet-600">
              <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-13a.75.75 0 00-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 000-1.5h-3.25V5z" clip-rule="evenodd"/>
            </svg>
          </div>
          <p class="text-3xl font-extrabold text-ink tracking-tight leading-none">
            {{ totales.horas || 0 }}<span class="text-xl font-bold text-ink-muted">h</span>
          </p>
          <p class="text-xs font-medium text-ink-muted uppercase tracking-wider mt-2">Horas dedicadas</p>
        </div>

        <div class="bg-surface rounded-[var(--radius-card)] border border-border p-5" style="box-shadow: var(--shadow-card);">
          <div class="w-10 h-10 rounded-full bg-amber-50 flex items-center justify-center mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-5 h-5 text-amber-600">
              <path d="M15.5 2A1.5 1.5 0 0017 3.5v13a1.5 1.5 0 01-1.5 1.5h-11A1.5 1.5 0 013 16.5v-13A1.5 1.5 0 014.5 2h11zM7 5a1 1 0 100 2h6a1 1 0 100-2H7zm0 4a1 1 0 000 2h6a1 1 0 100-2H7z"/>
            </svg>
          </div>
          <p class="text-3xl font-extrabold text-ink tracking-tight leading-none">{{ eur0(totales.medio) }}<span class="text-xl font-bold"> €</span></p>
          <p class="text-xs font-medium text-ink-muted uppercase tracking-wider mt-2">Coste medio</p>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">

        <!-- ── Ranking por responsable ──────────────────────────────── -->
        <section class="bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden lg:col-span-2"
                 style="box-shadow: var(--shadow-card);">
          <div class="px-5 py-4 border-b border-border flex items-center gap-3">
            <div class="w-1 h-5 rounded-full bg-primary"></div>
            <h2 class="text-sm font-bold text-ink uppercase tracking-wide">Quién ha trabajado más</h2>
          </div>
          <div class="p-5 space-y-4">
            <div v-for="r in porResponsable" :key="r.nombre">
              <div class="flex items-center gap-3 mb-1.5">
                <div class="w-8 h-8 rounded-full bg-primary-light flex items-center justify-center
                            text-xs font-bold text-primary-dark flex-shrink-0">
                  {{ inicial(r.nombre) }}
                </div>
                <span class="text-sm font-semibold text-ink truncate flex-1">{{ r.nombre }}</span>
                <div class="flex items-center gap-3 text-xs flex-shrink-0">
                  <span class="font-bold text-ink">{{ r.count }} <span class="font-normal text-ink-subtle">trat.</span></span>
                  <span v-if="r.horas" class="text-ink-muted">{{ r.horas }}h</span>
                  <span v-if="r.coste" class="font-semibold text-primary-dark">{{ eur0(r.coste) }} €</span>
                </div>
              </div>
              <div class="h-2 bg-primary-light rounded-full overflow-hidden ml-11">
                <div class="h-full rounded-full transition-all duration-700"
                     style="background: linear-gradient(90deg, var(--color-primary-dark), var(--color-primary-muted));"
                     :style="{ width: `${(r.count / maxRespCount) * 100}%` }"></div>
              </div>
            </div>
          </div>
        </section>

        <!-- ── Por tipo ─────────────────────────────────────────────── -->
        <section class="bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden"
                 style="box-shadow: var(--shadow-card);">
          <div class="px-5 py-4 border-b border-border flex items-center gap-3">
            <div class="w-1 h-5 rounded-full bg-primary"></div>
            <h2 class="text-sm font-bold text-ink uppercase tracking-wide">Por tipo de tratamiento</h2>
          </div>
          <div class="p-5 space-y-4">
            <div v-for="r in porTipo" :key="r.tipo">
              <div class="flex items-baseline justify-between gap-2 mb-1.5">
                <span class="text-sm font-semibold text-ink">{{ tipoMeta(r.tipo).label }}</span>
                <span class="text-xs text-ink-muted">
                  <span class="font-bold text-ink">{{ r.count }}</span> ·
                  <span class="font-semibold text-primary-dark">{{ eur0(r.coste) }} €</span>
                </span>
              </div>
              <div class="h-2.5 bg-surface-subtle rounded-full overflow-hidden">
                <div class="h-full rounded-full transition-all duration-700"
                     :style="{ width: `${(r.count / maxTipoCount) * 100}%`, background: tipoMeta(r.tipo).color }"></div>
              </div>
            </div>
          </div>
        </section>

        <!-- ── Tratamientos por mes ─────────────────────────────────── -->
        <section class="bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden"
                 style="box-shadow: var(--shadow-card);">
          <div class="px-5 py-4 border-b border-border flex items-center gap-3">
            <div class="w-1 h-5 rounded-full bg-primary"></div>
            <h2 class="text-sm font-bold text-ink uppercase tracking-wide">Actividad por mes</h2>
          </div>
          <div class="p-5">
            <div class="flex items-end justify-between gap-1.5 h-32">
              <div v-for="m in porMes" :key="m.mes" class="flex-1 flex flex-col items-center gap-1.5 h-full justify-end">
                <span v-if="m.count" class="text-[10px] font-bold text-ink">{{ m.count }}</span>
                <div class="w-full rounded-t transition-all duration-700"
                     :style="{
                       height: `${(m.count / maxMes) * 100}%`,
                       minHeight: m.count ? '4px' : '0',
                       background: 'linear-gradient(180deg, var(--color-primary-muted), var(--color-primary))',
                     }"></div>
                <span class="text-[9px] text-ink-subtle">{{ m.mes }}</span>
              </div>
            </div>
          </div>
        </section>

        <!-- ── Productos ────────────────────────────────────────────── -->
        <section class="bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden lg:col-span-2"
                 style="box-shadow: var(--shadow-card);">
          <div class="px-5 py-4 border-b border-border flex items-center gap-3">
            <div class="w-1 h-5 rounded-full bg-primary"></div>
            <h2 class="text-sm font-bold text-ink uppercase tracking-wide">Productos más usados</h2>
          </div>

          <div v-if="porProducto.length" class="divide-y divide-border">
            <div v-for="p in porProducto" :key="p.nombre" class="px-5 py-3 flex items-center gap-3">
              <div class="flex-1 min-w-0">
                <div class="flex items-baseline justify-between gap-2 mb-1.5">
                  <span class="text-sm font-medium text-ink truncate">{{ p.nombre }}</span>
                  <span class="text-xs text-ink-muted flex-shrink-0">
                    <span class="font-bold text-ink">{{ p.veces }}×</span>
                    <span v-if="p.coste"> · media {{ eur(p.coste / p.veces) }}</span>
                  </span>
                </div>
                <div class="h-2 bg-surface-subtle rounded-full overflow-hidden">
                  <div class="h-full rounded-full bg-primary-muted transition-all duration-700"
                       :style="{ width: `${(p.veces / maxProdVeces) * 100}%` }"></div>
                </div>
              </div>
              <span v-if="p.coste" class="text-sm font-bold text-primary-dark flex-shrink-0 w-20 text-right">
                {{ eur0(p.coste) }} €
              </span>
            </div>
          </div>
          <p v-else class="px-5 py-6 text-sm text-ink-subtle text-center">
            No se han registrado productos en los tratamientos.
          </p>
        </section>

      </div>
    </template>

  </div>
</template>
