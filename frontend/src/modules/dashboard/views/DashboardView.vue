<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { useAbility } from '@casl/vue'
import type { AppAbility, Permission } from '@/shared/acl/ability'
import { useAuthStore } from '@/modules/auth/stores/authStore'
import { roleLabel } from '@/modules/access/types'

const auth = useAuthStore()
const { can } = useAbility<AppAbility>()

interface Shortcut {
  title: string
  text: string
  icon: string
  to: string
  can: Permission
}

const SHORTCUTS: Shortcut[] = [
  {
    title: 'Competiciones',
    text: 'Ligas de football-data.org e importación de equipos.',
    icon: 'bi-trophy',
    to: '/competitions',
    can: ['view', 'competitions'],
  },
  {
    title: 'Equipos',
    text: 'Equipos guardados con su ficha y plantel.',
    icon: 'bi-shield',
    to: '/teams',
    can: ['view', 'teams'],
  },
  {
    title: 'Jugadores',
    text: 'Todos los jugadores guardados, con búsqueda y filtros.',
    icon: 'bi-person-badge',
    to: '/players',
    can: ['view', 'players'],
  },
  {
    title: 'Usuarios',
    text: 'Cuentas, roles asignados y estado.',
    icon: 'bi-people',
    to: '/users',
    can: ['view', 'users'],
  },
  {
    title: 'Roles y permisos',
    text: 'Qué puede hacer cada rol.',
    icon: 'bi-shield-lock',
    to: '/roles',
    can: ['view', 'roles'],
  },
]

const shortcuts = computed(() => SHORTCUTS.filter((s) => can(...s.can)))
</script>

<template>
  <section class="app-card mb-4">
    <div class="app-card-body p-4 p-lg-5">
      <h1 class="h3 fw-bolder mb-2">Hola, {{ auth.user?.name }}</h1>
      <p class="text-gray-500 fw-semibold mb-3">
        Bienvenido a la plataforma de ligas, equipos y jugadores.
      </p>
      <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="text-gray-700 fw-semibold me-1">Tu rol:</span>
        <span v-for="role in auth.user?.roles" :key="role" class="badge badge-light-primary">{{
          roleLabel(role)
        }}</span>
      </div>
    </div>
  </section>

  <div class="row g-4">
    <div v-for="shortcut in shortcuts" :key="shortcut.title" class="col-sm-6 col-xl-4">
      <RouterLink
        :to="shortcut.to"
        class="app-card shortcut d-flex align-items-start gap-3 p-4 text-decoration-none h-100"
      >
        <span class="shortcut-icon"
          ><i class="bi" :class="shortcut.icon" aria-hidden="true"></i
        ></span>
        <span>
          <span class="d-block fw-bolder text-gray-800 fs-6 mb-1">{{ shortcut.title }}</span>
          <span class="d-block text-gray-500 fw-semibold small">{{ shortcut.text }}</span>
        </span>
      </RouterLink>
    </div>
  </div>
</template>

<style scoped lang="scss">
@import '@/assets/styles/variables';

.shortcut-icon {
  display: inline-flex;
  flex-shrink: 0;
  align-items: center;
  justify-content: center;
  width: 3rem;
  height: 3rem;
  border-radius: $border-radius;
  background: $primary-light;
  color: $primary;
  font-size: 1.35rem;
}

.shortcut {
  transition:
    box-shadow 0.15s ease,
    transform 0.15s ease;

  &:hover {
    transform: translateY(-2px);
    box-shadow: 0 0.5rem 1.25rem rgba($gray-900, 0.08);
  }
}
</style>
