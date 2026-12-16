import api from './api'

export interface ResumenGeneral {
  total_parcelas: number
  total_tratamientos: number
  campanas: string[]
  kg_por_campana: { campana: string; total_kg: string }[]
  coste_total: string | null
  total_horas_dedicadas: number
}

export interface ResumenParcela {
  parcela: string
  total_tratamientos: number
  total_horas_dedicadas: number
  coste_total: string | null
  costes_por_tipo: { tipo: string; total: number; cantidad: number }[]
  kg_por_campana: { campana: string; total_kg: string }[]
}

export const resumenService = {
  general(): Promise<ResumenGeneral> {
    return api.get('/resumen').then(r => r.data)
  },

  porParcela(parcelaId: number): Promise<ResumenParcela> {
    return api.get(`/resumen/parcela/${parcelaId}`).then(r => r.data)
  },
}
