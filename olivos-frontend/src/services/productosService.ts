import api from './api'
import type { Producto, ProductoForm } from '@/types/producto'

export const productosService = {
  getAll(): Promise<{ data: Producto[] }> {
    return api.get('/productos').then(r => r.data)
  },

  create(form: ProductoForm): Promise<{ data: Producto }> {
    return api.post('/productos', form).then(r => r.data)
  },

  update(id: number, form: Partial<ProductoForm>): Promise<{ data: Producto }> {
    return api.put(`/productos/${id}`, form).then(r => r.data)
  },

  remove(id: number): Promise<void> {
    return api.delete(`/productos/${id}`)
  },
}
