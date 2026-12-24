import { defineStore } from 'pinia'
import { ref } from 'vue'
import { tratamientoService } from '@/services/tratamientoService'
import type { Tratamiento, TratamientoForm } from '@/types/tratamiento'

export const useTratamientosStore = defineStore('tratamientos', () => {
  const tratamientos = ref<Tratamiento[]>([])
  const loading = ref(false)
  const error = ref<string | null>(null)

  async function fetchAll(parcelaId?: number, tipo?: string) {
    loading.value = true
    error.value = null
    try {
      const res = await tratamientoService.getAll(parcelaId, tipo)
      tratamientos.value = res.data
    } catch {
      error.value = 'Error al cargar los tratamientos'
    } finally {
      loading.value = false
    }
  }

  // Mismo orden que devuelve el servidor, para que la agrupación por mes no se rompa
  function ordenar() {
    tratamientos.value.sort((a, b) => b.fecha.localeCompare(a.fecha))
  }

  async function create(form: TratamientoForm) {
    const res = await tratamientoService.create(form)
    tratamientos.value.unshift(res.data)
    ordenar()
    return res.data
  }

  async function update(id: number, form: Partial<TratamientoForm>) {
    const res = await tratamientoService.update(id, form)
    const idx = tratamientos.value.findIndex((t: Tratamiento) => t.id === id)
    if (idx !== -1) tratamientos.value[idx] = res.data
    ordenar()
    return res.data
  }

  async function remove(id: number) {
    await tratamientoService.remove(id)
    tratamientos.value = tratamientos.value.filter((t: Tratamiento) => t.id !== id)
  }

  return { tratamientos, loading, error, fetchAll, create, update, remove }
})
