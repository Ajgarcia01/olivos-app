<script setup lang="ts">
import AppConfirm from '@/components/ui/AppConfirm.vue'
import AppToast   from '@/components/ui/AppToast.vue'
</script>

<template>
  <RouterView />
  <AppConfirm />
  <AppToast />
</template>
