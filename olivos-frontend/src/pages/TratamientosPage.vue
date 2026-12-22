<script setup lang="ts">
import AppSelect from '@/components/ui/AppSelect.vue'
import { ref, computed, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useTratamientosStore }     from '@/stores/tratamientos'
import { useParcelasStore }         from '@/stores/parcelas'
import { useTiposTratamientoStore } from '@/stores/tiposTratamiento'
import IconoRecurrente              from '@/components/tratamientos/IconoRecurrente.vue'
import ListaRecurrentes             from '@/components/tratamientos/ListaRecurrentes.vue'
import AppBadge                     from '@/components/ui/AppBadge.vue'
import AppEmptyState                from '@/components/ui/AppEmptyState.vue'
import SwipeToDelete                from '@/components/ui/SwipeToDelete.vue'
import RecordatorioDialog           from '@/components/tratamientos/RecordatorioDialog.vue'
import QuickTratamientoSheet        from '@/components/tratamientos/QuickTratamientoSheet.vue'
import TipoFilterModal              from '@/components/tratamientos/TipoFilterModal.vue'
import type { Tratamiento, TratamientoForm } from '@/types/tratamiento'
import { useToast }                 from '@/composables/useToast'
import { fechaIso } from '@/utils/fecha'
import { useTipoTratamientoMeta, hexToRgba } from '@/composables/useTipoTratamientoMeta'

const { show: toast } = useToast()

type TT = string

const tiposStore = useTiposTratamientoStore()
const { meta: tipoMeta } = useTipoTratamientoMeta()

const tipoOpciones = computed(() =>
  tiposStore.tipos.map(t => ({ value: t.nombre, label: tipoMeta(t.nombre).label, color: tipoMeta(t.nombre).color }))
)

const MESES       = ['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic']
const MESES_LARGO = ['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre']

function cardAccent(tipo: TT | null | undefined) { return tipo ? tipoMeta(tipo).color : 'var(--color-border)' }
function cardDateBg(tipo: TT | null | undefined) { return tipo ? hexToRgba(tipoMeta(tipo).color, 0.11) : 'rgba(0,0,0,0.03)' }
function mesAbrev(fecha: string)  { return MESES[parseInt(fecha.split('-')[1] ?? '0') - 1] ?? '' }
function diaMes(fecha: string)    { return fecha.split('-')[2] ?? '' }
function anio(fecha: string)      { return fecha.split('-')[0] ?? '' }
function formatHoras(h: number | null) { return h == null ? '—' : `${h}h` }

function cardBg(tipo: TT | null | undefined): string {
  const c = tipo ? hexToRgba(tipoMeta(tipo).color, 0.055) : null
  return c
    ? `linear-gradient(90deg, ${c} 0%, transparent 55%), var(--color-surface)`
    : 'var(--color-surface)'
}

function hasBody(t: Tratamiento): boolean {
  return !!(t.productos?.length || t.responsable || t.tiempo_dedicado || t.coste)
}

const router            = useRouter()
const route             = useRoute()

// La pestaña va en la URL para que el aviso pueda abrirla directamente
const enRecurrentes = computed(() => route.query['tab'] === 'recurrentes')
function cambiarPestana(recurrentes: boolean) {
  router.replace({ query: recurrentes ? { tab: 'recurrentes' } : {} })
}
const tratamientosStore = useTratamientosStore()
const parcelasStore     = useParcelasStore()

// ── Filtros ───────────────────────────────────────────────────────────────────

const filtroParcela  = ref<number | ''>('')
const filtroTipo     = ref<TT | ''>('')
const filtroDesde    = ref('')
const filtroHasta    = ref('')
const showFechas     = ref(false)
const showTipoFilter = ref(false)

const hayFiltros = computed(() =>
  !!filtroParcela.value || !!filtroTipo.value || !!filtroDesde.value || !!filtroHasta.value
)
const hayFiltroFechas = computed(() => !!filtroDesde.value || !!filtroHasta.value)

function limpiarFiltros() {
  filtroParcela.value = ''
  filtroTipo.value    = ''
  filtroDesde.value   = ''
  filtroHasta.value   = ''
  showFechas.value    = false
}

function seleccionarTipoFiltro(t: string) {
  filtroTipo.value    = t
  showTipoFilter.value = false
}

onMounted(() => {
  tratamientosStore.fetchAll()
  parcelasStore.fetchAll()
  tiposStore.fetchAll()
})

const tratamientosFiltrados = computed(() =>
  tratamientosStore.tratamientos.filter((t: Tratamiento) => {
    const porParcela = !filtroParcela.value || t.parcela_id === Number(filtroParcela.value)
    const porTipo    = !filtroTipo.value    || t.tipo === filtroTipo.value
    const porDesde   = !filtroDesde.value   || t.fecha >= filtroDesde.value
    const porHasta   = !filtroHasta.value   || t.fecha <= filtroHasta.value
    return porParcela && porTipo && porDesde && porHasta
  })
)

// ── Agrupación por período ────────────────────────────────────────────────────

interface Grupo { label: string; items: Tratamiento[] }

const tratamientosAgrupados = computed((): Grupo[] => {
  const hoy  = new Date()
  const thisY = hoy.getFullYear()
  const thisM = hoy.getMonth() + 1   // 1-indexed

  const prevM = thisM === 1 ? 12 : thisM - 1
  const prevY = thisM === 1 ? thisY - 1 : thisY

  function groupLabel(fecha: string): string {
    const [y, m] = fecha.split('-').map(Number)
    if (y === thisY && m === thisM) return 'Este mes'
    if (y === prevY  && m === prevM)  return 'El mes pasado'
    return `${MESES_LARGO[(m ?? 1) - 1]} ${y}`
  }

  const grupos: Grupo[] = []
  for (const t of tratamientosFiltrados.value) {
    const lbl  = groupLabel(t.fecha)
    const last = grupos[grupos.length - 1]
    if (last?.label === lbl) { last.items.push(t) }
    else                     { grupos.push({ label: lbl, items: [t] }) }
  }
  return grupos
})

// ── Acciones ─────────────────────────────────────────────────────────────────

const quickSheet = ref(false)

function abrirCrear()                { router.push({ name: 'tratamiento-nuevo' }) }
function crearRecurrente()           { router.push({ name: 'recurrente-nuevo' }) }
function abrirEditar(t: Tratamiento) { router.push({ name: 'tratamiento-editar', params: { id: t.id } }) }
function clonarTratamiento(t: Tratamiento) {
  router.push({ name: 'tratamiento-nuevo', query: { clonar: t.id } })
}

const recordatorioPara = ref<Tratamiento | null>(null)

function abrirRecordatorio(t: Tratamiento) { recordatorioPara.value = t }

async function onRecordatorioConfirm(fecha: string) {
  if (!recordatorioPara.value) return
  await tratamientosStore.update(recordatorioPara.value.id, {
    recordatorio_activo: true, proxima_fecha: fecha,
  } as Partial<TratamientoForm>)
  recordatorioPara.value = null
  toast('Aviso guardado')
}
async function onRecordatorioClear() {
  if (!recordatorioPara.value) return
  await tratamientosStore.update(recordatorioPara.value.id, {
    recordatorio_activo: false, proxima_fecha: null,
  } as Partial<TratamientoForm>)
  recordatorioPara.value = null
  toast('Aviso eliminado')
}
function onRecordatorioSkip() { recordatorioPara.value = null }

function formatFechaAviso(fecha: string | null | undefined): string {
  if (!fecha) return ''
  const [, m, d] = fecha.split('-')
  return `${d}/${m}`
}

async function handleDelete(id: number) {
  const t = tratamientosStore.tratamientos.find(t => t.id === id)
  if (!t) return
  const snapshot: TratamientoForm = {
    parcela_id: t.parcela_id, tipo: t.tipo,
    productos:  t.productos?.map(p => ({ ...p })) ?? [],
    fecha: t.fecha, coste: t.coste != null ? Number(t.coste) : null,
    notas: t.notas, responsable: t.responsable,
    tiempo_dedicado: t.tiempo_dedicado,
    recurrente_id: t.recurrente_id, fecha_prevista: t.fecha_prevista,
    recordatorio_activo: t.recordatorio_activo, frecuencia: t.frecuencia,
    proxima_fecha: t.proxima_fecha, avisar_dia_antes: t.avisar_dia_antes,
  }
  await tratamientosStore.remove(id)
  toast('Tratamiento eliminado', 'success', 5000, {
    label:   'Deshacer',
    onClick: () => tratamientosStore.create(snapshot),
  })
}

// ── Vista Calendario ──────────────────────────────────────────────────────────

const vistaCalendario = ref(false)
const calYear         = ref(new Date().getFullYear())
const calMonth        = ref(new Date().getMonth())
const selectedDate    = ref<string | null>(null)

const DIAS = ['Lu','Ma','Mi','Ju','Vi','Sá','Do']
const calMonthLabel = computed(() => `${MESES_LARGO[calMonth.value]} ${calYear.value}`)

const tratamientosByFecha = computed(() => {
  const map = new Map<string, Tratamiento[]>()
  for (const t of tratamientosFiltrados.value) {
    const arr = map.get(t.fecha) ?? []
    arr.push(t)
    map.set(t.fecha, arr)
  }
  return map
})

interface CalDay { date: string; day: number; current: boolean; today: boolean; items: Tratamiento[] }

const calDays = computed((): CalDay[] => {
  const y   = calYear.value
  const m   = calMonth.value
  const hoy = fechaIso()
  const firstDow    = new Date(y, m, 1).getDay()
  const startOffset = firstDow === 0 ? 6 : firstDow - 1
  const daysInMonth = new Date(y, m + 1, 0).getDate()
  const days: CalDay[] = []

  for (let i = startOffset; i > 0; i--) {
    const d    = new Date(y, m, 1 - i)
    const date = fechaIso(d)
    days.push({ date, day: d.getDate(), current: false, today: date === hoy, items: tratamientosByFecha.value.get(date) ?? [] })
  }
  for (let d = 1; d <= daysInMonth; d++) {
    const date = `${y}-${String(m + 1).padStart(2,'0')}-${String(d).padStart(2,'0')}`
    days.push({ date, day: d, current: true, today: date === hoy, items: tratamientosByFecha.value.get(date) ?? [] })
  }
  let next = 1
  while (days.length < 42) {
    const d    = new Date(y, m + 1, next++)
    const date = fechaIso(d)
    days.push({ date, day: d.getDate(), current: false, today: date === hoy, items: tratamientosByFecha.value.get(date) ?? [] })
  }
  return days
})

function prevMonth() {
  if (calMonth.value === 0) { calMonth.value = 11; calYear.value-- } else calMonth.value--
  selectedDate.value = null
}
function nextMonth() {
  if (calMonth.value === 11) { calMonth.value = 0; calYear.value++ } else calMonth.value++
  selectedDate.value = null
}
function goToday() {
  calYear.value = new Date().getFullYear(); calMonth.value = new Date().getMonth()
  selectedDate.value = fechaIso()
}
function toggleDate(date: string) { selectedDate.value = selectedDate.value === date ? null : date }

const selectedItems = computed(() =>
  selectedDate.value ? (tratamientosByFecha.value.get(selectedDate.value) ?? []) : []
)
function formatSelectedDate(date: string): string {
  const [y, m, d] = date.split('-')
  return `${Number(d)} de ${MESES_LARGO[Number(m) - 1]} de ${y}`
}

watch(vistaCalendario, (on) => {
  if (on && tratamientosFiltrados.value.length) {
    const last = tratamientosFiltrados.value[0]
    if (last) { const [y, m] = last.fecha.split('-'); calYear.value = Number(y); calMonth.value = Number(m) - 1 }
  }
})
</script>

<template>
  <div>

    <!-- ── Cabecera ──────────────────────────────────────────────────── -->
    <div class="flex items-center justify-between gap-3 mb-4">
      <div class="min-w-0">
        <h1 class="text-2xl font-bold text-ink tracking-tight">Tratamientos</h1>
        <p class="text-sm text-ink-muted mt-0.5">
          {{ tratamientosFiltrados.length }}
          {{ tratamientosFiltrados.length === 1 ? 'registro' : 'registros' }}
          <span v-if="hayFiltros" class="text-primary font-medium">· filtrado</span>
        </p>
      </div>
      <div class="flex items-center gap-2">
        <!-- Toggle vista desktop -->
        <div v-show="!enRecurrentes"
             class="hidden md:flex items-center rounded-[var(--radius-btn)] border border-border overflow-hidden">
          <button
            class="px-3 h-9 flex items-center gap-1.5 text-sm font-medium transition-colors"
            :class="!vistaCalendario ? 'bg-primary text-white' : 'text-ink-muted hover:bg-surface-subtle'"
            @click="vistaCalendario = false"
          >
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="w-3.5 h-3.5">
              <path d="M2 3.5A1.5 1.5 0 013.5 2h9A1.5 1.5 0 0114 3.5v9a1.5 1.5 0 01-1.5 1.5h-9A1.5 1.5 0 012 12.5v-9zm2 0v9h8v-9H4zM5 6.25a.75.75 0 01.75-.75h4.5a.75.75 0 010 1.5h-4.5A.75.75 0 015 6.25zm0 2.5a.75.75 0 01.75-.75h4.5a.75.75 0 010 1.5h-4.5A.75.75 0 015 8.75zm0 2.5a.75.75 0 01.75-.75h2.5a.75.75 0 010 1.5h-2.5a.75.75 0 01-.75-.75z"/>
            </svg>
            Lista
          </button>
          <button
            class="px-3 h-9 flex items-center gap-1.5 text-sm font-medium transition-colors border-l border-border"
            :class="vistaCalendario ? 'bg-primary text-white' : 'text-ink-muted hover:bg-surface-subtle'"
            @click="vistaCalendario = true"
          >
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="w-3.5 h-3.5">
              <path d="M5 .5a.5.5 0 01.5.5V2h5V1a.5.5 0 011 0v1h1.5A1.5 1.5 0 0114.5 4.5v9A1.5 1.5 0 0113 15H3a1.5 1.5 0 01-1.5-1.5v-9A1.5 1.5 0 013 3h1.5V1a.5.5 0 01.5-.5zM3 4.5a.5.5 0 00-.5.5v9a.5.5 0 00.5.5h10a.5.5 0 00.5-.5V7H2.5V5a.5.5 0 01.5-.5H3zm9.5 1.5H2.5V5a.5.5 0 01.5-.5h10a.5.5 0 01.5.5v1H12.5z"/>
            </svg>
            Calendario
          </button>
        </div>
        <button
          class="hidden md:flex items-center gap-2 px-4 h-10 flex-shrink-0
                 text-sm font-semibold text-white bg-primary hover:bg-primary-dark
                 rounded-[var(--radius-btn)] transition-colors"
          @click="enRecurrentes ? crearRecurrente() : abrirCrear()"
        >
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4">
            <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z"/>
          </svg>
          {{ enRecurrentes ? 'Nuevo recurrente' : 'Nuevo tratamiento' }}
        </button>
      </div>
    </div>

    <div class="grid grid-cols-2 gap-1 p-1 mb-4 max-w-xs mx-auto bg-surface border border-border rounded-[var(--radius-btn)]">
      <button type="button" class="py-1.5 text-sm font-semibold rounded-[var(--radius-btn)]"
              :class="!enRecurrentes ? 'bg-primary text-white' : 'text-ink-muted'"
              @click="cambiarPestana(false)">Historial</button>
      <button type="button" class="py-1.5 text-sm font-semibold rounded-[var(--radius-btn)]"
              :class="enRecurrentes ? 'bg-primary text-white' : 'text-ink-muted'"
              @click="cambiarPestana(true)">Recurrentes</button>
    </div>

    <ListaRecurrentes v-if="enRecurrentes" />

    <div v-show="!enRecurrentes">

    <!-- ── Filtros rediseñados ────────────────────────────────────────── -->
    <div class="mb-5 space-y-2">

      <!-- Fila 1: parcela + botón tipo + botón fechas + limpiar -->
      <div class="flex items-center gap-2">
        <!-- Parcela select compacto -->
        <AppSelect v-model="filtroParcela" label="Parcela" class="flex-1"
          :options="[{ value: '', label: 'Todas las parcelas' }, ...parcelasStore.parcelas.map(p => ({ value: p.id, label: p.nombre }))]" />

        <!-- Botón tipo (abre modal) -->
        <button
          class="flex-shrink-0 flex items-center gap-1.5 max-w-[9.5rem] px-3 py-2 text-sm font-medium
                 rounded-[var(--radius-input)] border transition-colors"
          :class="filtroTipo
            ? 'border-primary bg-primary-light text-primary-dark'
            : 'border-border-strong text-ink-muted hover:border-primary/40 bg-surface'"
          @click="showTipoFilter = true"
        >
          <span
            v-if="filtroTipo"
            class="w-2 h-2 rounded-full flex-shrink-0"
            :style="{ background: tipoMeta(filtroTipo).color }"
          ></span>
          <svg v-else xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="w-3.5 h-3.5 flex-shrink-0">
            <path fill-rule="evenodd" d="M1.5 2.5A.5.5 0 012 2h12a.5.5 0 01.4.8L10 8.4V13a.5.5 0 01-.777.416l-2-1.333A.5.5 0 017 11.667V8.4L1.6 2.8a.5.5 0 01-.1-.3z" clip-rule="evenodd"/>
          </svg>
          <span class="truncate" :class="filtroTipo ? '' : 'hidden sm:inline'">{{ filtroTipo ? tipoMeta(filtroTipo).label : 'Tipo' }}</span>
        </button>

        <!-- Botón fechas -->
        <button
          class="flex-shrink-0 flex items-center gap-1.5 px-3 py-2 text-sm font-medium
                 rounded-[var(--radius-input)] border transition-colors"
          :class="hayFiltroFechas
            ? 'border-primary bg-primary-light text-primary-dark'
            : 'border-border-strong text-ink-muted hover:border-primary/40 bg-surface'"
          @click="showFechas = !showFechas"
        >
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="w-3.5 h-3.5">
            <path d="M5 .5a.5.5 0 01.5.5V2h5V1a.5.5 0 011 0v1h1.5A1.5 1.5 0 0114.5 4.5v9A1.5 1.5 0 0113 15H3a1.5 1.5 0 01-1.5-1.5v-9A1.5 1.5 0 013 3h1.5V1a.5.5 0 01.5-.5zM3 4.5a.5.5 0 00-.5.5v9a.5.5 0 00.5.5h10a.5.5 0 00.5-.5V7H2.5V5a.5.5 0 01.5-.5H3zm9.5 1.5H2.5V5a.5.5 0 01.5-.5h10a.5.5 0 01.5.5v1H12.5z"/>
          </svg>
          <span class="hidden sm:inline">Fechas</span>
        </button>

        <!-- Limpiar -->
        <button
          v-if="hayFiltros"
          class="flex-shrink-0 w-8 h-9 flex items-center justify-center rounded-[var(--radius-input)]
                 border border-border-strong text-ink-subtle hover:border-danger hover:text-danger
                 bg-surface transition-colors"
          title="Limpiar filtros"
          @click="limpiarFiltros"
        >
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="w-3.5 h-3.5">
            <path d="M3.72 3.72a.75.75 0 011.06 0L8 6.94l3.22-3.22a.75.75 0 111.06 1.06L9.06 8l3.22 3.22a.75.75 0 11-1.06 1.06L8 9.06l-3.22 3.22a.75.75 0 01-1.06-1.06L6.94 8 3.72 4.78a.75.75 0 010-1.06z"/>
          </svg>
        </button>
      </div>

      <!-- Fechas (collapsible) -->
      <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="opacity-0 -translate-y-1"
        enter-to-class="opacity-100 translate-y-0"
        leave-active-class="transition duration-150 ease-in"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0 -translate-y-1"
      >
        <div v-if="showFechas" class="grid grid-cols-2 gap-2">
          <label class="flex flex-col gap-1">
            <span class="text-[11px] font-medium text-ink-subtle px-0.5">Desde</span>
            <input v-model="filtroDesde" type="date" :max="filtroHasta || undefined"
              class="w-full px-3 py-2 text-sm border border-border-strong rounded-[var(--radius-input)]
                     bg-surface text-ink focus:outline-none focus:border-primary focus:ring-0"/>
          </label>
          <label class="flex flex-col gap-1">
            <span class="text-[11px] font-medium text-ink-subtle px-0.5">Hasta</span>
            <input v-model="filtroHasta" type="date" :min="filtroDesde || undefined"
              class="w-full px-3 py-2 text-sm border border-border-strong rounded-[var(--radius-input)]
                     bg-surface text-ink focus:outline-none focus:border-primary focus:ring-0"/>
          </label>
        </div>
      </Transition>

      <!-- Toggle vista móvil (debajo de filtros) -->
      <div class="md:hidden flex items-center gap-2">
        <button
          class="px-3.5 py-1.5 text-xs font-semibold rounded-[var(--radius-btn)] border transition-colors"
          :class="!vistaCalendario
            ? 'bg-primary text-white border-primary shadow-sm'
            : 'bg-surface text-ink border-border-strong hover:border-primary/40'"
          @click="vistaCalendario = false"
        >Lista</button>
        <button
          class="px-3.5 py-1.5 text-xs font-semibold rounded-[var(--radius-btn)] border transition-colors"
          :class="vistaCalendario
            ? 'bg-primary text-white border-primary shadow-sm'
            : 'bg-surface text-ink border-border-strong hover:border-primary/40'"
          @click="vistaCalendario = true"
        >Calendario</button>
      </div>
    </div>

    <!-- ── Vista Calendario ───────────────────────────────────────────── -->
    <div v-if="vistaCalendario">
      <div class="flex items-center justify-between mb-3">
        <button class="w-8 h-8 flex items-center justify-center rounded-[var(--radius-btn)] text-ink-muted hover:bg-surface-subtle transition-colors" @click="prevMonth">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="w-4 h-4"><path fill-rule="evenodd" d="M9.78 4.22a.75.75 0 010 1.06L7.06 8l2.72 2.72a.75.75 0 11-1.06 1.06L5.47 8.53a.75.75 0 010-1.06l3.25-3.25a.75.75 0 011.06 0z" clip-rule="evenodd"/></svg>
        </button>
        <div class="flex items-center gap-2">
          <span class="text-base font-bold text-ink capitalize">{{ calMonthLabel }}</span>
          <button class="text-xs font-medium text-primary hover:underline" @click="goToday">Hoy</button>
        </div>
        <button class="w-8 h-8 flex items-center justify-center rounded-[var(--radius-btn)] text-ink-muted hover:bg-surface-subtle transition-colors" @click="nextMonth">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="w-4 h-4"><path fill-rule="evenodd" d="M6.22 4.22a.75.75 0 011.06 0l3.25 3.25a.75.75 0 010 1.06l-3.25 3.25a.75.75 0 01-1.06-1.06L8.94 8 6.22 5.28a.75.75 0 010-1.06z" clip-rule="evenodd"/></svg>
        </button>
      </div>

      <div class="bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden select-none" style="box-shadow: var(--shadow-card);">
        <div class="grid grid-cols-7 border-b border-border bg-surface-subtle">
          <div v-for="d in DIAS" :key="d" class="py-2 text-center text-[11px] font-bold text-ink-subtle uppercase tracking-wide">{{ d }}</div>
        </div>
        <div class="grid grid-cols-7 divide-x divide-y divide-border">
          <div
            v-for="day in calDays" :key="day.date"
            class="min-h-[52px] p-1.5 cursor-pointer transition-colors"
            :class="[!day.current ? 'bg-surface-subtle/50' : 'hover:bg-surface-subtle', day.date === selectedDate ? 'ring-2 ring-inset ring-primary bg-primary-light/40' : '']"
            @click="toggleDate(day.date)"
          >
            <span v-if="day.today" class="inline-flex w-5 h-5 items-center justify-center rounded-full bg-primary text-white text-[11px] font-bold leading-none">{{ day.day }}</span>
            <span v-else class="text-[11px] font-medium leading-none" :class="day.current ? 'text-ink' : 'text-ink-subtle opacity-40'">{{ day.day }}</span>
            <div v-if="day.items.length" class="flex flex-wrap gap-[2px] mt-1">
              <span v-for="(t, i) in day.items.slice(0,4)" :key="i" class="w-[7px] h-[7px] rounded-full flex-shrink-0" :style="{ background: t.tipo ? tipoMeta(t.tipo).color : '#94a3b8' }"></span>
              <span v-if="day.items.length > 4" class="text-[9px] font-bold text-ink-subtle leading-none self-center">+{{ day.items.length - 4 }}</span>
            </div>
          </div>
        </div>
      </div>

      <Transition enter-active-class="transition duration-200 ease-out" enter-from-class="opacity-0 -translate-y-2" enter-to-class="opacity-100 translate-y-0" leave-active-class="transition duration-150 ease-in" leave-from-class="opacity-100" leave-to-class="opacity-0">
        <div v-if="selectedDate" class="mt-4">
          <p class="text-xs font-semibold text-ink-subtle uppercase tracking-wider mb-2 px-0.5 capitalize">{{ formatSelectedDate(selectedDate) }}</p>
          <div v-if="selectedItems.length" class="space-y-2">
            <div v-for="t in selectedItems" :key="t.id"
              class="flex items-center gap-3 bg-surface rounded-[var(--radius-card)] border border-border px-4 py-3 cursor-pointer hover:border-primary/40 transition-colors"
              style="box-shadow: var(--shadow-card);" @click="abrirEditar(t)"
            >
              <div class="w-1 self-stretch rounded-full flex-shrink-0" :style="{ background: t.tipo ? tipoMeta(t.tipo).color : 'var(--color-border)' }"></div>
              <div class="flex-1 min-w-0">
                <p class="text-sm font-semibold text-ink truncate">{{ t.parcela?.nombre ?? '—' }}</p>
                <div class="flex items-center gap-2 mt-0.5">
                  <AppBadge v-if="t.tipo" :tipo="t.tipo" />
                  <span v-if="t.productos?.length" class="text-xs text-ink-subtle">{{ t.productos.map(p => p.nombre).join(', ') }}</span>
                </div>
              </div>
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="w-4 h-4 text-ink-subtle flex-shrink-0">
                <path fill-rule="evenodd" d="M6.22 4.22a.75.75 0 011.06 0l3.25 3.25a.75.75 0 010 1.06l-3.25 3.25a.75.75 0 01-1.06-1.06L8.94 8 6.22 5.28a.75.75 0 010-1.06z" clip-rule="evenodd"/>
              </svg>
            </div>
          </div>
          <div v-else class="text-sm text-ink-subtle text-center py-6 bg-surface rounded-[var(--radius-card)] border border-border">
            Sin tratamientos este día.
            <button class="ml-1 text-primary font-medium hover:underline" @click="abrirCrear">Añadir</button>
          </div>
        </div>
      </Transition>
    </div>

    <!-- ── Lista ──────────────────────────────────────────────────────── -->
    <template v-else>

      <!-- Shimmer -->
      <div v-if="tratamientosStore.loading" class="space-y-3">
        <div v-for="i in 4" :key="i" class="bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden flex" style="box-shadow: var(--shadow-card);">
          <div class="w-[62px] flex-shrink-0 skeleton" style="border-radius: 0;"></div>
          <div class="flex-1 p-4 space-y-2.5">
            <div class="flex gap-2"><div class="skeleton h-5 w-20 rounded-full"></div><div class="skeleton h-5 w-16 rounded-full"></div></div>
            <div class="skeleton h-4 w-1/2 rounded"></div>
            <div class="skeleton h-3 w-2/3 rounded"></div>
          </div>
        </div>
      </div>

      <!-- Error -->
      <div v-else-if="tratamientosStore.error" class="flex items-start gap-3 bg-danger-light border border-red-200 rounded-[var(--radius-card)] p-4 text-sm text-danger">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4 flex-shrink-0 mt-0.5"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-5a.75.75 0 01.75.75v4.5a.75.75 0 01-1.5 0v-4.5A.75.75 0 0110 5zm0 10a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/></svg>
        {{ tratamientosStore.error }}
      </div>

      <!-- ── Cards con agrupación por período ───────────────────────── -->
      <template v-else-if="tratamientosAgrupados.length">
        <div
          v-for="(grupo, gi) in tratamientosAgrupados"
          :key="grupo.label"
        >
          <!-- Cabecera de grupo -->
          <div
            class="flex items-center gap-3 mb-3"
            :class="gi > 0 ? 'mt-7' : 'mt-0'"
          >
            <span class="text-[11px] font-bold text-ink-subtle uppercase tracking-wider flex-shrink-0">
              {{ grupo.label }}
            </span>
            <div class="flex-1 h-px bg-border"></div>
            <span class="text-[11px] text-ink-subtle flex-shrink-0">{{ grupo.items.length }}</span>
          </div>

          <!-- Cards móvil -->
          <div class="md:hidden space-y-3">
            <SwipeToDelete
              v-for="(t, i) in grupo.items"
              :key="t.id"
              class="stagger-item"
              :style="{ '--i': Math.min(i, 7) }"
              @delete="handleDelete(t.id)"
            >
              <div
                class="flex border border-border overflow-hidden
                       cursor-pointer active:opacity-80 transition-opacity rounded-[var(--radius-card)]"
                :style="{ background: cardBg(t.tipo), boxShadow: 'var(--shadow-card)' }"
                @click="abrirEditar(t)"
              >
                <!-- Sello fecha -->
                <div
                  class="w-[62px] flex-shrink-0 flex flex-col items-center justify-center
                         gap-0 border-r border-border py-3 px-1"
                  :style="{ background: cardDateBg(t.tipo) }"
                >
                  <span class="text-[30px] font-extrabold leading-none tabular-nums" :style="{ color: cardAccent(t.tipo) }">{{ diaMes(t.fecha) }}</span>
                  <span class="text-[11px] font-bold uppercase tracking-widest mt-0.5" :style="{ color: cardAccent(t.tipo), opacity: '0.75' }">{{ mesAbrev(t.fecha) }}</span>
                  <span class="text-[10px] text-ink-subtle mt-1 font-medium">{{ anio(t.fecha) }}</span>
                </div>

                <!-- Contenido -->
                <div class="flex-1 min-w-0 flex flex-col">
                  <div class="flex items-start justify-between gap-2 px-3 pt-2.5 pb-2 border-b border-border">
                    <div class="min-w-0">
                      <p class="text-sm font-semibold text-ink leading-snug truncate">{{ t.parcela?.nombre ?? '—' }}</p>
                      <div class="flex flex-wrap gap-1 mt-1">
                        <AppBadge v-if="t.tipo" :tipo="t.tipo" />
                        <span v-if="t.recurrente_id" class="inline-flex items-center text-primary" title="Recurrente"><IconoRecurrente class="w-3.5 h-3.5" /></span>
                        <span v-if="t.recordatorio_activo && t.proxima_fecha"
                          class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold
                                 text-primary-dark bg-primary-light rounded-full ring-1 ring-inset ring-primary/20">
                          <svg viewBox="0 0 12 12" fill="currentColor" class="w-2.5 h-2.5"><path d="M6 1a4 4 0 0 0-4 4v2.586l-.586.586A.5.5 0 0 0 1.75 9h8.5a.5.5 0 0 0 .354-.854L10 7.586V5a4 4 0 0 0-4-4zM6 11a1.5 1.5 0 0 1-1.415-1h2.83A1.5 1.5 0 0 1 6 11z"/></svg>
                          {{ formatFechaAviso(t.proxima_fecha) }}
                        </span>
                      </div>
                    </div>
                    <div class="flex items-center gap-0.5 flex-shrink-0 mt-0.5">
                      <button class="w-7 h-7 flex items-center justify-center rounded-full transition-colors"
                        :class="t.recordatorio_activo ? 'text-primary bg-primary-light' : 'text-ink-subtle/50 hover:text-primary hover:bg-primary-light'"
                        v-if="!t.recurrente_id" @click.stop="abrirRecordatorio(t)">
                        <svg viewBox="0 0 16 16" fill="currentColor" class="w-3.5 h-3.5"><path d="M8 1a5 5 0 0 0-5 5v2.586l-.707.707A1 1 0 0 0 3 11h10a1 1 0 0 0 .707-1.707L13 8.586V6A5 5 0 0 0 8 1zM8 15a2 2 0 0 1-1.732-1h3.464A2 2 0 0 1 8 15z"/></svg>
                      </button>
                      <button class="w-7 h-7 flex items-center justify-center rounded-full text-ink-subtle/50 hover:text-primary hover:bg-primary-light transition-colors"
                        @click.stop="clonarTratamiento(t)">
                        <svg viewBox="0 0 16 16" fill="currentColor" class="w-3.5 h-3.5"><path d="M4 2a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V2z"/><path d="M2 5a2 2 0 0 1 2-2v1a1 1 0 0 0-1 1v9a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1h1a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5z"/></svg>
                      </button>
                      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="w-4 h-4 text-ink-subtle">
                        <path fill-rule="evenodd" d="M6.22 4.22a.75.75 0 011.06 0l3.25 3.25a.75.75 0 010 1.06l-3.25 3.25a.75.75 0 01-1.06-1.06L8.94 8 6.22 5.28a.75.75 0 010-1.06z" clip-rule="evenodd"/>
                      </svg>
                    </div>
                  </div>

                  <div v-if="hasBody(t)" class="px-3 py-2.5 space-y-2 flex-1">
                    <div v-if="t.productos?.length" class="space-y-0.5">
                      <div v-for="(prod, i) in t.productos" :key="i" class="flex items-baseline gap-1.5">
                        <span class="text-sm text-ink">{{ prod.nombre }}</span>
                        <span v-if="prod.dosis" class="text-xs text-ink-subtle">· {{ prod.dosis }}</span>
                      </div>
                    </div>
                    <div class="flex items-end justify-between gap-2">
                      <div class="flex flex-wrap gap-x-2 gap-y-0.5 text-xs text-ink-subtle">
                        <span v-if="t.responsable" class="text-ink-muted font-medium">{{ t.responsable }}</span>
                        <span v-if="t.tiempo_dedicado">Ded. {{ formatHoras(t.tiempo_dedicado) }}</span>
                      </div>
                      <span v-if="t.coste" class="text-sm font-bold text-ink flex-shrink-0">{{ t.coste }} €</span>
                    </div>
                  </div>
                </div>
              </div>
            </SwipeToDelete>
          </div>

          <!-- Cards desktop (rejilla) -->
          <div class="hidden md:grid grid-cols-2 xl:grid-cols-3 gap-3">
            <div
              v-for="(t, i) in grupo.items"
              :key="t.id"
              class="group relative flex border border-border overflow-hidden
                     cursor-pointer rounded-[var(--radius-card)] stagger-item
                     transition-all duration-150 hover:-translate-y-0.5 hover:border-primary-muted"
              :style="{ '--i': Math.min(i, 7), background: cardBg(t.tipo), boxShadow: 'var(--shadow-card)' }"
              @click="abrirEditar(t)"
            >
              <div class="w-[56px] flex-shrink-0 flex flex-col items-center justify-center border-r border-border py-3 px-1" :style="{ background: cardDateBg(t.tipo) }">
                <span class="text-[26px] font-extrabold leading-none tabular-nums" :style="{ color: cardAccent(t.tipo) }">{{ diaMes(t.fecha) }}</span>
                <span class="text-[10px] font-bold uppercase tracking-widest mt-0.5" :style="{ color: cardAccent(t.tipo), opacity: '0.75' }">{{ mesAbrev(t.fecha) }}</span>
                <span class="text-[9px] text-ink-subtle mt-1 font-medium">{{ anio(t.fecha) }}</span>
              </div>

              <div class="flex-1 min-w-0 flex flex-col">
                <div class="px-3 pt-2.5 pb-2 border-b border-border">
                  <p class="text-sm font-semibold text-ink leading-snug truncate pr-14">{{ t.parcela?.nombre ?? '—' }}</p>
                  <div class="flex flex-wrap gap-1 mt-1">
                    <AppBadge v-if="t.tipo" :tipo="t.tipo" />
                    <span v-if="t.recurrente_id" class="inline-flex items-center text-primary" title="Recurrente"><IconoRecurrente class="w-3.5 h-3.5" /></span>
                    <span v-if="t.recordatorio_activo && t.proxima_fecha"
                      class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold
                             text-primary-dark bg-primary-light rounded-full ring-1 ring-inset ring-primary/20">
                      <svg viewBox="0 0 12 12" fill="currentColor" class="w-2.5 h-2.5"><path d="M6 1a4 4 0 0 0-4 4v2.586l-.586.586A.5.5 0 0 0 1.75 9h8.5a.5.5 0 0 0 .354-.854L10 7.586V5a4 4 0 0 0-4-4zM6 11a1.5 1.5 0 0 1-1.415-1h2.83A1.5 1.5 0 0 1 6 11z"/></svg>
                      {{ formatFechaAviso(t.proxima_fecha) }}
                    </span>
                  </div>
                </div>
                <div v-if="hasBody(t)" class="px-3 py-2.5 space-y-2 flex-1">
                  <div v-if="t.productos?.length" class="space-y-0.5">
                    <div v-for="(prod, i) in t.productos" :key="i" class="flex items-baseline gap-1.5">
                      <span class="text-sm text-ink truncate">{{ prod.nombre }}</span>
                      <span v-if="prod.dosis" class="text-xs text-ink-subtle flex-shrink-0">· {{ prod.dosis }}</span>
                    </div>
                  </div>
                  <div class="flex items-end justify-between gap-2">
                    <div class="flex flex-wrap gap-x-2 gap-y-0.5 text-xs text-ink-subtle min-w-0">
                      <span v-if="t.responsable" class="text-ink-muted font-medium truncate">{{ t.responsable }}</span>
                      <span v-if="t.tiempo_dedicado">Ded. {{ formatHoras(t.tiempo_dedicado) }}</span>
                    </div>
                    <span v-if="t.coste" class="text-sm font-bold text-primary-dark flex-shrink-0">{{ t.coste }} €</span>
                  </div>
                </div>
              </div>

              <!-- Hover actions desktop -->
              <div class="absolute top-2 right-2 flex items-center gap-0.5 opacity-0 group-hover:opacity-100 transition-opacity">
                <button class="w-7 h-7 flex items-center justify-center rounded-[var(--radius-btn)] bg-surface/90 transition-colors"
                  :class="t.recordatorio_activo ? 'text-primary bg-primary-light/80' : 'text-ink-subtle hover:text-primary hover:bg-primary-light'"
                  v-if="!t.recurrente_id" @click.stop="abrirRecordatorio(t)">
                  <svg viewBox="0 0 16 16" fill="currentColor" class="w-3.5 h-3.5"><path d="M8 1a5 5 0 0 0-5 5v2.586l-.707.707A1 1 0 0 0 3 11h10a1 1 0 0 0 .707-1.707L13 8.586V6A5 5 0 0 0 8 1zM8 15a2 2 0 0 1-1.732-1h3.464A2 2 0 0 1 8 15z"/></svg>
                </button>
                <button class="w-7 h-7 flex items-center justify-center rounded-[var(--radius-btn)] bg-surface/90 text-ink-subtle hover:text-primary hover:bg-primary-light transition-colors" @click.stop="clonarTratamiento(t)">
                  <svg viewBox="0 0 16 16" fill="currentColor" class="w-3.5 h-3.5"><path d="M4 2a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V2z"/><path d="M2 5a2 2 0 0 1 2-2v1a1 1 0 0 0-1 1v9a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1h1a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5z"/></svg>
                </button>
                <button class="w-7 h-7 flex items-center justify-center rounded-[var(--radius-btn)] bg-surface/90 text-ink-subtle hover:text-primary hover:bg-primary-light transition-colors" @click.stop="abrirEditar(t)">
                  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="w-3.5 h-3.5"><path d="M13.488 2.513a1.75 1.75 0 00-2.475 0L6.75 6.774a2.75 2.75 0 00-.596.892l-.79 2.291a.75.75 0 00.95.95l2.291-.79a2.75 2.75 0 00.892-.596l4.261-4.263a1.75 1.75 0 000-2.475zM4.75 13.25a.75.75 0 000 1.5h6.5a.75.75 0 000-1.5h-6.5z"/></svg>
                </button>
                <button class="w-7 h-7 flex items-center justify-center rounded-[var(--radius-btn)] bg-surface/90 text-ink-subtle hover:text-danger hover:bg-danger-light transition-colors" @click.stop="handleDelete(t.id)">
                  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="w-3.5 h-3.5"><path fill-rule="evenodd" d="M5 3.25V4H2.75a.75.75 0 000 1.5h.3l.815 8.15A1.5 1.5 0 005.357 15h5.285a1.5 1.5 0 001.493-1.35l.815-8.15h.3a.75.75 0 000-1.5H11v-.75A2.25 2.25 0 008.75 1h-1.5A2.25 2.25 0 005 3.25zm2.25-.75a.75.75 0 00-.75.75V4h3v-.75a.75.75 0 00-.75-.75h-1.5zM6.05 6a.75.75 0 01.787.713l.275 5.5a.75.75 0 01-1.498.075l-.275-5.5A.75.75 0 016.05 6zm3.9 0a.75.75 0 01.712.787l-.275 5.5a.75.75 0 01-1.498-.075l.275-5.5a.75.75 0 01.786-.711z" clip-rule="evenodd"/></svg>
                </button>
              </div>
            </div>
          </div>
        </div>
      </template>

      <!-- Estado vacío -->
      <AppEmptyState
        v-else-if="!tratamientosStore.loading"
        icon="tratamientos"
        title="Sin tratamientos"
        :description="hayFiltros ? 'No hay resultados con los filtros actuales.' : 'Registra el primer tratamiento de la temporada.'"
      >
        <button v-if="hayFiltros"
          class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-ink-muted bg-surface border border-border-strong hover:border-primary hover:text-primary rounded-[var(--radius-btn)] transition-colors"
          @click="limpiarFiltros">Limpiar filtros</button>
        <button v-else
          class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-white bg-primary hover:bg-primary-dark rounded-[var(--radius-btn)] transition-colors"
          @click="quickSheet = true">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4"><path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z"/></svg>
          Añadir primero
        </button>
      </AppEmptyState>

    </template>

    </div>

    <!-- ── FAB móvil — abre el sheet rápido ──────────────────────────── -->
    <button
      class="md:hidden fixed bottom-24 right-4 z-30
             w-14 h-14 rounded-full bg-primary text-white
             flex items-center justify-center
             shadow-[0_4px_20px_rgba(74,104,53,0.4)]
             hover:bg-primary-dark active:scale-95 hover:scale-110 transition-all"
      style="transition-timing-function: cubic-bezier(0.34,1.56,0.64,1); transition-duration: 200ms;"
      :aria-label="enRecurrentes ? 'Nuevo recurrente' : 'Nuevo tratamiento'"
      @click="enRecurrentes ? crearRecurrente() : (quickSheet = true)"
    >
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-6 h-6">
        <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z"/>
      </svg>
    </button>

    <!-- Quick sheet registro rápido -->
    <QuickTratamientoSheet v-if="quickSheet" @close="quickSheet = false" />

    <!-- Diálogo recordatorio -->
    <RecordatorioDialog
      v-if="recordatorioPara"
      :tipo="recordatorioPara.tipo"
      :fecha-actual="recordatorioPara.proxima_fecha ?? null"
      @confirm="onRecordatorioConfirm"
      @clear="onRecordatorioClear"
      @skip="onRecordatorioSkip"
    />

    <!-- Filtro por tipo -->
    <TipoFilterModal
      v-if="showTipoFilter"
      :opciones="tipoOpciones"
      :seleccionado="filtroTipo"
      @select="seleccionarTipoFiltro"
      @close="showTipoFilter = false"
    />
  </div>
</template>
