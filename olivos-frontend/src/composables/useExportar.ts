import { ref } from 'vue'
import { tratamientoService } from '@/services/tratamientoService'
import { produccionService }  from '@/services/produccionService'
import { useToast }           from '@/composables/useToast'
import { descargarExcel }     from '@/utils/excel'
import { fechaIso }           from '@/utils/fecha'

// Se construye con la hora local para que no cambie de día
const comoFecha = (iso: string | null) => (iso ? new Date(`${iso}T00:00:00`) : null)
const comoNumero = (v: string | number | null) => (v === null ? null : Number(v))

export function useExportar() {
  const exportando = ref(false)
  const { show: toast } = useToast()

  async function exportar(): Promise<void> {
    exportando.value = true
    try {
      const [tratamientos, cosechas] = await Promise.all([
        tratamientoService.getAll(),
        produccionService.getAll(),
      ])

      descargarExcel(`finca-${fechaIso()}.xlsx`, [
        {
          nombre: 'Tratamientos',
          columnas: ['Fecha', 'Parcela', 'Tipo', 'Productos', 'Responsable', 'Horas', 'Coste (€)', 'Notas'],
          filas: tratamientos.data.map(t => [
            comoFecha(t.fecha),
            t.parcela?.nombre ?? '',
            t.tipo,
            (t.productos ?? []).map(p => (p.dosis ? `${p.nombre} (${p.dosis})` : p.nombre)).join(', '),
            t.responsable,
            t.tiempo_dedicado,
            comoNumero(t.coste),
            t.notas,
          ]),
        },
        {
          nombre: 'Cosechas',
          columnas: ['Campaña', 'Parcela', 'Kg', 'Fecha de recogida', 'Notas'],
          filas: cosechas.data.map(c => [
            c.campana,
            c.parcela?.nombre ?? '',
            comoNumero(c.kg),
            comoFecha(c.fecha_recogida),
            c.notas,
          ]),
        },
      ])
    } catch {
      toast('No se pudo exportar. Comprueba la conexión', 'error')
    } finally {
      exportando.value = false
    }
  }

  return { exportando, exportar }
}
