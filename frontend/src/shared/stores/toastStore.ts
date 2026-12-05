import { ref } from 'vue'
import { defineStore } from 'pinia'

export type ToastVariant = 'success' | 'danger' | 'info'

export interface Toast {
  id: number
  variant: ToastVariant
  message: string
}

const DURATION_MS = 4000

/** Short feedback messages after an action ("Usuario creado", errors...). */
export const useToastStore = defineStore('toasts', () => {
  const toasts = ref<Toast[]>([])
  let nextId = 1

  function show(message: string, variant: ToastVariant = 'success'): void {
    const id = nextId++
    toasts.value.push({ id, variant, message })
    setTimeout(() => dismiss(id), DURATION_MS)
  }

  function dismiss(id: number): void {
    toasts.value = toasts.value.filter((toast) => toast.id !== id)
  }

  return { toasts, show, dismiss }
})
