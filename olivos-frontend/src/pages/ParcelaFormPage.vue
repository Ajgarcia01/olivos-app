<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useParcelasStore } from '@/stores/parcelas'
import { parcelaService }   from '@/services/parcelaService'
import ParcelaForm          from '@/components/parcelas/ParcelaForm.vue'
import { usePageHeader }    from '@/composables/usePageHeader'
import { useToast }         from '@/composables/useToast'
import type { Parcela, ParcelaForm as ParcelaFormType } from '@/types/parcela'

const route  = useRoute()
const router = useRouter()
const store  = useParcelasStore()
const { show: toast }                   = useToast()
const { setHeader, setSaving, clearHeader } = usePageHeader()

const isEditing = computed(() => !!route.params['id'])
const loading   = ref(false)
const saving    = ref(false)
const parcela   = ref<Parcela | null>(null)
const formRef   = ref<InstanceType<typeof ParcelaForm> | null>(null)

onMounted(async () => {
  setHeader({
    title:  isEditing.value ? 'Editar parcela' : 'Nueva parcela',
    saving: false,
    onBack: () => router.push({ name: 'parcelas' }),
    onSave: () => formRef.value?.submit(),
  })

  if (!isEditing.value) return

  loading.value = true
  try {
    const res = await parcelaService.getOne(Number(route.params['id']))
    parcela.value = res.data
  } finally {
    loading.value = false
  }
})

watch(saving, val => setSaving(val))
onUnmounted(() => clearHeader())

async function handleSubmit(form: ParcelaFormType) {
  saving.value = true
  try {
    if (isEditing.value) {
      await store.update(Number(route.params['id']), form)
      toast('Parcela actualizada')
      router.push({ name: 'parcelas' })
    } else {
      await store.create(form)
      toast('Parcela creada')
      router.push({ name: 'parcelas' })
    }
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div class="max-w-2xl mx-auto">

    <!-- Carga -->
    <div v-if="loading" class="space-y-4 pt-2 animate-pulse">
      <div v-for="i in 3" :key="i"
           class="bg-surface rounded-[var(--radius-card)] border border-border p-5"
           style="box-shadow: var(--shadow-card);">
        <div class="h-3 w-24 bg-border rounded mb-4"></div>
        <div class="h-10 bg-border-strong rounded mb-3"></div>
        <div class="h-10 bg-border rounded"></div>
      </div>
    </div>

    <!-- Formulario -->
    <div v-else class="pt-2 pb-8">
      <ParcelaForm
        ref="formRef"
        :parcela="parcela"
        @submit="handleSubmit"
        @cancel="router.push({ name: 'parcelas' })"
      />
    </div>

  </div>
</template>
