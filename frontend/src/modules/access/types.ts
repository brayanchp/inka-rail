export interface ManagedUser {
  id: number
  name: string
  email: string
  is_active: boolean
  roles: string[]
  created_at: string | null
}

export interface Role {
  id: number
  name: string
  is_system: boolean
  permissions: string[]
  users_count?: number
}

export interface PermissionItem {
  name: string
  subject: string
  action: string
  label: string
}

export interface UserFilters {
  search?: string
  role?: string
  status?: 'active' | 'inactive'
  page?: number
  per_page?: number
}

export interface UserPayload {
  name: string
  email: string
  /** Optional on update: empty keeps the current password. */
  password?: string
  roles: string[]
}

export interface RolePayload {
  name: string
  permissions: string[]
}

const SYSTEM_ROLE_LABELS: Record<string, string> = {
  admin: 'Administrador',
  viewer: 'Consulta',
}

/** Display name of a role: system roles get a Spanish label, custom roles are capitalized. */
export function roleLabel(name: string): string {
  return (
    SYSTEM_ROLE_LABELS[name] ?? name.charAt(0).toUpperCase() + name.slice(1).replace(/[-_]/g, ' ')
  )
}

/** Spanish names of the permission subjects, used to group the catalog. */
export const SUBJECT_LABELS: Record<string, string> = {
  competitions: 'Competiciones',
  teams: 'Equipos',
  players: 'Jugadores',
  users: 'Usuarios',
  roles: 'Roles y permisos',
}
