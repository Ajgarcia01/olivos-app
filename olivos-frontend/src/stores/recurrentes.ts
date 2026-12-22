import { defineStore } from 'pinia'
import { ref } from 'vue'
import { recurrenteService, type Aplicacion } from '@/services/recurrenteService'
import { useTratamientosStore } from '@/stores/tratamientos'
import type { Recurrente } from '@/types/recurrente'
import type { TratamientoForm } from '@/types/tratamiento'

export const useRecurrentesStore = defineStore('recurrentes', () => {
  const recurrentes = ref<Recurrente[]>([])
  const loading = ref(false)
  const error   = ref<string | null>(null)

  async function fetchAll() {
    loading.value = true
    error.value   = null
    try {
      recurrentes.value = (await recurrenteService.getAll()).data
    } catch {
      error.value = 'Error al cargar los recurrentes'
    } finally {
      loading.value = false
    }
  }

  async function desdeTratamiento(tratamientoId: number, cadaDias: number) {
    await recurrenteService.desdeTratamiento(tratamientoId, cadaDias)
    await Promise.all([fetchAll(), useTratamientosStore().fetchAll()])
  }

  async function vincular(tratamientoId: number, recurrenteId: number) {
    await recurrenteService.vincular(tratamientoId, recurrenteId)
    await Promise.all([fetchAll(), useTratamientosStore().fetchAll()])
  }

  async function update(id: number, datos: { cada_dias?: number; activo?: boolean }) {
    await recurrenteService.update(id, datos)
    await fetchAll()
  }

  async function create(form: TratamientoForm) {
    await recurrenteService.create(form)
    await fetchAll()
  }

  async function hecho(id: number, datos: Aplicacion) {
    await recurrenteService.hecho(id, datos)
    await Promise.all([fetchAll(), useTratamientosStore().fetchAll()])
  }

  async function posponer(id: number, fecha: string) {
    await recurrenteService.posponer(id, fecha)
    await fetchAll()
  }

  return { recurrentes, loading, error, fetchAll, create, desdeTratamiento, vincular, update, hecho, posponer }
})
