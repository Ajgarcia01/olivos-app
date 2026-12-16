<script setup lang="ts">
interface Opcion { value: string; label: string; color: string }

defineProps<{
  opciones: Opcion[]
  seleccionado: string
}>()

const emit = defineEmits<{
  select: [value: string]
  close:  []
}>()
</script>

<template>
  <Teleport to="body">
    <div class="fixed inset-0 z-[300] flex items-end justify-center sm:items-center"
         style="background: rgba(0,0,0,0.45);"
         @click.self="emit('close')">
      <div class="w-full max-w-sm bg-white rounded-t-[28px] sm:rounded-[24px] flex flex-col max-h-[80dvh]"
           style="box-shadow: 0 -4px 40px rgba(0,0,0,0.15);">

        <!-- Cabecera -->
        <div class="px-5 pt-5 pb-3 flex items-center justify-between flex-shrink-0">
          <p class="text-base font-bold text-ink">Filtrar por tipo</p>
          <button
            class="w-8 h-8 flex items-center justify-center rounded-full
                   text-ink-subtle hover:bg-surface-subtle transition-colors"
            @click="emit('close')"
          >
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="w-4 h-4">
              <path d="M3.72 3.72a.75.75 0 011.06 0L8 6.94l3.22-3.22a.75.75 0 111.06 1.06L9.06 8l3.22 3.22a.75.75 0 11-1.06 1.06L8 9.06l-3.22 3.22a.75.75 0 01-1.06-1.06L6.94 8 3.72 4.78a.75.75 0 010-1.06z"/>
            </svg>
          </button>
        </div>

        <!-- Lista -->
        <div class="overflow-y-auto flex-1 px-5 pb-5" style="padding-bottom: max(1.25rem, env(safe-area-inset-bottom));">
          <div class="flex flex-col divide-y divide-border border-t border-border">
            <button
              type="button"
              class="flex items-center gap-3 py-3.5 text-left hover:bg-surface-subtle transition-colors -mx-1 px-1 rounded-[var(--radius-input)]"
              @click="emit('select', '')"
            >
              <span class="w-2.5 h-2.5 rounded-full flex-shrink-0 bg-ink"></span>
              <span class="flex-1 text-sm font-semibold text-ink">Todos</span>
              <svg v-if="!seleccionado" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4 text-primary flex-shrink-0">
                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd"/>
              </svg>
            </button>
            <button
              v-for="opt in opciones"
              :key="opt.value"
              type="button"
              class="flex items-center gap-3 py-3.5 text-left hover:bg-surface-subtle transition-colors -mx-1 px-1 rounded-[var(--radius-input)]"
              @click="emit('select', opt.value)"
            >
              <span class="w-2.5 h-2.5 rounded-full flex-shrink-0" :style="{ background: opt.color }"></span>
              <span class="flex-1 text-sm font-semibold text-ink">{{ opt.label }}</span>
              <svg v-if="seleccionado === opt.value" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4 text-primary flex-shrink-0">
                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd"/>
              </svg>
            </button>
          </div>
        </div>

      </div>
    </div>
  </Teleport>
</template>
