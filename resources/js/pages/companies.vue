<script setup>
import { http } from '@/services/http'
import { userProfileOptions } from '@/utils/userProfileOptions'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()

const companies = ref([])
const loading = ref(false)
const saving = ref(false)
const errorMessage = ref('')
const showDialog = ref(false)
const form = ref({})
const validationErrors = ref({})

async function loadCompanies() {
  loading.value = true
  errorMessage.value = ''

  try {
    companies.value = await http.get('/api/companies')
  }
  catch (error) {
    errorMessage.value = error.data?.message ?? t('companies.loadFailed')
  }
  finally {
    loading.value = false
  }
}

function openCreateDialog() {
  validationErrors.value = {}
  form.value = {
    name: '',
    adminName: '',
    adminEmail: '',
    adminPassword: '',
    adminPasswordConfirmation: '',
    adminPhone: '',
    adminAddress: '',
    adminState: '',
    adminZipCode: '',
    adminCountry: 'Indonesia',
    adminLanguage: 'Indonesian',
    adminTimezone: '(GMT+07:00) Jakarta',
    adminCurrency: 'IDR',
  }
  showDialog.value = true
}

async function createCompany() {
  saving.value = true
  errorMessage.value = ''
  validationErrors.value = {}

  try {
    const payload = {
      name: form.value.name,
      ['admin_name']: form.value.adminName,
      ['admin_email']: form.value.adminEmail,
      ['admin_password']: form.value.adminPassword,
      ['admin_password_confirmation']: form.value.adminPasswordConfirmation,
      ['admin_phone']: form.value.adminPhone,
      ['admin_address']: form.value.adminAddress,
      ['admin_state']: form.value.adminState,
      ['admin_zip_code']: form.value.adminZipCode,
      ['admin_country']: form.value.adminCountry,
      ['admin_language']: form.value.adminLanguage,
      ['admin_timezone']: form.value.adminTimezone,
      ['admin_currency']: form.value.adminCurrency,
    }

    const response = await http.post('/api/companies', payload)

    companies.value.push(response.company)
    companies.value.sort((first, second) => first.name.localeCompare(second.name))
    showDialog.value = false
  }
  catch (error) {
    validationErrors.value = error.errors ?? {}
    errorMessage.value = Object.values(validationErrors.value).flat()[0]
      ?? error.data?.message
      ?? t('companies.createFailed')
  }
  finally {
    saving.value = false
  }
}

onMounted(loadCompanies)
</script>

<template>
  <div>
    <div class="d-flex align-center justify-space-between mb-6">
      <div>
        <h1 class="text-h5 font-weight-semibold">
          {{ t('companies.title') }}
        </h1>
        <p class="text-body-2 text-medium-emphasis mb-0">
          {{ t('companies.description') }}
        </p>
      </div>

      <VBtn
        color="primary"
        prepend-icon="bx-plus"
        @click="openCreateDialog"
      >
        {{ t('companies.add') }}
      </VBtn>
    </div>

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

    <VCard>
      <VTable>
        <thead>
          <tr>
            <th>{{ t('companies.name') }}</th>
            <th>{{ t('companies.slug') }}</th>
            <th class="text-end">
              {{ t('companies.userCount') }}
            </th>
          </tr>
        </thead>
        <tbody>
          <tr
            v-for="company in companies"
            :key="company.id"
          >
            <td class="font-weight-medium">
              {{ company.name }}
            </td>
            <td>{{ company.slug }}</td>
            <td class="text-end">
              {{ company.users_count }}
            </td>
          </tr>
          <tr v-if="!loading && !companies.length">
            <td
              colspan="3"
              class="text-center text-medium-emphasis py-8"
            >
              {{ t('companies.empty') }}
            </td>
          </tr>
        </tbody>
      </VTable>
    </VCard>

    <VDialog
      v-model="showDialog"
      max-width="760"
      persistent
    >
      <VCard>
        <VCardTitle>
          {{ t('companies.create') }}
        </VCardTitle>
        <VCardText>
          <VForm @submit.prevent="createCompany">
            <VAlert
              v-if="errorMessage"
              type="error"
              variant="tonal"
              class="mb-4"
            >
              {{ errorMessage }}
            </VAlert>
            <VTextField
              v-model="form.name"
              :label="t('companies.name')"
              required
              :error-messages="validationErrors.name"
              class="mb-3"
            />
            <VDivider class="mb-4" />
            <h2 class="text-subtitle-1 mb-3">
              {{ t('companies.firstAdmin') }}
            </h2>
            <VTextField
              v-model="form.adminName"
              :label="t('companies.adminName')"
              required
              :error-messages="validationErrors['admin_name']"
              class="mb-3"
            />
            <VTextField
              v-model="form.adminEmail"
              :label="t('companies.adminEmail')"
              type="email"
              required
              :error-messages="validationErrors['admin_email']"
              class="mb-3"
            />
            <VTextField
              v-model="form.adminPassword"
              :label="t('companies.password')"
              type="password"
              required
              :error-messages="validationErrors['admin_password']"
              class="mb-3"
            />
            <VTextField
              v-model="form.adminPasswordConfirmation"
              :label="t('companies.confirmPassword')"
              type="password"
              required
              :error-messages="validationErrors['admin_password_confirmation']"
              class="mb-3"
            />

            <VDivider class="my-4" />
            <h2 class="text-subtitle-1 mb-3">
              {{ t('companies.adminProfile') }}
            </h2>
            <VAlert
              type="info"
              variant="tonal"
              density="compact"
              class="mb-4"
            >
              {{ t('companies.adminRoleInfo') }}
            </VAlert>
            <VRow>
              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  :model-value="form.name"
                  :label="t('accountSettings.organization')"
                  readonly
                />
              </VCol>
              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="form.adminPhone"
                  :label="t('accountSettings.phone')"
                  :error-messages="validationErrors['admin_phone']"
                />
              </VCol>
              <VCol cols="12">
                <VTextField
                  v-model="form.adminAddress"
                  :label="t('accountSettings.address')"
                  :error-messages="validationErrors['admin_address']"
                />
              </VCol>
              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="form.adminState"
                  :label="t('accountSettings.state')"
                  :error-messages="validationErrors['admin_state']"
                />
              </VCol>
              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model="form.adminZipCode"
                  :label="t('accountSettings.zipCode')"
                  :error-messages="validationErrors['admin_zip_code']"
                />
              </VCol>
              <VCol
                cols="12"
                md="6"
              >
                <VSelect
                  v-model="form.adminCountry"
                  :label="t('accountSettings.country')"
                  :items="userProfileOptions.countries"
                  :error-messages="validationErrors['admin_country']"
                />
              </VCol>
              <VCol
                cols="12"
                md="6"
              >
                <VSelect
                  v-model="form.adminLanguage"
                  :label="t('accountSettings.language')"
                  :items="userProfileOptions.languages"
                  :error-messages="validationErrors['admin_language']"
                />
              </VCol>
              <VCol
                cols="12"
                md="6"
              >
                <VSelect
                  v-model="form.adminTimezone"
                  :label="t('accountSettings.timezone')"
                  :items="userProfileOptions.timezones"
                  :menu-props="{ maxHeight: 200 }"
                  :error-messages="validationErrors['admin_timezone']"
                />
              </VCol>
              <VCol
                cols="12"
                md="6"
              >
                <VSelect
                  v-model="form.adminCurrency"
                  :label="t('accountSettings.currency')"
                  :items="userProfileOptions.currencies"
                  :error-messages="validationErrors['admin_currency']"
                />
              </VCol>
            </VRow>

            <div class="d-flex justify-end gap-2">
              <VBtn
                variant="tonal"
                :disabled="saving"
                @click="showDialog = false"
              >
                {{ t('common.cancel') }}
              </VBtn>
              <VBtn
                color="primary"
                type="submit"
                :loading="saving"
              >
                {{ t('companies.save') }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>
  </div>
</template>
