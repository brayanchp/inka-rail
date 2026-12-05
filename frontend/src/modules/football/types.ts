/** Where the data came from (meta block of /competitions and /competitions/{id}). */
export interface Freshness {
  source: 'football-data' | 'database'
  synced_at: string | null
  /** True when football-data failed and stored data was served instead. */
  stale: boolean
  warning: string | null
}

export interface CompetitionSummary {
  id: number
  code: string | null
  name: string
  emblem: string | null
}

export interface Competition extends CompetitionSummary {
  type: string | null
  area: { name: string | null; code: string | null; flag: string | null }
  season: { start: string | null; end: string | null }
  /** When its teams and players were last imported (null = never). */
  imported_at: string | null
  teams_count?: number
  teams?: Team[]
}

export interface TeamSummary {
  id: number
  name: string
  short_name: string | null
  tla: string | null
  crest: string | null
}

export interface Team extends TeamSummary {
  area: string | null
  founded: number | null
  club_colors: string | null
  venue: string | null
  address: string | null
  website: string | null
  players_count?: number
  competitions?: CompetitionSummary[]
  players?: Player[]
}

export interface Player {
  id: number
  name: string
  position: string | null
  shirt_number: number | null
  /** The shirt number is fetched in the background after an import. */
  details_pending: boolean
  date_of_birth: string | null
  nationality: string | null
  team?: TeamSummary | null
}

export interface TeamFilters {
  search?: string
  competition?: number
  page?: number
  per_page?: number
}

export interface PlayerFilters {
  search?: string
  team?: number
  position?: string
  page?: number
  per_page?: number
}

/** Spanish names for the positions football-data uses. */
const POSITION_LABELS: Record<string, string> = {
  Goalkeeper: 'Portero',
  Defence: 'Defensa',
  Midfield: 'Mediocampo',
  Offence: 'Delantera',
  'Centre-Back': 'Defensa central',
  'Left-Back': 'Lateral izquierdo',
  'Right-Back': 'Lateral derecho',
  'Defensive Midfield': 'Mediocentro defensivo',
  'Central Midfield': 'Mediocentro',
  'Attacking Midfield': 'Mediapunta',
  'Left Winger': 'Extremo izquierdo',
  'Right Winger': 'Extremo derecho',
  'Centre-Forward': 'Delantero centro',
}

export function positionLabel(position: string | null): string {
  if (!position) return '—'
  return POSITION_LABELS[position] ?? position
}

const POSITION_GROUPS: Record<string, number> = {
  Goalkeeper: 0,
  Defence: 1,
  'Centre-Back': 1,
  'Left-Back': 1,
  'Right-Back': 1,
  Midfield: 2,
  'Defensive Midfield': 2,
  'Central Midfield': 2,
  'Attacking Midfield': 2,
  Offence: 3,
  'Left Winger': 3,
  'Right Winger': 3,
  'Centre-Forward': 3,
}

/** 0 goalkeeper, 1 defence, 2 midfield, 3 attack, 4 unknown: used to sort a squad. */
export function positionGroup(position: string | null): number {
  return position ? (POSITION_GROUPS[position] ?? 4) : 4
}

/** Filter options for the players list (football-data's broad groups). */
export const POSITION_FILTERS = ['Goalkeeper', 'Defence', 'Midfield', 'Offence'] as const

export function ageFrom(dateOfBirth: string | null): number | null {
  if (!dateOfBirth) return null
  const birth = new Date(dateOfBirth)
  const now = new Date()
  let age = now.getFullYear() - birth.getFullYear()
  const beforeBirthday =
    now.getMonth() < birth.getMonth() ||
    (now.getMonth() === birth.getMonth() && now.getDate() < birth.getDate())
  if (beforeBirthday) age--
  return age
}

export function formatDate(value: string | null): string {
  return value ? new Date(value).toLocaleDateString('es-PE') : '—'
}

export function formatDateTime(value: string | null): string {
  return value
    ? new Date(value).toLocaleString('es-PE', { dateStyle: 'medium', timeStyle: 'short' })
    : '—'
}
