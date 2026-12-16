<script setup lang="ts">
import { ref } from 'vue'

const emit = defineEmits<{ delete: [] }>()

const REVEAL    = 80   // px revelados al deslizar
const THRESHOLD = 45   // px mínimos para que quede abierto
const ACTIVATE  = 14   // px de movimiento horizontal antes de empezar a deslizar (zona muerta)

const offset    = ref(0)
const committed = ref(0)
const dragging  = ref(false)
let   startY    = 0
let   refX      = 0                       // referencia desde la que se mide el desplazamiento
let   horizontal: boolean | null = null

function onStart(e: TouchEvent) {
  refX = e.touches[0]!.clientX
  startY = e.touches[0]!.clientY
  horizontal = null
  dragging.value = true
}

function onMove(e: TouchEvent) {
  if (!dragging.value) return
  const x  = e.touches[0]!.clientX
  const dx = x - refX
  const dy = e.touches[0]!.clientY - startY

  // Decide dirección dominante solo cuando se supera la zona muerta.
  // Un toque (movimiento < ACTIVATE) nunca activa el deslizamiento → no parpadea el rojo.
  if (horizontal === null) {
    if (Math.abs(dx) < ACTIVATE && Math.abs(dy) < ACTIVATE) return
    horizontal = Math.abs(dx) > Math.abs(dy)
    refX = x   // re-anclar para que el deslizamiento empiece desde 0 sin salto
    return
  }
  if (!horizontal) return   // scroll vertical → ignorar

  let next = committed.value + (x - refX)
  next = Math.max(-REVEAL, Math.min(0, next))
  offset.value = next
}

function onEnd() {
  dragging.value = false
  if (!horizontal) return
  if (offset.value < -THRESHOLD) {
    offset.value = -REVEAL
    committed.value = -REVEAL
  } else {
    offset.value = 0
    committed.value = 0
  }
}

function reset() {
  offset.value = 0
  committed.value = 0
}

function onDelete() {
  reset()
  emit('delete')
}
</script>

<template>
  <div class="relative overflow-hidden rounded-[var(--radius-card)]">
    <!-- Fondo: botón eliminar (oculto en reposo para no parpadear al pulsar) -->
    <div class="absolute inset-y-0 right-0 flex items-center justify-end bg-danger pr-5"
         :style="{ width: `${REVEAL + 24}px`, visibility: offset < 0 ? 'visible' : 'hidden' }">
      <button
        class="flex flex-col items-center gap-0.5 text-white"
        aria-label="Eliminar"
        @click="onDelete"
      >
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="w-5 h-5">
          <path fill-rule="evenodd" d="M5 3.25V4H2.75a.75.75 0 000 1.5h.3l.815 8.15A1.5 1.5 0 005.357 15h5.285a1.5 1.5 0 001.493-1.35l.815-8.15h.3a.75.75 0 000-1.5H11v-.75A2.25 2.25 0 008.75 1h-1.5A2.25 2.25 0 005 3.25zm2.25-.75a.75.75 0 00-.75.75V4h3v-.75a.75.75 0 00-.75-.75h-1.5zM6.05 6a.75.75 0 01.787.713l.275 5.5a.75.75 0 01-1.498.075l-.275-5.5A.75.75 0 016.05 6zm3.9 0a.75.75 0 01.712.787l-.275 5.5a.75.75 0 01-1.498-.075l.275-5.5a.75.75 0 01.786-.711z" clip-rule="evenodd"/>
        </svg>
        <span class="text-[10px] font-semibold">Eliminar</span>
      </button>
    </div>

    <!-- Contenido deslizable -->
    <div
      class="relative"
      :style="{
        transform: `translateX(${offset}px)`,
        transition: dragging ? 'none' : 'transform 0.22s cubic-bezier(0.22,1,0.36,1)',
      }"
      @touchstart.passive="onStart"
      @touchmove.passive="onMove"
      @touchend="onEnd"
    >
      <slot />
    </div>
  </div>
</template>
