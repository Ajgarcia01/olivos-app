export function formatFecha(fecha: string | null | undefined): string {
  if (!fecha) return '—'
  const parts = fecha.split('-')
  if (parts.length !== 3) return fecha
  const [y, m, d] = parts
  return `${d}/${m}/${y}`
}

// Fecha del dispositivo en formato YYYY-MM-DD. toISOString() la daría en UTC y
// en España desplazaría el día.
export function fechaIso(d: Date = new Date()): string {
  const mes = String(d.getMonth() + 1).padStart(2, '0')
  const dia = String(d.getDate()).padStart(2, '0')
  return `${d.getFullYear()}-${mes}-${dia}`
}

/** Hoy desplazado los días indicados, en formato YYYY-MM-DD. */
export function fechaRelativa(dias: number): string {
  const d = new Date()
  d.setDate(d.getDate() + dias)
  return fechaIso(d)
}

/** Días desde hoy hasta la fecha (negativo si ya pasó). */
export function diasHasta(fecha: string): number {
  return Math.round((Date.parse(fecha) - Date.parse(fechaIso())) / 86_400_000)
}

/** Se contestó "todavía no" y aún no ha llegado el día elegido. */
export function estaAplazado(r: { aviso_desde: string; proxima_fecha: string }): boolean {
  return r.aviso_desde !== r.proxima_fecha && diasHasta(r.aviso_desde) > 0
}

/** "mañana" o "el dd/mm/aaaa". */
export function cuandoAviso(fecha: string): string {
  return diasHasta(fecha) === 1 ? 'mañana' : `el ${formatFecha(fecha)}`
}
