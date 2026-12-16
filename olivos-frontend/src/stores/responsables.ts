import { defineStore } from 'pinia'
import { ref } from 'vue'
import { responsableService } from '@/services/responsableService'
import type { Responsable, ResponsableForm } from '@/types/responsable'

export const useResponsablesStore = defineStore('responsables', () => {
  const responsables = ref<Responsable[]>([])
  const loading = ref(false)
  const error   = ref<string | null>(null)

  async function fetchAll() {
    if (responsables.value.length) return
    loading.value = true
    error.value   = null
    try {
      const res = await responsableService.getAll()
      responsables.value = res.data
    } catch {
      error.value = 'Error al cargar los responsables'
    } finally {
      loading.value = false
    }
  }

  async function create(form: ResponsableForm) {
    const res = await responsableService.create(form)
    responsables.value.push(res.data)
    responsables.value.sort((a, b) => a.nombre.localeCompare(b.nombre))
    return res.data
  }

  async function remove(id: number) {
    await responsableService.remove(id)
    responsables.value = responsables.value.filter(r => r.id !== id)
  }

  return { responsables, loading, error, fetchAll, create, remove }
})
