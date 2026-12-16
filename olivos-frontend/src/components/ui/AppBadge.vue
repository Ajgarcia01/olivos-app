<script setup lang="ts">
import { computed } from 'vue'
import { useTipoTratamientoMeta, hexToRgba } from '@/composables/useTipoTratamientoMeta'

const props = defineProps<{ tipo: string }>()

const { meta } = useTipoTratamientoMeta()
const m = computed(() => meta(props.tipo))

const estilo = computed(() => ({
  background: hexToRgba(m.value.color, 0.1),
  color:      m.value.color,
  boxShadow:  `inset 0 0 0 1px ${hexToRgba(m.value.color, 0.25)}`,
}))
</script>

<template>
  <span
    class="inline-flex items-center px-2 py-0.5 text-xs font-medium rounded-[var(--radius-badge)]"
    :style="estilo"
  >
    {{ m.label }}
  </span>
</template>
