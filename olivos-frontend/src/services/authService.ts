import api, { initCsrf } from './api'
import type { AuthUser, PreferenciasAviso } from '@/types/auth'

export const authService = {

  /**
   * Obtiene el CSRF cookie, luego envía las credenciales.
   * Sanctum SPA requiere el cookie antes de cualquier POST.
   */
  async login(email: string, password: string, remember: boolean): Promise<AuthUser> {
    await initCsrf()
    const { data } = await api.post<{ user: AuthUser }>('auth/login', {
      email,
      password,
      remember,
    })
    return data.user
  },

  async logout(): Promise<void> {
    await api.post('auth/logout')
  },

  async updateProfile(name: string, email: string, avisos?: PreferenciasAviso): Promise<AuthUser> {
    const { data } = await api.put<{ user: AuthUser }>('auth/profile', { name, email, ...avisos })
    return data.user
  },

  async updatePassword(payload: {
    current_password: string
    password: string
    password_confirmation: string
  }): Promise<void> {
    await api.put('auth/password', payload)
  },

  /**
   * Comprueba la sesión activa al cargar la app.
   * Devuelve null si no hay sesión (401) sin propagar el error.
   */
  async me(): Promise<AuthUser | null> {
    try {
      const { data } = await api.get<{ user: AuthUser }>('auth/me')
      return data.user
    } catch {
      return null
    }
  },
}
