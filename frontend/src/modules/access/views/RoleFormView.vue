<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { useAbility } from '@casl/vue'
import type { AppAbility } from '@/shared/acl/ability'
import { ApiError, type FieldErrors } from '@/shared/api/ApiError'
import { userMessage } from '@/shared/api/errorMessages'
import { useToastStore } from '@/shared/stores/toastStore'
import AppAlert from '@/shared/components/AppAlert.vue'
import LoadingState from '@/shared/components/LoadingState.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import { useAuthStore } from '@/modules/auth/stores/authStore'
import PermissionChecklist from '../components/PermissionChecklist.vue'
import { usePermissionGroups } from '../composables/usePermissionGroups'
import { permissionsApi, rolesApi } from '../api/accessApi'
import { roleLabel, type PermissionItem } from '../types'

const props = defineProps<{ id?: string }>()

const router = useRouter()
const auth = useAuthStore()
const toasts = useToastStore()
const { can } = useAbility<AppAbility>()

const roleId = computed(() => (props.id ? Number(props.id) : null))
const isEdit = computed(() => roleId.value !== null)

const form = reactive({ name: '', permissions: [] as string[] })
const isSystem = ref(false)
const catalog = ref<PermissionItem[]>([])
const groups = usePermissionGroups(catalog)
const fieldErrors = ref<FieldErrors>({})
const loadError = ref<string | null>(null)
const submitError = ref<string | null>(null)
const loading = ref(true)
const saving = ref(false)

const readOnly = computed(() => isSystem.value || !can(isEdit.value ? 'update' : 'create', 'roles'))

const title = computed(() => {
  if (!isEdit.value) return 'Nuevo rol'
  return readOnly.value ? `Rol ${roleLabel(form.name)}` : 'Editar rol'
})

onMounted(async () => {
  try {
    const [permissions, role] = await Promise.all([
      permissionsApi.list(),
      roleId.value ? rolesApi.get(roleId.value) : Promise.resolve(null),
    ])
    catalog.value = permissions

    if (role) {
      Object.assign(form, { name: role.name, permissions: [...role.permissions] })
      isSystem.value = role.is_system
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

  try {
    if (roleId.value) {
      await rolesApi.update(roleId.value, { ...form })
      toasts.show('Rol actualizado.')
    } else {
      await rolesApi.create({ ...form })
      toasts.show('Rol creado.')
    }
    // The current user may hold this role: refresh what they can do.
    await auth.refreshUser()
    await router.push({ name: 'roles' })
  } catch (e) {
    fieldErrors.value = e instanceof ApiError ? e.fieldErrors : {}
    submitError.value = userMessage(e)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <PageHeader :title="title" subtitle="Elige qué puede hacer quien tenga este rol">
    <template #actions>
      <RouterLink :to="{ name: 'roles' }" class="btn btn-light">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Volver
      </RouterLink>
    </template>
  </PageHeader>

  <section class="app-card">
    <div class="app-card-body p-4 p-lg-5">
      <LoadingState v-if="loading" />
      <AppAlert v-else-if="loadError">{{ loadError }}</AppAlert>

      <form v-else novalidate @submit.prevent="submit">
        <AppAlert v-if="isSystem" variant="info" class="mb-4">
          Este es un rol del sistema: sus permisos están fijos y no se puede editar ni eliminar.
        </AppAlert>
        <AppAlert v-if="submitError" class="mb-4">{{ submitError }}</AppAlert>

        <div class="mb-4 name-field">
          <label for="role-name" class="form-label">Nombre</label>
          <input
            id="role-name"
            v-model="form.name"
            type="text"
            class="form-control form-control-solid"
            :class="{ 'is-invalid': fieldErrors.name }"
            placeholder="p. ej. editor"
            :disabled="readOnly"
            required
          />
          <div v-if="fieldErrors.name" class="invalid-feedback">{{ fieldErrors.name[0] }}</div>
          <div v-else class="form-text">Minúsculas, números, guiones y guiones bajos.</div>
        </div>

        <div class="form-label mb-2">Permisos</div>
        <PermissionChecklist v-model="form.permissions" :groups="groups" :disabled="readOnly" />
        <div v-if="fieldErrors['permissions.0']" class="invalid-feedback d-block">
          {{ fieldErrors['permissions.0'][0] }}
        </div>

        <div v-if="!readOnly" class="d-flex justify-content-end gap-2 mt-5">
          <RouterLink :to="{ name: 'roles' }" class="btn btn-light">Cancelar</RouterLink>
          <button type="submit" class="btn btn-primary" :disabled="saving">
            <span
              v-if="saving"
              class="spinner-border spinner-border-sm me-1"
              aria-hidden="true"
            ></span>
            {{ isEdit ? 'Guardar cambios' : 'Crear rol' }}
          </button>
        </div>
      </form>
    </div>
  </section>
</template>

<style scoped>
.name-field {
  max-width: 420px;
}
</style>
