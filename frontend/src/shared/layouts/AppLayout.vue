<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { RouterLink, RouterView, useRoute, useRouter } from 'vue-router'
import { useAbility } from '@casl/vue'
import type { AppAbility } from '@/shared/acl/ability'
import { APP_NAME } from '@/shared/config/env'
import { useAuthStore } from '@/modules/auth/stores/authStore'
import { roleLabel } from '@/modules/access/types'
import { NAVIGATION, type NavItem } from './navigation'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()
const { can } = useAbility<AppAbility>()

const loggingOut = ref(false)
const sidebarOpen = ref(false)

// Close the mobile menu after navigating.
watch(
  () => route.fullPath,
  () => (sidebarOpen.value = false),
)

const sections = computed(() =>
  NAVIGATION.map((section) => ({
    ...section,
    items: section.items.filter((item) => !item.can || can(...item.can)),
  })).filter((section) => section.items.length > 0),
)

/** "/" only on the dashboard itself; "/users" also on /users/new and /users/1/edit. */
function isActive(item: NavItem): boolean {
  const path = router.resolve(item.to).path
  return path === '/'
    ? route.path === '/'
    : route.path === path || route.path.startsWith(`${path}/`)
}

const roleNames = computed(() => (auth.user?.roles ?? []).map(roleLabel).join(', '))

const initials = computed(() =>
  (auth.user?.name ?? '?')
    .split(' ')
    .map((part) => part.charAt(0))
    .slice(0, 2)
    .join('')
    .toUpperCase(),
)

async function logout(): Promise<void> {
  loggingOut.value = true
  try {
    await auth.logout()
  } finally {
    loggingOut.value = false
    await router.push({ name: 'login', query: { reason: 'logged_out' } })
  }
}
</script>

<template>
  <div class="app-shell">
    <aside class="app-sidebar d-flex flex-column" :class="{ open: sidebarOpen }">
      <RouterLink
        :to="{ name: 'dashboard' }"
        class="sidebar-brand d-flex align-items-center gap-2 text-decoration-none"
      >
        <span class="brand-icon"><i class="bi bi-trophy-fill" aria-hidden="true"></i></span>
        <span class="fs-5 fw-bolder text-dark">{{ APP_NAME }}</span>
      </RouterLink>

      <nav class="sidebar-menu flex-grow-1" aria-label="Menú principal">
        <template v-for="(section, index) in sections" :key="index">
          <div v-if="section.title" class="menu-section">{{ section.title }}</div>
          <RouterLink
            v-for="item in section.items"
            :key="item.label"
            :to="item.to"
            class="menu-link d-flex align-items-center gap-3"
            :class="{ active: isActive(item) }"
            :aria-current="isActive(item) ? 'page' : undefined"
          >
            <i class="bi" :class="item.icon" aria-hidden="true"></i>
            <span>{{ item.label }}</span>
          </RouterLink>
        </template>
      </nav>
    </aside>

    <div v-if="sidebarOpen" class="sidebar-backdrop d-lg-none" @click="sidebarOpen = false"></div>

    <div class="app-main d-flex flex-column">
      <header class="app-header">
        <div class="d-flex align-items-center justify-content-between gap-3 px-3 px-lg-4">
          <button
            type="button"
            class="btn btn-light btn-icon d-lg-none"
            aria-label="Abrir menú"
            @click="sidebarOpen = true"
          >
            <i class="bi bi-list fs-4" aria-hidden="true"></i>
          </button>
          <div class="d-none d-lg-block"></div>

          <div class="d-flex align-items-center gap-3">
            <div class="d-none d-sm-block text-end lh-sm">
              <div class="fw-bold text-dark">{{ auth.user?.name }}</div>
              <div class="small text-gray-500">{{ roleNames }}</div>
            </div>
            <span class="app-avatar" :title="auth.user?.email">{{ initials }}</span>
            <button
              type="button"
              class="btn btn-sm btn-light"
              aria-label="Cerrar sesión"
              :disabled="loggingOut"
              @click="logout"
            >
              <span
                v-if="loggingOut"
                class="spinner-border spinner-border-sm"
                aria-hidden="true"
              ></span>
              <i v-else class="bi bi-box-arrow-right" aria-hidden="true"></i>
              <span class="d-none d-md-inline ms-1">Cerrar sesión</span>
            </button>
          </div>
        </div>
      </header>

      <main class="app-content flex-grow-1 px-3 px-lg-4 py-4">
        <RouterView />
      </main>
    </div>
  </div>
</template>

<style scoped lang="scss">
@import '@/assets/styles/variables';

$sidebar-width: 265px;
$header-height: 70px;

.app-shell {
  min-height: 100vh;
  background: #f9f9fb;
}

.app-sidebar {
  position: fixed;
  inset: 0 auto 0 0;
  z-index: 1040;
  width: $sidebar-width;
  background: $white;
  border-right: 1px solid $gray-200;
  transform: translateX(-100%);
  transition: transform 0.2s ease;

  &.open {
    transform: none;
    box-shadow: 0 0 2rem rgba($gray-900, 0.15);
  }

  @media (min-width: 992px) {
    transform: none;
  }
}

.sidebar-backdrop {
  position: fixed;
  inset: 0;
  z-index: 1030;
  background: rgba($gray-900, 0.3);
}

.sidebar-brand {
  height: $header-height;
  padding: 0 1.5rem;
  border-bottom: 1px solid $gray-200;
}

.brand-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 2.25rem;
  height: 2.25rem;
  border-radius: $border-radius;
  background: $primary-light;
  color: $primary;
}

.sidebar-menu {
  padding: 1rem 0.75rem;
  overflow-y: auto;
}

.menu-section {
  padding: 1.25rem 0.75rem 0.5rem;
  color: $gray-500;
  font-size: 0.75rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.04em;
}

.menu-link {
  padding: 0.65rem 0.75rem;
  margin-bottom: 0.15rem;
  border-radius: $border-radius;
  color: $gray-700;
  font-weight: 500;

  .bi {
    font-size: 1.1rem;
    color: $gray-500;
  }

  &:hover,
  &.active {
    color: $primary;
    background: $primary-light;

    .bi {
      color: $primary;
    }
  }
}

.app-main {
  min-height: 100vh;

  @media (min-width: 992px) {
    margin-left: $sidebar-width;
  }
}

.app-header {
  position: sticky;
  top: 0;
  z-index: 1020;
  display: flex;
  align-items: center;
  height: $header-height;
  background: $white;
  border-bottom: 1px solid $gray-200;

  > div {
    width: 100%;
  }
}

.app-avatar {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 2.5rem;
  height: 2.5rem;
  border-radius: $border-radius;
  background: $primary;
  color: $white;
  font-weight: 700;
}
</style>
