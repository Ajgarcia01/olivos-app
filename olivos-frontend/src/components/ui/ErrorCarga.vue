<script setup lang="ts">
defineEmits<{ reintentar: [] }>()
</script>

<template>
  <div class="flex flex-col items-center text-center gap-3 py-8 px-4 bg-surface
              rounded-[var(--radius-card)] border border-border"
       style="box-shadow: var(--shadow-card);">
    <p class="text-sm text-ink-muted">No se pudieron cargar los datos. Comprueba la conexión.</p>
    <button type="button"
            class="h-10 px-5 text-sm font-semibold text-white bg-primary rounded-[var(--radius-btn)]"
            @click="$emit('reintentar')">
      Reintentar
    </button>
  </div>
</template>
