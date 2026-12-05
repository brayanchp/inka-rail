<script setup lang="ts">
import { onMounted, reactive, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { useAbility } from '@casl/vue'
import type { AppAbility } from '@/shared/acl/ability'
import type { PaginationMeta } from '@/shared/api/types'
import { userMessage } from '@/shared/api/errorMessages'
import { useDebouncedRef } from '@/shared/composables/useDebouncedRef'
import { useToastStore } from '@/shared/stores/toastStore'
import AppAlert from '@/shared/components/AppAlert.vue'
import AppPagination from '@/shared/components/AppPagination.vue'
import ConfirmDialog from '@/shared/components/ConfirmDialog.vue'
import EmptyState from '@/shared/components/EmptyState.vue'
import LoadingState from '@/shared/components/LoadingState.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import UserAvatar from '@/shared/components/UserAvatar.vue'
import { useAuthStore } from '@/modules/auth/stores/authStore'
import { rolesApi, usersApi } from '../api/accessApi'
import { roleLabel, type ManagedUser, type Role, type UserFilters } from '../types'

const { can } = useAbility<AppAbility>()
const auth = useAuthStore()
const toasts = useToastStore()

const users = ref<ManagedUser[]>([])
const meta = ref<PaginationMeta | null>(null)
const roles = ref<Role[]>([])
const loading = ref(true)
const error = ref<string | null>(null)

const search = useDebouncedRef('')
const filters = reactive<Pick<UserFilters, 'role' | 'status' | 'page'>>({ page: 1 })

const pendingStatusChange = ref<ManagedUser | null>(null)
const changingStatus = ref(false)

async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    const result = await usersApi.list({
      ...filters,
      search: search.value || undefined,
      per_page: 10,
    })
    users.value = result.data
    meta.value = result.meta
  } catch (e) {
    error.value = userMessage(e)
  } finally {
    loading.value = false
  }
}

watch(search, () => {
  filters.page = 1
  void load()
})

watch(
  () => [filters.role, filters.status],
  () => {
    filters.page = 1
    void load()
  },
)

function goToPage(page: number): void {
  filters.page = page
  void load()
}

async function confirmStatusChange(): Promise<void> {
  const user = pendingStatusChange.value
  if (!user) return

  changingStatus.value = true
  try {
    const updated = await usersApi.setActive(user.id, !user.is_active)
    users.value = users.value.map((u) => (u.id === updated.id ? updated : u))
    toasts.show(updated.is_active ? 'Usuario activado.' : 'Usuario desactivado.')
  } catch (e) {
    toasts.show(userMessage(e), 'danger')
  } finally {
    changingStatus.value = false
    pendingStatusChange.value = null
  }
}

onMounted(async () => {
  if (can('view', 'roles')) {
    rolesApi
      .list()
      .then((list) => (roles.value = list))
      .catch(() => (roles.value = []))
  }
  await load()
})
</script>

<template>
  <PageHeader title="Usuarios" subtitle="Personas con acceso a la plataforma y sus roles">
    <template #actions>
      <RouterLink
        v-if="can('create', 'users')"
        :to="{ name: 'user-create' }"
        class="btn btn-primary"
      >
        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Nuevo usuario
      </RouterLink>
    </template>
  </PageHeader>

  <section class="app-card">
    <div class="app-card-header">
      <div class="position-relative search-box">
        <i class="bi bi-search search-icon text-gray-500" aria-hidden="true"></i>
        <input
          v-model="search"
          type="search"
          class="form-control form-control-solid ps-5"
          placeholder="Buscar por nombre o correo"
          aria-label="Buscar usuarios"
        />
      </div>
      <div class="d-flex flex-wrap gap-2">
        <select
          v-if="roles.length"
          v-model="filters.role"
          class="form-select form-select-solid w-auto"
          aria-label="Filtrar por rol"
        >
          <option :value="undefined">Todos los roles</option>
          <option v-for="role in roles" :key="role.id" :value="role.name">
            {{ roleLabel(role.name) }}
          </option>
        </select>
        <select
          v-model="filters.status"
          class="form-select form-select-solid w-auto"
          aria-label="Filtrar por estado"
        >
          <option :value="undefined">Todos los estados</option>
          <option value="active">Activos</option>
          <option value="inactive">Inactivos</option>
        </select>
      </div>
    </div>

    <div class="app-card-body">
      <AppAlert v-if="error" class="mb-3">
        {{ error }}
        <button type="button" class="btn btn-link p-0 ms-1 align-baseline" @click="load">
          Reintentar
        </button>
      </AppAlert>

      <LoadingState v-if="loading && !users.length" text="Cargando usuarios..." />

      <EmptyState
        v-else-if="!loading && !error && !users.length"
        icon="bi-people"
        title="No hay usuarios que coincidan"
        text="Prueba con otra búsqueda o cambia los filtros."
      />

      <div v-else-if="users.length" class="table-responsive" :class="{ 'opacity-50': loading }">
        <table class="table app-table">
          <thead>
            <tr>
              <th>Usuario</th>
              <th>Roles</th>
              <th>Estado</th>
              <th class="d-none d-md-table-cell">Creado</th>
              <th class="text-end">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="user in users" :key="user.id">
              <td>
                <div class="d-flex align-items-center gap-3">
                  <UserAvatar :name="user.name" />
                  <div class="lh-sm">
                    <div class="fw-bold text-gray-800">{{ user.name }}</div>
                    <div class="small text-gray-500">{{ user.email }}</div>
                  </div>
                </div>
              </td>
              <td>
                <span
                  v-for="role in user.roles"
                  :key="role"
                  class="badge badge-light-primary me-1"
                  >{{ roleLabel(role) }}</span
                >
              </td>
              <td>
                <span
                  class="badge"
                  :class="user.is_active ? 'badge-light-success' : 'badge-light-danger'"
                  >{{ user.is_active ? 'Activo' : 'Inactivo' }}</span
                >
              </td>
              <td class="d-none d-md-table-cell text-nowrap">
                {{ user.created_at ? new Date(user.created_at).toLocaleDateString('es-PE') : '—' }}
              </td>
              <td class="text-end text-nowrap">
                <RouterLink
                  v-if="can('update', 'users')"
                  :to="{ name: 'user-edit', params: { id: user.id } }"
                  class="btn btn-light btn-icon btn-sm me-1"
                  :aria-label="`Editar a ${user.name}`"
                  title="Editar"
                >
                  <i class="bi bi-pencil" aria-hidden="true"></i>
                </RouterLink>
                <button
                  v-if="can('change-status', 'users') && user.id !== auth.user?.id"
                  type="button"
                  class="btn btn-light btn-icon btn-sm"
                  :aria-label="`${user.is_active ? 'Desactivar' : 'Activar'} a ${user.name}`"
                  :title="user.is_active ? 'Desactivar' : 'Activar'"
                  @click="pendingStatusChange = user"
                >
                  <i
                    class="bi"
                    :class="user.is_active ? 'bi-person-dash' : 'bi-person-check'"
                    aria-hidden="true"
                  ></i>
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <AppPagination v-if="meta" :meta="meta" :disabled="loading" @change="goToPage" />
    </div>
  </section>

  <ConfirmDialog
    :open="pendingStatusChange !== null"
    :title="pendingStatusChange?.is_active ? 'Desactivar usuario' : 'Activar usuario'"
    :message="
      pendingStatusChange?.is_active
        ? `${pendingStatusChange?.name} no podrá iniciar sesión y sus sesiones abiertas se cerrarán.`
        : `${pendingStatusChange?.name} podrá volver a iniciar sesión.`
    "
    :confirm-label="pendingStatusChange?.is_active ? 'Desactivar' : 'Activar'"
    :variant="pendingStatusChange?.is_active ? 'danger' : 'primary'"
    :loading="changingStatus"
    @confirm="confirmStatusChange"
    @cancel="pendingStatusChange = null"
  />
</template>

<style scoped>
.search-box {
  width: 100%;
  max-width: 320px;
}

.search-icon {
  position: absolute;
  top: 50%;
  left: 1rem;
  transform: translateY(-50%);
}
</style>
