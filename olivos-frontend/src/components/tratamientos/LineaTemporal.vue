<script setup lang="ts">
import AppSelect from '@/components/ui/AppSelect.vue'
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import AppBadge from '@/components/ui/AppBadge.vue'
import { useTipoTratamientoMeta } from '@/composables/useTipoTratamientoMeta'
import { formatFecha } from '@/utils/fecha'
import type { Tratamiento } from '@/types/tratamiento'

const props = defineProps<{
  tratamientos: Tratamiento[]
  mostrarParcela?: boolean
}>()

const router = useRouter()
const { meta } = useTipoTratamientoMeta()

const MESES = ['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre']

const opcionesMes = [
  { value: '', label: 'Mes' },
  ...MESES.map((m, i) => ({ value: String(i + 1).padStart(2, '0'), label: m })),
]

const anio = ref('')
const mes  = ref('')
const tipo = ref('')

const anios = computed(() => [...new Set(props.tratamientos.map(t => t.fecha.slice(0, 4)))].sort().reverse())
const tipos = computed(() => [...new Set(props.tratamientos.flatMap(t => t.tipo ? [t.tipo] : []))].sort())

const filtrados = computed(() => props.tratamientos
  .filter(t => (!anio.value || t.fecha.startsWith(anio.value))
    && (!mes.value || t.fecha.slice(5, 7) === mes.value)
    && (!tipo.value || t.tipo === tipo.value))
  .sort((a, b) => b.fecha.localeCompare(a.fecha)))

const horas = computed(() => filtrados.value.reduce((s, t) => s + (t.tiempo_dedicado ?? 0), 0))
const coste = computed(() => filtrados.value.reduce((s, t) => s + Number(t.coste ?? 0), 0))

/** Agrupados por mes, del más reciente al más antiguo. */
const grupos = computed(() => {
  const res: { clave: string; titulo: string; items: Tratamiento[] }[] = []
  for (const t of filtrados.value) {
    const clave = t.fecha.slice(0, 7)
    let grupo = res[res.length - 1]
    if (grupo?.clave !== clave) {
      grupo = { clave, titulo: `${MESES[Number(clave.slice(5)) - 1]} ${clave.slice(0, 4)}`, items: [] }
      res.push(grupo)
    }
    grupo.items.push(t)
  }
  return res
})

</script>

<template>
  <div>
    <div class="grid grid-cols-3 gap-2 mb-3">
      <AppSelect v-model="anio" label="Año" :options="[{ value: '', label: 'Año' }, ...anios.map(a => ({ value: a, label: a }))]" />
      <AppSelect v-model="mes" label="Mes" :options="opcionesMes" />
      <AppSelect v-model="tipo" label="Tipo" :options="[{ value: '', label: 'Tipo' }, ...tipos.map(t => ({ value: t, label: meta(t).label }))]" />
    </div>

    <p class="text-sm text-ink-muted mb-5">
      <strong class="text-ink">{{ filtrados.length }}</strong> {{ filtrados.length === 1 ? 'vez' : 'veces' }}
      <span v-if="horas"> · {{ horas }} h</span>
      <span v-if="coste"> · {{ coste.toLocaleString('es-ES', { maximumFractionDigits: 2 }) }} €</span>
    </p>

    <p v-if="!filtrados.length" class="text-sm text-ink-subtle text-center py-10">
      No hay tratamientos en este periodo.
    </p>

    <section v-for="g in grupos" :key="g.clave" class="mb-2">
      <h2 class="text-xs font-bold uppercase tracking-widest text-ink-subtle mb-3">{{ g.titulo }}</h2>
      <ol class="relative ml-2 border-l-2 border-border">
        <li v-for="t in g.items" :key="t.id" class="relative pl-5 pb-4">
          <span class="absolute -left-[7px] top-4 w-3 h-3 rounded-full ring-4 ring-surface-subtle"
                :style="{ background: meta(t.tipo).color }"></span>
          <button type="button"
                  class="w-full text-left bg-surface border border-border rounded-[var(--radius-card)] px-4 py-3
                         hover:border-primary/40 transition-colors"
                  style="box-shadow: var(--shadow-card);"
                  @click="router.push({ name: 'tratamiento-editar', params: { id: t.id } })">
            <span class="flex items-center justify-between gap-2">
              <span class="text-sm font-bold text-ink">{{ formatFecha(t.fecha) }}</span>
              <AppBadge v-if="t.tipo" :tipo="t.tipo" />
            </span>
            <span v-if="mostrarParcela" class="block text-sm text-ink mt-1">{{ t.parcela?.nombre }}</span>
            <span v-if="t.fecha_prevista && t.fecha_prevista !== t.fecha" class="block text-xs text-ink-subtle mt-1">
              Tocaba el {{ formatFecha(t.fecha_prevista) }}
            </span>
            <span v-for="(p, i) in t.productos" :key="i" class="block text-sm text-ink-muted mt-1">
              {{ p.nombre }}<span v-if="p.dosis"> · {{ p.dosis }}</span>
            </span>
            <span v-if="t.responsable || t.tiempo_dedicado || t.coste" class="block text-xs text-ink-subtle mt-1.5">
              {{ [t.responsable, t.tiempo_dedicado ? `${t.tiempo_dedicado} h` : null, t.coste ? `${t.coste} €` : null].filter(Boolean).join(' · ') }}
            </span>
            <span v-if="t.notas" class="block text-xs text-ink-muted mt-1.5 whitespace-pre-line">{{ t.notas }}</span>
          </button>
        </li>
      </ol>
    </section>
  </div>
</template>
