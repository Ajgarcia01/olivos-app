<script setup lang="ts">
withDefaults(defineProps<{
  variant?: 'primary' | 'secondary' | 'danger' | 'ghost'
  size?:    'sm' | 'md' | 'lg'
}>(), { variant: 'primary', size: 'md' })
</script>

<template>
  <button
    :class="[
      // Base
      'inline-flex items-center justify-center font-medium transition-colors duration-150',
      'disabled:opacity-50 disabled:cursor-not-allowed',
      'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-1',

      // Tamaño
      size === 'sm' && 'px-3 py-1.5 text-xs gap-1.5 rounded-[var(--radius-btn)]',
      size === 'md' && 'px-4 py-2   text-sm gap-2   rounded-[var(--radius-btn)]',
      size === 'lg' && 'px-5 py-2.5 text-sm gap-2   rounded-[var(--radius-btn)] w-full justify-center',

      // Variante
      variant === 'primary'   && 'bg-primary   text-white hover:bg-primary-dark   focus-visible:ring-primary   shadow-[var(--shadow-btn)]',
      variant === 'secondary' && 'bg-surface   text-ink   hover:bg-surface-subtle border border-border-strong  focus-visible:ring-border-strong',
      variant === 'danger'    && 'bg-danger    text-white hover:bg-red-700         focus-visible:ring-red-400',
      variant === 'ghost'     && 'text-ink-muted hover:bg-primary-light hover:text-primary-dark focus-visible:ring-border',
    ]"
    v-bind="$attrs"
  >
    <slot />
  </button>
</template>
