<script setup lang="ts">
import { ref, nextTick, onMounted } from 'vue'

const props = withDefaults(defineProps<{
  title: string
  subtitle?: string
  label: string
  placeholder?: string
  confirmLabel?: string
}>(), {
  confirmLabel: 'Confirmar',
})

const emit = defineEmits<{
  confirm: [valor: string]
  close:   []
}>()

const valor   = ref('')
const error   = ref('')
const saving  = ref(false)
const inputEl = ref<HTMLInputElement | null>(null)

defineExpose({ setError: (msg: string) => { error.value = msg; saving.value = false } })

onMounted(() => {
  nextTick(() => inputEl.value?.focus())
})

function confirmar() {
  if (!valor.value.trim()) {
    error.value = 'Escribe un nombre.'
    return
  }
  error.value  = ''
  saving.value = true
  emit('confirm', valor.value.trim())
}
</script>

<template>
  <Teleport to="body">
    <div class="fixed inset-0 z-[300] flex items-end justify-center sm:items-center"
         style="background: rgba(0,0,0,0.45); backdrop-filter: blur(3px);"
         @click.self="emit('close')">
      <div class="w-full max-w-sm bg-white rounded-t-[28px] sm:rounded-[24px] p-6 space-y-5"
           style="padding-bottom: max(1.5rem, env(safe-area-inset-bottom)); box-shadow: 0 -4px 40px rgba(0,0,0,0.15);">

        <!-- Cabecera -->
        <div class="flex items-start gap-3">
          <div class="w-10 h-10 rounded-full bg-primary-light flex items-center justify-center flex-shrink-0">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-5 h-5 text-primary">
              <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z"/>
            </svg>
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-base font-bold text-ink leading-snug">{{ props.title }}</p>
            <p v-if="props.subtitle" class="text-sm text-ink-subtle mt-0.5">{{ props.subtitle }}</p>
          </div>
        </div>

        <!-- Campo -->
        <div>
          <label class="block text-xs font-semibold text-ink-subtle uppercase tracking-wide mb-1.5">
            {{ props.label }}
          </label>
          <input
            ref="inputEl"
            v-model="valor"
            type="text"
            :placeholder="props.placeholder"
            class="w-full border border-border rounded-[var(--radius-input)] px-3 py-2.5
                   text-sm text-ink bg-surface placeholder:text-ink-subtle
                   focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition-colors"
            @input="error = ''"
            @keyup.enter="confirmar"
          />
          <p v-if="error" class="mt-1.5 text-xs text-danger">{{ error }}</p>
        </div>

        <!-- Botones -->
        <div class="flex gap-3">
          <button type="button"
                  class="px-4 h-11 flex-shrink-0 rounded-[var(--radius-btn)] text-sm font-medium
                         text-ink-muted hover:text-ink hover:bg-surface-subtle transition-colors"
                  @click="emit('close')">
            Cancelar
          </button>
          <button type="button" :disabled="saving"
                  class="flex-1 h-11 flex items-center justify-center gap-2
                         text-sm font-semibold text-white rounded-[var(--radius-btn)]
                         disabled:opacity-60 transition-all"
                  style="background: linear-gradient(135deg, var(--color-primary-dark) 0%, var(--color-primary) 100%);"
                  @click="confirmar">
            <svg v-if="saving" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            <svg v-else xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="w-4 h-4">
              <path d="M13.485 1.929a.75.75 0 01.086 1.058l-7.5 9a.75.75 0 01-1.127.06l-3.5-3.5a.75.75 0 111.06-1.06l2.896 2.895 6.984-8.382a.75.75 0 011.101-.071z"/>
            </svg>
            {{ props.confirmLabel }}
          </button>
        </div>

      </div>
    </div>
  </Teleport>
</template>
