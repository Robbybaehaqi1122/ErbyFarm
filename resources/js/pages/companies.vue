<script setup>
import { http } from '@/services/http'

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
    errorMessage.value = error.data?.message ?? 'Gagal memuat perusahaan.'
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
      ?? 'Gagal membuat perusahaan.'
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
          Perusahaan
        </h1>
        <p class="text-body-2 text-medium-emphasis mb-0">
          Buat perusahaan dan akun admin pertamanya.
        </p>
      </div>

      <VBtn
        color="primary"
        prepend-icon="bx-plus"
        @click="openCreateDialog"
      >
        Tambah Perusahaan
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
            <th>Nama Perusahaan</th>
            <th>Slug</th>
            <th class="text-end">
              Jumlah Pengguna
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
              Belum ada perusahaan.
            </td>
          </tr>
        </tbody>
      </VTable>
    </VCard>

    <VDialog
      v-model="showDialog"
      max-width="560"
      persistent
    >
      <VCard>
        <VCardTitle>
          Buat Perusahaan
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
              label="Nama Perusahaan"
              required
              :error-messages="validationErrors.name"
              class="mb-3"
            />
            <VDivider class="mb-4" />
            <h2 class="text-subtitle-1 mb-3">
              Admin Pertama
            </h2>
            <VTextField
              v-model="form.adminName"
              label="Nama Admin"
              required
              :error-messages="validationErrors['admin_name']"
              class="mb-3"
            />
            <VTextField
              v-model="form.adminEmail"
              label="Email Admin"
              type="email"
              required
              :error-messages="validationErrors['admin_email']"
              class="mb-3"
            />
            <VTextField
              v-model="form.adminPassword"
              label="Password"
              type="password"
              required
              :error-messages="validationErrors['admin_password']"
              class="mb-3"
            />
            <VTextField
              v-model="form.adminPasswordConfirmation"
              label="Konfirmasi Password"
              type="password"
              required
              :error-messages="validationErrors['admin_password']"
              class="mb-3"
            />

            <div class="d-flex justify-end gap-2">
              <VBtn
                variant="tonal"
                :disabled="saving"
                @click="showDialog = false"
              >
                Batal
              </VBtn>
              <VBtn
                color="primary"
                type="submit"
                :loading="saving"
              >
                Simpan
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>
  </div>
</template>
