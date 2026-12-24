<script setup lang="ts">
import AppSelect from '@/components/ui/AppSelect.vue'
import { ref, computed, onMounted } from 'vue'
import { useParcelasStore }     from '@/stores/parcelas'
import { useTratamientosStore } from '@/stores/tratamientos'
import { useAuthStore }         from '@/stores/auth'
import { useToast }             from '@/composables/useToast'
import { resumenService }       from '@/services/resumenService'
import AppBadge from '@/components/ui/AppBadge.vue'
import ErrorCarga from '@/components/ui/ErrorCarga.vue'
import type { ResumenGeneral, ResumenParcela } from '@/services/resumenService'
import type { Tratamiento }   from '@/types/tratamiento'
import { useTipoTratamientoMeta } from '@/composables/useTipoTratamientoMeta'

const { show: toast }   = useToast()
const parcelasStore     = useParcelasStore()
const tratamientosStore = useTratamientosStore()
const auth              = useAuthStore()

const general         = ref<ResumenGeneral | null>(null)
const resumenParcela  = ref<ResumenParcela | null>(null)
const parcelaSelected = ref<number | ''>('')
const loading         = ref(true)
const loadingParcela  = ref(false)
const anioSel         = ref<string>('')

const fallo = ref(false)

async function cargar() {
  loading.value = true
  fallo.value   = false
  try {
    await Promise.all([parcelasStore.fetchAll(), tratamientosStore.fetchAll()])
    general.value = await resumenService.general()
    // Los stores no lanzan: recogen su error
    fallo.value = !!(parcelasStore.error || tratamientosStore.error)
  } catch {
    fallo.value = true
  } finally {
    loading.value = false
  }
}

onMounted(cargar)

async function cargarResumenParcela() {
  if (!parcelaSelected.value) { resumenParcela.value = null; return }
  loadingParcela.value = true
  try {
    resumenParcela.value = await resumenService.porParcela(Number(parcelaSelected.value))
  } catch {
    resumenParcela.value = null
    toast('No se pudo cargar el resumen de la parcela', 'error')
  } finally {
    loadingParcela.value = false
  }
}

// ── Hero computed ────────────────────────────────────────────────────────────
const maxKg = computed(() =>
  general.value ? Math.max(...general.value.kg_por_campana.map(i => Number(i.total_kg)), 1) : 1
)

const totalKg = computed(() =>
  general.value?.kg_por_campana.reduce((sum, item) => sum + Number(item.total_kg), 0) ?? 0
)

const saludoMoment = computed(() => {
  const h = new Date().getHours()
  if (h < 12) return 'Buenos días'
  if (h < 20) return 'Buenas tardes'
  return 'Buenas noches'
})

const saludoNombre = computed(() => (auth.user?.name ?? '').split(' ')[0] ?? '')

// ── Informes: datos derivados de tratamientos ────────────────────────────────
const MESES = ['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic']
const { meta: tipoMeta } = useTipoTratamientoMeta()

const anios = computed(() => {
  const set = new Set(tratamientosStore.tratamientos.map((t: Tratamiento) => t.fecha.slice(0, 4)))
  return [...set].sort().reverse()
})

const lista = computed<Tratamiento[]>(() =>
  anioSel.value
    ? tratamientosStore.tratamientos.filter((t: Tratamiento) => t.fecha.startsWith(anioSel.value))
    : tratamientosStore.tratamientos
)

const num = (t: Tratamiento) => (t.coste != null ? Number(t.coste) : 0)

const totalesInformes = computed(() => {
  const n        = lista.value.length
  const coste    = lista.value.reduce((s, t) => s + num(t), 0)
  const horas    = lista.value.reduce((s, t) => s + (t.tiempo_dedicado ?? 0), 0)
  const conCoste = lista.value.filter(t => num(t) > 0).length
  return { n, coste, horas, medio: conCoste ? coste / conCoste : 0 }
})

interface RespRow { nombre: string; count: number; horas: number; coste: number }
const porResponsable = computed<RespRow[]>(() => {
  const map = new Map<string, RespRow>()
  for (const t of lista.value) {
    const nombre = t.responsable?.trim() || 'Sin asignar'
    const row    = map.get(nombre) ?? { nombre, count: 0, horas: 0, coste: 0 }
    row.count += 1
    row.horas += t.tiempo_dedicado ?? 0
    row.coste += num(t)
    map.set(nombre, row)
  }
  return [...map.values()].sort((a, b) => b.count - a.count)
})
const maxRespCount = computed(() => Math.max(...porResponsable.value.map(r => r.count), 1))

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

interface ProdRow { nombre: string; veces: number; coste: number }
const porProducto = computed<ProdRow[]>(() => {
  const map = new Map<string, ProdRow>()
  for (const t of lista.value) {
    const productos = t.productos ?? []
    if (!productos.length) continue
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

const porMes = computed(() => {
  const arr = Array.from({ length: 12 }, (_, i) => ({ mes: MESES[i]!, count: 0 }))
  for (const t of lista.value) {
    const m = parseInt(t.fecha.slice(5, 7)) - 1
    if (m >= 0 && m < 12) arr[m]!.count += 1
  }
  return arr
})
const maxMes = computed(() => Math.max(...porMes.value.map(m => m.count), 1))

const eur  = (v: number) => v.toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' €'
const eur0 = (v: number) => v.toLocaleString('es-ES', { maximumFractionDigits: 0 })
const inicial = (n: string) => (n === 'Sin asignar' ? '—' : n.trim()[0]?.toUpperCase() ?? '?')

const hayInformes = computed(() => lista.value.length > 0)
</script>

<template>
  <div>

    <!-- ── Hero banner ──────────────────────────────────────────────── -->
    <div
      class="rounded-2xl overflow-hidden mb-6 relative"
      style="background: linear-gradient(135deg, #1a3212 0%, #2d4f1e 35%, #3a6428 65%, #4a7a32 100%);"
    >
      <div class="absolute -right-6 -top-6 w-40 h-40 rounded-full"
           style="background: radial-gradient(circle at center, rgba(255,255,255,0.10), transparent 70%);"></div>
      <div class="absolute right-8 bottom-0 w-28 h-28 rounded-full translate-y-10"
           style="background: radial-gradient(circle at center, rgba(255,255,255,0.06), transparent 70%);"></div>

      <div class="relative px-6 pt-7 pb-8">
        <p class="text-white/55 text-[13px] font-medium mb-0.5">
          {{ saludoMoment }}<span v-if="saludoNombre">, {{ saludoNombre }}</span>
        </p>
        <h1 class="text-white text-[22px] font-black tracking-tight mb-7">Tu finca</h1>

        <div v-if="loading" class="flex gap-8">
          <div class="h-14 w-20 rounded-xl" style="background: rgba(255,255,255,0.1); opacity: 0.4;"></div>
          <div class="h-10 w-16 rounded-xl" style="background: rgba(255,255,255,0.07); opacity: 0.3; margin-top: 8px;"></div>
        </div>
        <div v-else-if="general" class="flex items-end gap-8">
          <div>
            <span class="text-[54px] font-black text-white leading-none tabular-nums">
              {{ general.total_parcelas }}
            </span>
            <span class="block text-white/45 text-[10px] uppercase tracking-widest mt-1 font-bold">Parcelas</span>
          </div>
          <div class="pb-1">
            <span class="text-[36px] font-black leading-none tabular-nums" style="color: rgba(255,255,255,0.65);">
              {{ general.total_tratamientos }}
            </span>
            <span class="block text-white/35 text-[10px] uppercase tracking-widest mt-1 font-bold">Tratamientos</span>
          </div>
        </div>
      </div>
    </div>

    <ErrorCarga v-if="fallo" class="mb-6" @reintentar="cargar" />

    <!-- ── Skeleton stat cards ──────────────────────────────────────── -->
    <div v-if="loading" class="grid grid-cols-2 gap-3 mb-6">
      <div v-for="i in 4" :key="i"
           class="rounded-[var(--radius-card)] border border-border p-4"
           style="box-shadow: var(--shadow-card);">
        <div class="skeleton w-8 h-8 rounded-xl mb-3"></div>
        <div class="skeleton h-8 w-16 mb-2 rounded-lg"></div>
        <div class="skeleton h-2.5 w-20 rounded-full"></div>
      </div>
    </div>

    <template v-else-if="general">

      <!-- ── Stat cards de color ──────────────────────────────────────── -->
      <div class="grid grid-cols-2 gap-3 mb-6">

        <div class="rounded-[var(--radius-card)] p-4 border stagger-item"
             :style="{ '--i': 0, background: '#fef9f0', borderColor: '#fde68a' }">
          <div class="w-8 h-8 rounded-xl flex items-center justify-center mb-3"
               style="background: rgba(245,158,11,0.14);">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"
                 class="w-4.5 h-4.5" style="color: #b45309;">
              <path fill-rule="evenodd" d="M5.75 2a.75.75 0 01.75.75V4h7V2.75a.75.75 0 011.5 0V4h.25A2.75 2.75 0 0118 6.75v8.5A2.75 2.75 0 0115.25 18H4.75A2.75 2.75 0 012 15.25v-8.5A2.75 2.75 0 014.75 4H5V2.75A.75.75 0 015.75 2zm-1 5.5c-.69 0-1.25.56-1.25 1.25v6.5c0 .69.56 1.25 1.25 1.25h10.5c.69 0 1.25-.56 1.25-1.25v-6.5c0-.69-.56-1.25-1.25-1.25H4.75z" clip-rule="evenodd"/>
            </svg>
          </div>
          <p class="text-[44px] font-black leading-none tracking-tight tabular-nums" style="color: #92400e;">
            {{ general.campanas.length }}
          </p>
          <p class="text-[10px] font-bold uppercase tracking-widest mt-1.5" style="color: rgba(180,83,9,0.65);">Campañas</p>
        </div>

        <div class="rounded-[var(--radius-card)] p-4 border stagger-item"
             :style="{ '--i': 1, background: '#f5f3ff', borderColor: '#ddd6fe' }">
          <div class="w-8 h-8 rounded-xl flex items-center justify-center mb-3"
               style="background: rgba(139,92,246,0.12);">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"
                 class="w-4.5 h-4.5" style="color: #7c3aed;">
              <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-13a.75.75 0 00-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 000-1.5h-3.25V5z" clip-rule="evenodd"/>
            </svg>
          </div>
          <p class="text-[44px] font-black leading-none tracking-tight tabular-nums" style="color: #4c1d95;">
            {{ general.total_horas_dedicadas || 0 }}<span class="text-2xl font-bold" style="color: #7c3aed;">h</span>
          </p>
          <p class="text-[10px] font-bold uppercase tracking-widest mt-1.5" style="color: rgba(109,40,217,0.6);">Dedicadas</p>
        </div>

        <div class="rounded-[var(--radius-card)] p-4 border stagger-item"
             :style="{ '--i': 2, background: '#f0fdf4', borderColor: '#bbf7d0' }">
          <div class="w-8 h-8 rounded-xl flex items-center justify-center mb-3"
               style="background: rgba(16,185,129,0.12);">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"
                 class="w-4.5 h-4.5" style="color: #059669;">
              <path d="M10 1a.75.75 0 01.75.75v1.5a.75.75 0 01-1.5 0v-1.5A.75.75 0 0110 1zM5.05 3.05a.75.75 0 011.06 0l1.062 1.06A.75.75 0 116.11 5.173L5.05 4.11a.75.75 0 010-1.06zm9.9 0a.75.75 0 010 1.06L13.887 5.172a.75.75 0 01-1.061-1.061l1.062-1.061a.75.75 0 011.06 0zM3 8a.75.75 0 01.75-.75h1.5a.75.75 0 010 1.5H3.75A.75.75 0 013 8zm11 0a.75.75 0 01.75-.75h1.5a.75.75 0 010 1.5h-1.5A.75.75 0 0114 8zM10 15a5 5 0 100-10 5 5 0 000 10z"/>
            </svg>
          </div>
          <p class="text-[44px] font-black leading-none tracking-tight tabular-nums" style="color: #064e3b;">
            {{ totalKg.toLocaleString('es-ES', { maximumFractionDigits: 0 }) }}<span class="text-xl font-bold ml-0.5" style="color: #059669;">kg</span>
          </p>
          <p class="text-[10px] font-bold uppercase tracking-widest mt-1.5" style="color: rgba(5,150,105,0.6);">Producidos</p>
        </div>

        <div class="rounded-[var(--radius-card)] p-4 border stagger-item"
             :style="{ '--i': 3, background: 'var(--color-primary-light)', borderColor: 'var(--color-primary-muted)' }">
          <div class="w-8 h-8 rounded-xl flex items-center justify-center mb-3"
               style="background: rgba(74,104,53,0.12);">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"
                 class="w-4.5 h-4.5 text-primary-dark">
              <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.798 7.45c.512-.67 1.135-1.2 2.342-1.2 1.474 0 2.554.97 2.554 2.218 0 1.291-.921 2.013-1.791 2.458l-.293.15c-.462.236-.835.498-1.086.85H12.5a.75.75 0 010 1.5h-4a.75.75 0 010-1.5h1.34a3.344 3.344 0 011.97-2.063l.294-.15c.574-.293 1.046-.68 1.046-1.245 0-.572-.475-1.218-1.304-1.218-.635 0-1.066.322-1.348.706a.75.75 0 11-1.2-.9z" clip-rule="evenodd"/>
            </svg>
          </div>
          <p class="text-[44px] font-black leading-none tracking-tight tabular-nums text-primary-dark">
            {{ general.coste_total
                ? Number(general.coste_total).toLocaleString('es-ES', { maximumFractionDigits: 0 })
                : '—' }}<span v-if="general.coste_total" class="text-xl font-bold text-primary ml-0.5">€</span>
          </p>
          <p class="text-[10px] font-bold uppercase tracking-widest mt-1.5 text-primary">Coste total</p>
        </div>

      </div>

      <!-- ── Producción por campaña ─────────────────────────────────── -->
      <div class="bg-surface rounded-[var(--radius-card)] border border-border mb-4"
           style="box-shadow: var(--shadow-card);">
        <div class="px-5 py-4 border-b border-border flex items-center gap-3">
          <div class="w-1 h-5 rounded-full bg-primary"></div>
          <h2 class="text-sm font-bold text-ink uppercase tracking-wide">Producción por campaña</h2>
        </div>
        <div v-if="general.kg_por_campana.length" class="p-5 space-y-5">
          <div v-for="item in general.kg_por_campana" :key="item.campana">
            <div class="flex items-baseline justify-between gap-4 mb-2">
              <span class="text-sm font-semibold text-ink">{{ item.campana }}</span>
              <span class="text-base font-extrabold text-primary-dark tracking-tight flex-shrink-0">
                {{ Number(item.total_kg).toLocaleString('es-ES') }}
                <span class="text-xs font-medium text-ink-muted ml-0.5">kg</span>
              </span>
            </div>
            <div class="h-2.5 bg-primary-light rounded-full overflow-hidden">
              <div class="h-full rounded-full transition-all duration-700"
                   style="background: linear-gradient(90deg, var(--color-primary-dark), var(--color-primary-muted));"
                   :style="{ width: `${(Number(item.total_kg) / maxKg) * 100}%` }" />
            </div>
          </div>
        </div>
        <p v-else class="px-5 py-8 text-sm text-ink-subtle text-center">Sin datos de producción registrados aún.</p>
      </div>

      <!-- ── Costes por parcela ─────────────────────────────────────── -->
      <div class="bg-surface rounded-[var(--radius-card)] border border-border mb-6"
           style="box-shadow: var(--shadow-card);">
        <div class="px-5 py-4 border-b border-border flex flex-col sm:flex-row sm:items-center gap-3">
          <div class="flex items-center gap-3">
            <div class="w-1 h-5 rounded-full bg-primary"></div>
            <h2 class="text-sm font-bold text-ink uppercase tracking-wide">Costes por parcela</h2>
          </div>
          <AppSelect v-model="parcelaSelected" label="Parcela" class="sm:ml-auto w-full sm:w-60"
            placeholder="Selecciona una parcela" :options="parcelasStore.parcelas.map(p => ({ value: p.id, label: p.nombre }))"
            @change="cargarResumenParcela" />
        </div>

        <div v-if="loadingParcela" class="p-5 space-y-4">
          <div class="grid grid-cols-2 gap-4 mb-2">
            <div class="h-24 skeleton rounded-[var(--radius-card)]"></div>
            <div class="h-24 skeleton rounded-[var(--radius-card)]"></div>
          </div>
          <div v-for="i in 3" :key="i" class="h-10 skeleton rounded"></div>
        </div>

        <div v-else-if="resumenParcela" class="p-5">
          <div class="grid grid-cols-3 gap-3 mb-5">
            <div class="bg-surface-subtle rounded-[var(--radius-card)] border border-border p-4">
              <p class="text-[11px] font-medium text-ink-muted uppercase tracking-wider mb-2">Tratam.</p>
              <p class="text-2xl sm:text-3xl font-extrabold text-ink tracking-tight">{{ resumenParcela.total_tratamientos }}</p>
            </div>
            <div class="bg-surface-subtle rounded-[var(--radius-card)] border border-border p-4">
              <p class="text-[11px] font-medium text-ink-muted uppercase tracking-wider mb-2">Horas</p>
              <p class="text-2xl sm:text-3xl font-extrabold text-ink tracking-tight">
                {{ resumenParcela.total_horas_dedicadas || 0 }}<span class="text-base text-ink-muted">h</span>
              </p>
            </div>
            <div class="rounded-[var(--radius-card)] border p-4"
                 style="background: var(--color-primary-light); border-color: var(--color-primary-muted);">
              <p class="text-[11px] font-medium text-primary uppercase tracking-wider mb-2">Coste</p>
              <p class="text-2xl sm:text-3xl font-extrabold text-primary-dark tracking-tight">
                {{ resumenParcela.coste_total
                    ? `${Number(resumenParcela.coste_total).toLocaleString('es-ES', { maximumFractionDigits: 0 })}€`
                    : '—' }}
              </p>
            </div>
          </div>

          <template v-if="resumenParcela.costes_por_tipo.length">
            <table class="hidden md:table w-full text-sm">
              <thead>
                <tr class="border-b border-border">
                  <th class="py-2.5 text-left text-xs font-semibold text-ink-muted uppercase tracking-wide">Tipo</th>
                  <th class="py-2.5 text-center text-xs font-semibold text-ink-muted uppercase tracking-wide">Tratamientos</th>
                  <th class="py-2.5 text-right text-xs font-semibold text-ink-muted uppercase tracking-wide">Coste</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-border">
                <tr v-for="c in resumenParcela.costes_por_tipo" :key="c.tipo" class="hover:bg-surface-subtle transition-colors">
                  <td class="py-3"><AppBadge :tipo="c.tipo" /></td>
                  <td class="py-3 text-center text-ink-muted font-medium">{{ c.cantidad }}</td>
                  <td class="py-3 text-right font-bold text-ink">
                    {{ Number(c.total).toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }} €
                  </td>
                </tr>
              </tbody>
            </table>
            <div class="md:hidden space-y-2">
              <div v-for="c in resumenParcela.costes_por_tipo" :key="c.tipo"
                   class="flex items-center gap-3 px-4 py-3 bg-surface-subtle rounded-[var(--radius-card)] border border-border">
                <AppBadge :tipo="c.tipo" />
                <span class="text-xs text-ink-muted ml-auto">{{ c.cantidad }} tratam.</span>
                <span class="text-sm font-bold text-ink">
                  {{ Number(c.total).toLocaleString('es-ES', { minimumFractionDigits: 2 }) }} €
                </span>
              </div>
            </div>
          </template>
          <p v-else class="text-sm text-ink-subtle text-center py-4">Sin tratamientos con coste registrado.</p>
        </div>

        <div v-else class="flex flex-col items-center justify-center py-10 px-6 text-center">
          <p class="text-sm text-ink-muted">Selecciona una parcela para ver el desglose de costes.</p>
        </div>
      </div>

      <!-- ══ SECCIÓN ANÁLISIS (antes Informes) ════════════════════════ -->
      <div class="flex items-center justify-between gap-3 mb-4">
        <div class="flex items-center gap-3">
          <div class="w-1 h-5 rounded-full bg-primary"></div>
          <h2 class="text-sm font-bold text-ink uppercase tracking-wide">Análisis de tratamientos</h2>
        </div>
        <label class="flex items-center gap-2 flex-shrink-0">
          <span class="text-[11px] font-medium text-ink-subtle">Año</span>
          <AppSelect v-model="anioSel" label="Año" class="w-32"
            :options="[{ value: '', label: 'Todos' }, ...anios.map(a => ({ value: a, label: String(a) }))]" />
        </label>
      </div>

      <div v-if="tratamientosStore.loading" class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
        <div v-for="i in 4" :key="i"
             class="bg-surface rounded-[var(--radius-card)] border border-border p-4 animate-pulse"
             style="box-shadow: var(--shadow-card);">
          <div class="w-8 h-8 bg-border rounded-full mb-3"></div>
          <div class="h-7 w-14 bg-border-strong rounded mb-2"></div>
          <div class="h-2.5 w-16 bg-border rounded"></div>
        </div>
      </div>

      <div v-else-if="!hayInformes"
           class="flex flex-col items-center justify-center py-12 px-6 text-center
                  bg-surface rounded-[var(--radius-card)] border border-border mb-4"
           style="box-shadow: var(--shadow-card);">
        <p class="text-sm text-ink-muted">Registra tratamientos para ver estadísticas y gráficas.</p>
      </div>

      <template v-else>
        <!-- Mini stats de tratamientos -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
          <div class="bg-surface rounded-[var(--radius-card)] border border-border p-4" style="box-shadow: var(--shadow-card);">
            <div class="w-8 h-8 rounded-full bg-blue-50 flex items-center justify-center mb-3">
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4 text-blue-600">
                <path fill-rule="evenodd" d="M8.5 3.75A.75.75 0 019.25 3h1.5a.75.75 0 01.75.75v.69l1.07-1.07a.75.75 0 111.06 1.06L12.56 5.5h.69a.75.75 0 010 1.5h-.69l1.07 1.07a.75.75 0 11-1.06 1.06l-1.07-1.07V8.75A.75.75 0 0110.75 9h-1.5A.75.75 0 018.5 8.25v-.44l-1.07 1.07a.75.75 0 01-1.06-1.06L7.44 6.75H6.75a.75.75 0 010-1.5h.69L6.37 4.18a.75.75 0 011.06-1.06l1.07 1.07v-.44z" clip-rule="evenodd"/>
              </svg>
            </div>
            <p class="text-[36px] font-extrabold text-ink tracking-tight leading-none">{{ totalesInformes.n }}</p>
            <p class="text-[10px] font-medium text-ink-muted uppercase tracking-wider mt-2">Tratamientos</p>
          </div>

          <div class="rounded-[var(--radius-card)] border p-4"
               style="background: var(--color-primary-light); border-color: var(--color-primary-muted); box-shadow: var(--shadow-card);">
            <div class="w-8 h-8 rounded-full bg-white/60 flex items-center justify-center mb-3">
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4 text-primary-dark">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.798 7.45c.512-.67 1.135-1.2 2.342-1.2 1.474 0 2.554.97 2.554 2.218 0 1.291-.921 2.013-1.791 2.458l-.293.15c-.462.236-.835.498-1.086.85H12.5a.75.75 0 010 1.5h-4a.75.75 0 010-1.5h1.34a3.344 3.344 0 011.97-2.063l.294-.15c.574-.293 1.046-.68 1.046-1.245 0-.572-.475-1.218-1.304-1.218-.635 0-1.066.322-1.348.706a.75.75 0 11-1.2-.9z" clip-rule="evenodd"/>
              </svg>
            </div>
            <p class="text-[36px] font-extrabold text-primary-dark tracking-tight leading-none">
              {{ eur0(totalesInformes.coste) }}<span class="text-lg font-bold"> €</span>
            </p>
            <p class="text-[10px] font-medium text-primary uppercase tracking-wider mt-2">Coste total</p>
          </div>

          <div class="bg-surface rounded-[var(--radius-card)] border border-border p-4" style="box-shadow: var(--shadow-card);">
            <div class="w-8 h-8 rounded-full bg-violet-50 flex items-center justify-center mb-3">
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4 text-violet-600">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-13a.75.75 0 00-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 000-1.5h-3.25V5z" clip-rule="evenodd"/>
              </svg>
            </div>
            <p class="text-[36px] font-extrabold text-ink tracking-tight leading-none">
              {{ totalesInformes.horas || 0 }}<span class="text-lg font-bold text-ink-muted">h</span>
            </p>
            <p class="text-[10px] font-medium text-ink-muted uppercase tracking-wider mt-2">Horas</p>
          </div>

          <div class="bg-surface rounded-[var(--radius-card)] border border-border p-4" style="box-shadow: var(--shadow-card);">
            <div class="w-8 h-8 rounded-full bg-amber-50 flex items-center justify-center mb-3">
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4 text-amber-600">
                <path d="M15.5 2A1.5 1.5 0 0017 3.5v13a1.5 1.5 0 01-1.5 1.5h-11A1.5 1.5 0 013 16.5v-13A1.5 1.5 0 014.5 2h11zM7 5a1 1 0 100 2h6a1 1 0 100-2H7zm0 4a1 1 0 000 2h6a1 1 0 100-2H7z"/>
              </svg>
            </div>
            <p class="text-[36px] font-extrabold text-ink tracking-tight leading-none">
              {{ eur0(totalesInformes.medio) }}<span class="text-lg font-bold"> €</span>
            </p>
            <p class="text-[10px] font-medium text-ink-muted uppercase tracking-wider mt-2">Coste medio</p>
          </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">

          <!-- Quién ha trabajado más -->
          <section class="bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden lg:col-span-2"
                   style="box-shadow: var(--shadow-card);">
            <div class="px-5 py-4 border-b border-border flex items-center gap-3">
              <div class="w-1 h-5 rounded-full bg-primary"></div>
              <h3 class="text-sm font-bold text-ink uppercase tracking-wide">Quién ha trabajado más</h3>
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

          <!-- Por tipo -->
          <section class="bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden"
                   style="box-shadow: var(--shadow-card);">
            <div class="px-5 py-4 border-b border-border flex items-center gap-3">
              <div class="w-1 h-5 rounded-full bg-primary"></div>
              <h3 class="text-sm font-bold text-ink uppercase tracking-wide">Por tipo</h3>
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
              <p v-if="!porTipo.length" class="text-sm text-ink-subtle text-center py-2">Sin datos</p>
            </div>
          </section>

          <!-- Por mes -->
          <section class="bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden"
                   style="box-shadow: var(--shadow-card);">
            <div class="px-5 py-4 border-b border-border flex items-center gap-3">
              <div class="w-1 h-5 rounded-full bg-primary"></div>
              <h3 class="text-sm font-bold text-ink uppercase tracking-wide">Actividad por mes</h3>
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

          <!-- Productos más usados -->
          <section class="bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden lg:col-span-2"
                   style="box-shadow: var(--shadow-card);">
            <div class="px-5 py-4 border-b border-border flex items-center gap-3">
              <div class="w-1 h-5 rounded-full bg-primary"></div>
              <h3 class="text-sm font-bold text-ink uppercase tracking-wide">Productos más usados</h3>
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

    </template>

  </div>
</template>
