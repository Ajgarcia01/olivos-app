import api from './api'
import type { Parcela, ParcelaForm } from '@/types/parcela'

export const parcelaService = {
  getAll(): Promise<{ data: Parcela[] }> {
    return api.get('/parcelas').then(r => r.data)
  },

  getOne(id: number): Promise<{ data: Parcela }> {
    return api.get(`/parcelas/${id}`).then(r => r.data)
  },

  create(form: ParcelaForm): Promise<{ data: Parcela }> {
    return api.post('/parcelas', form).then(r => r.data)
  },

  update(id: number, form: Partial<ParcelaForm>): Promise<{ data: Parcela }> {
    return api.put(`/parcelas/${id}`, form).then(r => r.data)
  },

  remove(id: number): Promise<void> {
    return api.delete(`/parcelas/${id}`)
  },
}
