import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

declare module 'vue-router' {
  interface RouteMeta {
    requiresAuth?: boolean
  }
}

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  scrollBehavior: () => ({ top: 0, behavior: 'instant' }),
  routes: [
    // ── Pública ──────────────────────────────────────────────────────────────
    {
      path: '/login',
      name: 'login',
      component: () => import('@/pages/LoginPage.vue'),
    },

    // ── Privada ──────────────────────────────────────────────────────────────
    {
      path: '/',
      component: () => import('@/layouts/MainLayout.vue'),
      meta: { requiresAuth: true },
      children: [
        { path: '',             redirect: '/resumen' },
        { path: 'resumen',      name: 'resumen',         component: () => import('@/pages/ResumenPage.vue') },
        { path: 'parcelas',                name: 'parcelas',        component: () => import('@/pages/ParcelasPage.vue') },
        { path: 'parcelas/nueva',          name: 'parcela-nueva',   component: () => import('@/pages/ParcelaFormPage.vue') },
        { path: 'parcelas/:id',            name: 'parcela-detalle', component: () => import('@/pages/ParcelaDetalle.vue') },
        { path: 'parcelas/:id/editar',     name: 'parcela-editar',  component: () => import('@/pages/ParcelaFormPage.vue') },
        { path: 'parcelas/:id/historial',  name: 'parcela-historial', component: () => import('@/pages/HistorialParcelaPage.vue') },
        { path: 'recurrentes/nuevo',        name: 'recurrente-nuevo',   component: () => import('@/pages/TratamientoFormPage.vue') },
        { path: 'recurrentes/:id',          name: 'recurrente',         component: () => import('@/pages/RecurrentePage.vue') },
        { path: 'tratamientos',             name: 'tratamientos',       component: () => import('@/pages/TratamientosPage.vue') },
        { path: 'tratamientos/nuevo',       name: 'tratamiento-nuevo',  component: () => import('@/pages/TratamientoFormPage.vue') },
        { path: 'tratamientos/:id/editar',  name: 'tratamiento-editar', component: () => import('@/pages/TratamientoFormPage.vue') },
        { path: 'produccion',   name: 'produccion',      component: () => import('@/pages/ProduccionPage.vue') },
        { path: 'produccion/nueva',        name: 'produccion-nueva',   component: () => import('@/pages/ProduccionFormPage.vue') },
        { path: 'produccion/:id/editar',   name: 'produccion-editar',  component: () => import('@/pages/ProduccionFormPage.vue') },
        { path: 'productos',    name: 'productos',       component: () => import('@/pages/ProductosPage.vue') },
        { path: 'perfil',       name: 'perfil',          component: () => import('@/pages/PerfilPage.vue') },
      ],
    },
  ],
})

// ── Guard global ─────────────────────────────────────────────────────────────
router.beforeEach(async (to) => {
  const auth = useAuthStore()

  if (!auth.initialized) {
    await auth.init()
  }

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'login' }
  }

  if (to.name === 'login' && auth.isAuthenticated) {
    return { name: 'resumen' }
  }
})

export default router
