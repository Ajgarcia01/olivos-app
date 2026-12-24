import type { Parcela } from './parcela'
import type { Producto } from './tratamiento'

export interface Recurrente {
  id: number
  parcela_id: number
  parcela?: Parcela
  cada_dias: number
  activo: boolean
  proxima_fecha: string
  aviso_desde: string
  ultima_fecha: string | null
  plantilla: {
    tipo: string | null
    productos: Producto[] | null
    responsable: string | null
  }
}
