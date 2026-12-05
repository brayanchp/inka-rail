import { http } from '@/shared/api/httpClient'
import type { DataEnvelope, Paginated } from '@/shared/api/types'
import type {
  ManagedUser,
  PermissionItem,
  Role,
  RolePayload,
  UserFilters,
  UserPayload,
} from '../types'

export const usersApi = {
  async list(filters: UserFilters): Promise<Paginated<ManagedUser>> {
    const { data } = await http.get<Paginated<ManagedUser>>('/users', { params: filters })
    return data
  },

  async get(id: number): Promise<ManagedUser> {
    const { data } = await http.get<DataEnvelope<ManagedUser>>(`/users/${id}`)
    return data.data
  },

  async create(payload: UserPayload): Promise<ManagedUser> {
    const { data } = await http.post<DataEnvelope<ManagedUser>>('/users', payload)
    return data.data
  },

  async update(id: number, payload: UserPayload): Promise<ManagedUser> {
    const { data } = await http.put<DataEnvelope<ManagedUser>>(`/users/${id}`, payload)
    return data.data
  },

  async setActive(id: number, active: boolean): Promise<ManagedUser> {
    const action = active ? 'activate' : 'deactivate'
    const { data } = await http.patch<DataEnvelope<ManagedUser>>(`/users/${id}/${action}`)
    return data.data
  },
}

export const rolesApi = {
  async list(): Promise<Role[]> {
    const { data } = await http.get<DataEnvelope<Role[]>>('/roles')
    return data.data
  },

  async get(id: number): Promise<Role> {
    const { data } = await http.get<DataEnvelope<Role>>(`/roles/${id}`)
    return data.data
  },

  async create(payload: RolePayload): Promise<Role> {
    const { data } = await http.post<DataEnvelope<Role>>('/roles', payload)
    return data.data
  },

  async update(id: number, payload: RolePayload): Promise<Role> {
    const { data } = await http.put<DataEnvelope<Role>>(`/roles/${id}`, payload)
    return data.data
  },

  async remove(id: number): Promise<void> {
    await http.delete(`/roles/${id}`)
  },
}

export const permissionsApi = {
  async list(): Promise<PermissionItem[]> {
    const { data } = await http.get<DataEnvelope<PermissionItem[]>>('/permissions')
    return data.data
  },
}
