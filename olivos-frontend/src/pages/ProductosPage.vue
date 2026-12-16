<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useProductosStore } from '@/stores/productos'
import AppEmptyState from '@/components/ui/AppEmptyState.vue'
import { useToast }   from '@/composables/useToast'
import type { ProductoForm } from '@/types/producto'

const store           = useProductosStore()
const { show: toast } = useToast()

const showForm   = ref(false)
const editingId  = ref<number | null>(null)
const saving     = ref(false)
const busqueda   = ref('')

const emptyForm = (): ProductoForm => ({ nombre: '', descripcion: null, unidad_medida: null })
const form = ref<ProductoForm>(emptyForm())
const nombreError = ref('')

onMounted(() => {
  store.fetchAll()
})

const productosFiltrados = computed(() => {
  const q = busqueda.value.trim().toLowerCase()
  if (!q) return store.productos
  return store.productos.filter(p => p.nombre.toLowerCase().includes(q))
})

function abrirNuevo() {
  editingId.value = null
  form.value      = emptyForm()
  nombreError.value = ''
  showForm.value  = true
}

function abrirEditar(id: number) {
  const p = store.productos.find(p => p.id === id)
  if (!p) return
  editingId.value   = id
  form.value        = { nombre: p.nombre, descripcion: p.descripcion, unidad_medida: p.unidad_medida }
  nombreError.value = ''
  showForm.value    = true
}

function cancelar() {
  showForm.value  = false
  editingId.value = null
}

async function guardar() {
  if (!form.value.nombre.trim()) {
    nombreError.value = 'El nombre es obligatorio.'
    return
  }
  nombreError.value = ''
  saving.value = true
  try {
    if (editingId.value) {
      await store.update(editingId.value, form.value)
      toast('Producto actualizado')
    } else {
      await store.create(form.value)
      toast('Producto creado')
    }
    cancelar()
  } finally {
    saving.value = false
  }
}

async function eliminar(id: number) {
  const p = store.productos.find(p => p.id === id)
  if (!p) return
  const snapshot: ProductoForm = {
    nombre:        p.nombre,
    descripcion:   p.descripcion,
    unidad_medida: p.unidad_medida,
  }
  await store.remove(id)
  toast('Producto eliminado', 'success', 5000, {
    label:   'Deshacer',
    onClick: () => store.create(snapshot),
  })
}

const inputCls = `w-full border border-border rounded-[var(--radius-input)] px-3 py-2.5
  text-sm text-ink bg-surface placeholder:text-ink-subtle
  focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition-colors`
</script>

<template>
  <div>

    <!-- ── Cabecera ──────────────────────────────────────────────────── -->
    <div class="flex items-center justify-between gap-3 mb-5">
      <div class="min-w-0">
        <h1 class="text-2xl font-bold text-ink tracking-tight">Catálogo</h1>
        <p class="text-sm text-ink-muted mt-0.5">
          {{ store.productos.length }} {{ store.productos.length === 1 ? 'producto' : 'productos' }}
        </p>
      </div>
      <button
        class="flex items-center gap-2 px-4 h-10 flex-shrink-0
               text-sm font-semibold text-white bg-primary hover:bg-primary-dark
               rounded-[var(--radius-btn)] transition-colors"
        @click="abrirNuevo"
      >
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4">
          <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z"/>
        </svg>
        Nuevo producto
      </button>
    </div>

    <!-- ── Formulario inline ──────────────────────────────────────────── -->
    <div
      v-if="showForm"
      class="mb-5 bg-surface rounded-[var(--radius-card)] border border-primary/40 overflow-hidden"
      style="box-shadow: 0 0 0 3px var(--color-primary-light), var(--shadow-card);"
    >
      <div class="flex items-center gap-3 px-5 py-3.5 border-b border-border bg-surface-subtle">
        <div class="w-1 h-4 rounded-full bg-primary flex-shrink-0"></div>
        <h2 class="text-xs font-bold text-ink-muted uppercase tracking-wider">
          {{ editingId ? 'Editar producto' : 'Nuevo producto' }}
        </h2>
      </div>
      <div class="p-5 space-y-4">
        <div>
          <label class="block text-sm font-medium text-ink-muted mb-1.5">
            Nombre <span class="text-danger">*</span>
          </label>
          <input
            v-model="form.nombre"
            type="text"
            placeholder="Ej: Caldo Bordelés"
            :class="[inputCls, nombreError ? '!border-danger' : '']"
            @input="nombreError = ''"
            @keyup.enter="guardar"
          />
          <p v-if="nombreError" class="mt-1 text-xs text-danger">{{ nombreError }}</p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-ink-muted mb-1.5">Unidad de medida</label>
            <input
              v-model="form.unidad_medida"
              type="text"
              placeholder="Ej: L/ha, g/árbol…"
              :class="inputCls"
            />
          </div>
          <div>
            <label class="block text-sm font-medium text-ink-muted mb-1.5">Descripción</label>
            <input
              v-model="form.descripcion"
              type="text"
              placeholder="Notas opcionales"
              :class="inputCls"
            />
          </div>
        </div>
        <div class="flex justify-end gap-3 pt-1">
          <button
            type="button"
            class="px-4 py-2 text-sm font-medium text-ink-muted border border-border-strong
                   rounded-[var(--radius-btn)] hover:bg-surface-subtle transition-colors"
            @click="cancelar"
          >Cancelar</button>
          <button
            type="button"
            :disabled="saving"
            class="flex items-center gap-2 px-5 py-2 text-sm font-semibold text-white
                   bg-primary hover:bg-primary-dark disabled:opacity-50
                   rounded-[var(--radius-btn)] transition-colors"
            @click="guardar"
          >
            <svg v-if="saving" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            {{ editingId ? 'Actualizar' : 'Crear' }}
          </button>
        </div>
      </div>
    </div>

    <!-- ── Búsqueda ──────────────────────────────────────────────────── -->
    <div v-if="store.productos.length > 0" class="mb-4">
      <div class="relative">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"
             class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-ink-subtle pointer-events-none">
          <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd"/>
        </svg>
        <input
          v-model="busqueda"
          type="text"
          placeholder="Buscar producto…"
          class="w-full pl-9 pr-4 py-2.5 text-sm border border-border-strong rounded-[var(--radius-input)]
                 bg-surface text-ink placeholder:text-ink-subtle
                 focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition-colors"
        />
      </div>
    </div>

    <!-- ── Carga ─────────────────────────────────────────────────────── -->
    <div v-if="store.loading" class="space-y-2">
      <div
        v-for="i in 5" :key="i"
        class="h-14 skeleton rounded-[var(--radius-card)]"
      ></div>
    </div>

    <!-- ── Lista ─────────────────────────────────────────────────────── -->
    <div
      v-else-if="productosFiltrados.length"
      class="bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden divide-y divide-border"
      style="box-shadow: var(--shadow-card);"
    >
      <div
        v-for="(p, i) in productosFiltrados"
        :key="p.id"
        class="group flex items-center gap-4 px-5 py-3.5
               hover:bg-surface-subtle transition-colors stagger-item"
        :style="{ '--i': Math.min(i, 7) }"
      >
        <!-- Avatar inicial -->
        <div class="w-9 h-9 rounded-full bg-primary-light flex items-center justify-center
                    text-sm font-bold text-primary-dark flex-shrink-0 select-none">
          {{ p.nombre[0]?.toUpperCase() ?? '?' }}
        </div>

        <!-- Info -->
        <div class="flex-1 min-w-0">
          <p class="text-sm font-semibold text-ink truncate">{{ p.nombre }}</p>
          <div class="flex items-center gap-2 mt-0.5">
            <span v-if="p.unidad_medida" class="text-xs text-ink-subtle">{{ p.unidad_medida }}</span>
            <span v-if="p.descripcion && p.unidad_medida" class="text-ink-subtle opacity-30">·</span>
            <span v-if="p.descripcion" class="text-xs text-ink-subtle truncate">{{ p.descripcion }}</span>
          </div>
        </div>

        <!-- Acciones -->
        <div class="flex items-center gap-0.5 opacity-0 group-hover:opacity-100 transition-opacity flex-shrink-0">
          <button
            class="w-8 h-8 flex items-center justify-center rounded-[var(--radius-btn)]
                   text-ink-subtle hover:text-primary hover:bg-primary-light transition-colors"
            title="Editar"
            @click="abrirEditar(p.id)"
          >
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="w-3.5 h-3.5">
              <path d="M13.488 2.513a1.75 1.75 0 00-2.475 0L6.75 6.774a2.75 2.75 0 00-.596.892l-.79 2.291a.75.75 0 00.95.95l2.291-.79a2.75 2.75 0 00.892-.596l4.261-4.263a1.75 1.75 0 000-2.475zM4.75 13.25a.75.75 0 000 1.5h6.5a.75.75 0 000-1.5h-6.5z"/>
            </svg>
          </button>
          <button
            class="w-8 h-8 flex items-center justify-center rounded-[var(--radius-btn)]
                   text-ink-subtle hover:text-danger hover:bg-danger-light transition-colors"
            title="Eliminar"
            @click="eliminar(p.id)"
          >
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="w-3.5 h-3.5">
              <path fill-rule="evenodd" d="M5 3.25V4H2.75a.75.75 0 000 1.5h.3l.815 8.15A1.5 1.5 0 005.357 15h5.285a1.5 1.5 0 001.493-1.35l.815-8.15h.3a.75.75 0 000-1.5H11v-.75A2.25 2.25 0 008.75 1h-1.5A2.25 2.25 0 005 3.25zm2.25-.75a.75.75 0 00-.75.75V4h3v-.75a.75.75 0 00-.75-.75h-1.5zM6.05 6a.75.75 0 01.787.713l.275 5.5a.75.75 0 01-1.498.075l-.275-5.5A.75.75 0 016.05 6zm3.9 0a.75.75 0 01.712.787l-.275 5.5a.75.75 0 01-1.498-.075l.275-5.5a.75.75 0 01.786-.711z" clip-rule="evenodd"/>
            </svg>
          </button>
        </div>
      </div>
    </div>

    <!-- ── Vacío ─────────────────────────────────────────────────────── -->
    <AppEmptyState
      v-else-if="!store.loading"
      icon="productos"
      title="Catálogo vacío"
      description="Añade productos para seleccionarlos rápidamente en los tratamientos."
    >
      <button
        class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium
               text-white bg-primary hover:bg-primary-dark
               rounded-[var(--radius-btn)] transition-colors"
        @click="abrirNuevo"
      >
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4">
          <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z"/>
        </svg>
        Añadir primero
      </button>
    </AppEmptyState>

    <!-- ── FAB móvil ──────────────────────────────────────────────────── -->
    <button
      v-if="!showForm"
      class="md:hidden fixed bottom-24 right-4 z-30
             w-14 h-14 rounded-full bg-primary text-white
             flex items-center justify-center
             shadow-[0_4px_20px_rgba(74,104,53,0.4)]
             hover:bg-primary-dark active:scale-95 hover:scale-110
             transition-all"
      style="transition-timing-function: cubic-bezier(0.34,1.56,0.64,1); transition-duration: 200ms;"
      aria-label="Nuevo producto"
      @click="abrirNuevo"
    >
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-6 h-6">
        <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z"/>
      </svg>
    </button>

  </div>
</template>
