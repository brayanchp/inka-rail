<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps<{ name: string }>()

const initials = computed(() =>
  props.name
    .split(' ')
    .filter(Boolean)
    .map((part) => part.charAt(0))
    .slice(0, 2)
    .join('')
    .toUpperCase(),
)

const PALETTE = ['primary', 'success', 'info', 'warning', 'danger'] as const

/** Same name, same color. */
const variant = computed(() => {
  const hash = [...props.name].reduce((sum, char) => sum + char.charCodeAt(0), 0)
  return PALETTE[hash % PALETTE.length]
})
</script>

<template>
  <span class="user-avatar" :class="`badge-light-${variant}`" aria-hidden="true">{{
    initials
  }}</span>
</template>

<style scoped>
.user-avatar {
  display: inline-flex;
  flex-shrink: 0;
  align-items: center;
  justify-content: center;
  width: 2.75rem;
  height: 2.75rem;
  border-radius: 50%;
  font-weight: 700;
}
</style>
