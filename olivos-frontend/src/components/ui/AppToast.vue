<script setup lang="ts">
import { useToast } from '@/composables/useToast'
const { toasts, dismiss } = useToast()

function handleAction(id: number, onClick: () => void) {
  onClick()
  dismiss(id)
}
</script>

<template>
  <Teleport to="body">
    <div
      class="fixed top-[4.5rem] inset-x-0 z-[5000] flex flex-col items-center gap-2 px-4 pointer-events-none"
    >
      <TransitionGroup
        enter-active-class="transition duration-250 ease-out"
        enter-from-class="opacity-0 -translate-y-3 scale-95"
        enter-to-class="opacity-100 translate-y-0 scale-100"
        leave-active-class="transition duration-200 ease-in"
        leave-from-class="opacity-100 translate-y-0 scale-100"
        leave-to-class="opacity-0 -translate-y-3 scale-95"
      >
        <div
          v-for="t in toasts"
          :key="t.id"
          class="pointer-events-auto flex flex-col max-w-sm w-full
                 rounded-[var(--radius-card)] text-sm font-medium text-white overflow-hidden"
          :class="{
            'bg-primary':   t.type === 'success',
            'bg-danger':    t.type === 'error',
            'bg-gray-700':  t.type === 'info',
          }"
          style="box-shadow: 0 8px 24px rgba(0,0,0,0.18);"
        >
          <!-- Contenido -->
          <div class="flex items-center gap-3 px-4 py-3">
            <!-- Icono -->
            <svg v-if="t.type === 'success'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4 flex-shrink-0">
              <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd"/>
            </svg>
            <svg v-else-if="t.type === 'error'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4 flex-shrink-0">
              <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-5a.75.75 0 01.75.75v4.5a.75.75 0 01-1.5 0v-4.5A.75.75 0 0110 5zm0 10a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/>
            </svg>
            <svg v-else xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4 flex-shrink-0">
              <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a.75.75 0 000 1.5h.253a.25.25 0 01.244.304l-.459 2.066A1.75 1.75 0 0010.747 15H11a.75.75 0 000-1.5h-.253a.25.25 0 01-.244-.304l.459-2.066A1.75 1.75 0 009.253 9H9z" clip-rule="evenodd"/>
            </svg>

            <span class="flex-1 leading-snug">{{ t.message }}</span>

            <!-- Botón acción (Deshacer) -->
            <button
              v-if="t.action"
              class="flex-shrink-0 px-2.5 py-1 text-xs font-bold rounded
                     bg-white/20 hover:bg-white/30 transition-colors"
              @click="handleAction(t.id, t.action.onClick)"
            >
              {{ t.action.label }}
            </button>

            <!-- Cerrar -->
            <button
              class="w-5 h-5 flex items-center justify-center rounded opacity-60 hover:opacity-100 transition-opacity flex-shrink-0"
              @click="dismiss(t.id)"
            >
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="w-3.5 h-3.5">
                <path d="M3.72 3.72a.75.75 0 011.06 0L8 6.94l3.22-3.22a.75.75 0 111.06 1.06L9.06 8l3.22 3.22a.75.75 0 11-1.06 1.06L8 9.06l-3.22 3.22a.75.75 0 01-1.06-1.06L6.94 8 3.72 4.78a.75.75 0 010-1.06z"/>
              </svg>
            </button>
          </div>

          <!-- Barra de progreso -->
          <div class="h-[3px] bg-white/20 overflow-hidden">
            <div
              class="h-full bg-white/50 origin-left toast-progress"
              :style="{ animationDuration: `${t.duration}ms` }"
            ></div>
          </div>
        </div>
      </TransitionGroup>
    </div>
  </Teleport>
</template>

<style scoped>
@keyframes toast-shrink {
  from { transform: scaleX(1); }
  to   { transform: scaleX(0); }
}

.toast-progress {
  animation: toast-shrink linear forwards;
}
</style>
