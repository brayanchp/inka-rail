import type { StoredSession } from '../types'

const STORAGE_KEY = 'football-hub.session'

/**
 * Keeps the access token across reloads. Storage can be unavailable
 * (private mode, blocked site data), so every access is guarded.
 */
export const sessionPersistence = {
  load(): StoredSession | null {
    try {
      const raw = localStorage.getItem(STORAGE_KEY)
      return raw ? (JSON.parse(raw) as StoredSession) : null
    } catch {
      return null
    }
  },

  save(session: StoredSession): void {
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(session))
    } catch {
      // Session still works for the current tab.
    }
  },

  clear(): void {
    try {
      localStorage.removeItem(STORAGE_KEY)
    } catch {
      // Nothing to clean up.
    }
  },
}

export function isExpired(session: StoredSession, now: Date = new Date()): boolean {
  return session.expiresAt !== null && new Date(session.expiresAt) <= now
}
