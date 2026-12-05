<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { useAbility } from '@casl/vue'
import type { AppAbility } from '@/shared/acl/ability'
import { userMessage } from '@/shared/api/errorMessages'
import { useToastStore } from '@/shared/stores/toastStore'
import AppAlert from '@/shared/components/AppAlert.vue'
import ConfirmDialog from '@/shared/components/ConfirmDialog.vue'
import EmptyState from '@/shared/components/EmptyState.vue'
import LoadingState from '@/shared/components/LoadingState.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import { permissionsApi, rolesApi } from '../api/accessApi'
import { roleLabel, type Role } from '../types'

const { can } = useAbility<AppAbility>()
const toasts = useToastStore()

const roles = ref<Role[]>([])
const labels = ref<Record<string, string>>({})
const loading = ref(true)
const error = ref<string | null>(null)
const pendingDelete = ref<Role | null>(null)
const deleting = ref(false)

async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    const [roleList, catalog] = await Promise.all([rolesApi.list(), permissionsApi.list()])
    roles.value = roleList
    labels.value = Object.fromEntries(catalog.map((p) => [p.name, p.label]))
  } catch (e) {
    error.value = userMessage(e)
  } finally {
    loading.value = false
  }
}

async function confirmDelete(): Promise<void> {
  const role = pendingDelete.value
  if (!role) return

  deleting.value = true
  try {
    await rolesApi.remove(role.id)
    roles.value = roles.value.filter((r) => r.id !== role.id)
    toasts.show('Rol eliminado.')
  } catch (e) {
    toasts.show(userMessage(e), 'danger')
  } finally {
    deleting.value = false
    pendingDelete.value = null
  }
}

onMounted(load)
</script>

<template>
  <PageHeader title="Roles" subtitle="Cada rol agrupa los permisos que reciben sus usuarios">
    <template #actions>
      <RouterLink
        v-if="can('create', 'roles')"
        :to="{ name: 'role-create' }"
        class="btn btn-primary"
      >
        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Nuevo rol
      </RouterLink>
    </template>
  </PageHeader>

  <AppAlert v-if="error" class="mb-3">
    {{ error }}
    <button type="button" class="btn btn-link p-0 ms-1 align-baseline" @click="load">
      Reintentar
    </button>
  </AppAlert>

  <LoadingState v-if="loading" text="Cargando roles..." />

  <div v-else-if="roles.length" class="row g-4">
    <div v-for="role in roles" :key="role.id" class="col-md-6 col-xxl-4">
      <article class="app-card h-100 d-flex flex-column">
        <div class="app-card-body flex-grow-1">
          <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
            <div>
              <h2 class="fs-5 fw-bolder mb-1">{{ roleLabel(role.name) }}</h2>
              <div class="small text-gray-500">
                {{ role.users_count ?? 0 }} usuario(s) · {{ role.permissions.length }} permiso(s)
              </div>
            </div>
            <span v-if="role.is_system" class="badge badge-light-secondary">Sistema</span>
          </div>

          <ul class="permission-list list-unstyled mb-0">
            <li
              v-for="permission in role.permissions.slice(0, 5)"
              :key="permission"
              class="text-gray-600"
            >
              <i class="bi bi-check2 text-success me-1" aria-hidden="true"></i
              >{{ labels[permission] ?? permission }}
            </li>
            <li v-if="role.permissions.length > 5" class="text-gray-500 small mt-1">
              y {{ role.permissions.length - 5 }} más...
            </li>
            <li v-if="!role.permissions.length" class="text-gray-500">Sin permisos</li>
          </ul>
        </div>

        <div class="d-flex gap-2 px-4 pb-4">
          <RouterLink
            v-if="can('view', 'roles')"
            :to="{ name: 'role-edit', params: { id: role.id } }"
            class="btn btn-light btn-sm"
          >
            <i
              class="bi"
              :class="role.is_system || !can('update', 'roles') ? 'bi-eye' : 'bi-pencil'"
              aria-hidden="true"
            ></i>
            {{ role.is_system || !can('update', 'roles') ? 'Ver' : 'Editar' }}
          </RouterLink>
          <button
            v-if="can('delete', 'roles') && !role.is_system"
            type="button"
            class="btn btn-light btn-sm text-danger"
            @click="pendingDelete = role"
          >
            <i class="bi bi-trash" aria-hidden="true"></i> Eliminar
          </button>
        </div>
      </article>
    </div>
  </div>

  <div v-else-if="!error" class="app-card">
    <EmptyState icon="bi-shield-lock" title="No hay roles" />
  </div>

  <ConfirmDialog
    :open="pendingDelete !== null"
    title="Eliminar rol"
    :message="`¿Eliminar el rol «${pendingDelete ? roleLabel(pendingDelete.name) : ''}»? Esta acción no se puede deshacer.`"
    confirm-label="Eliminar"
    variant="danger"
    :loading="deleting"
    @confirm="confirmDelete"
    @cancel="pendingDelete = null"
  />
</template>

<style scoped>
.permission-list li {
  padding: 0.15rem 0;
  font-size: 0.9rem;
}
</style>
