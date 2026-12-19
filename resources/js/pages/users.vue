<script setup>
import { http } from '@/services/http'
import { useAuthStore } from '@/stores/auth'
import { useI18n } from 'vue-i18n'

const auth = useAuthStore()
const { t } = useI18n()

const roleOptions = computed(() => [
  { title: t('team.admin'), value: 'admin' },
  { title: t('team.operator'), value: 'operator' },
  { title: t('team.viewer'), value: 'viewer' },
])

const users = ref([])
const companies = ref([])
const selectedCompanyId = ref(null)
const search = ref('')
const loading = ref(false)
const savingId = ref(null)
const errorMessage = ref('')
const showSnackbar = ref(false)
const snackbarMessage = ref('')

function notifySuccess(message) {
  snackbarMessage.value = message
  showSnackbar.value = true
}

// Dialog state
const showAddDialog = ref(false)
const editForm = ref({})
const showEditAccountDialog = ref(false)
const editAccountUser = ref(null)
const editAccountForm = ref({})
const editAccountLoading = ref(false)
const addLoading = ref(false)
const deactivatingId = ref(null)
const showPasswordDialog = ref(false)
const passwordUser = ref(null)
const passwordForm = ref({})
const passwordErrors = ref({})
const passwordErrorMessage = ref('')
const passwordLoading = ref(false)

const selectedCompanyName = computed(() => {
  if (!auth.isDeveloper)
    return auth.user?.company_name

  return companies.value.find(company => company.id === selectedCompanyId.value)?.name
})

const teamDescription = computed(() => auth.isDeveloper
  ? t('team.descriptionDeveloper')
  : t('team.descriptionCompany', { company: selectedCompanyName.value || t('team.yourCompany') }))

const pagination = ref({
  currentPage: 1,
  lastPage: 1,
  total: 0,
})

async function loadUsers(page = 1) {
  loading.value = true
  errorMessage.value = ''

  try {
    const query = new URLSearchParams({ page: String(page) })

    if (auth.isDeveloper && selectedCompanyId.value)
      query.set('company_id', selectedCompanyId.value)
    if (search.value.trim())
      query.set('search', search.value.trim())

    const response = await http.get(`/api/users?${query}`)

    users.value = response.data
    pagination.value = {
      currentPage: response.meta.current_page,
      lastPage: response.meta.last_page,
      total: response.meta.total,
    }
  }
  catch (error) {
    errorMessage.value = error.data?.message ?? t('team.loadFailed')
  }
  finally {
    loading.value = false
  }
}

async function loadCompanies() {
  const response = await http.get('/api/companies')

  companies.value = response
  selectedCompanyId.value = response[0]?.id ?? null
}

async function initializeUsers() {
  try {
    if (auth.isDeveloper)
      await loadCompanies()

    await loadUsers()
  }
  catch (error) {
    errorMessage.value = error.data?.message ?? t('team.loadFailed')
  }
}

function openAddDialog() {
  if (auth.isDeveloper && !selectedCompanyId.value) {
    errorMessage.value = t('team.chooseCompany')

    return
  }

  editForm.value = { name: '', email: '', password: '', passwordConfirmation: '', role: 'viewer' }
  showAddDialog.value = true
}

async function addUser() {
  addLoading.value = true
  errorMessage.value = ''

  try {
    const passwordConfirmKey = 'password_confirmation'

    const payload = {
      ...editForm.value,
      [passwordConfirmKey]: editForm.value.passwordConfirmation,
    }

    delete payload.passwordConfirmation
    if (auth.isDeveloper)
      payload['company_id'] = selectedCompanyId.value

    const response = await http.post('/api/users', payload)

    if (response.user.company_id === selectedCompanyId.value || !auth.isDeveloper) {
      users.value.unshift(response.user)
      pagination.value.total += 1
    }
    showAddDialog.value = false
    notifySuccess(t('team.added'))
  }
  catch (error) {
    errorMessage.value = error.data?.message ?? t('team.addFailed')
  }
  finally {
    addLoading.value = false
  }
}

function openEditAccountDialog(user) {
  editAccountUser.value = user
  editAccountForm.value = {
    name: user.name,
    email: user.email,
    isActive: user.is_active ?? true,
    role: user.roles?.[0] ?? 'viewer',
  }
  showEditAccountDialog.value = true
}

function roleLabel(role) {
  return roleOptions.value.find(option => option.value === role)?.title ?? role ?? '-'
}

function roleColor(role) {
  return {
    admin: 'primary',
    operator: 'warning',
    viewer: 'info',
  }[role] ?? 'secondary'
}

async function saveEditAccount() {
  editAccountLoading.value = true
  errorMessage.value = ''

  try {
    const payload = {
      ...editAccountForm.value,
      ['is_active']: editAccountForm.value.isActive,
    }

    delete payload.isActive

    const response = await http.put(`/api/users/${editAccountUser.value.id}`, payload)

    const index = users.value.findIndex(u => u.id === editAccountUser.value.id)
    if (index !== -1) {
      Object.assign(users.value[index], response.user)
    }

    showEditAccountDialog.value = false
    editAccountUser.value = null
    notifySuccess(t('team.updated'))
  }
  catch (error) {
    errorMessage.value = error.data?.message ?? t('team.updateFailed')
  }
  finally {
    editAccountLoading.value = false
  }
}

async function toggleAccountActive() {
  if (!editAccountUser.value)
    return

  const nextActive = !editAccountForm.value.isActive
  const action = nextActive ? t('team.activate') : t('team.deactivate')

  if (!window.confirm(t('team.togglePrompt', { action, name: editAccountUser.value.name })))
    return

  deactivatingId.value = editAccountUser.value.id
  errorMessage.value = ''

  try {
    const response = await http.put(`/api/users/${editAccountUser.value.id}`, { ['is_active']: nextActive })

    const index = users.value.findIndex(u => u.id === editAccountUser.value.id)
    if (index !== -1) {
      Object.assign(users.value[index], response.user)
    }

    editAccountForm.value.isActive = nextActive
    notifySuccess(t(nextActive ? 'team.activated' : 'team.deactivated', { name: editAccountUser.value.name }))
  }
  catch (error) {
    errorMessage.value = t('team.toggleFailed', { action: action.toLowerCase() })
  }
  finally {
    deactivatingId.value = null
  }
}

function openPasswordDialog(user) {
  passwordUser.value = user
  passwordForm.value = { password: '', passwordConfirmation: '' }
  passwordErrors.value = {}
  passwordErrorMessage.value = ''
  showPasswordDialog.value = true
}

async function changeUserPassword() {
  passwordLoading.value = true
  passwordErrors.value = {}

  try {
    await http.patch(`/api/users/${passwordUser.value.id}/password`, {
      password: passwordForm.value.password,
      ['password_confirmation']: passwordForm.value.passwordConfirmation,
    })

    showPasswordDialog.value = false
    passwordUser.value = null
    passwordForm.value = {}
    notifySuccess(t('team.passwordUpdated'))
  }
  catch (error) {
    passwordErrors.value = error.errors ?? {}
    passwordErrorMessage.value = error.data?.message ?? t('team.passwordFailed')
  }
  finally {
    passwordLoading.value = false
  }
}

async function removeUser(user) {
  if (!window.confirm(t('team.deletePrompt', { name: user.name })))
    return

  savingId.value = user.id
  errorMessage.value = ''

  try {
    await http.delete(`/api/users/${user.id}`)

    users.value = users.value.filter(item => item.id !== user.id)
    pagination.value.total -= 1
    notifySuccess(t('team.deleted'))
  }
  catch (error) {
    errorMessage.value = error.data?.message ?? t('team.deleteFailed')
  }
  finally {
    savingId.value = null
  }
}

onMounted(initializeUsers)
</script>

<template>
  <div>
    <div class="d-flex align-center justify-space-between mb-6">
      <div>
        <h1 class="text-h5 font-weight-semibold">
          {{ t('team.title') }}
        </h1>
        <p class="text-body-2 text-medium-emphasis mb-0">
          {{ teamDescription }}
        </p>
      </div>

      <VBtn
        variant="tonal"
        color="primary"
        prepend-icon="bx-plus"
        :loading="loading || addLoading"
        @click="openAddDialog"
      >
        {{ t('team.add') }}
      </VBtn>

      <VChip
        color="primary"
        variant="tonal"
      >
        {{ t('team.count', { count: pagination.total }) }}
      </VChip>
    </div>

    <VSelect
      v-if="auth.isDeveloper"
      v-model="selectedCompanyId"
      :items="companies"
      item-title="name"
      item-value="id"
      :label="t('team.company')"
      class="mb-4"
      @update:model-value="loadUsers"
    />

    <VTextField
      v-model="search"
      :label="t('team.search')"
      prepend-inner-icon="bx-search"
      clearable
      class="mb-4"
      @keyup.enter="loadUsers"
      @click:clear="loadUsers"
    />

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
            <th>{{ t('team.name') }}</th>
            <th>{{ t('team.email') }}</th>
            <th v-if="auth.isDeveloper">
              {{ t('team.company') }}
            </th>
            <th>{{ t('team.role') }}</th>
            <th>{{ t('team.status') }}</th>
            <th style="width: 140px;">
              {{ t('team.actions') }}
            </th>
          </tr>
        </thead>
        <tbody>
          <tr
            v-for="user in users"
            :key="user.id"
          >
            <td class="font-weight-medium">
              {{ user.name }}
            </td>
            <td>{{ user.email }}</td>
            <td v-if="auth.isDeveloper">
              {{ user.company_name ?? '-' }}
            </td>
            <td>
              <VChip
                :color="roleColor(user.roles?.[0])"
                variant="tonal"
                size="small"
              >
                {{ roleLabel(user.roles?.[0]) }}
              </VChip>
            </td>
            <td>
              <VChip
                :color="user.is_active ? 'success' : 'error'"
                variant="tonal"
                size="small"
              >
                {{ user.is_active ? t('team.active') : t('team.inactive') }}
              </VChip>
            </td>
            <td>
              <VBtn
                variant="tonal"
                color="primary"
                size="small"
                prepend-icon="bx-dots-vertical-rounded"
              >
                {{ t('team.actions') }}

                <VMenu activator="parent">
                  <VList>
                    <VListItem
                      prepend-icon="bx-user"
                      @click="openEditAccountDialog(user)"
                    >
                      {{ t('team.edit') }}
                    </VListItem>
                    <VListItem
                      prepend-icon="bx-lock"
                      @click="openPasswordDialog(user)"
                    >
                      {{ t('team.resetPassword') }}
                    </VListItem>
                    <VDivider />
                    <VListItem
                      prepend-icon="bx-trash"
                      @click="removeUser(user)"
                    >
                      {{ t('team.delete') }}
                    </VListItem>
                  </VList>
                </VMenu>
              </VBtn>
            </td>
          </tr>

          <tr v-if="!loading && !users.length">
            <td
              :colspan="auth.isDeveloper ? 6 : 5"
              class="text-center text-medium-emphasis py-8"
            >
              {{ t('team.noData') }}
            </td>
          </tr>
        </tbody>
      </VTable>

      <VCardText
        v-if="pagination.lastPage > 1"
        class="d-flex justify-end"
      >
        <div class="d-flex align-center gap-2">
          <VBtn
            variant="tonal"
            size="small"
            :disabled="pagination.currentPage <= 1 || loading"
            @click="loadUsers(pagination.currentPage - 1)"
          >
            {{ t('common.previous') }}
          </VBtn>
          <span class="text-body-2">
            {{ pagination.currentPage }} / {{ pagination.lastPage }}
          </span>
          <VBtn
            variant="tonal"
            size="small"
            :disabled="pagination.currentPage >= pagination.lastPage || loading"
            @click="loadUsers(pagination.currentPage + 1)"
          >
            {{ t('common.next') }}
          </VBtn>
        </div>
      </VCardText>
    </VCard>

    <!-- Dialog tambah anggota -->
    <VDialog
      v-model="showAddDialog"
      max-width="500"
    >
      <VCard>
        <VCardTitle>
          {{ t('team.add') }}
        </VCardTitle>

        <VCardText>
          <VForm @submit.prevent="addUser">
            <VTextField
              v-model="editForm.name"
              :label="t('team.fullName')"
              required
              class="mb-3"
            />
            <VTextField
              v-model="editForm.email"
              :label="t('team.email')"
              type="email"
              required
              :error-messages="editForm.email ? null : t('team.emailRequired')"
              class="mb-3"
            />
            <VTextField
              v-model="editForm.password"
              :label="t('team.password')"
              type="password"
              required
              :rules="[(v) => !!v || t('team.passwordRequired'), (v) => (v && v.length >= 8) || t('team.passwordMin')]"
              class="mb-3"
            />
            <VTextField
              v-model="editForm.passwordConfirmation"
              :label="t('team.confirmPassword')"
              type="password"
              required
              :error-messages="editForm.passwordConfirmation && editForm.passwordConfirmation !== editForm.password ? t('team.passwordMismatch') : null"
              class="mb-3"
            />
            <VSelect
              v-model="editForm.role"
              :label="t('team.role')"
              :items="roleOptions"
              item-title="title"
              item-value="value"
              required
              class="mb-3"
            />

            <div class="d-flex justify-end gap-2">
              <VBtn
                variant="tonal"
                @click="showAddDialog = false"
              >
                {{ t('common.cancel') }}
              </VBtn>
              <VBtn
                variant="tonal"
                color="primary"
                type="submit"
                :loading="addLoading"
              >
                {{ t('common.save') }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>

    <!-- Dialog edit anggota -->
    <VDialog
      v-model="showEditAccountDialog"
      max-width="520"
    >
      <VCard>
        <VCardTitle>
          {{ t('team.edit') }}
        </VCardTitle>

        <VCardText>
          <VForm @submit.prevent="saveEditAccount">
            <VTextField
              v-model="editAccountForm.name"
              :label="t('team.fullName')"
              required
              class="mb-3"
            />
            <VTextField
              v-model="editAccountForm.email"
              :label="t('team.email')"
              type="email"
              required
              class="mb-3"
            />
            <VSelect
              v-model="editAccountForm.role"
              :label="t('team.roleInCompany')"
              :items="roleOptions"
              item-title="title"
              item-value="value"
              required
              class="mb-3"
            />
            <div class="d-flex align-center justify-space-between mb-5">
              <VChip
                :color="editAccountForm.isActive ? 'success' : 'error'"
                variant="tonal"
                size="small"
              >
                {{ editAccountForm.isActive ? t('team.accountActive') : t('team.accountInactive') }}
              </VChip>
              <VBtn
                variant="tonal"
                :color="editAccountForm.isActive ? 'error' : 'success'"
                :prepend-icon="editAccountForm.isActive ? 'bx-power-off' : 'bx-check-circle'"
                :loading="deactivatingId === editAccountUser?.id"
                @click="toggleAccountActive"
              >
                {{ editAccountForm.isActive ? t('team.deactivate') : t('team.activate') }}
              </VBtn>
            </div>

            <div class="d-flex justify-end gap-2">
              <VBtn
                variant="tonal"
                @click="showEditAccountDialog = false"
              >
                {{ t('common.cancel') }}
              </VBtn>
              <VBtn
                variant="tonal"
                color="primary"
                type="submit"
                :loading="editAccountLoading"
              >
                {{ t('team.saveChanges') }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>

    <!-- Dialog Ganti Password -->
    <VDialog
      v-model="showPasswordDialog"
      max-width="500"
    >
      <VCard>
        <VCardTitle>
          {{ t('team.reset') }}
        </VCardTitle>

        <VCardText>
          <p class="mb-4">
            {{ t('team.passwordInstruction', { name: passwordUser?.name }) }}
          </p>
          <VAlert
            v-if="passwordErrorMessage"
            type="error"
            variant="tonal"
            class="mb-4"
          >
            {{ passwordErrorMessage }}
          </VAlert>
          <VForm @submit.prevent="changeUserPassword">
            <VTextField
              v-model="passwordForm.password"
              :label="t('team.passwordNew')"
              type="password"
              autocomplete="new-password"
              required
              :rules="[
                value => !!value || t('team.passwordRequired'),
                value => (value?.length ?? 0) >= 8 || t('team.passwordMin'),
              ]"
              :error-messages="passwordErrors.password"
              class="mb-3"
            />
            <VTextField
              v-model="passwordForm.passwordConfirmation"
              :label="t('team.confirmPasswordNew')"
              type="password"
              autocomplete="new-password"
              required
              :rules="[
                value => !!value || t('team.confirmationRequired'),
                value => value === passwordForm.password || t('team.passwordMismatch'),
              ]"
              :error-messages="passwordErrors.password_confirmation"
              class="mb-3"
            />

            <div class="d-flex justify-end gap-2">
              <VBtn
                variant="tonal"
                :disabled="passwordLoading"
                @click="showPasswordDialog = false"
              >
                {{ t('common.cancel') }}
              </VBtn>
              <VBtn
                variant="tonal"
                color="primary"
                type="submit"
                :loading="passwordLoading"
              >
                {{ t('team.resetPassword') }}
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </VDialog>

    <!-- Notifikasi aksi berhasil -->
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
  </div>
</template>
