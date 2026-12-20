<script setup>
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useAuthStore } from '@/stores/auth'
import { http } from '@/services/http'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const { t } = useI18n()
const canCreate = computed(() => auth.canAccessModule('farms', 'create'))
const canUpdate = computed(() => auth.canAccessModule('farms', 'update'))
const canDelete = computed(() => auth.canAccessModule('farms', 'delete'))
const companies = ref([])
const selectedCompanyId = ref(null)
const farms = ref([])
const loading = ref(false)
const dialog = ref(false)
const deleteDialog = ref(false)
const dialogLoading = ref(false)
const deleteLoading = ref(false)
const errorMessage = ref('')
const editingId = ref(null)
const deletingFarm = ref(null)

const emptyForm = () => ({
  name: '',
  ['farm_code']: '',
  address: '',
  description: '',
  status: 'active',
  notes: '',
})

const form = ref(emptyForm())
const dialogTitle = computed(() => t(editingId.value ? 'farm.edit' : 'farm.add'))

const statusOptions = computed(() => [
  { value: 'active', title: t('farm.active') },
  { value: 'maintenance', title: t('farm.maintenance') },
  { value: 'inactive', title: t('farm.inactive') },
])

const statusColors = { active: 'success', maintenance: 'warning', inactive: 'error' }

const headers = computed(() => [
  { title: t('farm.name'), key: 'name', align: 'start' },
  { title: t('farm.code'), key: 'farm_code' },
  { title: t('farm.address'), key: 'address' },
  { title: t('farm.status'), key: 'status', align: 'center' },
  { title: t('common.actions'), key: 'actions', align: 'center', sortable: false },
])

const contextQuery = () => auth.isDeveloper && selectedCompanyId.value
  ? `?company_id=${selectedCompanyId.value}`
  : ''

const loadCompanies = async () => {
  const response = await http.get('/api/companies')

  companies.value = response.data ?? response ?? []
  selectedCompanyId.value = Number(route.query.company_id) || companies.value[0]?.id || null
}

const fetchFarms = async () => {
  if (auth.isDeveloper && !selectedCompanyId.value) {
    farms.value = []

    return
  }

  loading.value = true
  try {
    const response = await http.get(`/api/farms${contextQuery()}`)

    farms.value = response.data ?? response ?? []
  }
  catch (error) {
    console.error(error)
    errorMessage.value = error.data?.message ?? t('farm.loadFailed')
  }
  finally {
    loading.value = false
  }
}

const openCreateDialog = () => {
  editingId.value = null
  errorMessage.value = ''
  form.value = emptyForm()
  dialog.value = true
}

const openEditDialog = farm => {
  editingId.value = farm.id
  errorMessage.value = ''
  form.value = { ...emptyForm(), ...farm }
  dialog.value = true
}

const saveFarm = async () => {
  errorMessage.value = ''
  dialogLoading.value = true

  try {
    const payload = {
      name: form.value.name,
      ['farm_code']: form.value.farm_code,
      address: form.value.address || null,
      description: form.value.description || null,
      status: form.value.status,
      notes: form.value.notes || null,
    }

    if (auth.isDeveloper)
      payload['company_id'] = selectedCompanyId.value

    if (editingId.value)
      await http.patch(`/api/farms/${editingId.value}${contextQuery()}`, payload)
    else
      await http.post(`/api/farms${contextQuery()}`, payload)

    dialog.value = false
    await fetchFarms()
  }
  catch (error) {
    const firstError = Object.values(error.errors ?? {})[0]?.[0]

    errorMessage.value = firstError ?? error.data?.message ?? t('farm.saveFailed')
  }
  finally {
    dialogLoading.value = false
  }
}

const openFarm = farm => {
  router.push({
    name: 'farm-detail',
    params: { farmId: farm.id },
    query: auth.isDeveloper ? { ['company_id']: selectedCompanyId.value } : {},
  })
}

const confirmDelete = farm => {
  deletingFarm.value = farm
  errorMessage.value = ''
  deleteDialog.value = true
}

const deleteFarm = async () => {
  if (!deletingFarm.value)
    return

  deleteLoading.value = true
  errorMessage.value = ''
  try {
    await http.delete(`/api/farms/${deletingFarm.value.id}${contextQuery()}`)
    deleteDialog.value = false
    await fetchFarms()
  }
  catch (error) {
    errorMessage.value = error.data?.message ?? t('farm.deleteFailed')
  }
  finally {
    deleteLoading.value = false
  }
}

const changeCompany = async companyId => {
  selectedCompanyId.value = companyId
  await fetchFarms()
}

onMounted(async () => {
  try {
    if (auth.isDeveloper)
      await loadCompanies()

    await fetchFarms()
  }
  catch (error) {
    console.error(error)
    errorMessage.value = error.data?.message ?? t('farm.loadFailed')
  }
})
</script>

<template>
  <div>
    <div class="d-flex align-center justify-space-between flex-wrap gap-4 mb-6">
      <div>
        <h1 class="text-h5 font-weight-semibold">
          {{ t('farm.title') }}
        </h1>
        <p class="text-body-2 text-medium-emphasis mb-0">
          {{ t('farm.description') }}
        </p>
      </div>
      <VBtn
        v-if="canCreate"
        color="primary"
        prepend-icon="bx-plus"
        :disabled="auth.isDeveloper && !selectedCompanyId"
        @click="openCreateDialog"
      >
        {{ t('farm.add') }}
      </VBtn>
    </div>

    <VCard class="mb-4">
      <VCardText v-if="auth.isDeveloper">
        <VSelect
          :model-value="selectedCompanyId"
          :items="companies"
          item-title="name"
          item-value="id"
          :label="t('farm.company')"
          :placeholder="t('farm.chooseCompany')"
          hide-details
          @update:model-value="changeCompany"
        />
      </VCardText>
      <VAlert
        v-if="errorMessage"
        type="error"
        variant="tonal"
        closable
        class="ma-4"
        @click:close="errorMessage = ''"
      >
        {{ errorMessage }}
      </VAlert>
      <VDataTable
        :loading="loading"
        :items="farms"
        :headers="headers"
        item-key="id"
      >
        <template #item.name="{ item }">
          <button
            type="button"
            class="text-primary font-weight-medium text-start"
            @click="openFarm(item)"
          >
            {{ item.name }}
          </button>
        </template>
        <template #item.address="{ item }">
          {{ item.address || '—' }}
        </template>
        <template #item.status="{ item }">
          <VChip
            :color="statusColors[item.status]"
            size="small"
            variant="tonal"
          >
            {{ t(`farm.${item.status}`) }}
          </VChip>
        </template>
        <template #item.actions="{ item }">
          <div class="d-flex justify-center gap-1">
            <VBtn
              icon
              size="small"
              variant="text"
              :title="t('farm.view')"
              @click="openFarm(item)"
            >
              <VIcon icon="bx-show" />
            </VBtn>
            <VBtn
              v-if="canUpdate"
              icon
              size="small"
              variant="text"
              :title="t('common.edit')"
              @click="openEditDialog(item)"
            >
              <VIcon icon="bx-pencil" />
            </VBtn>
            <VBtn
              v-if="canDelete"
              icon
              size="small"
              variant="text"
              color="error"
              :title="t('common.delete')"
              @click="confirmDelete(item)"
            >
              <VIcon icon="bx-trash" />
            </VBtn>
          </div>
        </template>
        <template #no-data>
          <div class="text-center py-12">
            <VIcon
              icon="bx-building"
              size="56"
              color="medium-emphasis"
            />
            <div class="text-body-1 text-medium-emphasis mt-3">
              {{ t('farm.noData') }}
            </div>
          </div>
        </template>
      </VDataTable>
    </VCard>

    <VDialog
      v-model="dialog"
      max-width="720"
    >
      <VCard>
        <VCardTitle>{{ dialogTitle }}</VCardTitle>
        <VCardText>
          <VAlert
            v-if="errorMessage"
            type="error"
            variant="tonal"
            class="mb-4"
          >
            {{ errorMessage }}
          </VAlert>
          <VRow>
            <VCol
              cols="12"
              md="7"
            >
              <VTextField
                v-model="form.name"
                :label="t('farm.name')"
                required
              />
            </VCol>
            <VCol
              cols="12"
              md="5"
            >
              <VTextField
                v-model="form.farm_code"
                :label="t('farm.code')"
                required
              />
            </VCol>
            <VCol cols="12">
              <VTextarea
                v-model="form.address"
                :label="t('farm.address')"
                rows="2"
              />
            </VCol>
            <VCol cols="12">
              <VTextarea
                v-model="form.description"
                :label="t('farm.descriptionField')"
                rows="2"
              />
            </VCol>
            <VCol
              cols="12"
              md="6"
            >
              <VSelect
                v-model="form.status"
                :items="statusOptions"
                item-title="title"
                item-value="value"
                :label="t('farm.status')"
                required
              />
            </VCol>
            <VCol cols="12">
              <VTextarea
                v-model="form.notes"
                :label="t('farm.legacyNotes')"
                rows="2"
              />
            </VCol>
          </VRow>
        </VCardText>
        <VCardActions>
          <VSpacer />
          <VBtn
            variant="text"
            @click="dialog = false"
          >
            {{ t('common.cancel') }}
          </VBtn>
          <VBtn
            color="primary"
            :loading="dialogLoading"
            @click="saveFarm"
          >
            {{ t('common.save') }}
          </VBtn>
        </VCardActions>
      </VCard>
    </VDialog>

    <VDialog
      v-model="deleteDialog"
      max-width="440"
    >
      <VCard>
        <VCardTitle>{{ t('farm.deleteTitle') }}</VCardTitle>
        <VCardText>
          <VAlert
            v-if="errorMessage"
            type="error"
            variant="tonal"
            class="mb-3"
          >
            {{ errorMessage }}
          </VAlert>
          {{ t('farm.deleteMessage') }}
        </VCardText>
        <VCardActions>
          <VSpacer />
          <VBtn
            variant="text"
            @click="deleteDialog = false"
          >
            {{ t('common.cancel') }}
          </VBtn>
          <VBtn
            color="error"
            :loading="deleteLoading"
            @click="deleteFarm"
          >
            {{ t('common.delete') }}
          </VBtn>
        </VCardActions>
      </VCard>
    </VDialog>
  </div>
</template>
