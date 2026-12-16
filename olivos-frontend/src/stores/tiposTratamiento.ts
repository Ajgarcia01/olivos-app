import { defineStore } from 'pinia'
import { ref } from 'vue'
import { tipoTratamientoService } from '@/services/tipoTratamientoService'
import type { TipoTratamiento, TipoTratamientoForm } from '@/types/tipoTratamiento'

export const useTiposTratamientoStore = defineStore('tiposTratamiento', () => {
  const tipos   = ref<TipoTratamiento[]>([])
  const loading = ref(false)
  const error   = ref<string | null>(null)

  async function fetchAll() {
    if (tipos.value.length) return
    loading.value = true
    error.value   = null
    try {
      const res = await tipoTratamientoService.getAll()
      tipos.value = res.data
    } catch {
      error.value = 'Error al cargar los tipos de tratamiento'
    } finally {
      loading.value = false
    }
  }

  async function create(form: TipoTratamientoForm) {
    const res = await tipoTratamientoService.create(form)
    tipos.value.push(res.data)
    tipos.value.sort((a, b) => a.nombre.localeCompare(b.nombre))
    return res.data
  }

  async function remove(id: number) {
    await tipoTratamientoService.remove(id)
    tipos.value = tipos.value.filter(t => t.id !== id)
  }

  return { tipos, loading, error, fetchAll, create, remove }
})
