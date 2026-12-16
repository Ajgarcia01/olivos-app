import type { Parcela } from './parcela'

export interface Produccion {
  id: number
  parcela_id: number
  campana: string
  kg: string
  fecha_recogida: string | null
  notas: string | null
  parcela?: Parcela
  created_at: string
}

export interface ProduccionForm {
  parcela_id: number | null
  campana: string
  kg: number | null
  fecha_recogida: string | null
  notas: string | null
}
