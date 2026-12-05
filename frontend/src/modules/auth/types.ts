import type { AbilityRule } from '@/shared/acl/ability'

export interface AuthUser {
  id: number
  name: string
  email: string
  is_active: boolean
  roles: string[]
  permissions: string[]
  /** Same permissions as CASL rules, ready for ability.update(). */
  abilities: AbilityRule[]
}

export interface LoginCredentials {
  email: string
  password: string
}

/** Response of POST /login. */
export interface LoginResponse {
  access_token: string
  token_type: 'Bearer'
  expires_at: string | null
  user: AuthUser
}

/** What the SPA keeps between page reloads. */
export interface StoredSession {
  accessToken: string
  expiresAt: string | null
}
