<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { userMessage } from '@/shared/api/errorMessages'
import AppAlert from '@/shared/components/AppAlert.vue'
import LoadingState from '@/shared/components/LoadingState.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import { usePermissionGroups } from '../composables/usePermissionGroups'
import { permissionsApi, rolesApi } from '../api/accessApi'
import { roleLabel, type PermissionItem, type Role } from '../types'

const catalog = ref<PermissionItem[]>([])
const roles = ref<Role[]>([])
const groups = usePermissionGroups(catalog)
const loading = ref(true)
const error = ref<string | null>(null)

onMounted(async () => {
  try {
    ;[catalog.value, roles.value] = await Promise.all([permissionsApi.list(), rolesApi.list()])
  } catch (e) {
    error.value = userMessage(e)
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <PageHeader
    title="Permisos"
    subtitle="Qué puede hacer cada rol. Los permisos se asignan editando el rol."
  />

  <section class="app-card">
    <div class="app-card-body">
      <LoadingState v-if="loading" text="Cargando permisos..." />
      <AppAlert v-else-if="error">{{ error }}</AppAlert>

      <div v-else class="table-responsive">
        <table class="table app-table matrix">
          <thead>
            <tr>
              <th>Permiso</th>
              <th v-for="role in roles" :key="role.id" class="text-center">
                {{ roleLabel(role.name) }}
              </th>
            </tr>
          </thead>
          <tbody>
            <template v-for="group in groups" :key="group.subject">
              <tr class="group-row">
                <td :colspan="roles.length + 1" class="fw-bold text-gray-800">
                  {{ group.label }}
                </td>
              </tr>
              <tr v-for="permission in group.permissions" :key="permission.name">
                <td>
                  <div class="text-gray-800">{{ permission.label }}</div>
                  <code class="small text-gray-500">{{ permission.name }}</code>
                </td>
                <td v-for="role in roles" :key="role.id" class="text-center">
                  <i
                    v-if="role.permissions.includes(permission.name)"
                    class="bi bi-check-circle-fill text-success"
                    :aria-label="`${roleLabel(role.name)} tiene ${permission.label}`"
                  ></i>
                  <i
                    v-else
                    class="bi bi-dash text-gray-500"
                    :aria-label="`${roleLabel(role.name)} no tiene ${permission.label}`"
                  ></i>
                </td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</template>

<style scoped lang="scss">
@import '@/assets/styles/variables';

.matrix .group-row td {
  background: $gray-100;
  font-size: 0.85rem;
  text-transform: uppercase;
  letter-spacing: 0.03em;
}
</style>
