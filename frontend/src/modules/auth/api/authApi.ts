import { http } from '@/shared/api/httpClient'
import type { AuthUser, LoginCredentials, LoginResponse } from '../types'

interface DataEnvelope<T> {
  data: T
}

export const authApi = {
  async login(credentials: LoginCredentials): Promise<LoginResponse> {
    const { data } = await http.post<DataEnvelope<LoginResponse>>('/login', credentials)
    return data.data
  },

  async logout(): Promise<void> {
    await http.post('/logout')
  },

  async me(): Promise<AuthUser> {
    const { data } = await http.get<DataEnvelope<AuthUser>>('/me')
    return data.data
  },
}
