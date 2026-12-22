import { onMounted, onUnmounted } from 'vue'
import { useParcelasStore }         from '@/stores/parcelas'
import { useTratamientosStore }     from '@/stores/tratamientos'
import { useProduccionStore }       from '@/stores/produccion'
import { useProductosStore }        from '@/stores/productos'
import { useResponsablesStore }     from '@/stores/responsables'
import { useTiposTratamientoStore } from '@/stores/tiposTratamiento'
import { useRecurrentesStore }      from '@/stores/recurrentes'

/**
 * Los datos son compartidos entre usuarios: al volver a la app se vuelve a pedir
 * lo que ya estaba cargado, para ver lo que haya añadido la otra persona.
 */
export function useDatosFrescos(): void {
  const parcelas     = useParcelasStore()
  const tratamientos = useTratamientosStore()
  const produccion   = useProduccionStore()
  const productos    = useProductosStore()
  const responsables = useResponsablesStore()
  const tipos        = useTiposTratamientoStore()
  const recurrentes  = useRecurrentesStore()

  function refrescar(): void {
    if (document.visibilityState !== 'visible') return
    if (parcelas.parcelas.length)         parcelas.fetchAll()
    if (tratamientos.tratamientos.length) tratamientos.fetchAll()
    if (produccion.producciones.length)   produccion.fetchAll()
    if (productos.productos.length)       productos.fetchAll()
    if (responsables.responsables.length) responsables.fetchAll()
    if (tipos.tipos.length)               tipos.fetchAll()
    if (recurrentes.recurrentes.length)   recurrentes.fetchAll()
  }

  onMounted(() => document.addEventListener('visibilitychange', refrescar))
  onUnmounted(() => document.removeEventListener('visibilitychange', refrescar))
}
