import type { RouteRecordRaw } from 'vue-router'

export const accessRoutes: RouteRecordRaw[] = [
  {
    path: 'users',
    name: 'users',
    component: () => import('./views/UsersView.vue'),
    meta: { title: 'Usuarios', can: ['view', 'users'] },
  },
  {
    path: 'users/new',
    name: 'user-create',
    component: () => import('./views/UserFormView.vue'),
    meta: { title: 'Nuevo usuario', can: ['create', 'users'] },
  },
  {
    path: 'users/:id(\\d+)/edit',
    name: 'user-edit',
    component: () => import('./views/UserFormView.vue'),
    props: true,
    meta: { title: 'Editar usuario', can: ['update', 'users'] },
  },
  {
    path: 'roles',
    name: 'roles',
    component: () => import('./views/RolesView.vue'),
    meta: { title: 'Roles', can: ['view', 'roles'] },
  },
  {
    path: 'roles/new',
    name: 'role-create',
    component: () => import('./views/RoleFormView.vue'),
    meta: { title: 'Nuevo rol', can: ['create', 'roles'] },
  },
  {
    path: 'roles/:id(\\d+)',
    name: 'role-edit',
    component: () => import('./views/RoleFormView.vue'),
    props: true,
    meta: { title: 'Rol', can: ['view', 'roles'] },
  },
  {
    path: 'permissions',
    name: 'permissions',
    component: () => import('./views/PermissionsView.vue'),
    meta: { title: 'Permisos', can: ['view', 'roles'] },
  },
]
