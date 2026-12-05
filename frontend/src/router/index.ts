import { createRouter, createWebHistory } from 'vue-router'
import { authRoutes } from '@/modules/auth/routes'
import { dashboardRoutes } from '@/modules/dashboard/routes'
import { registerGuards } from './guards'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    ...authRoutes,
    {
      // Every route inside the app shell requires a valid session.
      path: '/',
      component: () => import('@/shared/layouts/AppLayout.vue'),
      meta: { requiresAuth: true },
      children: [...dashboardRoutes],
    },
    { path: '/:pathMatch(.*)*', redirect: { name: 'dashboard' } },
  ],
})

registerGuards(router)

export default router
