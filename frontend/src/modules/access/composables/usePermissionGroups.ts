import { computed, type Ref } from 'vue'
import { SUBJECT_LABELS, type PermissionItem } from '../types'

export interface PermissionGroup {
  subject: string
  label: string
  permissions: PermissionItem[]
}

/** Groups the permission catalog by subject ("Usuarios", "Equipos"...), keeping the API order. */
export function usePermissionGroups(catalog: Ref<PermissionItem[]>) {
  return computed<PermissionGroup[]>(() => {
    const groups = new Map<string, PermissionGroup>()

    for (const permission of catalog.value) {
      const group = groups.get(permission.subject) ?? {
        subject: permission.subject,
        label: SUBJECT_LABELS[permission.subject] ?? permission.subject,
        permissions: [],
      }
      group.permissions.push(permission)
      groups.set(permission.subject, group)
    }

    return [...groups.values()]
  })
}
