import axios, { AxiosError } from 'axios'
import { env } from '@/shared/config/env'
import { ApiError, type ApiErrorPayload } from './ApiError'

type TokenProvider = () => string | null
type UnauthorizedHandler = () => void

let getToken: TokenProvider = () => null
let onUnauthorized: UnauthorizedHandler = () => {}

/**
 * Single axios instance for the whole SPA. It knows nothing about stores or the router:
 * main.ts plugs in how to read the token and what to do when the session is no longer valid.
 */
export const http = axios.create({
  baseURL: env.apiUrl,
  timeout: 20_000,
  headers: { Accept: 'application/json' },
})

export function configureHttpClient(options: {
  getToken: TokenProvider
  onUnauthorized: UnauthorizedHandler
}): void {
  getToken = options.getToken
  onUnauthorized = options.onUnauthorized
}

http.interceptors.request.use((config) => {
  const token = getToken()

  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }

  return config
})

http.interceptors.response.use(
  (response) => response,
  (error: AxiosError<{ error?: ApiErrorPayload }>) => {
    const apiError = toApiError(error)
    const wasAuthenticated = Boolean(error.config?.headers?.Authorization)

    // A 401 on an authenticated request means the token expired or was revoked.
    if (apiError.status === 401 && wasAuthenticated) {
      onUnauthorized()
    }

    return Promise.reject(apiError)
  },
)

function toApiError(error: AxiosError<{ error?: ApiErrorPayload }>): ApiError {
  if (!error.response) {
    return ApiError.network()
  }

  const payload = error.response.data?.error

  if (!payload) {
    return ApiError.unexpected(error.response.status)
  }

  const retryAfter = Number(error.response.headers['retry-after'])

  return new ApiError(
    payload.status,
    payload.code,
    payload.message,
    payload.details ?? {},
    Number.isFinite(retryAfter) && retryAfter > 0 ? retryAfter : null,
  )
}
