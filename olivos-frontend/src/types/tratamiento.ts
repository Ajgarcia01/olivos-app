import type { Parcela } from './parcela'

export interface Producto {
  nombre: string
  dosis: string | null
  producto_id?: number | null
}

export interface Tratamiento {
  id: number
  parcela_id: number
  tipo: string | null
  productos: Producto[]
  fecha: string
  coste: string | null
  notas: string | null
  responsable: string | null
  tiempo_dedicado: number | null
  recordatorio_activo: boolean
  frecuencia: string | null
  proxima_fecha: string | null
  avisar_dia_antes: boolean
  parcela?: Parcela
  created_at: string
}

export interface TratamientoForm {
  parcela_id: number | null
  tipo: string | null
  productos: Producto[]
  fecha: string
  coste: number | null
  notas: string | null
  responsable: string | null
  tiempo_dedicado: number | null
  recordatorio_activo: boolean
  frecuencia: string | null
  proxima_fecha: string | null
  avisar_dia_antes: boolean
}
