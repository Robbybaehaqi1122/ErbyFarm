<script setup>
import { useI18n } from 'vue-i18n'

const { t } = useI18n()
</script>

<template>
  <h1 class="mb-2 text-3xl font-bold text-gray-900 dark:text-white">
    {{ t('dashboard.title') }}
  </h1>
</template>
