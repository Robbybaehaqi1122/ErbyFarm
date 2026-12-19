<script setup>
import VerticalNavSectionTitle from '@/@layouts/components/VerticalNavSectionTitle.vue'
import VerticalNavGroup from '@layouts/components/VerticalNavGroup.vue'
import VerticalNavLink from '@layouts/components/VerticalNavLink.vue'
import { useAuthStore } from '@/stores/auth'
import { useI18n } from 'vue-i18n'

const auth = useAuthStore()
const { t } = useI18n()

const hasOperationalAccess = computed(() => [
  'farms',
  'livestock',
  'production',
  'health',
  'inventory',
].some(module => auth.canAccessModule(module, 'view')))
</script>

<template>
  <VerticalNavSectionTitle :item="{ heading: t('nav.menu') }" />

  <VerticalNavLink
    :item="{
      title: t('nav.dashboard'),
      to: '/dashboard',
      icon: 'bx-home-smile',
    }"
  />

  <VerticalNavGroup
    v-if="hasOperationalAccess"
    :item="{
      title: t('nav.operations'),
      icon: 'bx-building',
    }"
  >
    <VerticalNavLink
      v-if="auth.canAccessModule('farms', 'view')"
      :item="{
        title: t('nav.farms'),
        to: '/farms',
        icon: 'bx-building',
      }"
    />

    <VerticalNavLink
      v-if="auth.canAccessModule('livestock', 'view')"
      :item="{
        title: t('nav.livestock'),
        to: '/livestocks',
        icon: 'bx-layer',
      }"
    />

    <VerticalNavLink
      v-if="auth.canAccessModule('production', 'view')"
      :item="{
        title: t('nav.production'),
        to: '/productions',
        icon: 'bx-clipboard',
      }"
    />

    <VerticalNavLink
      v-if="auth.canAccessModule('health', 'view')"
      :item="{
        title: t('nav.health'),
        to: '/health-records',
        icon: 'bx-health',
      }"
    />

    <VerticalNavLink
      v-if="auth.canAccessModule('inventory', 'view')"
      :item="{
        title: t('nav.inventory'),
        to: '/inventory',
        icon: 'bx-package',
      }"
    />
  </VerticalNavGroup>

  <VerticalNavLink
    v-if="auth.canAccessModule('finance', 'view')"
    :item="{
      title: t('nav.finance'),
      to: '/finance',
      icon: 'bx-wallet',
    }"
  />

  <VerticalNavLink
    v-if="auth.canAccessModule('reports', 'view')"
    :item="{
      title: t('nav.reports'),
      to: '/reports',
      icon: 'bx-bar-chart-alt-2',
    }"
  />

  <VerticalNavGroup
    v-if="auth.isAdmin"
    :item="{
      title: t('nav.management'),
      icon: 'bx-group',
    }"
  >
    <VerticalNavLink
      :item="{
        title: t('nav.team'),
        to: '/users',
        icon: 'bx-user',
      }"
    />

    <VerticalNavLink
      v-if="auth.isDeveloper"
      :item="{
        title: t('nav.companies'),
        to: '/companies',
        icon: 'bx-building',
      }"
    />

    <VerticalNavLink
      v-if="auth.isAdmin"
      :item="{
        title: t('nav.permissions'),
        to: '/permissions',
        icon: 'bx-lock-alt',
      }"
    />
  </VerticalNavGroup>
</template>
