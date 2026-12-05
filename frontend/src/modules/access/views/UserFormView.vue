<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { ApiError, type FieldErrors } from '@/shared/api/ApiError'
import { userMessage } from '@/shared/api/errorMessages'
import { useToastStore } from '@/shared/stores/toastStore'
import AppAlert from '@/shared/components/AppAlert.vue'
import LoadingState from '@/shared/components/LoadingState.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import { useAuthStore } from '@/modules/auth/stores/authStore'
import { rolesApi, usersApi } from '../api/accessApi'
import { roleLabel, type Role } from '../types'

const props = defineProps<{ id?: string }>()

const router = useRouter()
const auth = useAuthStore()
const toasts = useToastStore()

const userId = computed(() => (props.id ? Number(props.id) : null))
const isEdit = computed(() => userId.value !== null)

const form = reactive({ name: '', email: '', password: '', roles: [] as string[] })
const roles = ref<Role[]>([])
const fieldErrors = ref<FieldErrors>({})
const loadError = ref<string | null>(null)
const submitError = ref<string | null>(null)
const loading = ref(true)
const saving = ref(false)

function firstError(field: string): string | undefined {
  return fieldErrors.value[field]?.[0] ?? fieldErrors.value[`${field}.0`]?.[0]
}

onMounted(async () => {
  try {
    const [roleList, user] = await Promise.all([
      rolesApi.list(),
      userId.value ? usersApi.get(userId.value) : Promise.resolve(null),
    ])
    roles.value = roleList

    if (user) {
      Object.assign(form, { name: user.name, email: user.email, roles: [...user.roles] })
    }
  } catch (e) {
    loadError.value = userMessage(e)
  } finally {
    loading.value = false
  }
})

async function submit(): Promise<void> {
  submitError.value = null
  fieldErrors.value = {}
  saving.value = true

  const payload = {
    name: form.name,
    email: form.email,
    roles: form.roles,
    ...(form.password ? { password: form.password } : {}),
  }

  try {
    if (userId.value) {
      await usersApi.update(userId.value, payload)
      // Editing yourself may change what you are allowed to do.
      if (userId.value === auth.user?.id) await auth.refreshUser()
      toasts.show('Usuario actualizado.')
    } else {
      await usersApi.create(payload)
      toasts.show('Usuario creado.')
    }
    await router.push({ name: 'users' })
  } catch (e) {
    fieldErrors.value = e instanceof ApiError ? e.fieldErrors : {}
    submitError.value = userMessage(e)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <PageHeader
    :title="isEdit ? 'Editar usuario' : 'Nuevo usuario'"
    :subtitle="isEdit ? form.email : 'Crea una cuenta y asigna sus roles'"
  >
    <template #actions>
      <RouterLink :to="{ name: 'users' }" class="btn btn-light">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Volver
      </RouterLink>
    </template>
  </PageHeader>

  <section class="app-card form-card">
    <div class="app-card-body p-4 p-lg-5">
      <LoadingState v-if="loading" />
      <AppAlert v-else-if="loadError">{{ loadError }}</AppAlert>

      <form v-else novalidate @submit.prevent="submit">
        <AppAlert v-if="submitError" class="mb-4">{{ submitError }}</AppAlert>

        <div class="row g-4">
          <div class="col-md-6">
            <label for="name" class="form-label required">Nombre</label>
            <input
              id="name"
              v-model="form.name"
              type="text"
              class="form-control form-control-solid"
              :class="{ 'is-invalid': firstError('name') }"
              autocomplete="name"
              required
            />
            <div class="invalid-feedback">{{ firstError('name') }}</div>
          </div>

          <div class="col-md-6">
            <label for="email" class="form-label required">Correo</label>
            <input
              id="email"
              v-model="form.email"
              type="email"
              class="form-control form-control-solid"
              :class="{ 'is-invalid': firstError('email') }"
              autocomplete="email"
              required
            />
            <div class="invalid-feedback">{{ firstError('email') }}</div>
          </div>

          <div class="col-md-6">
            <label for="password" class="form-label" :class="{ required: !isEdit }">
              Contraseña
            </label>
            <input
              id="password"
              v-model="form.password"
              type="password"
              class="form-control form-control-solid"
              :class="{ 'is-invalid': firstError('password') }"
              autocomplete="new-password"
              :placeholder="isEdit ? 'Déjala vacía para no cambiarla' : 'Mínimo 8 caracteres'"
            />
            <div class="invalid-feedback">{{ firstError('password') }}</div>
          </div>

          <div class="col-12">
            <div class="form-label required mb-2">Roles</div>
            <div class="row g-3">
              <div v-for="role in roles" :key="role.id" class="col-sm-6 col-xl-4">
                <label class="role-option d-flex align-items-start gap-3 h-100">
                  <input
                    v-model="form.roles"
                    class="form-check-input mt-1"
                    type="checkbox"
                    :value="role.name"
                  />
                  <span>
                    <span class="d-block fw-bold text-gray-800">{{ roleLabel(role.name) }}</span>
                    <span class="small text-gray-500">{{ role.permissions.length }} permisos</span>
                  </span>
                </label>
              </div>
            </div>
            <div v-if="firstError('roles')" class="invalid-feedback d-block">
              {{ firstError('roles') }}
            </div>
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-5">
          <RouterLink :to="{ name: 'users' }" class="btn btn-light">Cancelar</RouterLink>
          <button type="submit" class="btn btn-primary" :disabled="saving">
            <span
              v-if="saving"
              class="spinner-border spinner-border-sm me-1"
              aria-hidden="true"
            ></span>
            {{ isEdit ? 'Guardar cambios' : 'Crear usuario' }}
          </button>
        </div>
      </form>
    </div>
  </section>
</template>

<style scoped lang="scss">
@import '@/assets/styles/variables';

.form-card {
  max-width: 960px;
}

.required::after {
  content: ' *';
  color: $danger;
}

.role-option {
  padding: 1rem;
  border: 1px dashed $gray-300;
  border-radius: $border-radius;
  cursor: pointer;

  &:has(input:checked) {
    border-color: $primary;
    background: $primary-light;
  }
}
</style>
