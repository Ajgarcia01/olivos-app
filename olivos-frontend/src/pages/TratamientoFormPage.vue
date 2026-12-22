<script setup lang="ts">
import AppSelect from '@/components/ui/AppSelect.vue'
import { ref, reactive, onMounted, onUnmounted, computed, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useTratamientosStore }     from '@/stores/tratamientos'
import { useParcelasStore }         from '@/stores/parcelas'
import { useProductosStore }        from '@/stores/productos'
import { useTiposTratamientoStore } from '@/stores/tiposTratamiento'
import { useResponsablesStore }     from '@/stores/responsables'
import { useRecurrentesStore }      from '@/stores/recurrentes'
import { tratamientoService }   from '@/services/tratamientoService'
import type { Tratamiento, TratamientoForm } from '@/types/tratamiento'
import type { Producto as ProductoCatalogo } from '@/types/producto'
import { usePageHeader }        from '@/composables/usePageHeader'
import { useToast }             from '@/composables/useToast'
import { fechaIso } from '@/utils/fecha'
import { useHaptic }            from '@/composables/useHaptic'
import { useTipoTratamientoMeta, esTipoFijo, hexToRgba } from '@/composables/useTipoTratamientoMeta'
import SugerirRecurrente        from '@/components/tratamientos/SugerirRecurrente.vue'
import ProductoPickerModal      from '@/components/tratamientos/ProductoPickerModal.vue'
import PromptModal              from '@/components/ui/PromptModal.vue'

const { show: toast } = useToast()
const { tap: hapticTap } = useHaptic()

const route              = useRoute()
const router              = useRouter()
const store               = useTratamientosStore()
const parcelasStore       = useParcelasStore()
const productosStore      = useProductosStore()
const tiposStore          = useTiposTratamientoStore()
const responsablesStore   = useResponsablesStore()
const recurrentesStore    = useRecurrentesStore()

// Los recurrentes tienen su propia alta con el mismo formulario
const esRecurrente = computed(() => route.name === 'recurrente-nuevo')
const cadaDias     = ref(20)
const { meta: tipoMeta } = useTipoTratamientoMeta()

const isEditing  = computed(() => !!route.params['id'])
const isCloning  = computed(() => !isEditing.value && !!route.query['clonar'])
const pageTitle  = computed(() => {
  if (route.name === 'recurrente-nuevo') return 'Nuevo recurrente'
  if (isEditing.value) return 'Editar tratamiento'
  if (isCloning.value) return 'Duplicar tratamiento'
  return 'Nuevo tratamiento'
})
// Empieza cargando al editar o copiar, para no enseñar antes el formulario vacío
const loading   = ref(!!route.params['id'] || !!route.query['clonar'])
const saving    = ref(false)
const tipoError = ref(false)
const showNotas = ref(false)

const errors = reactive({
  cada_dias:  '',
  parcela_id: '',
  fecha:      '',
})

const { setHeader, setSaving, clearHeader } = usePageHeader()

// Sugerencia al guardar un tratamiento nuevo: se pregunta una sola vez
const sugerirPara     = ref<Tratamiento | null>(null)

const form = reactive<TratamientoForm>({
  parcela_id:          null,
  tipo:                null,
  productos:           [],
  fecha:               fechaIso(),
  coste:               null,
  notas:               null,
  responsable:         null,
  tiempo_dedicado:     null,
  recordatorio_activo: false,
  frecuencia:          null,
  proxima_fecha:       null,
  avisar_dia_antes:    true,
})

// ── Productos añadidos al tratamiento (catálogo + personalizados) ────────────
const showProductoPicker = ref(false)

function abrirPickerProducto() {
  showProductoPicker.value = true
}

function seleccionarProductoCatalogo(p: ProductoCatalogo) {
  hapticTap()
  form.productos.push({ nombre: p.nombre, dosis: null, producto_id: p.id })
  showProductoPicker.value = false
}

function addCustomProducto() {
  form.productos.push({ nombre: '', dosis: null, producto_id: null })
}

function removeProductoAt(idx: number) {
  form.productos.splice(idx, 1)
}

const idsProductosSeleccionados = computed(() =>
  form.productos.map(p => p.producto_id).filter((id): id is number => id != null)
)

// ── Tipos de tratamiento: añadir uno nuevo sin salir del formulario ──────────
const showAddTipo    = ref(false)
const addTipoModalRef = ref<InstanceType<typeof PromptModal> | null>(null)

function abrirAddTipo() {
  showAddTipo.value = true
}

async function guardarNuevoTipo(nombreEscrito: string) {
  const nombre = nombreEscrito.toLowerCase()
  if (tiposStore.tipos.some(t => t.nombre === nombre)) {
    addTipoModalRef.value?.setError('Ese tipo ya existe.')
    return
  }
  try {
    const creado = await tiposStore.create({ nombre })
    form.tipo         = creado.nombre
    tipoError.value   = false
    showAddTipo.value = false
  } catch {
    addTipoModalRef.value?.setError('No se pudo crear el tipo.')
  }
}

async function eliminarTipoCustom(id: number, nombre: string) {
  try {
    await tiposStore.remove(id)
    if (form.tipo === nombre) form.tipo = null
  } catch {
    // El aviso lo muestra el interceptor de api.ts
  }
}

// ── Responsable: seleccionable del catálogo, con opción de añadir uno nuevo ──
const showAddResponsable = ref(false)
const addResponsableModalRef = ref<InstanceType<typeof PromptModal> | null>(null)

// Si el tratamiento ya tiene un responsable que no está en el catálogo
// (dato antiguo en texto libre), se muestra igualmente como opción seleccionada.
const responsableOpciones = computed(() => {
  const nombres = responsablesStore.responsables.map(r => r.nombre)
  if (form.responsable && !nombres.includes(form.responsable)) {
    return [...responsablesStore.responsables, { id: -1, nombre: form.responsable }]
  }
  return responsablesStore.responsables
})

function onResponsableChange(valor: string) {
  if (valor === '__nuevo__') {
    showAddResponsable.value = true
    return
  }
  form.responsable = valor || null
}

async function guardarNuevoResponsable(nombreEscrito: string) {
  if (responsablesStore.responsables.some(r => r.nombre.toLowerCase() === nombreEscrito.toLowerCase())) {
    addResponsableModalRef.value?.setError('Ese responsable ya existe.')
    return
  }
  try {
    const creado = await responsablesStore.create({ nombre: nombreEscrito })
    form.responsable          = creado.nombre
    showAddResponsable.value  = false
  } catch {
    addResponsableModalRef.value?.setError('No se pudo crear el responsable.')
  }
}

onMounted(async () => {
  setHeader({
    title:  pageTitle.value,
    saving: false,
    onBack: () => router.push({ name: 'tratamientos', query: esRecurrente.value ? { tab: 'recurrentes' } : {} }),
    onSave: handleSubmit,
  })

  await Promise.all([
    parcelasStore.fetchAll(),
    productosStore.fetchAll(),
    tiposStore.fetchAll(),
    responsablesStore.fetchAll(),
  ])

  // Duplicar tratamiento existente — copia todo tal cual
  if (isCloning.value) {
    const clonarId = Number(route.query['clonar'])
    loading.value = true
    try {
      const res = await tratamientoService.getOne(clonarId)
      const t   = res.data
      form.parcela_id      = t.parcela_id
      form.tipo            = t.tipo ?? null
      form.productos       = t.productos?.length ? t.productos.map(p => ({ ...p })) : []
      form.fecha           = fechaIso()
      form.coste           = t.coste != null ? Number(t.coste) : null
      form.notas           = t.notas
      form.responsable     = t.responsable
      form.tiempo_dedicado = t.tiempo_dedicado
      if (t.notas) showNotas.value = true
    } finally {
      loading.value = false
    }
    return
  }

  if (!isEditing.value) return

  loading.value = true
  try {
    const id  = Number(route.params['id'])
    const res = await tratamientoService.getOne(id)
    const t   = res.data
    form.parcela_id      = t.parcela_id
    form.tipo            = t.tipo ?? null
    form.productos       = t.productos?.length ? t.productos.map(p => ({ ...p })) : []
    form.fecha           = t.fecha
    form.coste           = t.coste != null ? Number(t.coste) : null
    form.notas           = t.notas
    form.responsable     = t.responsable
    form.tiempo_dedicado = t.tiempo_dedicado
    if (t.notas) showNotas.value = true
  } finally {
    loading.value = false
  }
})

function step(field: 'tiempo_dedicado', delta: number) {
  const current = form[field] ?? 0
  const next    = Math.round((current + delta) * 4) / 4
  form[field]   = Math.max(0, next)
}

function validate(): boolean {
  errors.parcela_id = form.parcela_id ? '' : 'Selecciona una parcela.'
  errors.fecha      = form.fecha ? '' : 'Indica la fecha.'
  tipoError.value   = !form.tipo
  const diasMal = esRecurrente.value && !(cadaDias.value >= 1 && cadaDias.value <= 365)
  errors.cada_dias = diasMal ? 'Indica entre 1 y 365 días.' : ''
  return !errors.parcela_id && !errors.fecha && !tipoError.value && !diasMal
}

async function handleSubmit() {
  if (!validate()) {
    toast('Revisa los campos obligatorios', 'error')
    return
  }
  saving.value = true

  // Enviamos solo los campos del tratamiento, no los de recordatorio
  const { recordatorio_activo: _r, frecuencia: _f, proxima_fecha: _p, avisar_dia_antes: _a, ...rest } = form
  const payload = {
    ...rest,
    notas:     showNotas.value ? form.notas : null,
    productos: form.productos.filter(p => p.nombre.trim() !== ''),
  }

  try {
    if (isEditing.value) {
      await store.update(Number(route.params['id']), payload as TratamientoForm)
      toast('Tratamiento actualizado')
      router.push({ name: 'tratamientos' })
    } else if (esRecurrente.value) {
      await recurrentesStore.create({
        ...payload, tiempo_dedicado: null, cada_dias: cadaDias.value,
      } as TratamientoForm)
      toast('Recurrente creado')
      router.push({ name: 'tratamientos', query: { tab: 'recurrentes' } })
    } else {
      const created = await store.create(payload as TratamientoForm)
      toast('Tratamiento guardado')
      sugerirPara.value = created
    }
  } finally {
    saving.value = false
  }
}

function alTerminar(enRecurrentes: boolean) {
  router.push({ name: 'tratamientos', query: enRecurrentes ? { tab: 'recurrentes' } : {} })
}

watch(saving, val => setSaving(val))
onUnmounted(() => clearHeader())

const inputCls = `w-full border border-border rounded-[var(--radius-input)] px-3 py-2.5
  text-sm text-ink bg-surface placeholder:text-ink-subtle
  focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary
  transition-colors`

const sectionHeader = `flex items-center gap-2.5 px-5 py-3 border-b border-white/20`
const sectionStyle  = `background: linear-gradient(135deg, var(--color-primary-dark) 0%, var(--color-primary) 100%);`
</script>

<template>
  <div class="max-w-2xl mx-auto">

    <!-- ── Loading ──────────────────────────────────────────────────── -->
    <div v-if="loading" class="space-y-4 pt-2">
      <div v-for="i in 4" :key="i"
           class="bg-surface rounded-[var(--radius-card)] border border-border p-5 animate-pulse"
           style="box-shadow: var(--shadow-card);">
        <div class="h-3 w-24 bg-border rounded mb-4"></div>
        <div class="h-10 bg-border-strong rounded mb-3"></div>
        <div class="h-10 bg-border rounded"></div>
      </div>
    </div>

    <form v-else class="space-y-4 pb-8 pt-2" @submit.prevent="handleSubmit">

      <!-- ── 1. Parcela y fecha ─────────────────────────────────────── -->
      <section class="bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden"
               style="box-shadow: var(--shadow-card);">
        <div :class="sectionHeader" :style="sectionStyle">
          <div class="w-1 h-4 rounded-full bg-white/50 flex-shrink-0"></div>
          <h2 class="text-xs font-bold text-white uppercase tracking-wider">Dónde y cuándo</h2>
        </div>
        <div class="p-5 space-y-4">
          <div>
            <label class="block text-sm font-medium text-ink-muted mb-1.5">
              Parcela <span class="text-danger">*</span>
            </label>
            <AppSelect
              v-model="form.parcela_id"
              label="Parcela"
              placeholder="Selecciona una parcela…"
              :invalid="!!errors.parcela_id"
              :options="parcelasStore.parcelas.map(p => ({ value: p.id, label: p.nombre }))"
              @change="errors.parcela_id = ''"
            />
            <p v-if="errors.parcela_id" class="mt-1 text-xs text-danger">{{ errors.parcela_id }}</p>
          </div>
          <div>
            <label class="block text-sm font-medium text-ink-muted mb-1.5">
              {{ esRecurrente ? 'Día que toca la primera vez' : 'Fecha' }} <span class="text-danger">*</span>
            </label>
            <input
              v-model="form.fecha"
              type="date"
              :class="[inputCls, errors.fecha ? '!border-danger !ring-danger/20' : '']"
              @change="errors.fecha = ''"
            />
            <p v-if="errors.fecha" class="mt-1 text-xs text-danger">{{ errors.fecha }}</p>
          </div>
          <div v-if="esRecurrente">
            <label for="cada-dias" class="block text-sm font-medium text-ink-muted mb-1.5">
              Se repite cada (días) <span class="text-danger">*</span>
            </label>
            <input id="cada-dias" v-model.number="cadaDias" type="number" inputmode="numeric" min="1" max="365"
                   :class="[inputCls, errors.cada_dias ? '!border-danger !ring-danger/20' : '']"
                   @input="errors.cada_dias = ''" />
            <p v-if="errors.cada_dias" class="mt-1 text-xs text-danger">{{ errors.cada_dias }}</p>
          </div>
        </div>
      </section>

      <!-- ── 2. Tipo de tratamiento ─────────────────────────────────── -->
      <section class="bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden"
               style="box-shadow: var(--shadow-card);">
        <div :class="sectionHeader" :style="sectionStyle">
          <div class="w-1 h-4 rounded-full bg-white/50 flex-shrink-0"></div>
          <h2 class="text-xs font-bold text-white uppercase tracking-wider">Tipo de tratamiento</h2>
          <span v-if="tipoError" class="ml-auto text-xs text-white/90 bg-white/20 px-2 py-0.5 rounded-full font-medium">
            Obligatorio
          </span>
        </div>
        <div class="p-4">
          <div class="grid grid-cols-2 gap-3">
            <label
              v-for="t in tiposStore.tipos"
              :key="t.id"
              class="relative flex flex-col items-center gap-2.5 py-5 px-3
                     rounded-[var(--radius-input)] border-2 cursor-pointer
                     transition-all duration-150 select-none text-center"
              :style="form.tipo === t.nombre
                ? { background: hexToRgba(tipoMeta(t.nombre).color, 0.08), borderColor: tipoMeta(t.nombre).color }
                : {}"
              :class="form.tipo === t.nombre ? '' : 'border-border hover:border-primary/30 hover:bg-surface-subtle'"
            >
              <input v-model="form.tipo" type="radio" :value="t.nombre" class="sr-only" @change="tipoError = false; hapticTap()" />

              <!-- Eliminar tipo personalizado -->
              <button
                v-if="!esTipoFijo(t.nombre)"
                type="button"
                class="absolute top-2 left-2 w-6 h-6 flex items-center justify-center
                       rounded-full text-ink-subtle hover:text-danger hover:bg-danger-light transition-colors"
                title="Eliminar tipo"
                @click.stop.prevent="eliminarTipoCustom(t.id, t.nombre)"
              >
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="w-3 h-3">
                  <path fill-rule="evenodd" d="M5 3.25V4H2.75a.75.75 0 000 1.5h.3l.815 8.15A1.5 1.5 0 005.357 15h5.285a1.5 1.5 0 001.493-1.35l.815-8.15h.3a.75.75 0 000-1.5H11v-.75A2.25 2.25 0 008.75 1h-1.5A2.25 2.25 0 005 3.25zm2.25-.75a.75.75 0 00-.75.75V4h3v-.75a.75.75 0 00-.75-.75h-1.5zM6.05 6a.75.75 0 01.787.713l.275 5.5a.75.75 0 01-1.498.075l-.275-5.5A.75.75 0 016.05 6zm3.9 0a.75.75 0 01.712.787l-.275 5.5a.75.75 0 01-1.498-.075l.275-5.5a.75.75 0 01.786-.711z" clip-rule="evenodd"/>
                </svg>
              </button>

              <!-- Check de selección -->
              <span
                v-if="form.tipo === t.nombre"
                class="absolute top-2 right-2 w-5 h-5 rounded-full flex items-center justify-center"
                :style="{ background: tipoMeta(t.nombre).color }"
              >
                <svg viewBox="0 0 12 10" fill="none" class="w-3 h-2.5">
                  <path d="M1 5l3 3.5L11 1" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
              </span>

              <!-- Icono -->
              <span
                class="w-11 h-11 rounded-full flex items-center justify-center transition-colors"
                :style="{ background: form.tipo === t.nombre ? hexToRgba(tipoMeta(t.nombre).color, 0.12) : 'var(--color-surface-subtle)' }"
              >
                <svg viewBox="0 0 24 24" fill="none" class="w-[22px] h-[22px]"
                     :style="{ color: form.tipo === t.nombre ? tipoMeta(t.nombre).color : 'var(--color-ink-subtle)' }">
                  <path :d="tipoMeta(t.nombre).icon" stroke="currentColor" stroke-width="1.7"
                        stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
              </span>

              <span
                class="text-sm font-semibold"
                :style="form.tipo === t.nombre ? { color: tipoMeta(t.nombre).color } : {}"
                :class="form.tipo !== t.nombre ? 'text-ink-muted' : ''"
              >{{ tipoMeta(t.nombre).label }}</span>
            </label>

            <!-- Añadir tipo nuevo -->
            <button
              type="button"
              class="flex flex-col items-center justify-center gap-2.5 py-5 px-3
                     rounded-[var(--radius-input)] border-2 border-dashed border-border
                     text-ink-subtle hover:border-primary/40 hover:text-primary hover:bg-surface-subtle
                     transition-all duration-150"
              @click="hapticTap(); abrirAddTipo()"
            >
              <span class="w-11 h-11 rounded-full bg-surface-subtle flex items-center justify-center">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-5 h-5">
                  <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z"/>
                </svg>
              </span>
              <span class="text-sm font-semibold">Añadir tipo</span>
            </button>
          </div>
        </div>
      </section>

      <!-- ── 3. Productos ───────────────────────────────────────────── -->
      <section class="bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden"
               style="box-shadow: var(--shadow-card);">
        <div :class="sectionHeader" :style="sectionStyle">
          <div class="w-1 h-4 rounded-full bg-white/50 flex-shrink-0"></div>
          <h2 class="text-xs font-bold text-white uppercase tracking-wider">Productos</h2>
          <span
            v-if="form.productos.filter(p => p.nombre.trim()).length"
            class="ml-auto text-xs font-semibold text-white bg-white/25 px-2 py-0.5 rounded-full"
          >
            {{ form.productos.filter(p => p.nombre.trim()).length }}
          </span>
        </div>

        <div class="p-4">

          <!-- Productos añadidos -->
          <div v-if="form.productos.length" class="space-y-2 mb-3">
            <div
              v-for="(p, idx) in form.productos"
              :key="idx"
              class="flex items-start gap-2"
            >
              <div class="flex-1 min-w-0 border border-border rounded-[var(--radius-input)] overflow-hidden divide-y divide-border">
                <div class="flex items-center gap-3.5 px-3 py-2.5 bg-surface">
                  <span class="text-xs font-semibold text-ink-subtle uppercase tracking-wide w-20 flex-shrink-0 whitespace-nowrap">Nombre</span>
                  <input
                    v-model="p.nombre"
                    type="text"
                    :readonly="p.producto_id != null"
                    placeholder="Ej: Sulfato de cobre"
                    class="flex-1 min-w-0 bg-transparent outline-none text-sm text-ink placeholder:text-ink-subtle"
                    :class="p.producto_id != null ? 'font-medium' : ''"
                  />
                </div>
                <div class="flex items-center gap-3.5 px-3 py-2.5 bg-surface-subtle/60">
                  <span class="text-xs font-semibold text-ink-subtle uppercase tracking-wide w-20 flex-shrink-0 whitespace-nowrap">Cantidad</span>
                  <input
                    v-model="p.dosis"
                    type="text"
                    placeholder="Ej: 2 L/ha"
                    class="flex-1 min-w-0 bg-transparent outline-none text-sm font-bold text-ink placeholder:text-ink-subtle placeholder:font-normal"
                  />
                </div>
              </div>
              <button
                type="button"
                class="flex-shrink-0 w-8 h-8 mt-0.5 flex items-center justify-center
                       rounded-full bg-danger-light text-danger
                       hover:bg-danger/20 transition-colors"
                @click="removeProductoAt(idx)"
              >
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="w-3.5 h-3.5">
                  <path d="M3.72 3.72a.75.75 0 011.06 0L8 6.94l3.22-3.22a.75.75 0 111.06 1.06L9.06 8l3.22 3.22a.75.75 0 11-1.06 1.06L8 9.06l-3.22 3.22a.75.75 0 01-1.06-1.06L6.94 8 3.72 4.78a.75.75 0 010-1.06z"/>
                </svg>
              </button>
            </div>
          </div>

          <div class="flex flex-col sm:flex-row gap-2.5">
            <button
              type="button"
              style="height: 64px;"
              class="flex-1 flex items-center justify-center gap-2 text-sm font-medium
                     text-white bg-primary hover:bg-primary-dark
                     rounded-[var(--radius-btn)] transition-colors"
              @click="hapticTap(); abrirPickerProducto()"
            >
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4">
                <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z"/>
              </svg>
              Añadir del catálogo
            </button>
            <button
              type="button"
              style="height: 64px;"
              class="flex-1 flex items-center justify-center gap-2 text-sm font-medium
                     text-ink-muted border border-border rounded-[var(--radius-btn)]
                     hover:text-ink hover:bg-surface-subtle transition-colors"
              @click="addCustomProducto"
            >
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="w-4 h-4">
                <path d="M8.75 3.75a.75.75 0 00-1.5 0v3.5h-3.5a.75.75 0 000 1.5h3.5v3.5a.75.75 0 001.5 0v-3.5h3.5a.75.75 0 000-1.5h-3.5v-3.5z"/>
              </svg>
              Añadir personalizado
            </button>
          </div>

        </div>
      </section>

      <!-- ── 4. Aplicación ─────────────────────────────────────────── -->
      <section class="bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden"
               style="box-shadow: var(--shadow-card);">
        <div :class="sectionHeader" :style="sectionStyle">
          <div class="w-1 h-4 rounded-full bg-white/50 flex-shrink-0"></div>
          <h2 class="text-xs font-bold text-white uppercase tracking-wider">Aplicación</h2>
        </div>
        <div class="p-5 space-y-5">
          <div>
            <label class="block text-sm font-medium text-ink-muted mb-1.5">Responsable</label>
            <AppSelect
              :model-value="form.responsable ?? ''"
              label="Responsable"
              :options="[
                { value: '', label: 'Sin asignar' },
                ...responsableOpciones.map(r => ({ value: r.nombre, label: r.nombre })),
                { value: '__nuevo__', label: '+ Añadir responsable nuevo…' },
              ]"
              @change="onResponsableChange"
            />
            <p class="mt-1.5 text-xs text-ink-subtle">
              ¿No está en la lista? Elige "Añadir responsable nuevo" para alguien externo.
            </p>
          </div>
          <div v-if="!esRecurrente" class="text-center">
            <label class="block text-sm font-medium text-ink-muted mb-2">Tiempo dedicado</label>
            <div class="flex items-center border border-border rounded-[var(--radius-input)] overflow-hidden bg-surface max-w-[200px] mx-auto">
              <button type="button"
                      class="w-12 h-11 flex items-center justify-center text-xl font-light text-ink-muted
                             hover:bg-surface-subtle border-r border-border transition-colors flex-shrink-0"
                      @click="step('tiempo_dedicado', -0.25)">−</button>
              <div class="flex-1 text-center select-none">
                <span class="text-base font-bold text-ink">{{ form.tiempo_dedicado ?? 0 }}</span>
                <span class="text-sm text-ink-muted ml-1">h</span>
              </div>
              <button type="button"
                      class="w-12 h-11 flex items-center justify-center text-xl font-light text-ink-muted
                             hover:bg-surface-subtle border-l border-border transition-colors flex-shrink-0"
                      @click="step('tiempo_dedicado', 0.25)">+</button>
            </div>
          </div>
        </div>
      </section>

      <!-- ── 5. Coste y notas ──────────────────────────────────────── -->
      <section class="bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden"
               style="box-shadow: var(--shadow-card);">
        <div :class="sectionHeader" :style="sectionStyle">
          <div class="w-1 h-4 rounded-full bg-white/50 flex-shrink-0"></div>
          <h2 class="text-xs font-bold text-white uppercase tracking-wider">Coste y notas</h2>
        </div>
        <div class="p-5 space-y-4">
          <div>
            <label class="block text-sm font-medium text-ink-muted mb-1.5">Coste total</label>
            <div class="flex items-center border border-border rounded-[var(--radius-input)] overflow-hidden bg-surface
                        focus-within:ring-2 focus-within:ring-primary/30 focus-within:border-primary transition-colors">
              <span class="px-3 py-2.5 text-sm font-semibold text-ink-muted border-r border-border bg-surface-subtle flex-shrink-0">€</span>
              <input
                v-model="form.coste"
                type="number" min="0" step="0.01" placeholder="0.00"
                class="flex-1 px-3 py-2.5 text-base font-semibold text-ink bg-transparent outline-none
                       placeholder:text-ink-subtle placeholder:font-normal"
              />
            </div>
          </div>
          <div>
            <button
              v-if="!showNotas"
              type="button"
              class="flex items-center gap-2 text-sm font-medium text-ink-muted hover:text-ink transition-colors"
              @click="showNotas = true"
            >
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="w-4 h-4">
                <path d="M8.75 3.75a.75.75 0 00-1.5 0v3.5h-3.5a.75.75 0 000 1.5h3.5v3.5a.75.75 0 001.5 0v-3.5h3.5a.75.75 0 000-1.5h-3.5v-3.5z"/>
              </svg>
              Añadir notas
            </button>
            <div v-else>
              <div class="flex items-center justify-between mb-1.5">
                <label class="text-sm font-medium text-ink-muted">Notas</label>
                <button type="button" class="text-xs text-ink-subtle hover:text-danger transition-colors"
                        @click="showNotas = false; form.notas = null">Quitar</button>
              </div>
              <textarea
                v-model="form.notas" rows="3"
                placeholder="Observaciones, condiciones meteorológicas, incidencias…"
                :class="inputCls + ' resize-none'" autofocus
              />
            </div>
          </div>
        </div>
      </section>

    </form>

    <!-- Diálogo recordatorio post-guardado -->
    <SugerirRecurrente v-if="sugerirPara" :tratamiento="sugerirPara" @fin="alTerminar" />

    <!-- Selector de producto del catálogo -->
    <ProductoPickerModal
      v-if="showProductoPicker"
      :productos="productosStore.productos"
      :excluir-ids="idsProductosSeleccionados"
      @select="seleccionarProductoCatalogo"
      @close="showProductoPicker = false"
    />

    <!-- Nuevo tipo de tratamiento -->
    <PromptModal
      v-if="showAddTipo"
      ref="addTipoModalRef"
      title="Nuevo tipo de tratamiento"
      subtitle="Escribe el nombre y confirma"
      label="Nombre del tratamiento"
      placeholder="Ej: Abonado foliar"
      @confirm="guardarNuevoTipo"
      @close="showAddTipo = false"
    />

    <!-- Nuevo responsable -->
    <PromptModal
      v-if="showAddResponsable"
      ref="addResponsableModalRef"
      title="Nuevo responsable"
      subtitle="Para alguien externo a la explotación"
      label="Nombre del responsable"
      placeholder="Ej: Ana"
      @confirm="guardarNuevoResponsable"
      @close="showAddResponsable = false"
    />
  </div>
</template>
