import axios, { type AxiosError } from 'axios'
import { useToast } from '@/composables/useToast'

const api = axios.create({
  baseURL: '/api',
  withCredentials: true,
  headers: {
    'Accept': 'application/json',
    'Content-Type': 'application/json',
  },
})

// Obtiene el cookie CSRF de Sanctum antes de peticiones que modifican datos
export async function initCsrf(): Promise<void> {
  await axios.get('/sanctum/csrf-cookie', { withCredentials: true })
}

// Estas peticiones ya muestran su propio error en pantalla
const CON_ERROR_PROPIO = /auth\/|push-subscriptions/
const CON_ERROR_PROPIO_AL_CREAR = /tipos-tratamiento|responsables/

function avisarError(error: AxiosError<{ errors?: Record<string, string[]> }>): void {
  const { url = '', method = 'get' } = error.config ?? {}
  if (method === 'get' || CON_ERROR_PROPIO.test(url)) return
  if (method === 'post' && CON_ERROR_PROPIO_AL_CREAR.test(url)) return

  const esTipoEnUso = method === 'delete' && url.includes('tipos-tratamiento')
  const detalle = esTipoEnUso ? error.response?.data.errors?.nombre?.[0] : undefined
  const generico = error.response?.status === 422
    ? 'No se pudo guardar: revisa los datos'
    : 'No se pudo completar. Comprueba la conexión e inténtalo de nuevo'

  useToast().show(detalle ?? generico, 'error')
}

// Redirige a /login si la sesión caduca (401, o 419 si caducó el token CSRF);
// el resto de fallos al guardar o borrar se muestran al usuario.
api.interceptors.response.use(
  (response) => response,
  (error: AxiosError<{ errors?: Record<string, string[]> }>) => {
    const status = error.response?.status
    const sinSesion = status === 401 || status === 419
    if (sinSesion && !window.location.pathname.includes('/login')) {
      window.location.href = '/login'
    } else {
      avisarError(error)
    }
    return Promise.reject(error)
  },
)

export default api
