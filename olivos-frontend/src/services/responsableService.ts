import api from './api'
import type { Responsable, ResponsableForm } from '@/types/responsable'

export const responsableService = {
  getAll(): Promise<{ data: Responsable[] }> {
    return api.get('/responsables').then(r => r.data)
  },

  create(form: ResponsableForm): Promise<{ data: Responsable }> {
    return api.post('/responsables', form).then(r => r.data)
  },

  remove(id: number): Promise<void> {
    return api.delete(`/responsables/${id}`)
  },
}
