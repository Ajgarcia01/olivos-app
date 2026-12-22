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
