<script setup lang="ts">
import { computed } from 'vue'
import AppBadge from '@/components/ui/AppBadge.vue'
import IconoRecurrente from './IconoRecurrente.vue'
import { useTipoTratamientoMeta, hexToRgba } from '@/composables/useTipoTratamientoMeta'
import { formatFecha, diasHasta, estaAplazado, cuandoAviso } from '@/utils/fecha'
import type { Recurrente } from '@/types/recurrente'

const props = defineProps<{ recurrente: Recurrente }>()
const emit  = defineEmits<{ abrir: []; responder: [] }>()

const MESES = ['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic']

const { meta } = useTipoTratamientoMeta()
const color = computed(() => meta(props.recurrente.plantilla.tipo).color)

// El sello de la izquierda muestra cuándo toca
const fecha = computed(() => {
  const [anio, mes, dia] = props.recurrente.proxima_fecha.split('-')
  return { anio, mes: MESES[Number(mes) - 1], dia }
})

const dias = computed(() => diasHasta(props.recurrente.proxima_fecha))
const atrasado = computed(() => props.recurrente.activo && dias.value < 0)

const etiqueta = computed(() => {
  if (!props.recurrente.activo) return 'bg-ink-muted text-white'
  if (aplazado.value) return 'bg-accent-light text-accent ring-1 ring-inset ring-accent/40'
  if (dias.value < 0) return 'bg-danger text-white'
  if (dias.value === 0) return 'bg-accent text-white'
  return 'bg-primary-light text-primary-dark ring-1 ring-inset ring-primary/30'
})

const estado = computed(() => {
  if (!props.recurrente.activo) return 'Finalizado'
  if (dias.value < 0) return `Atrasado ${-dias.value} ${dias.value === -1 ? 'día' : 'días'}`
  if (dias.value === 0) return 'Toca hoy'
  return `Toca en ${dias.value} ${dias.value === 1 ? 'día' : 'días'}`
})

const aplazado = computed(() =>
  props.recurrente.activo
  && estaAplazado(props.recurrente))
</script>

<template>
  <div class="flex border overflow-hidden cursor-pointer rounded-[var(--radius-card)]
              transition-all duration-150 hover:-translate-y-0.5"
       :class="[atrasado && !aplazado ? 'border-danger' : aplazado ? 'border-accent' : 'border-border',
                !recurrente.activo && 'opacity-70 grayscale']"
       :style="{
         background: `linear-gradient(90deg, ${hexToRgba(color, 0.055)} 0%, transparent 55%), var(--color-surface)`,
         boxShadow: 'var(--shadow-card)',
       }"
       role="button" tabindex="0" @click="emit('abrir')" @keydown.enter="emit('abrir')">
    <div class="w-[62px] flex-shrink-0 flex flex-col items-center justify-center border-r border-border py-3 px-1"
         :style="{ background: hexToRgba(color, 0.11) }">
      <span class="text-[28px] font-extrabold leading-none tabular-nums" :style="{ color }">{{ fecha.dia }}</span>
      <span class="text-[11px] font-bold uppercase tracking-widest mt-0.5" :style="{ color, opacity: '0.75' }">{{ fecha.mes }}</span>
      <span class="text-[10px] text-ink-subtle mt-1 font-medium">{{ fecha.anio }}</span>
    </div>

    <div class="flex-1 min-w-0 flex flex-col">
      <div class="px-3 pt-2.5 pb-2 border-b border-border">
        <p class="text-sm font-semibold text-ink leading-snug truncate">{{ recurrente.parcela?.nombre ?? '—' }}</p>
        <div class="flex flex-wrap items-center gap-1.5 mt-1">
          <AppBadge v-if="recurrente.plantilla.tipo" :tipo="recurrente.plantilla.tipo" />
          <span class="inline-flex items-center gap-1 text-[11px] text-ink-subtle">
            <IconoRecurrente class="w-3 h-3" /> Cada {{ recurrente.cada_dias }} días
          </span>
        </div>
      </div>

      <div class="px-3 py-2.5 flex-1 flex flex-col justify-between gap-2">
        <div>
          <p v-for="(p, i) in recurrente.plantilla.productos ?? []" :key="i" class="text-sm text-ink truncate">
            {{ p.nombre }}<span v-if="p.dosis" class="text-xs text-ink-subtle"> · {{ p.dosis }}</span>
          </p>
          <p v-if="recurrente.ultima_fecha" class="text-xs text-ink-subtle mt-0.5">
            Último: {{ formatFecha(recurrente.ultima_fecha) }}
          </p>
        </div>

        <!-- A todo el ancho y en tono suave: junto al botón se partía en dos líneas -->
        <p v-if="aplazado"
           class="flex items-center gap-2 rounded-[var(--radius-btn)] bg-accent-light px-2.5 py-1.5 text-xs text-accent">
          <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
               stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="9" />
            <path d="M12 7v5l3 2" />
          </svg>
          <span><strong class="font-bold">Aplazado</strong> · te aviso {{ cuandoAviso(recurrente.aviso_desde) }}</span>
        </p>

        <div class="flex items-center justify-between gap-2">
          <span class="px-2.5 py-1 rounded-full text-xs font-bold" :class="etiqueta">{{ estado }}</span>
          <button v-if="recurrente.activo" type="button"
                  class="flex-shrink-0 h-9 px-4 text-sm font-semibold text-white bg-primary rounded-[var(--radius-btn)]"
                  @click.stop="emit('responder')">Hecho</button>
        </div>
      </div>
    </div>
  </div>
</template>
