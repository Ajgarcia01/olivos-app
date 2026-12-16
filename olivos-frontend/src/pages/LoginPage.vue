<script setup lang="ts">
import { ref, reactive } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const auth   = useAuthStore()

const form = reactive({
  email:    '',
  password: '',
  remember: false,
})

const error        = ref<string | null>(null)
const showPassword = ref(false)

async function handleSubmit() {
  error.value = null
  try {
    await auth.login(form.email, form.password, form.remember)
    await router.replace({ name: 'resumen' })
  } catch (err: unknown) {
    const e = err as { response?: { data?: { errors?: { email?: string[] }; message?: string } } }
    error.value =
      e.response?.data?.errors?.email?.[0] ??
      e.response?.data?.message ??
      'Error al iniciar sesión. Inténtalo de nuevo.'
  }
}
</script>

<template>
  <div class="relative min-h-[100dvh] flex items-center justify-center p-6 overflow-hidden" style="background: #f6f0e2;">

    <!-- ── Textura de papel ── -->
    <div
      class="absolute inset-0 opacity-[0.05]"
      style="background-image: radial-gradient(#355228 1px, transparent 1px);
             background-size: 26px 26px;"
      aria-hidden="true"
    />

    <!-- ── Rama de olivo decorativa (esquina superior derecha) ── -->
    <svg class="absolute -top-8 -right-12 w-64 h-64 opacity-60 pointer-events-none hidden sm:block"
         viewBox="0 0 200 200" fill="none" aria-hidden="true">
      <path d="M10 190 C 40 150, 60 120, 90 95 C 120 70, 150 55, 190 20"
            stroke="#8ba968" stroke-width="3" stroke-linecap="round" fill="none"/>
      <ellipse cx="55" cy="135" rx="16" ry="7" fill="#8ba968" transform="rotate(-35 55 135)"/>
      <ellipse cx="75" cy="112" rx="15" ry="6.5" fill="#6f8a4a" transform="rotate(40 75 112)"/>
      <ellipse cx="100" cy="92" rx="15" ry="6.5" fill="#9bb979" transform="rotate(-30 100 92)"/>
      <ellipse cx="122" cy="72" rx="14" ry="6" fill="#6f8a4a" transform="rotate(35 122 72)"/>
      <ellipse cx="148" cy="50" rx="13" ry="5.5" fill="#8ba968" transform="rotate(-25 148 50)"/>
      <circle cx="165" cy="35" r="7" fill="#4a6835"/>
      <circle cx="178" cy="25" r="6" fill="#355228"/>
      <circle cx="172" cy="48" r="5.5" fill="#4a6835"/>
    </svg>

    <!-- ── Rama de olivo decorativa (esquina inferior izquierda) ── -->
    <svg class="absolute -bottom-10 -left-14 w-64 h-64 opacity-40 rotate-180 pointer-events-none hidden sm:block"
         viewBox="0 0 200 200" fill="none" aria-hidden="true">
      <path d="M10 190 C 40 150, 60 120, 90 95 C 120 70, 150 55, 190 20"
            stroke="#8ba968" stroke-width="3" stroke-linecap="round" fill="none"/>
      <ellipse cx="55" cy="135" rx="16" ry="7" fill="#8ba968" transform="rotate(-35 55 135)"/>
      <ellipse cx="75" cy="112" rx="15" ry="6.5" fill="#6f8a4a" transform="rotate(40 75 112)"/>
      <ellipse cx="100" cy="92" rx="15" ry="6.5" fill="#9bb979" transform="rotate(-30 100 92)"/>
      <ellipse cx="122" cy="72" rx="14" ry="6" fill="#6f8a4a" transform="rotate(35 122 72)"/>
      <circle cx="165" cy="35" r="7" fill="#4a6835"/>
      <circle cx="178" cy="25" r="6" fill="#355228"/>
    </svg>

    <!-- ── Contenido ──────────────────────────────────────────────────── -->
    <div class="relative z-10 w-full max-w-[380px]">

      <!-- Marca -->
      <div class="flex flex-col items-center text-center mb-7">
        <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-primary/10 mb-4">
          <svg viewBox="0 0 28 28" fill="none" class="w-9 h-9" aria-hidden="true">
            <path d="M14 23c0 0-7-4.5-7-10.5a7 7 0 0 1 14 0c0 6-7 10.5-7 10.5z"
                  fill="var(--color-primary)" opacity="0.7"/>
            <ellipse cx="10.5" cy="13.5" rx="3" ry="1.7" fill="var(--color-primary)"
                     transform="rotate(-30 10.5 13.5)"/>
            <ellipse cx="17.5" cy="11.5" rx="3" ry="1.7" fill="var(--color-primary)"
                     transform="rotate(25 17.5 11.5)"/>
            <ellipse cx="14" cy="9.5" rx="2.4" ry="1.4" fill="var(--color-primary)"
                     transform="rotate(5 14 9.5)"/>
          </svg>
        </div>
        <h1
          class="text-[28px] leading-tight font-semibold tracking-tight"
          style="font-family: 'Fraunces', serif; color: var(--color-primary-dark);"
        >
          Registro de Olivos
        </h1>
        <div class="w-9 h-px my-3" style="background: var(--color-accent);"></div>
        <p class="text-sm text-ink-muted">Bienvenido de nuevo a tu finca</p>
      </div>

      <!-- Card -->
      <div
        class="bg-white/85 backdrop-blur-sm rounded-[28px] border px-7 sm:px-8 py-7"
        style="border-color: rgba(74,104,53,0.12);
               box-shadow: 0 20px 50px -10px rgba(53,82,40,0.18), 0 4px 16px rgba(53,82,40,0.08);"
      >
        <form class="space-y-4" @submit.prevent="handleSubmit">

          <!-- Email -->
          <div class="space-y-1.5">
            <label for="email" class="block text-xs font-semibold text-ink-muted uppercase tracking-wide">
              Correo electrónico
            </label>
            <div class="relative">
              <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-ink-subtle pointer-events-none">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4">
                  <path d="M3 4a2 2 0 00-2 2v.5l9 4.5 9-4.5V6a2 2 0 00-2-2H3z"/>
                  <path d="M19 8.5l-9 4.5-9-4.5V14a2 2 0 002 2h14a2 2 0 002-2V8.5z"/>
                </svg>
              </span>
              <input
                id="email"
                v-model="form.email"
                type="email"
                autocomplete="email"
                required
                placeholder="usuario@ejemplo.com"
                class="w-full pl-10 pr-3.5 py-2.5 text-sm bg-white border rounded-xl
                       placeholder:text-ink-subtle transition-all"
                :class="error ? 'border-danger' : 'border-border'"
              />
            </div>
          </div>

          <!-- Contraseña -->
          <div class="space-y-1.5">
            <label for="password" class="block text-xs font-semibold text-ink-muted uppercase tracking-wide">
              Contraseña
            </label>
            <div class="relative">
              <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-ink-subtle pointer-events-none">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4">
                  <path fill-rule="evenodd" d="M10 1a4.5 4.5 0 00-4.5 4.5V9H5a2 2 0 00-2 2v6a2 2 0 002 2h10a2 2 0 002-2v-6a2 2 0 00-2-2h-.5V5.5A4.5 4.5 0 0010 1zm3 8V5.5a3 3 0 10-6 0V9h6z" clip-rule="evenodd"/>
                </svg>
              </span>
              <input
                id="password"
                v-model="form.password"
                :type="showPassword ? 'text' : 'password'"
                autocomplete="current-password"
                required
                placeholder="••••••••"
                class="w-full pl-10 pr-10 py-2.5 text-sm bg-white border rounded-xl
                       placeholder:text-ink-subtle transition-all"
                :class="error ? 'border-danger' : 'border-border'"
              />
              <button
                type="button"
                class="absolute inset-y-0 right-0 px-3 flex items-center
                       text-ink-subtle hover:text-ink-muted transition-colors"
                :aria-label="showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                @click="showPassword = !showPassword"
              >
                <svg v-if="!showPassword" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4">
                  <path d="M10 12.5a2.5 2.5 0 100-5 2.5 2.5 0 000 5z" />
                  <path fill-rule="evenodd" d="M.664 10.59a1.651 1.651 0 010-1.186A10.004 10.004 0 0110 3c4.257 0 7.893 2.66 9.336 6.41.147.381.146.804 0 1.186A10.004 10.004 0 0110 17c-4.257 0-7.893-2.66-9.336-6.41zM14 10a4 4 0 11-8 0 4 4 0 018 0z" clip-rule="evenodd" />
                </svg>
                <svg v-else xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4">
                  <path fill-rule="evenodd" d="M3.28 2.22a.75.75 0 00-1.06 1.06l14.5 14.5a.75.75 0 101.06-1.06l-1.745-1.745a10.029 10.029 0 003.3-4.38 1.651 1.651 0 000-1.185A10.004 10.004 0 009.999 3a9.956 9.956 0 00-4.744 1.194L3.28 2.22zM7.752 6.69l1.092 1.092a2.5 2.5 0 013.374 3.373l1.091 1.092a4 4 0 00-5.557-5.557z" clip-rule="evenodd" />
                  <path d="M10.748 13.93l2.523 2.523a10.015 10.015 0 01-3.27.547c-4.258 0-7.894-2.66-9.337-6.41a1.651 1.651 0 010-1.186A10.007 10.007 0 012.839 6.02L6.07 9.252a4 4 0 004.678 4.678z" />
                </svg>
              </button>
            </div>
          </div>

          <!-- Recordarme -->
          <label class="flex items-center gap-2.5 cursor-pointer select-none pt-0.5">
            <input
              v-model="form.remember"
              type="checkbox"
              class="w-4 h-4 rounded border-border-strong text-primary focus:ring-primary/30 cursor-pointer"
            />
            <span class="text-sm text-ink-muted">Recordarme en este dispositivo</span>
          </label>

          <!-- Error -->
          <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0 -translate-y-1"
            enter-to-class="opacity-100 translate-y-0"
          >
            <div
              v-if="error"
              class="flex items-start gap-2 px-3.5 py-3 bg-danger-light border border-red-200
                     rounded-xl text-sm text-danger"
              role="alert"
            >
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4 flex-shrink-0 mt-0.5">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-5a.75.75 0 01.75.75v4.5a.75.75 0 01-1.5 0v-4.5A.75.75 0 0110 5zm0 10a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
              </svg>
              <span>{{ error }}</span>
            </div>
          </Transition>

          <!-- Botón -->
          <button
            type="submit"
            :disabled="auth.loading"
            class="group w-full flex items-center justify-center gap-2 py-3 text-sm font-semibold text-white
                   rounded-[var(--radius-btn)]
                   disabled:opacity-60 disabled:cursor-not-allowed
                   focus:outline-none focus:ring-2 focus:ring-primary/40 focus:ring-offset-2
                   transition-all active:scale-[0.99]"
            style="background: linear-gradient(135deg, var(--color-primary-dark) 0%, var(--color-primary) 100%);
                   box-shadow: 0 2px 8px rgba(74,104,53,0.35);"
          >
            <template v-if="!auth.loading">
              <span>Iniciar sesión</span>
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"
                   class="w-4 h-4 transition-transform group-hover:translate-x-0.5">
                <path fill-rule="evenodd" d="M3 10a.75.75 0 01.75-.75h10.638L10.23 5.29a.75.75 0 111.04-1.08l5.5 5.25a.75.75 0 010 1.08l-5.5 5.25a.75.75 0 11-1.04-1.08l4.158-3.96H3.75A.75.75 0 013 10z" clip-rule="evenodd"/>
              </svg>
            </template>
            <span v-else class="flex items-center justify-center gap-2">
              <svg class="animate-spin w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
              </svg>
              Verificando…
            </span>
          </button>

        </form>
      </div>
    </div>
  </div>
</template>
