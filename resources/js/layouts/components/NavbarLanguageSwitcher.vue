<script setup>
import { http } from '@/services/http'
import { i18n, setLocale } from '@/plugins/i18n'
import { useAuthStore } from '@/stores/auth'
import { useI18n } from 'vue-i18n'

const auth = useAuthStore()
const locale = computed(() => i18n.global.locale.value)
const saving = ref(false)
const showSnackbar = ref(false)
const snackbarMessage = ref('')
const { t } = useI18n()

const languages = [
  { value: 'id', title: 'Bahasa Indonesia' },
  { value: 'en', title: 'English' },
]

async function changeLanguage(language) {
  if (saving.value || locale.value === language)
    return

  saving.value = true

  try {
    const response = await http.put('/api/auth/profile', {
      language: language === 'id' ? 'Indonesian' : 'English',
    })

    auth.user = response.user
    setLocale(language)
  }
  catch (error) {
    snackbarMessage.value = error.data?.message ?? t('language.saveFailed')
    showSnackbar.value = true
  }
  finally {
    saving.value = false
  }
}
</script>

<template>
  <IconBtn
    :aria-label="$t('language.label')"
    :disabled="saving"
    class="me-1"
  >
    <VIcon icon="bx-globe" />

    <VMenu
      activator="parent"
      location="bottom end"
      offset="8"
    >
      <VList>
        <VListItem
          v-for="language in languages"
          :key="language.value"
          :active="locale === language.value"
          :disabled="saving"
          @click="changeLanguage(language.value)"
        >
          <template #prepend>
            <VIcon
              :icon="locale === language.value ? 'bx-check' : 'bx-globe'"
              class="me-2"
            />
          </template>
          <VListItemTitle>{{ language.title }}</VListItemTitle>
        </VListItem>
      </VList>
    </VMenu>
  </IconBtn>

  <VSnackbar
    v-model="showSnackbar"
    color="error"
    :timeout="4000"
  >
    {{ snackbarMessage }}
  </VSnackbar>
</template>
