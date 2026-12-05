<script setup lang="ts">
import { computed, ref } from 'vue'
import { RouterLink, RouterView, useRouter } from 'vue-router'
import { APP_NAME } from '@/shared/config/env'
import { useAuthStore } from '@/modules/auth/stores/authStore'

const auth = useAuthStore()
const router = useRouter()
const loggingOut = ref(false)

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
  <div class="app-shell d-flex flex-column">
    <header class="app-header">
      <div class="container-xxl d-flex align-items-center justify-content-between gap-3">
        <RouterLink
          :to="{ name: 'dashboard' }"
          class="d-flex align-items-center gap-2 text-decoration-none"
        >
          <span class="app-brand-icon"><i class="bi bi-trophy-fill" aria-hidden="true"></i></span>
          <span class="fs-5 fw-bolder text-dark">{{ APP_NAME }}</span>
        </RouterLink>

        <div class="d-flex align-items-center gap-3">
          <div class="d-none d-sm-block text-end lh-sm">
            <div class="fw-bold text-dark">{{ auth.user?.name }}</div>
            <div class="small text-gray-500">{{ auth.user?.email }}</div>
          </div>
          <span class="app-avatar" :title="auth.user?.name">{{ initials }}</span>
          <button
            type="button"
            class="btn btn-sm btn-light-primary"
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

    <main class="app-content flex-grow-1">
      <div class="container-xxl py-4 py-lg-5">
        <RouterView />
      </div>
    </main>
  </div>
</template>

<style scoped lang="scss">
@import '@/assets/styles/variables';

.app-shell {
  min-height: 100vh;
  background: #fcfcfc;
}

.app-header {
  background: $white;
  border-bottom: 1px solid $gray-200;
  padding: 0.9rem 0;
  position: sticky;
  top: 0;
  z-index: 10;
}

.app-brand-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 2.25rem;
  height: 2.25rem;
  border-radius: $border-radius;
  background: $primary-light;
  color: $primary;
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

.btn-light-primary {
  color: $primary;
  background: $primary-light;
  border-color: $primary-light;
  padding: 0.55rem 1rem;
  font-size: 0.95rem;

  &:hover,
  &:focus {
    color: $white;
    background: $primary;
    border-color: $primary;
  }
}
</style>
