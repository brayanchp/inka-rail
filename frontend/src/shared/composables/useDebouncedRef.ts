import { customRef, type Ref } from 'vue'

/** A ref whose updates are delayed, e.g. for search boxes that trigger API calls. */
export function useDebouncedRef<T>(initial: T, delayMs = 350): Ref<T> {
  let value = initial
  let timer: ReturnType<typeof setTimeout> | undefined

  return customRef((track, trigger) => ({
    get() {
      track()
      return value
    },
    set(next: T) {
      clearTimeout(timer)
      timer = setTimeout(() => {
        value = next
        trigger()
      }, delayMs)
    },
  }))
}
