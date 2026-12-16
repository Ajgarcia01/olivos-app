<script setup lang="ts">
import { ref, reactive, computed, onMounted, onUnmounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useProduccionStore } from '@/stores/produccion'
import { useParcelasStore }   from '@/stores/parcelas'
import { usePageHeader }      from '@/composables/usePageHeader'
import { useToast }           from '@/composables/useToast'
import type { ProduccionForm } from '@/types/produccion'

const route  = useRoute()
const router = useRouter()
const store  = useProduccionStore()
const parcelasStore = useParcelasStore()
const { show: toast }                   = useToast()
const { setHeader, setSaving, clearHeader } = usePageHeader()

const isEditing = computed(() => !!route.params['id'])
const loading   = ref(false)
const saving    = ref(false)

const errors = reactive<{ parcela_id: string; campana: string; kg: string }>({
  parcela_id: '',
  campana:    '',
  kg:         '',
})

const form = reactive<ProduccionForm>({
  parcela_id:     null,
  campana:        '',
  kg:             null,
  fecha_recogida: null,
  notas:          null,
})

onMounted(async () => {
  setHeader({
    title:  isEditing.value ? 'Editar cosecha' : 'Registrar cosecha',
    saving: false,
    onBack: () => router.push({ name: 'produccion' }),
    onSave: handleSubmit,
  })

  await parcelasStore.fetchAll()

  if (!isEditing.value) return

  loading.value = true
  try {
    const id  = Number(route.params['id'])
    const all = store.producciones.find((p: any) => p.id === id)
    if (all) {
      form.parcela_id     = all.parcela_id
      form.campana        = all.campana
      form.kg             = all.kg != null ? Number(all.kg) : null
      form.fecha_recogida = all.fecha_recogida
      form.notas          = all.notas
    } else {
      await store.fetchAll()
      const p = store.producciones.find((p: any) => p.id === id)
      if (p) {
        form.parcela_id     = p.parcela_id
        form.campana        = p.campana
        form.kg             = p.kg != null ? Number(p.kg) : null
        form.fecha_recogida = p.fecha_recogida
        form.notas          = p.notas
      }
    }
  } finally {
    loading.value = false
  }
})

watch(saving, val => setSaving(val))
onUnmounted(() => clearHeader())

function validate(): boolean {
  errors.parcela_id = form.parcela_id ? '' : 'Selecciona una parcela.'
  errors.campana    = form.campana.trim() ? '' : 'Indica la campaña.'
  errors.kg         = form.kg != null && form.kg !== ('' as any) ? '' : 'Indica los kg recogidos.'
  return !errors.parcela_id && !errors.campana && !errors.kg
}

async function handleSubmit() {
  if (!validate()) {
    toast('Revisa los campos obligatorios', 'error')
    return
  }
  saving.value = true
  try {
    if (isEditing.value) {
      await store.update(Number(route.params['id']), { ...form })
      toast('Cosecha actualizada')
    } else {
      await store.create({ ...form })
      toast('Cosecha registrada')
    }
    router.push({ name: 'produccion' })
  } finally {
    saving.value = false
  }
}

const inputCls = `w-full border border-border rounded-[var(--radius-input)] px-3 py-2.5
  text-sm text-ink bg-surface placeholder:text-ink-subtle
  focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition-colors`

const sectionStyle = `background: linear-gradient(135deg, var(--color-primary-dark) 0%, var(--color-primary) 100%);`
</script>

<template>
  <div class="max-w-2xl mx-auto">

    <div v-if="loading" class="space-y-4 pt-2 animate-pulse">
      <div v-for="i in 2" :key="i"
           class="bg-surface rounded-[var(--radius-card)] border border-border p-5"
           style="box-shadow: var(--shadow-card);">
        <div class="h-3 w-20 bg-border rounded mb-4"></div>
        <div class="h-10 bg-border-strong rounded mb-3"></div>
        <div class="h-10 bg-border rounded"></div>
      </div>
    </div>

    <form v-else class="space-y-4 pt-2 pb-8" @submit.prevent="handleSubmit">

      <!-- Sección 1: Dónde -->
      <section class="bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden"
               style="box-shadow: var(--shadow-card);">
        <div class="flex items-center gap-2.5 px-5 py-3 border-b border-white/20" :style="sectionStyle">
          <div class="w-1 h-4 rounded-full bg-white/50 flex-shrink-0"></div>
          <h2 class="text-xs font-bold text-white uppercase tracking-wider">Parcela</h2>
        </div>
        <div class="p-5">
          <select
            v-model="form.parcela_id"
            :class="[inputCls, errors.parcela_id ? '!border-danger !ring-danger/20' : '']"
            @change="errors.parcela_id = ''"
          >
            <option :value="null" disabled>Selecciona una parcela…</option>
            <option v-for="p in parcelasStore.parcelas" :key="p.id" :value="p.id">{{ p.nombre }}</option>
          </select>
          <p v-if="errors.parcela_id" class="mt-1 text-xs text-danger">{{ errors.parcela_id }}</p>
        </div>
      </section>

      <!-- Sección 2: Campaña y producción -->
      <section class="bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden"
               style="box-shadow: var(--shadow-card);">
        <div class="flex items-center gap-2.5 px-5 py-3 border-b border-white/20" :style="sectionStyle">
          <div class="w-1 h-4 rounded-full bg-white/50 flex-shrink-0"></div>
          <h2 class="text-xs font-bold text-white uppercase tracking-wider">Campaña y producción</h2>
        </div>
        <div class="p-5 space-y-4">
          <div>
            <label class="block text-sm font-medium text-ink-muted mb-1.5">
              Campaña <span class="text-danger">*</span>
            </label>
            <input
              v-model="form.campana"
              type="text"
              placeholder="Ej: 2024-2025"
              :class="[inputCls, errors.campana ? '!border-danger !ring-danger/20' : '']"
              @input="errors.campana = ''"
            />
            <p v-if="errors.campana" class="mt-1 text-xs text-danger">{{ errors.campana }}</p>
          </div>
          <div>
            <label class="block text-sm font-medium text-ink-muted mb-1.5">
              Kg recogidos <span class="text-danger">*</span>
            </label>
            <div
              class="flex items-center border rounded-[var(--radius-input)] overflow-hidden bg-surface
                     focus-within:ring-2 focus-within:ring-primary/30 focus-within:border-primary transition-colors"
              :class="errors.kg ? 'border-danger' : 'border-border'"
            >
              <input
                v-model="form.kg"
                type="number"
                min="0"
                step="0.01"
                placeholder="0.00"
                class="flex-1 px-3 py-2.5 text-2xl font-bold text-ink bg-transparent outline-none
                       placeholder:text-ink-subtle placeholder:font-normal placeholder:text-sm"
                @input="errors.kg = ''"
              />
              <span class="px-4 text-sm font-semibold text-ink-muted border-l border-border bg-surface-subtle flex-shrink-0 self-stretch flex items-center">kg</span>
            </div>
            <p v-if="errors.kg" class="mt-1 text-xs text-danger">{{ errors.kg }}</p>
          </div>
          <div>
            <label class="block text-sm font-medium text-ink-muted mb-1.5">Fecha de recogida</label>
            <input v-model="form.fecha_recogida" type="date" :class="inputCls"/>
          </div>
        </div>
      </section>

      <!-- Sección 3: Notas -->
      <section class="bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden"
               style="box-shadow: var(--shadow-card);">
        <div class="flex items-center gap-2.5 px-5 py-3 border-b border-white/20" :style="sectionStyle">
          <div class="w-1 h-4 rounded-full bg-white/50 flex-shrink-0"></div>
          <h2 class="text-xs font-bold text-white uppercase tracking-wider">Notas</h2>
        </div>
        <div class="p-5">
          <textarea
            v-model="form.notas"
            rows="3"
            placeholder="Observaciones sobre esta cosecha…"
            :class="inputCls + ' resize-none'"
          />
        </div>
      </section>

    </form>
  </div>
</template>
