<script setup lang="ts">
import { ref, reactive, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { authService } from '@/services/authService'
import { useToast } from '@/composables/useToast'

const router = useRouter()
const auth   = useAuthStore()
const { show: toast } = useToast()

const savingProfile  = ref(false)
const savingPassword = ref(false)
const savingNotif    = ref(false)

const profile = reactive({
  name:  auth.user?.name  ?? '',
  email: auth.user?.email ?? '',
})

const profileErrors = reactive({ name: '', email: '' })

const notif = reactive({
  hora: auth.user?.hora_recordatorios?.slice(0, 5) ?? '08:00',
})

const pwd = reactive({
  current_password: '',
  password: '',
  password_confirmation: '',
})
const pwdErrors = reactive({ current_password: '', password: '', password_confirmation: '' })

const initials = computed(() => {
  if (!auth.user?.name) return '?'
  return auth.user.name.split(' ').filter(Boolean).slice(0, 2).map(w => w[0]).join('').toUpperCase()
})

async function saveProfile() {
  profileErrors.name  = profile.name.trim() ? '' : 'El nombre es obligatorio.'
  profileErrors.email = /^[^@]+@[^@]+\.[^@]+$/.test(profile.email) ? '' : 'Email no válido.'
  if (profileErrors.name || profileErrors.email) return

  savingProfile.value = true
  try {
    await auth.updateProfile(profile.name.trim(), profile.email.trim())
    toast('Perfil actualizado')
  } catch (e: any) {
    const msg = e?.response?.data?.errors?.email?.[0]
    if (msg) profileErrors.email = msg
    else toast('No se pudo actualizar el perfil', 'error')
  } finally {
    savingProfile.value = false
  }
}

async function saveNotif() {
  savingNotif.value = true
  try {
    await auth.updateProfile(auth.user!.name, auth.user!.email, notif.hora)
    toast('Hora de aviso actualizada')
  } catch {
    toast('No se pudo actualizar la hora de aviso', 'error')
  } finally {
    savingNotif.value = false
  }
}

async function savePassword() {
  pwdErrors.current_password = pwd.current_password ? '' : 'Indica tu contraseña actual.'
  pwdErrors.password = pwd.password.length >= 8 ? '' : 'Mínimo 8 caracteres.'
  pwdErrors.password_confirmation = pwd.password === pwd.password_confirmation ? '' : 'No coinciden.'
  if (pwdErrors.current_password || pwdErrors.password || pwdErrors.password_confirmation) return

  savingPassword.value = true
  try {
    await authService.updatePassword({ ...pwd })
    toast('Contraseña actualizada')
    pwd.current_password = ''
    pwd.password = ''
    pwd.password_confirmation = ''
  } catch (e: any) {
    const msg = e?.response?.data?.errors?.current_password?.[0]
    if (msg) pwdErrors.current_password = msg
    else toast('No se pudo cambiar la contraseña', 'error')
  } finally {
    savingPassword.value = false
  }
}

async function handleLogout() {
  await auth.logout()
  router.push({ name: 'login' })
}

const inputCls = `w-full border rounded-[var(--radius-input)] px-3 py-2.5
  text-sm text-ink bg-surface placeholder:text-ink-subtle
  focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition-colors`
const sectionHeader = `flex items-center gap-3 px-5 py-3.5 border-b border-border bg-surface-subtle`
</script>

<template>
  <div class="max-w-2xl mx-auto space-y-4 pb-8">

    <!-- Cabecera con avatar -->
    <div class="flex items-center gap-4 mb-4">
      <div class="w-16 h-16 rounded-full bg-primary flex items-center justify-center
                  text-xl font-bold text-white flex-shrink-0 select-none">
        {{ initials }}
      </div>
      <div class="min-w-0">
        <h1 class="text-2xl font-bold text-ink tracking-tight truncate">{{ auth.user?.name }}</h1>
        <p class="text-sm text-ink-muted truncate">{{ auth.user?.email }}</p>
      </div>
    </div>

    <!-- Datos personales -->
    <section class="bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden"
             style="box-shadow: var(--shadow-card);">
      <div :class="sectionHeader">
        <div class="w-1 h-4 rounded-full bg-primary flex-shrink-0"></div>
        <h2 class="text-xs font-bold text-ink-muted uppercase tracking-wider">Datos personales</h2>
      </div>
      <div class="p-5 space-y-4">
        <div>
          <label class="block text-sm font-medium text-ink-muted mb-1.5">Nombre</label>
          <input
            v-model="profile.name"
            type="text"
            :class="[inputCls, profileErrors.name ? 'border-danger' : 'border-border']"
            @input="profileErrors.name = ''"
          />
          <p v-if="profileErrors.name" class="mt-1 text-xs text-danger">{{ profileErrors.name }}</p>
        </div>
        <div>
          <label class="block text-sm font-medium text-ink-muted mb-1.5">Correo electrónico</label>
          <input
            v-model="profile.email"
            type="email"
            :class="[inputCls, profileErrors.email ? 'border-danger' : 'border-border']"
            @input="profileErrors.email = ''"
          />
          <p v-if="profileErrors.email" class="mt-1 text-xs text-danger">{{ profileErrors.email }}</p>
        </div>
        <div class="flex justify-end">
          <button
            :disabled="savingProfile"
            class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-white
                   bg-primary hover:bg-primary-dark disabled:opacity-60
                   rounded-[var(--radius-btn)] transition-colors"
            @click="saveProfile"
          >
            <svg v-if="savingProfile" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            Guardar cambios
          </button>
        </div>
      </div>
    </section>

    <!-- Notificaciones -->
    <section class="bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden"
             style="box-shadow: var(--shadow-card);">
      <div :class="sectionHeader">
        <div class="w-1 h-4 rounded-full bg-primary flex-shrink-0"></div>
        <h2 class="text-xs font-bold text-ink-muted uppercase tracking-wider">Notificaciones</h2>
      </div>
      <div class="p-5 space-y-4">
        <div>
          <label class="block text-sm font-medium text-ink-muted mb-1.5">Hora de aviso de recordatorios</label>
          <input
            v-model="notif.hora"
            type="time"
            :class="[inputCls, 'border-border']"
          />
          <p class="mt-1.5 text-xs text-ink-subtle">
            Los recordatorios activos de tratamientos se avisan por notificación push a esta hora.
          </p>
        </div>
        <div class="flex justify-end">
          <button
            :disabled="savingNotif"
            class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-white
                   bg-primary hover:bg-primary-dark disabled:opacity-60
                   rounded-[var(--radius-btn)] transition-colors"
            @click="saveNotif"
          >
            <svg v-if="savingNotif" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            Guardar hora
          </button>
        </div>
      </div>
    </section>

    <!-- Contraseña -->
    <section class="bg-surface rounded-[var(--radius-card)] border border-border overflow-hidden"
             style="box-shadow: var(--shadow-card);">
      <div :class="sectionHeader">
        <div class="w-1 h-4 rounded-full bg-primary flex-shrink-0"></div>
        <h2 class="text-xs font-bold text-ink-muted uppercase tracking-wider">Cambiar contraseña</h2>
      </div>
      <div class="p-5 space-y-4">
        <div>
          <label class="block text-sm font-medium text-ink-muted mb-1.5">Contraseña actual</label>
          <input
            v-model="pwd.current_password"
            type="password"
            autocomplete="current-password"
            :class="[inputCls, pwdErrors.current_password ? 'border-danger' : 'border-border']"
            @input="pwdErrors.current_password = ''"
          />
          <p v-if="pwdErrors.current_password" class="mt-1 text-xs text-danger">{{ pwdErrors.current_password }}</p>
        </div>
        <div>
          <label class="block text-sm font-medium text-ink-muted mb-1.5">Nueva contraseña</label>
          <input
            v-model="pwd.password"
            type="password"
            autocomplete="new-password"
            :class="[inputCls, pwdErrors.password ? 'border-danger' : 'border-border']"
            @input="pwdErrors.password = ''"
          />
          <p v-if="pwdErrors.password" class="mt-1 text-xs text-danger">{{ pwdErrors.password }}</p>
        </div>
        <div>
          <label class="block text-sm font-medium text-ink-muted mb-1.5">Repetir nueva contraseña</label>
          <input
            v-model="pwd.password_confirmation"
            type="password"
            autocomplete="new-password"
            :class="[inputCls, pwdErrors.password_confirmation ? 'border-danger' : 'border-border']"
            @input="pwdErrors.password_confirmation = ''"
          />
          <p v-if="pwdErrors.password_confirmation" class="mt-1 text-xs text-danger">{{ pwdErrors.password_confirmation }}</p>
        </div>
        <div class="flex justify-end">
          <button
            :disabled="savingPassword"
            class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-white
                   bg-primary hover:bg-primary-dark disabled:opacity-60
                   rounded-[var(--radius-btn)] transition-colors"
            @click="savePassword"
          >
            <svg v-if="savingPassword" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            Cambiar contraseña
          </button>
        </div>
      </div>
    </section>

    <!-- Cerrar sesión (móvil) -->
    <button
      class="md:hidden w-full flex items-center justify-center gap-2 py-2.5 text-sm font-medium
             text-danger bg-surface border border-border hover:bg-danger-light
             rounded-[var(--radius-btn)] transition-colors"
      @click="handleLogout"
    >
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
        <polyline points="16 17 21 12 16 7"/>
        <line x1="21" y1="12" x2="9" y2="12"/>
      </svg>
      Cerrar sesión
    </button>

  </div>
</template>
