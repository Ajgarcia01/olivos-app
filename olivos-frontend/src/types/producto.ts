export interface Producto {
  id: number
  nombre: string
  descripcion: string | null
  unidad_medida: string | null
  created_at: string
}

export interface ProductoForm {
  nombre: string
  descripcion: string | null
  unidad_medida: string | null
}
