<script setup>
import { http } from '@/services/http'
import { useAuthStore } from '@/stores/auth'
import { userProfileOptions } from '@/utils/userProfileOptions'
import { useI18n } from 'vue-i18n'
import avatar1 from '@images/avatars/avatar-1.png'

const auth = useAuthStore()
const { t } = useI18n()
const refInputEl = ref()
const form = ref({})
const savedUser = ref(null)
const saving = ref(false)
const loadingProfile = ref(true)
const deactivating = ref(false)
const confirmDeactivate = ref(false)
const errorMessage = ref('')
const showSnackbar = ref(false)
const snackbarMessage = ref('')

const roleLabel = computed(() => {
  const role = auth.user?.roles?.[0]

  const labels = {
    developer: t('profile.developer'),
    admin: t('profile.admin'),
    operator: t('profile.operator'),
    viewer: t('profile.viewer'),
  }

  return role ? labels[role] ?? role : t('profile.member')
})

const avatarSrc = computed(() => form.value.avatarUrl || avatar1)
const { timezones, currencies, countries, languages } = userProfileOptions

function fillForm(user) {
  if (!user)
    return

  savedUser.value = { ...user }
  form.value = {
    name: user.name ?? '',
    email: user.email ?? '',
    organization: user.organization ?? '',
    phone: user.phone ?? '',
    address: user.address ?? '',
    state: user.state ?? '',
    zipCode: user.zip_code ?? '',
    country: user.country ?? '',
    language: user.language ?? '',
    timezone: user.timezone ?? '',
    currency: user.currency ?? '',
    avatarUrl: user.avatar_url ?? '',
    isActive: user.is_active ?? true,
  }
}

function notifySuccess(message) {
  snackbarMessage.value = message
  showSnackbar.value = true
}

function changeAvatar(event) {
  const file = event.target.files?.[0]

  if (!file)
    return

  if (file.size > 800 * 1024) {
    errorMessage.value = t('accountSettings.imageTooLarge')

    return
  }

  const fileReader = new FileReader()

  fileReader.onload = () => {
    if (typeof fileReader.result === 'string')
      form.value.avatarUrl = fileReader.result
  }
  fileReader.readAsDataURL(file)
}

function resetAvatar() {
  form.value.avatarUrl = savedUser.value?.avatar_url ?? ''
}

function resetForm() {
  fillForm(savedUser.value)
  errorMessage.value = ''
}

async function saveProfile() {
  saving.value = true
  errorMessage.value = ''

  try {
    const payload = {
      ...form.value,
      ['zip_code']: form.value.zipCode,
      ['avatar_url']: form.value.avatarUrl,
    }

    delete payload.zipCode
    delete payload.avatarUrl
    delete payload.isActive

    const response = await http.put('/api/auth/profile', payload)

    auth.user = response.user
    fillForm(response.user)
    notifySuccess(t('accountSettings.saved'))
  }
  catch (error) {
    errorMessage.value = error.data?.message ?? t('accountSettings.saveFailed')
  }
  finally {
    saving.value = false
  }
}

async function deactivateAccount() {
  deactivating.value = true
  errorMessage.value = ''

  try {
    const response = await http.put('/api/auth/profile', { ['is_active']: false })

    auth.user = response.user
    fillForm(response.user)
    confirmDeactivate.value = false
    notifySuccess(t('accountSettings.deactivated'))
  }
  catch (error) {
    errorMessage.value = error.data?.message ?? t('accountSettings.deactivateFailed')
  }
  finally {
    deactivating.value = false
  }
}

onMounted(async () => {
  try {
    await auth.fetchUser({ force: true })

    if (!auth.user) {
      errorMessage.value = t('accountSettings.unavailable')

      return
    }

    fillForm(auth.user)
  }
  finally {
    loadingProfile.value = false
  }
})

watch(() => auth.user, user => {
  if (user) {
    errorMessage.value = ''
    fillForm(user)
  }
})
</script>

<template>
  <VRow>
    <VCol cols="12">
      <VAlert
        v-if="errorMessage"
        type="error"
        variant="tonal"
        class="mb-4"
        closable
        @click:close="errorMessage = ''"
      >
        {{ errorMessage }}
      </VAlert>

      <VCard :title="t('accountSettings.details')">
        <VCardText class="d-flex flex-wrap align-center gap-6">
          <!-- 👉 Avatar -->
          <VAvatar
            rounded="lg"
            size="100"
            :image="avatarSrc"
          />

          <!-- 👉 Upload Photo -->
          <form class="d-flex flex-column justify-center gap-5">
            <div class="d-flex flex-wrap gap-2">
              <VBtn
                color="primary"
                :disabled="loadingProfile || !savedUser"
                @click="refInputEl?.click()"
              >
                <VIcon
                  icon="bx-cloud-upload"
                  class="d-sm-none"
                />
                <span class="d-none d-sm-block">{{ t('accountSettings.uploadPhoto') }}</span>
              </VBtn>

              <input
                ref="refInputEl"
                type="file"
                name="file"
                accept=".jpeg,.png,.jpg,GIF"
                hidden
                @input="changeAvatar"
              >

              <VBtn
                type="reset"
                color="error"
                variant="tonal"
                :disabled="loadingProfile || !savedUser"
                @click="resetAvatar"
              >
                <span class="d-none d-sm-block">{{ t('accountSettings.reset') }}</span>
                <VIcon
                  icon="bx-refresh"
                  class="d-sm-none"
                />
              </VBtn>
            </div>

            <p class="text-body-1 mb-0">
              {{ t('accountSettings.photoHelp') }}
            </p>
          </form>
        </VCardText>

        <VDivider />

        <VCardText v-if="loadingProfile">
          <VProgressLinear
            indeterminate
            color="primary"
          />
          <p class="text-body-2 text-medium-emphasis mt-4 mb-0">
            {{ t('accountSettings.loading') }}
          </p>
        </VCardText>

        <VCardText v-else-if="savedUser">
          <VForm @submit.prevent="saveProfile">
            <VRow>
              <!-- 👉 Name -->
              <VCol
                md="6"
                cols="12"
              >
                <VTextField
                  v-model="form.name"
                  :label="t('accountSettings.fullName')"
                  required
                />
              </VCol>

              <!-- 👉 Email -->
              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="form.email"
                  :label="t('accountSettings.email')"
                  type="email"
                  required
                />
              </VCol>

              <!-- 👉 Role (read only) -->
              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  :model-value="roleLabel"
                  :label="t('accountSettings.role')"
                  readonly
                  :hint="t('accountSettings.roleHint')"
                  persistent-hint
                />
              </VCol>

              <!-- 👉 Status (read only) -->
              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  :model-value="form.isActive ? t('accountSettings.active') : t('accountSettings.inactive')"
                  :label="t('accountSettings.status')"
                  readonly
                />
              </VCol>

              <!-- 👉 Organization -->
              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="form.organization"
                  :label="t('accountSettings.organization')"
                />
              </VCol>

              <!-- 👉 Phone -->
              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="form.phone"
                  :label="t('accountSettings.phone')"
                />
              </VCol>

              <!-- 👉 Address -->
              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="form.address"
                  :label="t('accountSettings.address')"
                />
              </VCol>

              <!-- 👉 State -->
              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="form.state"
                  :label="t('accountSettings.state')"
                />
              </VCol>

              <!-- 👉 Zip Code -->
              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="form.zipCode"
                  :label="t('accountSettings.zipCode')"
                />
              </VCol>

              <!-- 👉 Country -->
              <VCol
                cols="12"
                md="6"
              >
                <VSelect
                  v-model="form.country"
                  :label="t('accountSettings.country')"
                  :items="countries"
                />
              </VCol>

              <!-- 👉 Language -->
              <VCol
                cols="12"
                md="6"
              >
                <VSelect
                  v-model="form.language"
                  :label="t('accountSettings.language')"
                  :items="languages"
                />
              </VCol>

              <!-- 👉 Timezone -->
              <VCol
                cols="12"
                md="6"
              >
                <VSelect
                  v-model="form.timezone"
                  :label="t('accountSettings.timezone')"
                  :items="timezones"
                  :menu-props="{ maxHeight: 200 }"
                />
              </VCol>

              <!-- 👉 Currency -->
              <VCol
                cols="12"
                md="6"
              >
                <VSelect
                  v-model="form.currency"
                  :label="t('accountSettings.currency')"
                  :items="currencies"
                  :menu-props="{ maxHeight: 200 }"
                />
              </VCol>

              <!-- 👉 Form Actions -->
              <VCol
                cols="12"
                class="d-flex flex-wrap gap-4"
              >
                <VBtn
                  type="submit"
                  color="primary"
                  :loading="saving"
                  :disabled="!savedUser"
                >
                  {{ t('accountSettings.saveChanges') }}
                </VBtn>

                <VBtn
                  color="secondary"
                  variant="tonal"
                  type="reset"
                  :disabled="!savedUser"
                  @click.prevent="resetForm"
                >
                  {{ t('accountSettings.reset') }}
                </VBtn>
              </VCol>
            </VRow>
          </VForm>
        </VCardText>
      </VCard>
    </VCol>

    <VCol cols="12">
      <!-- 👉 Deactivate Account -->
      <VCard :title="t('accountSettings.deactivateTitle')">
        <VCardText>
          <div>
            <VCheckbox
              v-model="confirmDeactivate"
              :label="t('accountSettings.confirmDeactivate')"
            />
          </div>

          <VBtn
            :disabled="!confirmDeactivate"
            color="error"
            class="mt-3"
            :loading="deactivating"
            @click="deactivateAccount"
          >
            {{ t('accountSettings.deactivate') }}
          </VBtn>
        </VCardText>
      </VCard>
    </VCol>

    <VSnackbar
      v-model="showSnackbar"
      :timeout="4000"
      color="success"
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
  </VRow>
</template>
