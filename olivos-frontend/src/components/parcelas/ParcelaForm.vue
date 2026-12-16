<script setup lang="ts">
import { ref, reactive, watch } from 'vue'
import ParcelaMap from '@/components/parcelas/ParcelaMap.vue'
import type { DireccionInfo } from '@/components/parcelas/ParcelaMap.vue'
import type { Parcela, ParcelaForm } from '@/types/parcela'

const props = defineProps<{ parcela?: Parcela | null }>()

const emit = defineEmits<{
  submit: [form: ParcelaForm]
  cancel: []
}>()

const form = reactive<ParcelaForm>({
  nombre:          '',
  descripcion:     null,
  hectareas:       null,
  fanegas:         null,
  tipo_tierra:     null,
  anio_plantacion: null,
  latitud:         null,
  longitud:        null,
  via:             null,
  localidad:       null,
  municipio:       null,
  provincia:       null,
  codigo_postal:   null,
  perimetro:       null,
})

watch(
  () => props.parcela,
  (v) => {
    form.nombre          = v?.nombre          ?? ''
    form.descripcion     = v?.descripcion     ?? null
    form.hectareas       = v?.hectareas       ?? null
    form.fanegas         = v?.fanegas         ?? null
    form.tipo_tierra     = v?.tipo_tierra     ?? null
    form.anio_plantacion = v?.anio_plantacion ?? null
    form.latitud         = v?.latitud         ?? null
    form.longitud        = v?.longitud        ?? null
    form.via             = v?.via             ?? null
    form.localidad       = v?.localidad       ?? null
    form.municipio       = v?.municipio       ?? null
    form.provincia       = v?.provincia       ?? null
    form.codigo_postal   = v?.codigo_postal   ?? null
    form.perimetro       = v?.perimetro       ?? null
  },
  { immediate: true }
)

function onPolygon(coords: [number, number][] | null) {
  form.perimetro = coords
}

function onMapPick(lat: number, lng: number, direccion: DireccionInfo) {
  form.latitud       = Math.round(lat * 1e7) / 1e7
  form.longitud      = Math.round(lng * 1e7) / 1e7
  form.via           = direccion.via
  form.localidad     = direccion.localidad
  form.municipio     = direccion.municipio
  form.provincia     = direccion.provincia
  form.codigo_postal = direccion.codigo_postal
}

const nombreError = ref('')

function onSubmit() {
  if (!form.nombre.trim()) {
    nombreError.value = 'El nombre es obligatorio.'
    return
  }
  nombreError.value = ''
  emit('submit', { ...form })
}

defineExpose({ submit: onSubmit })

const inputCls = `w-full border border-border rounded-[var(--radius-input)] px-3 py-2.5
  text-sm text-ink bg-surface placeholder:text-ink-subtle
  focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition-colors`

const sectionStyle = `background: linear-gradient(135deg, var(--color-primary-dark) 0%, var(--color-primary) 100%);`
</script>

<template>
  <form class="space-y-4 pb-8 pt-2" @submit.prevent="onSubmit">

    <!-- ── 1. Identificación ──────────────────────────────────────── -->
    <section class="bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden"
             style="box-shadow: var(--shadow-card);">
      <div class="flex items-center gap-2.5 px-5 py-3 border-b border-white/20" :style="sectionStyle">
        <div class="w-1 h-4 rounded-full bg-white/50 flex-shrink-0"></div>
        <h2 class="text-xs font-bold text-white uppercase tracking-wider">Identificación</h2>
      </div>
      <div class="p-5 space-y-4">
        <div>
          <label class="block text-sm font-medium text-ink-muted mb-1.5">
            Nombre <span class="text-danger">*</span>
          </label>
          <input
            v-model="form.nombre"
            type="text"
            placeholder="Ej: Parcela Norte, El Cerro…"
            :class="[inputCls, nombreError ? '!border-danger !ring-danger/20' : '']"
            @input="nombreError = ''"
          />
          <p v-if="nombreError" class="mt-1 text-xs text-danger">{{ nombreError }}</p>
        </div>
        <div>
          <label class="block text-sm font-medium text-ink-muted mb-1.5">Descripción</label>
          <textarea
            v-model="form.descripcion"
            rows="2"
            placeholder="Observaciones generales…"
            :class="inputCls + ' resize-none'"
          />
        </div>
      </div>
    </section>

    <!-- ── 2. Superficie y suelo ──────────────────────────────────── -->
    <section class="bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden"
             style="box-shadow: var(--shadow-card);">
      <div class="flex items-center gap-2.5 px-5 py-3 border-b border-white/20" :style="sectionStyle">
        <div class="w-1 h-4 rounded-full bg-white/50 flex-shrink-0"></div>
        <h2 class="text-xs font-bold text-white uppercase tracking-wider">Superficie y suelo</h2>
      </div>
      <div class="p-5 grid grid-cols-2 gap-4">
        <div>
          <label class="block text-sm font-medium text-ink-muted mb-1.5">Hectáreas</label>
          <input
            v-model.number="form.hectareas"
            type="number" step="0.01" min="0" placeholder="0.00"
            :class="inputCls"
          />
        </div>
        <div>
          <label class="block text-sm font-medium text-ink-muted mb-1.5">Fanegas</label>
          <input
            v-model.number="form.fanegas"
            type="number" step="0.01" min="0" placeholder="0.00"
            :class="inputCls"
          />
        </div>
        <div>
          <label class="block text-sm font-medium text-ink-muted mb-1.5">Tipo de tierra</label>
          <input
            v-model="form.tipo_tierra"
            type="text" placeholder="Ej: Arcillosa, Calcárea…"
            :class="inputCls"
          />
        </div>
        <div>
          <label class="block text-sm font-medium text-ink-muted mb-1.5">Año plantación</label>
          <input
            v-model.number="form.anio_plantacion"
            type="number" min="1800" :max="new Date().getFullYear()" placeholder="Ej: 1965"
            :class="inputCls"
          />
        </div>
      </div>
    </section>

    <!-- ── 3. Ubicación ───────────────────────────────────────────── -->
    <section class="bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden"
             style="box-shadow: var(--shadow-card);">
      <div class="flex items-center gap-2.5 px-5 py-3 border-b border-white/20" :style="sectionStyle">
        <div class="w-1 h-4 rounded-full bg-white/50 flex-shrink-0"></div>
        <h2 class="text-xs font-bold text-white uppercase tracking-wider">Ubicación</h2>
      </div>
      <div class="p-5 space-y-4">
        <p class="text-xs text-ink-subtle -mt-1">
          Toca en el mapa o busca para fijar la ubicación. La dirección se rellena automáticamente.
        </p>
        <div class="h-52 rounded-[var(--radius-card)] overflow-hidden border border-border">
          <ParcelaMap
            :lat="form.latitud"
            :lng="form.longitud"
            :nombre="form.nombre"
            :perimetro="form.perimetro"
            :editable="true"
            @pick="onMapPick"
            @polygon="onPolygon"
          />
        </div>
        <div class="space-y-3">
          <div>
            <label class="block text-sm font-medium text-ink-muted mb-1.5">Vía / Camino</label>
            <input v-model="form.via" type="text" placeholder="Camino de la Sierra…" :class="inputCls" />
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-sm font-medium text-ink-muted mb-1.5">Localidad</label>
              <input v-model="form.localidad" type="text" placeholder="Aldea, pedanía…" :class="inputCls" />
            </div>
            <div>
              <label class="block text-sm font-medium text-ink-muted mb-1.5">Municipio</label>
              <input v-model="form.municipio" type="text" placeholder="Municipio" :class="inputCls" />
            </div>
            <div>
              <label class="block text-sm font-medium text-ink-muted mb-1.5">Provincia</label>
              <input v-model="form.provincia" type="text" placeholder="Jaén, Córdoba…" :class="inputCls" />
            </div>
            <div>
              <label class="block text-sm font-medium text-ink-muted mb-1.5">Código postal</label>
              <input v-model="form.codigo_postal" type="text" placeholder="23600" :class="inputCls" />
            </div>
          </div>
        </div>
      </div>
    </section>

  </form>
</template>
