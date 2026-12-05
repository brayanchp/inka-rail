import type { RouteRecordRaw } from 'vue-router'

export const footballRoutes: RouteRecordRaw[] = [
  {
    path: 'competitions',
    name: 'competitions',
    component: () => import('./views/CompetitionsView.vue'),
    meta: { title: 'Competiciones', can: ['view', 'competitions'] },
  },
  {
    // Opening a competition imports it, so it needs the import permission (same as the API).
    path: 'competitions/:code([A-Za-z0-9]+)',
    name: 'competition-detail',
    component: () => import('./views/CompetitionDetailView.vue'),
    props: true,
    meta: { title: 'Competición', can: ['import', 'competitions'] },
  },
  {
    path: 'teams',
    name: 'teams',
    component: () => import('./views/TeamsView.vue'),
    meta: { title: 'Equipos', can: ['view', 'teams'] },
  },
  {
    path: 'teams/:id(\\d+)',
    name: 'team-detail',
    component: () => import('./views/TeamDetailView.vue'),
    props: true,
    meta: { title: 'Equipo', can: ['view', 'teams'] },
  },
  {
    path: 'players',
    name: 'players',
    component: () => import('./views/PlayersView.vue'),
    meta: { title: 'Jugadores', can: ['view', 'players'] },
  },
]
