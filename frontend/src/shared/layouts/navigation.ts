import type { RouteLocationRaw } from 'vue-router'
import type { Permission } from '@/shared/acl/ability'

export interface NavItem {
  label: string
  icon: string
  to: RouteLocationRaw
  /** Hidden unless the user has this permission. */
  can?: Permission
}

export interface NavSection {
  title?: string
  items: NavItem[]
}

/** Sidebar menu. Items the user cannot access are filtered out with CASL. */
export const NAVIGATION: NavSection[] = [
  {
    items: [{ label: 'Inicio', icon: 'bi-grid', to: { name: 'dashboard' } }],
  },
  {
    title: 'Fútbol',
    items: [
      {
        label: 'Competiciones',
        icon: 'bi-trophy',
        to: { name: 'competitions' },
        can: ['view', 'competitions'],
      },
      { label: 'Equipos', icon: 'bi-shield', to: { name: 'teams' }, can: ['view', 'teams'] },
      {
        label: 'Jugadores',
        icon: 'bi-person-badge',
        to: { name: 'players' },
        can: ['view', 'players'],
      },
    ],
  },
  {
    title: 'Administración',
    items: [
      { label: 'Usuarios', icon: 'bi-people', to: { name: 'users' }, can: ['view', 'users'] },
      { label: 'Roles', icon: 'bi-shield-lock', to: { name: 'roles' }, can: ['view', 'roles'] },
      { label: 'Permisos', icon: 'bi-key', to: { name: 'permissions' }, can: ['view', 'roles'] },
    ],
  },
]
