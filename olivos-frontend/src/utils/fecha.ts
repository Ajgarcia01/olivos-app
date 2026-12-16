export function formatFecha(fecha: string | null | undefined): string {
  if (!fecha) return '—'
  const parts = fecha.split('-')
  if (parts.length !== 3) return fecha
  const [y, m, d] = parts
  return `${d}/${m}/${y}`
}
