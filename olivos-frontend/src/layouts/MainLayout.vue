<script setup lang="ts">
import { computed } from 'vue'
import { useDatosFrescos } from '@/composables/useDatosFrescos'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { usePageHeader } from '@/composables/usePageHeader'
import { useHaptic } from '@/composables/useHaptic'
import { usePushNotifications } from '@/composables/usePushNotifications'

// Registra en el servidor la suscripción que este dispositivo ya tuviera
usePushNotifications().sincronizar()
useDatosFrescos()

const router = useRouter()
const route  = useRoute()
const auth   = useAuthStore()

const navLinks = [
  {
    to: '/resumen', label: 'Dashboard',
    icon: 'M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25',
  },
  {
    to: '/parcelas', label: 'Parcelas',
    icon: 'M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0ZM19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 0 1 15 0Z',
  },
  {
    to: '/tratamientos', label: 'Tratamientos',
    icon: 'M9.75 3.104v5.714a2.25 2.25 0 0 1-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 0 1 4.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3M14.25 3.104c.251.023.501.05.75.082M5 14.5l1.5-4.5m13.3.8 1.4 1.4c1 1-.26 2.24-1.64 1.87l-1.39-.35M5 14.5l-1.39.35c-1.38.37-2.64-.87-1.64-1.87l1.4-1.4',
  },
  {
    to: '/produccion', label: 'Producción',
    icon: 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z',
  },
  {
    to: '/productos', label: 'Catálogo',
    icon: 'M9 4.5a.75.75 0 01.721.544l.813 2.846a3.75 3.75 0 002.576 2.576l2.846.813a.75.75 0 010 1.442l-2.846.813a3.75 3.75 0 00-2.576 2.576l-.813 2.846a.75.75 0 01-1.442 0l-.813-2.846a3.75 3.75 0 00-2.576-2.576l-2.846-.813a.75.75 0 010-1.442l2.846-.813A3.75 3.75 0 007.466 7.89l.813-2.846A.75.75 0 019 4.5zM18 1.5a.75.75 0 01.728.568l.258 1.036c.236.94.97 1.674 1.91 1.91l1.036.258a.75.75 0 010 1.456l-1.036.258c-.94.236-1.674.97-1.91 1.91l-.258 1.036a.75.75 0 01-1.456 0l-.258-1.036a2.625 2.625 0 00-1.91-1.91l-1.036-.258a.75.75 0 010-1.456l1.036-.258a2.625 2.625 0 001.91-1.91l.258-1.036A.75.75 0 0118 1.5z',
  },
]

function isActive(to: string) {
  return route.path === to || route.path.startsWith(to + '/')
}

const userInitials = computed(() => {
  if (!auth.user?.name) return '?'
  return auth.user.name
    .split(' ')
    .filter(Boolean)
    .slice(0, 2)
    .map((w: string) => w[0])
    .join('')
    .toUpperCase()
})

async function handleLogout() {
  await auth.logout()
  await router.push({ name: 'login' })
}

const { state: ph } = usePageHeader()
const { tap: hapticTap } = useHaptic()
</script>

<template>
  <div :class="['min-h-[100dvh] bg-surface-subtle', ph.active ? 'pb-[76px]' : 'pb-[88px] md:pb-0']">

    <!-- ── Header ─────────────────────────────────────────────────────── -->
    <header
      class="sticky top-0 z-[200]"
      style="background: #1a3212; padding-top: env(safe-area-inset-top); box-shadow: 0 2px 12px rgba(0,0,0,0.25);"
    >
      <!-- ── Modo página (form / detalle) ──────────────────────────── -->
      <div v-if="ph.active" class="max-w-5xl mx-auto px-4 h-14 relative flex items-center">
        <!-- Atrás -->
        <button
          class="relative z-10 flex items-center gap-1 h-10 pr-3
                 text-sm font-medium text-white/70 hover:text-white transition-colors"
          @click="ph.onBack?.()"
        >
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-5 h-5 flex-shrink-0">
            <path fill-rule="evenodd" d="M17 10a.75.75 0 01-.75.75H5.612l4.158 3.96a.75.75 0 11-1.04 1.08l-5.5-5.25a.75.75 0 010-1.08l5.5-5.25a.75.75 0 111.04 1.08L5.612 9.25H16.25A.75.75 0 0117 10z" clip-rule="evenodd"/>
          </svg>
          <span class="hidden sm:inline">Atrás</span>
        </button>
        <!-- Título centrado -->
        <h1 class="absolute inset-0 flex items-center justify-center
                   text-[15px] font-semibold text-white pointer-events-none px-24 truncate">
          {{ ph.title }}
        </h1>
      </div>

      <!-- ── Modo normal ────────────────────────────────────────────── -->
      <div v-else class="max-w-5xl mx-auto px-4 h-14 flex items-center justify-between gap-4 relative">

        <!-- Logo -->
        <RouterLink
          to="/resumen"
          class="flex items-center gap-2.5 flex-shrink-0 group"
        >
          <div class="w-8 h-8 rounded-[10px] flex items-center justify-center flex-shrink-0
                      bg-white/15 group-hover:bg-white/25 transition-colors">
            <svg viewBox="0 0 20 20" fill="none" class="w-5 h-5" aria-hidden="true">
              <path d="M10 17c0 0-5-3.5-5-8a5 5 0 0 1 10 0c0 4.5-5 8-5 8z"
                    fill="white" opacity="0.75"/>
              <ellipse cx="7.5" cy="10" rx="2" ry="1.2" fill="white"
                       transform="rotate(-30 7.5 10)"/>
              <ellipse cx="12.5" cy="8.5" rx="2" ry="1.2" fill="white"
                       transform="rotate(25 12.5 8.5)"/>
              <ellipse cx="10" cy="7" rx="1.6" ry="1" fill="white"
                       transform="rotate(5 10 7)"/>
            </svg>
          </div>
          <span class="text-[15px] font-bold text-white tracking-tight hidden sm:block">Registro de Olivos</span>
        </RouterLink>

        <!-- Monograma centrado (desktop) -->
        <div class="absolute inset-0 flex md:hidden items-center justify-center pointer-events-none">
          <div class="flex items-center gap-3">
            <div class="w-10 h-px bg-white/25"></div>
            <span class="text-[11px] font-bold tracking-[0.35em] text-white/55 uppercase select-none">JJJ</span>
            <div class="w-10 h-px bg-white/25"></div>
          </div>
        </div>

        <!-- Nav desktop -->
        <nav class="hidden md:flex items-center gap-0.5 flex-1">
          <RouterLink
            v-for="link in navLinks"
            :key="link.to"
            :to="link.to"
            class="px-3.5 py-2 rounded-[var(--radius-btn)] text-sm font-medium
                   text-white/60 hover:text-white hover:bg-white/10
                   transition-colors duration-150"
            active-class="!text-white !bg-white/20 !font-semibold"
          >
            {{ link.label }}
          </RouterLink>
        </nav>

        <!-- Usuario desktop -->
        <div class="hidden md:flex items-center gap-1 flex-shrink-0">
          <RouterLink
            to="/perfil"
            class="flex items-center gap-2 px-2.5 py-1.5 rounded-[var(--radius-btn)]
                   hover:bg-white/10 transition-colors"
          >
            <div class="w-7 h-7 rounded-full bg-white/20 border border-white/30 flex items-center justify-center
                        text-[11px] font-bold text-white flex-shrink-0 select-none">
              {{ userInitials }}
            </div>
            <span class="text-sm text-white/70 truncate max-w-[120px]">{{ auth.user?.name }}</span>
          </RouterLink>
          <button
            class="flex items-center gap-1.5 px-3 py-1.5 rounded-[var(--radius-btn)]
                   text-sm text-white/60 hover:text-white hover:bg-white/10
                   transition-colors duration-150"
            @click="handleLogout"
          >
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4">
              <path fill-rule="evenodd" d="M3 4.25A2.25 2.25 0 015.25 2h5.5A2.25 2.25 0 0113 4.25v2a.75.75 0 01-1.5 0v-2a.75.75 0 00-.75-.75h-5.5a.75.75 0 00-.75.75v11.5c0 .414.336.75.75.75h5.5a.75.75 0 00.75-.75v-2a.75.75 0 011.5 0v2A2.25 2.25 0 0110.75 18h-5.5A2.25 2.25 0 013 15.75V4.25z" clip-rule="evenodd"/>
              <path fill-rule="evenodd" d="M19 10a.75.75 0 00-.75-.75H8.704l1.048-1.083a.75.75 0 10-1.004-1.114l-2.5 2.5a.75.75 0 000 1.114l2.5 2.5a.75.75 0 101.004-1.114L8.704 10.75H18.25A.75.75 0 0019 10z" clip-rule="evenodd"/>
            </svg>
            Salir
          </button>
        </div>

        <!-- Avatar móvil -->
        <RouterLink
          to="/perfil"
          class="md:hidden w-9 h-9 rounded-full bg-white/20 border border-white/30
                 flex items-center justify-center text-xs font-bold text-white
                 flex-shrink-0 select-none transition-all"
          :class="isActive('/perfil') ? 'ring-2 ring-white/50 ring-offset-1 ring-offset-transparent' : ''"
          aria-label="Mi perfil"
        >
          {{ userInitials }}
        </RouterLink>

      </div>
    </header>

    <!-- ── Contenido principal ─────────────────────────────────────── -->
    <main class="max-w-5xl mx-auto px-4 py-5">
      <RouterView v-slot="{ Component }">
        <Transition name="page-fade">
          <component :is="Component" :key="$route.fullPath" />
        </Transition>
      </RouterView>
    </main>

    <!-- ── Barra de acción (modo formulario) ────────────────────── -->
    <Transition name="action-bar">
      <div
        v-if="ph.active"
        class="fixed bottom-0 left-0 right-0 z-[1100] bg-white"
        style="border-top: 1px solid var(--color-border);
               box-shadow: 0 -4px 20px rgba(0,0,0,0.08), 0 -1px 4px rgba(0,0,0,0.04);
               padding-bottom: env(safe-area-inset-bottom);"
      >
        <div class="max-w-5xl mx-auto px-4 py-3 flex items-center gap-3">
          <button
            class="flex-shrink-0 px-5 h-11 rounded-[var(--radius-btn)] text-sm font-medium
                   bg-danger-light text-danger hover:bg-danger/15 transition-colors"
            @click="ph.onBack?.()"
          >
            Cancelar
          </button>
          <button
            :disabled="ph.saving"
            class="flex-1 h-11 flex items-center justify-center gap-2
                   text-sm font-semibold text-white rounded-[var(--radius-btn)]
                   disabled:opacity-50 transition-colors"
            style="background: linear-gradient(135deg, var(--color-primary-dark) 0%, var(--color-primary) 100%);
                   box-shadow: 0 2px 8px rgba(74,104,53,0.35);"
            @click="hapticTap(); ph.onSave?.()"
          >
            <svg v-if="ph.saving" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            <svg v-else xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4">
              <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd"/>
            </svg>
            {{ ph.saving ? 'Guardando…' : 'Guardar' }}
          </button>
        </div>
      </div>
    </Transition>

    <!-- ── Nav flotante móvil (píldora) ─────────────────────────── -->
    <nav
      v-if="!ph.active"
      class="md:hidden fixed z-40"
      style="bottom: calc(env(safe-area-inset-bottom) + 14px); left: 50%; transform: translateX(-50%);"
    >
      <div
        class="flex items-center gap-0.5 bg-white rounded-full px-1.5 h-[60px]"
        style="box-shadow: 0 6px 18px rgba(0,0,0,0.32), 0 2px 6px rgba(0,0,0,0.20), 0 0 0 1px rgba(0,0,0,0.10);"
      >
        <RouterLink
          v-for="link in navLinks"
          :key="link.to"
          :to="link.to"
          class="flex items-center justify-center w-[52px] h-[48px] rounded-full
                 transition-all duration-250"
          :class="isActive(link.to)
            ? 'bg-primary text-white scale-105'
            : 'text-gray-400 hover:text-gray-600'"
          style="transition-timing-function: cubic-bezier(0.34, 1.56, 0.64, 1);"
          :aria-label="link.label"
        >
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
               stroke-linecap="round" stroke-linejoin="round"
               :class="isActive(link.to) ? 'w-[21px] h-[21px]' : 'w-[20px] h-[20px]'"
          >
            <path :d="link.icon"/>
          </svg>
        </RouterLink>
      </div>
    </nav>

  </div>
</template>
