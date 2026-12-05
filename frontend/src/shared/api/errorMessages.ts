import { ApiError } from './ApiError'

/** User facing (Spanish) message for each API error code. */
const MESSAGES: Record<string, string> = {
  invalid_credentials: 'El correo o la contraseña son incorrectos.',
  account_inactive: 'Tu cuenta está desactivada. Contacta a un administrador.',
  unauthenticated: 'Tu sesión expiró. Vuelve a iniciar sesión.',
  forbidden: 'No tienes permiso para realizar esta acción.',
  validation_failed: 'Revisa los datos ingresados.',
  not_found: 'El recurso solicitado no existe.',
  resource_not_found: 'El recurso solicitado no existe.',
  too_many_requests: 'Demasiadas solicitudes seguidas.',
  external_rate_limit_exceeded: 'Se alcanzó el límite de consultas a football-data.org.',
  external_service_unavailable: 'football-data.org no está disponible en este momento.',
  competition_not_available: 'Esta competición no está incluida en el plan de football-data.org.',
  cannot_deactivate_self: 'No puedes desactivar tu propia cuenta.',
  last_administrator: 'Debe quedar al menos un administrador activo.',
  role_protected: 'Los roles del sistema no se pueden modificar ni eliminar.',
  role_in_use: 'El rol está asignado a usuarios. Reasígnalos antes de eliminarlo.',
  network_error: 'No se pudo conectar con el servidor. Revisa tu conexión.',
  server_error: 'Ocurrió un error inesperado. Inténtalo más tarde.',
}

const FALLBACK = MESSAGES.server_error as string

export function userMessage(error: unknown): string {
  if (!(error instanceof ApiError)) {
    return FALLBACK
  }

  const message = MESSAGES[error.code] ?? FALLBACK

  return error.retryAfterSeconds !== null
    ? `${message} Inténtalo de nuevo en ${error.retryAfterSeconds} segundos.`
    : message
}
