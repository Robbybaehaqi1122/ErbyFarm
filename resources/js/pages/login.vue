<script setup>
import AuthProvider from '@/views/pages/authentication/AuthProvider.vue'
import { useAuthStore } from '@/stores/auth'
import { useI18n } from 'vue-i18n'
import logo from '@images/logo-erbyfarm.jfif'
import authV1BottomShape from '@images/svg/auth-v1-bottom-shape.svg?url'
import authV1TopShape from '@images/svg/auth-v1-top-shape.svg?url'

const router = useRouter()
const auth = useAuthStore()
const { t } = useI18n()

const form = ref({
  email: '',
  password: '',
  remember: false,
})

const isPasswordVisible = ref(false)
const fieldErrors = ref({})

const showSnackbar = ref(false)
const snackbarMessage = ref('')
const snackbarType = ref('error')

async function onSubmit() {
  fieldErrors.value = {}

  try {
    await auth.login(form.value)

    snackbarMessage.value = t('auth.loginSuccess')
    snackbarType.value = 'success'
    showSnackbar.value = true

    // Tampilkan notifikasi sebentar sebelum pindah halaman
    await new Promise(resolve => setTimeout(resolve, 700))

    const redirect = typeof router.currentRoute.value.query.redirect === 'string'
      ? router.currentRoute.value.query.redirect
      : '/dashboard'

    await router.push(redirect)
  }
  catch (error) {
    fieldErrors.value = error.errors ?? {}

    if (!Object.keys(fieldErrors.value).length) {
      snackbarMessage.value = error.data?.message ?? t('auth.loginFailed')
      snackbarType.value = 'error'
      showSnackbar.value = true
    }
  }
}
</script>

<template>
  <div class="auth-wrapper d-flex align-center justify-center pa-4">
    <div class="position-relative my-sm-16">
      <!-- 👉 Top shape -->
      <VImg
        :src="authV1TopShape"
        class="text-primary auth-v1-top-shape d-none d-sm-block"
      />

      <!-- 👉 Bottom shape -->
      <VImg
        :src="authV1BottomShape"
        class="text-primary auth-v1-bottom-shape d-none d-sm-block"
      />

      <!-- 👉 Auth Card -->
      <VCard
        class="auth-card"
        max-width="460"
        :class="$vuetify.display.smAndUp ? 'pa-6' : 'pa-0'"
      >
        <VCardItem class="justify-center">
          <RouterLink
            to="/"
            class="app-logo"
          >
            <img
              :src="logo"
              alt="Erbyfarm logo"
              class="app-logo-img"
            >
          </RouterLink>
        </VCardItem>

        <VCardText>
          <h4 class="text-h4 mb-1">
            {{ t('auth.welcome') }} 👋🏻
          </h4>
          <p class="mb-0">
            {{ t('auth.signIn') }}
          </p>
        </VCardText>

        <VCardText>
          <VForm @submit.prevent="onSubmit">
            <VRow>
              <!-- email -->
              <VCol cols="12">
                <VTextField
                  v-model="form.email"
                  autofocus
                  :label="t('auth.email')"
                  type="email"
                  placeholder="johndoe@email.com"
                  :error-messages="fieldErrors.email"
                />
              </VCol>

              <!-- password -->
              <VCol cols="12">
                <VTextField
                  v-model="form.password"
                  :label="t('auth.password')"
                  placeholder="············"
                  :type="isPasswordVisible ? 'text' : 'password'"
                  autocomplete="current-password"
                  :error-messages="fieldErrors.password"
                  :append-inner-icon="isPasswordVisible ? 'bx-hide' : 'bx-show'"
                  @click:append-inner="isPasswordVisible = !isPasswordVisible"
                />

                <!-- remember me checkbox -->
                <div class="d-flex justify-center my-6">
                  <VCheckbox
                    v-model="form.remember"
                    :label="t('auth.remember')"
                  />
                </div>

                <!-- login button -->
                <VBtn
                  block
                  type="submit"
                  :loading="auth.loading"
                  :disabled="auth.loading"
                >
                  {{ t('auth.login') }}
                </VBtn>
              </VCol>
            </VRow>
          </VForm>
        </VCardText>

        <!-- Notifikasi login berhasil / gagal -->
        <VSnackbar
          v-model="showSnackbar"
          :timeout="4000"
          :color="snackbarType === 'success' ? 'success' : 'error'"
        >
          {{ snackbarMessage }}
          <template #append>
            <VBtn
              icon
              color="white"
              size="small"
              @click="showSnackbar = false"
            >
              ×
            </VBtn>
          </template>
        </VSnackbar>
      </VCard>
    </div>
  </div>
</template>

<style lang="scss">
@use "@core-scss/template/pages/page-auth";

.app-logo-img {
  width: 96px;
  height: 96px;
  object-fit: contain;
  display: block;
}
</style>
