import api from './api'
import type { Tratamiento, TratamientoForm } from '@/types/tratamiento'

export const tratamientoService = {
  getAll(parcelaId?: number, tipo?: string): Promise<{ data: Tratamiento[] }> {
    return api.get('/tratamientos', { params: { parcela_id: parcelaId, tipo } }).then(r => r.data)
  },

  getOne(id: number): Promise<{ data: Tratamiento }> {
    return api.get(`/tratamientos/${id}`).then(r => r.data)
  },

  create(form: TratamientoForm): Promise<{ data: Tratamiento }> {
    return api.post('/tratamientos', form).then(r => r.data)
  },

  update(id: number, form: Partial<TratamientoForm>): Promise<{ data: Tratamiento }> {
    return api.put(`/tratamientos/${id}`, form).then(r => r.data)
  },

  remove(id: number): Promise<void> {
    return api.delete(`/tratamientos/${id}`)
  },
}
