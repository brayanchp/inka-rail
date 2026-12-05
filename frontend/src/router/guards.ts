import type { Router } from 'vue-router'
import { ability, type Permission } from '@/shared/acl/ability'
import { APP_NAME } from '@/shared/config/env'
import { useAuthStore } from '@/modules/auth/stores/authStore'

declare module 'vue-router' {
  interface RouteMeta {
    requiresAuth?: boolean
    guestOnly?: boolean
    /** Permission needed to open the page; the API enforces it again on every request. */
    can?: Permission
    title?: string
  }
}

export function registerGuards(router: Router): void {
  router.beforeEach(async (to) => {
    const auth = useAuthStore()
    const state = auth.sessionState()

    if (to.meta.guestOnly) {
      return state === 'valid' ? { name: 'dashboard' } : true
    }

    if (!to.meta.requiresAuth) {
      return true
    }

    if (state !== 'valid') {
      auth.clearSession()
      return {
        name: 'login',
        query: { redirect: to.fullPath, ...(state === 'expired' && { reason: 'session_expired' }) },
      }
    }

    try {
      await auth.loadUser()
    } catch {
      // A revoked token triggers the http client's 401 handler; any other failure ends the session too.
      auth.clearSession()
      return { name: 'login', query: { reason: 'session_expired', redirect: to.fullPath } }
    }

    const required = to.meta.can
    if (required && ability.cannot(...required)) {
      return { name: 'forbidden' }
    }

    return true
  })

  router.afterEach((to) => {
    document.title = to.meta.title ? `${to.meta.title} · ${APP_NAME}` : APP_NAME
  })
}
