<script setup lang="ts">
import { ref, watch } from 'vue'

const props = withDefaults(defineProps<{ src: string | null; alt: string; size?: number }>(), {
  size: 40,
})

const failed = ref(false)
watch(
  () => props.src,
  () => (failed.value = false),
)
</script>

<template>
  <img
    v-if="src && !failed"
    :src="src"
    :alt="alt"
    :width="size"
    :height="size"
    class="crest"
    loading="lazy"
    @error="failed = true"
  />
  <span
    v-else
    class="crest crest-fallback"
    :style="{ width: `${size}px`, height: `${size}px` }"
    role="img"
    :aria-label="alt"
  >
    <i class="bi bi-shield" aria-hidden="true"></i>
  </span>
</template>

<style scoped lang="scss">
@import '@/assets/styles/variables';

.crest {
  flex-shrink: 0;
  object-fit: contain;
}

.crest-fallback {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  background: $gray-100;
  color: $gray-500;
}
</style>
