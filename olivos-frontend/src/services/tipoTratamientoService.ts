import api from './api'
import type { TipoTratamiento, TipoTratamientoForm } from '@/types/tipoTratamiento'

export const tipoTratamientoService = {
  getAll(): Promise<{ data: TipoTratamiento[] }> {
    return api.get('/tipos-tratamiento').then(r => r.data)
  },

  create(form: TipoTratamientoForm): Promise<{ data: TipoTratamiento }> {
    return api.post('/tipos-tratamiento', form).then(r => r.data)
  },

  remove(id: number): Promise<void> {
    return api.delete(`/tipos-tratamiento/${id}`)
  },
}
