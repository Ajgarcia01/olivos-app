<script setup lang="ts">
import { ref, computed, nextTick, onUnmounted } from 'vue'

// Desplegable propio: el del navegador no se puede decorar
type Valor = string | number | null
export interface Opcion { value: Valor; label: string }

const props = defineProps<{
  modelValue: Valor
  options: Opcion[]
  placeholder?: string
  label?: string
  invalid?: boolean
}>()
const emit = defineEmits<{ 'update:modelValue': [valor: any]; change: [valor: any] }>()

const abierto = ref(false)
const marcada = ref(0)
const boton = ref<HTMLButtonElement | null>(null)
const lista = ref<HTMLUListElement | null>(null)
const estilo = ref<Record<string, string>>({})

const elegida = computed(() => props.options.find(o => o.value === props.modelValue))

/** La lista va en <body> para que no la recorten tarjetas ni ventanas. */
function colocar() {
  const r = boton.value!.getBoundingClientRect()
  const debajo = window.innerHeight - r.bottom - 12
  const arriba = r.top - 12
  const haciaArriba = debajo < 220 && arriba > debajo
  const ancho = Math.max(r.width, 160)

  estilo.value = {
    left: `${Math.max(8, Math.min(r.left, window.innerWidth - ancho - 8))}px`,
    width: `${ancho}px`,
    maxHeight: `${Math.min(280, haciaArriba ? arriba : debajo)}px`,
    ...(haciaArriba ? { bottom: `${window.innerHeight - r.top + 6}px` } : { top: `${r.bottom + 6}px` }),
  }
}

const fuera = (e: Event) => {
  const destino = e.target as Node
  if (!lista.value?.contains(destino) && !boton.value?.contains(destino)) cerrar()
}

function escuchar(activar: boolean) {
  const accion = activar ? 'addEventListener' : 'removeEventListener'
  document[accion]('pointerdown', fuera, true)
  window[accion]('scroll', fuera, true)
  window[accion]('resize', cerrar)
}

async function abrir() {
  colocar()
  marcada.value = Math.max(0, props.options.findIndex(o => o.value === props.modelValue))
  abierto.value = true
  escuchar(true)
  await nextTick()
  verMarcada()
}

function cerrar() {
  abierto.value = false
  escuchar(false)
}

function verMarcada() {
  (lista.value?.children[marcada.value] as HTMLElement | undefined)?.scrollIntoView({ block: 'nearest' })
}

function elegir(opcion: Opcion) {
  cerrar()
  boton.value?.focus()
  emit('update:modelValue', opcion.value)
  emit('change', opcion.value)
}

function tecla(e: KeyboardEvent) {
  if (!abierto.value) {
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); abrir() }
    return
  }
  if (e.key === 'Escape') { e.preventDefault(); cerrar() }
  else if (e.key === 'Tab') cerrar()
  else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
    e.preventDefault()
    const salto = e.key === 'ArrowDown' ? 1 : -1
    marcada.value = Math.min(props.options.length - 1, Math.max(0, marcada.value + salto))
    verMarcada()
  } else if (e.key === 'Enter' || e.key === ' ') {
    e.preventDefault()
    const opcion = props.options[marcada.value]
    if (opcion) elegir(opcion)
  }
}

onUnmounted(() => escuchar(false))
</script>

<template>
  <div class="min-w-0">
    <button ref="boton" type="button" aria-haspopup="listbox" :aria-expanded="abierto" :aria-label="label"
            class="w-full h-11 flex items-center gap-2 pl-3.5 pr-3.5 text-sm text-left bg-surface border
                   rounded-xl shadow-sm transition-colors hover:border-primary/50
                   focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
            :class="invalid ? 'border-danger' : abierto ? 'border-primary ring-2 ring-primary/20' : 'border-border-strong'"
            @click="abierto ? cerrar() : abrir()" @keydown="tecla">
      <span class="flex-1 truncate" :class="elegida ? 'text-ink' : 'text-ink-subtle'">
        {{ elegida?.label ?? placeholder }}
      </span>
      <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
           stroke-linejoin="round" aria-hidden="true"
           class="w-4 h-4 flex-shrink-0 text-primary transition-transform duration-150"
           :class="abierto && 'rotate-180'">
        <path d="M4 6l4 4 4-4"/>
      </svg>
    </button>

    <Teleport to="body">
      <ul v-if="abierto" ref="lista" role="listbox" :style="estilo"
          class="fixed z-[500] overflow-y-auto overscroll-contain p-1.5 bg-surface border border-border rounded-xl"
          style="box-shadow: var(--shadow-modal);">
        <li v-for="(o, i) in options" :key="String(o.value)" role="option" :aria-selected="o.value === modelValue"
            class="flex items-center gap-2 px-3 py-2.5 text-sm rounded-lg cursor-pointer"
            :class="[i === marcada ? 'bg-primary-light' : '',
                     o.value === modelValue ? 'font-semibold text-primary-dark' : 'text-ink']"
            @mouseenter="marcada = i" @click="elegir(o)">
          <span class="flex-1 truncate">{{ o.label }}</span>
          <svg v-if="o.value === modelValue" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2"
               stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 flex-shrink-0 text-primary">
            <path d="M3 8.5l3.2 3L13 4.5"/>
          </svg>
        </li>
      </ul>
    </Teleport>
  </div>
</template>
