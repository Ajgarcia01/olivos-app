import api from './api'
import type { Produccion, ProduccionForm } from '@/types/produccion'

export const produccionService = {
  getAll(parcelaId?: number, campana?: string): Promise<{ data: Produccion[] }> {
    return api.get('/producciones', { params: { parcela_id: parcelaId, campana } }).then(r => r.data)
  },

  getOne(id: number): Promise<{ data: Produccion }> {
    return api.get(`/producciones/${id}`).then(r => r.data)
  },

  create(form: ProduccionForm): Promise<{ data: Produccion }> {
    return api.post('/producciones', form).then(r => r.data)
  },

  update(id: number, form: Partial<ProduccionForm>): Promise<{ data: Produccion }> {
    return api.put(`/producciones/${id}`, form).then(r => r.data)
  },

  remove(id: number): Promise<void> {
    return api.delete(`/producciones/${id}`)
  },
}
