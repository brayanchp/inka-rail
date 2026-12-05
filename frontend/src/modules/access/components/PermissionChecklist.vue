<script setup lang="ts">
import type { PermissionGroup } from '../composables/usePermissionGroups'

const props = defineProps<{ groups: PermissionGroup[]; disabled?: boolean }>()
const selected = defineModel<string[]>({ required: true })

function groupState(group: PermissionGroup): 'all' | 'some' | 'none' {
  const count = group.permissions.filter((p) => selected.value.includes(p.name)).length
  if (count === 0) return 'none'
  return count === group.permissions.length ? 'all' : 'some'
}

function toggleGroup(group: PermissionGroup): void {
  if (props.disabled) return
  const names = group.permissions.map((p) => p.name)
  selected.value =
    groupState(group) === 'all'
      ? selected.value.filter((name) => !names.includes(name))
      : [...new Set([...selected.value, ...names])]
}
</script>

<template>
  <div class="row g-3">
    <div v-for="group in groups" :key="group.subject" class="col-md-6 col-xl-4">
      <fieldset class="permission-group h-100" :disabled="disabled">
        <legend class="d-flex align-items-center justify-content-between gap-2 mb-2">
          <span class="fw-bold text-gray-800 fs-6">{{ group.label }}</span>
          <input
            class="form-check-input m-0"
            type="checkbox"
            :checked="groupState(group) === 'all'"
            :indeterminate="groupState(group) === 'some'"
            :aria-label="`Seleccionar todo en ${group.label}`"
            @change="toggleGroup(group)"
          />
        </legend>
        <div v-for="permission in group.permissions" :key="permission.name" class="form-check">
          <input
            :id="`perm-${permission.name}`"
            v-model="selected"
            class="form-check-input"
            type="checkbox"
            :value="permission.name"
          />
          <label class="form-check-label text-gray-700" :for="`perm-${permission.name}`">
            {{ permission.label }}
          </label>
        </div>
      </fieldset>
    </div>
  </div>
</template>

<style scoped lang="scss">
@import '@/assets/styles/variables';

.permission-group {
  padding: 1rem 1.25rem;
  border: 1px dashed $gray-300;
  border-radius: $border-radius;

  legend {
    float: none;
    width: 100%;
    font-size: inherit;
  }
}
</style>
