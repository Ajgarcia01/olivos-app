import api from './api'
import type { Recurrente } from '@/types/recurrente'
import type { Tratamiento, TratamientoForm } from '@/types/tratamiento'

export interface Aplicacion {
  fecha: string
  responsable: string | null
  tiempo_dedicado: number | null
}

export const recurrenteService = {
  getAll(): Promise<{ data: Recurrente[] }> {
    return api.get('/recurrentes').then(r => r.data)
  },

  desdeTratamiento(tratamientoId: number, cada_dias: number): Promise<{ data: Recurrente }> {
    return api.post(`/tratamientos/${tratamientoId}/recurrente`, { cada_dias }).then(r => r.data)
  },

  vincular(tratamientoId: number, recurrente_id: number): Promise<{ data: Recurrente }> {
    return api.post(`/tratamientos/${tratamientoId}/vincular`, { recurrente_id }).then(r => r.data)
  },

  update(id: number, datos: { cada_dias?: number; activo?: boolean }): Promise<{ data: Recurrente }> {
    return api.put(`/recurrentes/${id}`, datos).then(r => r.data)
  },

  create(form: TratamientoForm): Promise<{ data: Recurrente }> {
    return api.post('/recurrentes', form).then(r => r.data)
  },

  hecho(id: number, datos: Aplicacion): Promise<{ data: Tratamiento }> {
    return api.post(`/recurrentes/${id}/hecho`, datos).then(r => r.data)
  },

  posponer(id: number, fecha: string): Promise<{ data: Recurrente }> {
    return api.post(`/recurrentes/${id}/posponer`, { fecha }).then(r => r.data)
  },
}
