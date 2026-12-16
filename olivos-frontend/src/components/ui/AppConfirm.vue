<script setup lang="ts">
import { confirmState, resolveConfirm } from '@/composables/useConfirm'
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0 scale-[0.97]"
      enter-to-class="opacity-100 scale-100"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="opacity-100 scale-100"
      leave-to-class="opacity-0 scale-[0.97]"
    >
      <div
        v-if="confirmState.open"
        class="fixed inset-0 z-[3000] flex items-end sm:items-center justify-center sm:p-4"
        role="alertdialog"
      >
        <!-- Backdrop -->
        <div
          class="absolute inset-0 bg-ink/50 backdrop-blur-[2px]"
          @click="resolveConfirm(false)"
        />

        <!-- Panel -->
        <div
          class="relative bg-surface w-full sm:max-w-sm flex flex-col
                 rounded-t-[var(--radius-card)] sm:rounded-[var(--radius-card)]
                 overflow-hidden"
          style="box-shadow: var(--shadow-modal);"
        >
          <!-- Barra de acento -->
          <div
            class="h-1 w-full flex-shrink-0"
            :class="confirmState.variant === 'warning' ? 'bg-amber-400' : 'bg-danger'"
          />

          <!-- Handle móvil -->
          <div class="sm:hidden flex justify-center pt-3 pb-1 flex-shrink-0">
            <div class="w-8 h-1 rounded-full bg-border-strong" />
          </div>

          <!-- Cuerpo -->
          <div class="px-6 pt-5 pb-6 flex flex-col items-center text-center gap-4">

            <!-- Icono -->
            <div
              class="w-14 h-14 rounded-full flex items-center justify-center flex-shrink-0"
              :class="confirmState.variant === 'warning' ? 'bg-amber-50' : 'bg-danger-light'"
            >
              <svg
                xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"
                class="w-7 h-7"
                :class="confirmState.variant === 'warning' ? 'text-amber-500' : 'text-danger'"
              >
                <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/>
              </svg>
            </div>

            <!-- Textos -->
            <div class="space-y-1.5">
              <h3 class="text-base font-bold text-ink leading-snug">{{ confirmState.title }}</h3>
              <p v-if="confirmState.message" class="text-sm text-ink-muted leading-relaxed">
                {{ confirmState.message }}
              </p>
            </div>

            <!-- Botones -->
            <div class="flex gap-3 w-full">
              <button
                type="button"
                class="flex-1 px-4 py-2.5 text-sm font-medium text-ink
                       bg-surface border border-border hover:bg-surface-subtle
                       rounded-[var(--radius-btn)] transition-colors"
                @click="resolveConfirm(false)"
              >
                {{ confirmState.cancelLabel }}
              </button>
              <button
                type="button"
                class="flex-1 px-4 py-2.5 text-sm font-semibold text-white
                       rounded-[var(--radius-btn)] transition-colors"
                :class="confirmState.variant === 'warning'
                  ? 'bg-amber-500 hover:bg-amber-600'
                  : 'bg-danger hover:bg-red-700'"
                @click="resolveConfirm(true)"
              >
                {{ confirmState.confirmLabel }}
              </button>
            </div>

          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
