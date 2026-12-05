/** Error body returned by the API (see ApiExceptionRenderer in the backend). */
export interface ApiErrorPayload {
  status: number
  code: string
  message: string
  details: Record<string, unknown>
}

export type FieldErrors = Record<string, string[]>

/**
 * Every failed request is normalized to this class, so views only deal with one error shape.
 */
export class ApiError extends Error {
  constructor(
    readonly status: number,
    readonly code: string,
    message: string,
    readonly details: Record<string, unknown> = {},
    readonly retryAfterSeconds: number | null = null,
  ) {
    super(message)
    this.name = 'ApiError'
  }

  static network(): ApiError {
    return new ApiError(0, 'network_error', 'The server could not be reached.')
  }

  static unexpected(status = 500): ApiError {
    return new ApiError(status, 'server_error', 'Unexpected error.')
  }

  get isValidation(): boolean {
    return this.code === 'validation_failed'
  }

  /** Field messages of a 422 response, keyed by field name. */
  get fieldErrors(): FieldErrors {
    return this.isValidation ? (this.details as FieldErrors) : {}
  }
}
