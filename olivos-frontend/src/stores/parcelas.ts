import { defineStore } from 'pinia'
import { ref } from 'vue'
import { parcelaService } from '@/services/parcelaService'
import type { Parcela, ParcelaForm } from '@/types/parcela'

export const useParcelasStore = defineStore('parcelas', () => {
  const parcelas = ref<Parcela[]>([])
  const loading = ref(false)
  const error = ref<string | null>(null)

  async function fetchAll() {
    loading.value = true
    error.value = null
    try {
      const res = await parcelaService.getAll()
      parcelas.value = res.data
    } catch {
      error.value = 'Error al cargar las parcelas'
    } finally {
      loading.value = false
    }
  }

  async function create(form: ParcelaForm) {
    const res = await parcelaService.create(form)
    parcelas.value.push(res.data)
    return res.data
  }

  async function update(id: number, form: Partial<ParcelaForm>) {
    const res = await parcelaService.update(id, form)
    const idx = parcelas.value.findIndex((p: Parcela) => p.id === id)
    if (idx !== -1) parcelas.value[idx] = res.data
    return res.data
  }

  async function remove(id: number) {
    await parcelaService.remove(id)
    parcelas.value = parcelas.value.filter((p: Parcela) => p.id !== id)
  }

  return { parcelas, loading, error, fetchAll, create, update, remove }
})
