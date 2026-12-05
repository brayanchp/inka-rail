import { http } from '@/shared/api/httpClient'
import type { DataEnvelope, Paginated } from '@/shared/api/types'
import type { Competition, Freshness, Player, PlayerFilters, Team, TeamFilters } from '../types'

export interface WithFreshness<T> {
  data: T
  meta: Freshness
}

export const footballApi = {
  async competitions(): Promise<WithFreshness<Competition[]>> {
    const { data } = await http.get<WithFreshness<Competition[]>>('/competitions')
    return data
  },

  /** Imports the competition's teams and players when the stored copy is old. */
  async competition(idOrCode: string | number): Promise<WithFreshness<Competition>> {
    const { data } = await http.get<WithFreshness<Competition>>(`/competitions/${idOrCode}`)
    return data
  },

  async teams(filters: TeamFilters): Promise<Paginated<Team>> {
    const { data } = await http.get<Paginated<Team>>('/team', { params: filters })
    return data
  },

  async team(id: number): Promise<Team> {
    const { data } = await http.get<DataEnvelope<Team>>(`/team/${id}`)
    return data.data
  },

  async players(filters: PlayerFilters): Promise<Paginated<Player>> {
    const { data } = await http.get<Paginated<Player>>('/players', { params: filters })
    return data
  },
}
