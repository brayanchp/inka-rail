<script setup lang="ts">
import { computed } from 'vue'
import type { PaginationMeta } from '@/shared/api/types'

const props = defineProps<{ meta: PaginationMeta; disabled?: boolean }>()
const emit = defineEmits<{ change: [page: number] }>()

const WINDOW = 2

/** Page numbers around the current one, e.g. 1 … 4 5 [6] 7 8 … 20 */
const pages = computed<(number | '…')[]>(() => {
  const { current_page: current, last_page: last } = props.meta
  const start = Math.max(1, current - WINDOW)
  const end = Math.min(last, current + WINDOW)
  const items: (number | '…')[] = []

  if (start > 1) items.push(1)
  if (start > 2) items.push('…')
  for (let page = start; page <= end; page++) items.push(page)
  if (end < last - 1) items.push('…')
  if (end < last) items.push(last)

  return items
})

function go(page: number): void {
  if (
    !props.disabled &&
    page !== props.meta.current_page &&
    page >= 1 &&
    page <= props.meta.last_page
  ) {
    emit('change', page)
  }
}
</script>

<template>
  <div
    v-if="meta.total > 0"
    class="d-flex flex-wrap align-items-center justify-content-between gap-3 pt-3"
  >
    <div class="text-gray-500 fw-semibold small">
      Mostrando {{ meta.from }}–{{ meta.to }} de {{ meta.total }}
    </div>
    <nav v-if="meta.last_page > 1" aria-label="Paginación">
      <ul class="pagination pagination-sm mb-0">
        <li class="page-item" :class="{ disabled: meta.current_page === 1 || disabled }">
          <button class="page-link" aria-label="Anterior" @click="go(meta.current_page - 1)">
            <i class="bi bi-chevron-left" aria-hidden="true"></i>
          </button>
        </li>
        <li
          v-for="(page, index) in pages"
          :key="`${page}-${index}`"
          class="page-item"
          :class="{ active: page === meta.current_page, disabled: page === '…' || disabled }"
        >
          <span v-if="page === '…'" class="page-link">…</span>
          <button v-else class="page-link" @click="go(page)">{{ page }}</button>
        </li>
        <li
          class="page-item"
          :class="{ disabled: meta.current_page === meta.last_page || disabled }"
        >
          <button class="page-link" aria-label="Siguiente" @click="go(meta.current_page + 1)">
            <i class="bi bi-chevron-right" aria-hidden="true"></i>
          </button>
        </li>
      </ul>
    </nav>
  </div>
</template>
