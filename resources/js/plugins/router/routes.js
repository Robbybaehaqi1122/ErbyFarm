export const routes = [
  { path: '/', redirect: '/dashboard' },
  {
    path: '/',
    component: () => import('@/layouts/default.vue'),
    meta: { requiresAuth: true },
    children: [
      {
        path: 'dashboard',
        name: 'dashboard',
        component: () => import('@/pages/dashboard.vue'),
      },
      {
        path: 'users',
        name: 'users',
        component: () => import('@/pages/users.vue'),
        meta: { roles: ['admin', 'developer'] },
      },
      {
        path: 'companies',
        name: 'companies',
        component: () => import('@/pages/companies.vue'),
        meta: { roles: ['developer'] },
      },
      {
        path: 'permissions',
        name: 'permissions',
        component: () => import('@/pages/permissions.vue'),
        meta: { roles: ['admin', 'developer'] },
      },
      {
        path: 'farms',
        name: 'farms',
        component: () => import('@/pages/farm/index.vue'),
        meta: { module: 'farms' },
      },
      {
        path: 'farms/:farmId',
        name: 'farm-detail',
        component: () => import('@/pages/farm/show.vue'),
        meta: { module: 'farms' },
      },
      {
        path: 'farms/:farmId/houses/:houseId',
        name: 'house-view',
        component: () => import('@/pages/farm/house-view.vue'),
        meta: { module: 'houses' },
      },
      {
        path: 'livestocks',
        name: 'livestocks',
        component: () => import('@/pages/livestock/index.vue'),
        meta: { module: 'livestock' },
      },
      {
        path: 'productions',
        name: 'productions',
        component: () => import('@/pages/production/index.vue'),
        meta: { module: 'production' },
      },
      {
        path: 'reports',
        name: 'reports',
        component: () => import('@/pages/report/index.vue'),
        meta: { module: 'reports' },
      },
      {
        path: 'finance',
        name: 'finance',
        component: () => import('@/pages/finance/index.vue'),
        meta: { module: 'finance' },
      },
      {
        path: 'inventory',
        name: 'inventory',
        component: () => import('@/pages/inventory/index.vue'),
        meta: { module: 'inventory' },
      },
      {
        path: 'health-records',
        name: 'health-records',
        component: () => import('@/pages/health/index.vue'),
        meta: { module: 'health' },
      },
      {
        path: 'account-settings',
        component: () => import('@/pages/account-settings.vue'),
      },
      {
        path: 'typography',
        component: () => import('@/pages/typography.vue'),
      },
      {
        path: 'icons',
        component: () => import('@/pages/icons.vue'),
      },
      {
        path: 'cards',
        component: () => import('@/pages/cards.vue'),
      },
      {
        path: 'tables',
        component: () => import('@/pages/tables.vue'),
      },
      {
        path: 'form-layouts',
        component: () => import('@/pages/form-layouts.vue'),
      },
    ],
  },
  {
    path: '/',
    component: () => import('@/layouts/blank.vue'),
    children: [
      {
        path: 'login',
        name: 'login',
        component: () => import('@/pages/login.vue'),
        meta: { guestOnly: true },
      },
      {
        path: '/:pathMatch(.*)*',
        component: () => import('@/pages/[...error].vue'),
      },
    ],
  },
]
