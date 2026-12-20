<script setup>
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { http } from '@/services/http'
import { useAuthStore } from '@/stores/auth'

const { t } = useI18n()
const auth = useAuthStore()
const companies = ref([])
const users = ref([])
const selectedCompanyId = ref(null)
const selectedUserId = ref(null)
const selectedUser = ref(null)
const selectedPermissions = ref([])
const loading = ref(false)
const saving = ref(false)
const feedback = ref('')
const feedbackType = ref('success')

const actions = computed(() => [
  { value: 'view', title: t('permissions.view') },
  { value: 'create', title: t('permissions.create') },
  { value: 'update', title: t('permissions.update') },
  { value: 'delete', title: t('permissions.delete') },
])

const modules = computed(() => [
  { key: 'farms', title: t('permissions.modules.farms'), actions: actions.value },
  { key: 'houses', title: t('permissions.modules.houses'), actions: actions.value },
  { key: 'livestock', title: t('permissions.modules.livestock'), actions: actions.value },
  { key: 'production', title: t('permissions.modules.production'), actions: actions.value },
  { key: 'reports', title: t('permissions.modules.reports'), actions: actions.value.slice(0, 1) },
  { key: 'finance', title: t('permissions.modules.finance'), actions: actions.value },
  { key: 'inventory', title: t('permissions.modules.inventory'), actions: actions.value },
  { key: 'health', title: t('permissions.modules.health'), actions: actions.value },
])

const isConfigured = computed(() => selectedUser.value?.permissions_configured ?? false)

const selectedCompanyName = computed(() => companies.value.find(company => company.id === selectedCompanyId.value)?.name
  ?? auth.user?.company_name
  ?? auth.user?.organization
  ?? '')

const roleLabel = roles => {
  const role = roles?.[0]

  return role ? t(`permissions.roles.${role}`) : t('permissions.unknownRole')
}

const selectableUsers = computed(() => users.value.map(user => ({
  ...user,
  displayName: `${user.name} (${roleLabel(user.roles)})`,
})))

const roleName = computed(() => {
  return selectedUser.value ? roleLabel(selectedUser.value.roles) : ''
})

const defaultPermissionsForRole = roles => {
  const role = roles?.[0]

  const roleActions = {
    admin: ['view', 'create', 'update', 'delete'],
    operator: ['view', 'create', 'update'],
    viewer: ['view'],
  }[role] ?? []

  return modules.value.flatMap(module => module.actions
    .filter(action => roleActions.includes(action.value))
    .map(action => `${module.key}.${action.value}`))
}

const showFeedback = (message, type = 'success') => {
  feedback.value = message
  feedbackType.value = type
}

const loadPermissions = async userId => {
  selectedUserId.value = userId
  selectedUser.value = null
  selectedPermissions.value = []
  feedback.value = ''

  if (!userId)
    return

  loading.value = true
  try {
    const response = await http.get(`/api/users/${userId}/permissions`)

    selectedUser.value = response.user
    selectedPermissions.value = response.user.permissions_configured
      ? [...response.user.module_permissions]
      : defaultPermissionsForRole(response.user.roles)
  } catch (error) {
    console.error(error)
    showFeedback(error.data?.message ?? t('permissions.loadFailed'), 'error')
  } finally {
    loading.value = false
  }
}

const loadUsers = async companyId => {
  selectedCompanyId.value = companyId
  selectedUserId.value = null
  selectedUser.value = null
  selectedPermissions.value = []
  users.value = []
  feedback.value = ''

  if (!companyId)
    return

  loading.value = true
  try {
    const response = await http.get(`/api/users?company_id=${companyId}&per_page=200`)

    users.value = (response.data ?? response ?? [])
      .filter(user => String(user.id) !== String(auth.user?.id) && !user.roles?.includes('developer'))

    if (users.value.length)
      await loadPermissions(users.value[0].id)
  } catch (error) {
    console.error(error)
    showFeedback(error.data?.message ?? t('permissions.loadFailed'), 'error')
  } finally {
    loading.value = false
  }
}

const savePermissions = async () => {
  if (!selectedUserId.value)
    return

  saving.value = true
  feedback.value = ''
  try {
    const response = await http.put(`/api/users/${selectedUserId.value}/permissions`, {
      permissions: selectedPermissions.value,
    })

    selectedUser.value = response.user
    selectedPermissions.value = [...response.user.module_permissions]
    showFeedback(t('permissions.saved'))
  } catch (error) {
    console.error(error)
    showFeedback(error.data?.message ?? t('permissions.saveFailed'), 'error')
  } finally {
    saving.value = false
  }
}

const resetPermissions = async () => {
  if (!selectedUserId.value || !isConfigured.value)
    return

  if (!window.confirm(t('permissions.resetPrompt', { name: selectedUser.value.name })))
    return

  saving.value = true
  feedback.value = ''
  try {
    const response = await http.delete(`/api/users/${selectedUserId.value}/permissions`)

    selectedUser.value = response.user
    selectedPermissions.value = defaultPermissionsForRole(response.user.roles)
    showFeedback(t('permissions.resetSuccess'))
  } catch (error) {
    console.error(error)
    showFeedback(error.data?.message ?? t('permissions.resetFailed'), 'error')
  } finally {
    saving.value = false
  }
}

onMounted(async () => {
  loading.value = true
  try {
    if (auth.isDeveloper) {
      const response = await http.get('/api/companies')

      companies.value = response.data ?? response ?? []

      if (companies.value.length)
        await loadUsers(companies.value[0].id)
    } else {
      const companyId = auth.user?.company_id

      if (companyId) {
        selectedCompanyId.value = companyId
        companies.value = [{ id: companyId, name: selectedCompanyName.value }]
        await loadUsers(companyId)
      } else {
        showFeedback(t('permissions.companyUnavailable'), 'error')
      }
    }
  } catch (error) {
    console.error(error)
    showFeedback(error.data?.message ?? t('permissions.loadFailed'), 'error')
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <div>
    <div class="mb-6">
      <h1 class="text-h5 font-weight-semibold">
        {{ t('permissions.title') }}
      </h1>
      <p class="text-body-2 text-medium-emphasis mb-0">
        {{ t('permissions.description') }}
      </p>
    </div>

    <VAlert
      v-if="feedback"
      :type="feedbackType"
      variant="tonal"
      closable
      class="mb-4"
      @click:close="feedback = ''"
    >
      {{ feedback }}
    </VAlert>

    <VCard>
      <VCardText>
        <VRow>
          <VCol
            v-if="auth.isDeveloper"
            cols="12"
            md="6"
          >
            <VSelect
              :model-value="selectedCompanyId"
              :items="companies"
              item-title="name"
              item-value="id"
              :label="t('permissions.company')"
              :placeholder="t('permissions.chooseCompany')"
              :no-data-text="t('permissions.noCompanies')"
              :disabled="loading || saving"
              @update:model-value="loadUsers"
            />
          </VCol>
          <VCol
            v-else
            cols="12"
            md="6"
          >
            <VTextField
              :model-value="selectedCompanyName"
              :label="t('permissions.company')"
              readonly
            />
          </VCol>
          <VCol
            cols="12"
            :md="auth.isDeveloper ? 6 : 12"
          >
            <VSelect
              :model-value="selectedUserId"
              :items="selectableUsers"
              item-title="displayName"
              item-value="id"
              :label="t('permissions.user')"
              :placeholder="t('permissions.chooseUser')"
              :no-data-text="t('permissions.noUsers')"
              :disabled="!selectedCompanyId || loading || saving"
              @update:model-value="loadPermissions"
            />
          </VCol>
        </VRow>

        <VProgressLinear
          v-if="loading"
          indeterminate
          color="primary"
          class="mb-4"
        />

        <template v-if="selectedUser">
          <VAlert
            :type="isConfigured ? 'info' : 'warning'"
            variant="tonal"
            class="mb-4"
          >
            <div class="d-flex align-center flex-wrap gap-2">
              <VChip
                color="primary"
                size="small"
                variant="tonal"
              >
                {{ roleName }}
              </VChip>
              <span>{{ isConfigured
                ? t('permissions.customAccess')
                : t('permissions.defaultAccess', { role: roleName }) }}</span>
            </div>
          </VAlert>

          <div class="overflow-x-auto">
            <VTable class="text-no-wrap">
              <thead>
                <tr>
                  <th>{{ t('permissions.menu') }}</th>
                  <th
                    v-for="action in actions"
                    :key="action.value"
                    class="text-center"
                  >
                    {{ action.title }}
                  </th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="module in modules"
                  :key="module.key"
                >
                  <td class="font-weight-medium">
                    {{ module.title }}
                  </td>
                  <td
                    v-for="action in actions"
                    :key="action.value"
                    class="text-center"
                  >
                    <VCheckbox
                      v-if="module.actions.some(item => item.value === action.value)"
                      v-model="selectedPermissions"
                      :value="`${module.key}.${action.value}`"
                      :aria-label="`${module.title} - ${action.title}`"
                      density="compact"
                      hide-details
                      :disabled="saving"
                    />
                    <span
                      v-else
                      class="text-medium-emphasis"
                    >—</span>
                  </td>
                </tr>
              </tbody>
            </VTable>
          </div>

          <div class="d-flex flex-wrap gap-3 mt-4">
            <VBtn
              color="primary"
              :loading="saving"
              :disabled="saving"
              @click="savePermissions"
            >
              {{ t('permissions.save') }}
            </VBtn>
            <VBtn
              v-if="isConfigured"
              color="secondary"
              variant="tonal"
              :loading="saving"
              :disabled="saving"
              @click="resetPermissions"
            >
              {{ t('permissions.reset') }}
            </VBtn>
          </div>
        </template>
        <div
          v-else-if="!loading"
          class="text-body-2 text-medium-emphasis py-6 text-center"
        >
          {{ t('permissions.selectUser') }}
        </div>
      </VCardText>
    </VCard>
  </div>
</template>
