<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppAlert from '@/shared/components/AppAlert.vue'
import { ApiError, type FieldErrors } from '@/shared/api/ApiError'
import { userMessage } from '@/shared/api/errorMessages'
import { useAuthStore } from '../stores/authStore'

const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/

/** Messages shown when the user lands here after being sent out of the app. */
const REASON_MESSAGES: Record<string, { variant: 'info' | 'warning'; text: string }> = {
  session_expired: {
    variant: 'warning',
    text: 'Tu sesión expiró. Vuelve a iniciar sesión para continuar.',
  },
  logged_out: { variant: 'info', text: 'Cerraste sesión correctamente.' },
}

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const form = reactive({ email: '', password: '' })
const fieldErrors = ref<FieldErrors>({})
const errorMessage = ref<string | null>(null)
const submitting = ref(false)
const showPassword = ref(false)

const reason = computed(() => {
  const key = typeof route.query.reason === 'string' ? route.query.reason : ''
  return errorMessage.value === null ? REASON_MESSAGES[key] : undefined
})

function validate(): boolean {
  const errors: FieldErrors = {}

  if (!form.email.trim()) errors.email = ['Ingresa tu correo.']
  else if (!EMAIL_PATTERN.test(form.email.trim())) errors.email = ['Ingresa un correo válido.']

  if (!form.password) errors.password = ['Ingresa tu contraseña.']

  fieldErrors.value = errors
  return Object.keys(errors).length === 0
}

async function submit(): Promise<void> {
  errorMessage.value = null
  if (!validate()) return

  submitting.value = true
  try {
    await auth.login({ email: form.email.trim(), password: form.password })
    const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : '/'
    await router.replace(redirect.startsWith('/') ? redirect : '/')
  } catch (error) {
    fieldErrors.value = error instanceof ApiError ? error.fieldErrors : {}
    errorMessage.value = userMessage(error)
    form.password = ''
  } finally {
    submitting.value = false
  }
}

function firstError(field: string): string | undefined {
  return fieldErrors.value[field]?.[0]
}
</script>

<template>
  <form class="w-100" novalidate @submit.prevent="submit">
    <div class="text-center mb-5 mb-lg-6">
      <h1 class="text-dark fw-bolder mb-2">Iniciar sesión</h1>
      <div class="text-gray-500 fw-semibold fs-6">Accede con tu correo corporativo</div>
    </div>

    <AppAlert v-if="errorMessage" class="mb-4">{{ errorMessage }}</AppAlert>
    <AppAlert v-else-if="reason" :variant="reason.variant" class="mb-4">{{ reason.text }}</AppAlert>

    <div class="separator-text text-gray-500 fw-semibold mb-4">Con tu correo</div>

    <div class="mb-4">
      <label for="email" class="visually-hidden">Correo</label>
      <input
        id="email"
        v-model="form.email"
        type="email"
        placeholder="Correo"
        autocomplete="username"
        class="form-control bg-transparent"
        :class="{ 'is-invalid': firstError('email') }"
        :disabled="submitting"
        autofocus
      />
      <div v-if="firstError('email')" class="invalid-feedback">{{ firstError('email') }}</div>
    </div>

    <div class="mb-5">
      <label for="password" class="visually-hidden">Contraseña</label>
      <div class="position-relative">
        <input
          id="password"
          v-model="form.password"
          :type="showPassword ? 'text' : 'password'"
          placeholder="Contraseña"
          autocomplete="current-password"
          class="form-control bg-transparent pe-5"
          :class="{ 'is-invalid': firstError('password') }"
          :disabled="submitting"
        />
        <button
          type="button"
          class="btn btn-link password-toggle text-gray-500"
          :aria-label="showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'"
          @click="showPassword = !showPassword"
        >
          <i class="bi" :class="showPassword ? 'bi-eye-slash' : 'bi-eye'" aria-hidden="true"></i>
        </button>
      </div>
      <div v-if="firstError('password')" class="invalid-feedback d-block">
        {{ firstError('password') }}
      </div>
    </div>

    <div class="d-grid">
      <button type="submit" class="btn btn-primary" :disabled="submitting">
        <template v-if="submitting">
          Ingresando...
          <span
            class="spinner-border spinner-border-sm align-middle ms-2"
            aria-hidden="true"
          ></span>
        </template>
        <template v-else>Ingresar</template>
      </button>
    </div>
  </form>
</template>

<style scoped lang="scss">
@import '@/assets/styles/variables';

.separator-text {
  display: flex;
  align-items: center;
  font-size: 0.875rem;

  &::before,
  &::after {
    content: '';
    flex: 1;
    border-bottom: 1px solid $gray-200;
  }

  &::before {
    margin-right: 1.25rem;
  }

  &::after {
    margin-left: 1.25rem;
  }
}

.password-toggle {
  position: absolute;
  top: 50%;
  right: 0.35rem;
  transform: translateY(-50%);
  padding: 0.25rem 0.6rem;
  font-size: 1.1rem;
}

.form-control.is-invalid ~ .password-toggle {
  right: 2rem;
}
</style>
