import { defineStore } from 'pinia'
import { ref } from 'vue'
import { productosService } from '@/services/productosService'
import type { Producto, ProductoForm } from '@/types/producto'

export const useProductosStore = defineStore('productos', () => {
  const productos = ref<Producto[]>([])
  const loading   = ref(false)
  const error     = ref<string | null>(null)

  async function fetchAll() {
    if (productos.value.length) return
    loading.value = true
    error.value   = null
    try {
      const res = await productosService.getAll()
      productos.value = res.data
    } catch {
      error.value = 'Error al cargar el catálogo'
    } finally {
      loading.value = false
    }
  }

  async function create(form: ProductoForm) {
    const res = await productosService.create(form)
    productos.value.push(res.data)
    productos.value.sort((a, b) => a.nombre.localeCompare(b.nombre))
    return res.data
  }

  async function update(id: number, form: Partial<ProductoForm>) {
    const res = await productosService.update(id, form)
    const idx = productos.value.findIndex(p => p.id === id)
    if (idx !== -1) productos.value[idx] = res.data
    productos.value.sort((a, b) => a.nombre.localeCompare(b.nombre))
    return res.data
  }

  async function remove(id: number) {
    await productosService.remove(id)
    productos.value = productos.value.filter(p => p.id !== id)
  }

  return { productos, loading, error, fetchAll, create, update, remove }
})
