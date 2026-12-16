import { defineStore } from 'pinia'
import { ref } from 'vue'
import { produccionService } from '@/services/produccionService'
import type { Produccion, ProduccionForm } from '@/types/produccion'

export const useProduccionStore = defineStore('produccion', () => {
  const producciones = ref<Produccion[]>([])
  const loading = ref(false)
  const error = ref<string | null>(null)

  async function fetchAll(parcelaId?: number, campana?: string) {
    loading.value = true
    error.value = null
    try {
      const res = await produccionService.getAll(parcelaId, campana)
      producciones.value = res.data
    } catch {
      error.value = 'Error al cargar la producción'
    } finally {
      loading.value = false
    }
  }

  async function create(form: ProduccionForm) {
    const res = await produccionService.create(form)
    producciones.value.unshift(res.data)
    return res.data
  }

  async function update(id: number, form: Partial<ProduccionForm>) {
    const res = await produccionService.update(id, form)
    const idx = producciones.value.findIndex((p: Produccion) => p.id === id)
    if (idx !== -1) producciones.value[idx] = res.data
    return res.data
  }

  async function remove(id: number) {
    await produccionService.remove(id)
    producciones.value = producciones.value.filter((p: Produccion) => p.id !== id)
  }

  return { producciones, loading, error, fetchAll, create, update, remove }
})
