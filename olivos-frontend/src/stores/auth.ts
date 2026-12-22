import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { authService } from '@/services/authService'
import type { AuthUser, PreferenciasAviso } from '@/types/auth'

export const useAuthStore = defineStore('auth', () => {
  const user        = ref<AuthUser | null>(null)
  const loading     = ref(false)
  const initialized = ref(false)

  const isAuthenticated = computed(() => user.value !== null)

  /**
   * Verifica la sesión existente una única vez al arrancar la app.
   * Las llamadas subsiguientes son no-op.
   */
  async function init(): Promise<void> {
    if (initialized.value) return
    user.value        = await authService.me()
    initialized.value = true
  }

  async function login(email: string, password: string, remember: boolean): Promise<void> {
    loading.value = true
    try {
      user.value = await authService.login(email, password, remember)
    } finally {
      loading.value = false
    }
  }

  async function logout(): Promise<void> {
    await authService.logout()
    user.value        = null
    initialized.value = false
  }

  async function updateProfile(name: string, email: string, avisos?: PreferenciasAviso): Promise<void> {
    user.value = await authService.updateProfile(name, email, avisos)
  }

  return {
    user,
    loading,
    initialized,
    isAuthenticated,
    init,
    login,
    logout,
    updateProfile,
  }
})
