import { computed, ref, watch } from 'vue'
import { defineStore } from 'pinia'
import { updateAbility } from '@/shared/acl/ability'
import { authApi } from '../api/authApi'
import { isExpired, sessionPersistence } from '../services/sessionPersistence'
import type { AuthUser, LoginCredentials, StoredSession } from '../types'

export type SessionState = 'valid' | 'expired' | 'none'

export const useAuthStore = defineStore('auth', () => {
  const session = ref<StoredSession | null>(sessionPersistence.load())
  const user = ref<AuthUser | null>(null)

  const token = computed(() => session.value?.accessToken ?? null)
  const isAuthenticated = computed(() => sessionState() === 'valid')

  // What the UI shows always follows the permissions of the current user.
  watch(user, (current) => updateAbility(current?.abilities ?? []), { immediate: true })

  function sessionState(): SessionState {
    if (session.value === null) return 'none'
    return isExpired(session.value) ? 'expired' : 'valid'
  }

  async function login(credentials: LoginCredentials): Promise<void> {
    const response = await authApi.login(credentials)

    session.value = { accessToken: response.access_token, expiresAt: response.expires_at }
    sessionPersistence.save(session.value)
    user.value = response.user
  }

  /** Loads the profile once per page load (the token survives reloads, the user does not). */
  async function loadUser(): Promise<void> {
    if (user.value === null && session.value !== null) {
      user.value = await authApi.me()
    }
  }

  /** Reloads the profile, e.g. after the current user's own roles were edited. */
  async function refreshUser(): Promise<void> {
    if (session.value !== null) {
      user.value = await authApi.me()
    }
  }

  async function logout(): Promise<void> {
    try {
      await authApi.logout()
    } finally {
      // Even if the API call fails, the local session must end.
      clearSession()
    }
  }

  function clearSession(): void {
    session.value = null
    user.value = null
    sessionPersistence.clear()
  }

  return {
    user,
    token,
    isAuthenticated,
    sessionState,
    login,
    loadUser,
    refreshUser,
    logout,
    clearSession,
  }
})
