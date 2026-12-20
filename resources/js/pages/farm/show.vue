<script setup>
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useAuthStore } from '@/stores/auth'
import { http } from '@/services/http'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const { t } = useI18n()
const farm = ref(null)
const houses = ref([])
const loading = ref(false)
const dialog = ref(false)
const deleteDialog = ref(false)
const dialogLoading = ref(false)
const deleteLoading = ref(false)
const errorMessage = ref('')
const editingHouseId = ref(null)
const deletingHouse = ref(null)
const canViewHouses = computed(() => auth.canAccessModule('houses', 'view'))
const canCreateHouse = computed(() => auth.canAccessModule('houses', 'create'))
const canUpdateHouse = computed(() => auth.canAccessModule('houses', 'update'))
const canDeleteHouse = computed(() => auth.canAccessModule('houses', 'delete'))

const emptyHouse = () => ({
  name: '',
  code: '',
  status: 'active',
  description: '',
  ['environment_type']: 'open_house',
  ['housing_system']: null,
  ['floor_type']: null,
  ['house_function']: null,
  ['chicken_type']: null,
  ['length_m']: '',
  ['width_m']: '',
  ['side_height_m']: '',
  ['roof_type']: 'gable',
  ['roof_ridge_height_m']: '',
  capacity: '',
  ['ventilation_type']: '',
  ['feeding_system']: '',
  ['drinking_system']: '',
})

const form = ref(emptyHouse())
const dialogTitle = computed(() => t(editingHouseId.value ? 'house.edit' : 'house.add'))

const options = (values, prefix) => values.map(value => ({
  value,
  title: t(`${prefix}.${value}`),
}))

const statusOptions = computed(() => options(['active', 'maintenance', 'inactive'], 'farm'))

const environmentOptions = computed(() => options([
  'open_house',
  'closed_house',
  'semi_closed_house',
], 'house.environmentTypes'))

const housingOptions = computed(() => options(['floor', 'cage', 'free_range'], 'house.housingSystems'))
const floorOptions = computed(() => options(['deep_litter', 'slatted_floor', 'solid_floor'], 'house.floorTypes'))
const functionOptions = computed(() => options(['brooding', 'grower', 'finisher', 'layer', 'breeder'], 'house.functions'))
const chickenOptions = computed(() => options(['broiler', 'layer', 'kampung', 'breeder'], 'house.chickenTypes'))
const roofOptions = computed(() => options(['gable', 'mono_pitch', 'flat'], 'house.roofTypes'))
const statusColors = { active: 'success', maintenance: 'warning', inactive: 'error' }

const headers = computed(() => [
  { title: t('house.name'), key: 'name' },
  { title: t('house.code'), key: 'code' },
  { title: t('house.environment'), key: 'environment_type' },
  { title: t('house.dimensions'), key: 'dimensions' },
  { title: t('house.capacity'), key: 'capacity', align: 'end' },
  { title: t('farm.status'), key: 'status', align: 'center' },
  { title: t('common.actions'), key: 'actions', align: 'center', sortable: false },
])

const contextQuery = () => auth.isDeveloper && route.query.company_id
  ? `?company_id=${route.query.company_id}`
  : ''

const fetchData = async () => {
  loading.value = true
  errorMessage.value = ''
  try {
    farm.value = await http.get(`/api/farms/${route.params.farmId}${contextQuery()}`)

    if (canViewHouses.value) {
      const response = await http.get(`/api/farms/${route.params.farmId}/houses${contextQuery()}`)

      houses.value = response.data ?? response ?? []
    }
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
  editingHouseId.value = null
  errorMessage.value = ''
  form.value = emptyHouse()
  dialog.value = true
}

const openEditDialog = house => {
  editingHouseId.value = house.id
  errorMessage.value = ''
  form.value = { ...emptyHouse(), ...house }
  dialog.value = true
}

const saveHouse = async () => {
  errorMessage.value = ''
  dialogLoading.value = true

  try {
    const payload = {
      ...form.value,
      ['length_m']: Number(form.value.length_m),
      ['width_m']: Number(form.value.width_m),
      ['side_height_m']: Number(form.value.side_height_m),
      ['roof_ridge_height_m']: Number(form.value.roof_ridge_height_m),
      capacity: Number(form.value.capacity),
    }

    const endpoint = `/api/farms/${route.params.farmId}/houses${contextQuery()}`

    if (editingHouseId.value)
      await http.patch(`${endpoint}/${editingHouseId.value}`, payload)
    else
      await http.post(endpoint, payload)

    dialog.value = false
    await fetchData()
  }
  catch (error) {
    const firstError = Object.values(error.errors ?? {})[0]?.[0]

    errorMessage.value = firstError ?? error.data?.message ?? t('house.saveFailed')
  }
  finally {
    dialogLoading.value = false
  }
}

const openHouse = house => router.push({
  name: 'house-view',
  params: { farmId: route.params.farmId, houseId: house.id },
  query: auth.isDeveloper ? { ['company_id']: route.query.company_id } : {},
})

const confirmDelete = house => {
  deletingHouse.value = house
  errorMessage.value = ''
  deleteDialog.value = true
}

const deleteHouse = async () => {
  if (!deletingHouse.value)
    return

  deleteLoading.value = true
  errorMessage.value = ''
  try {
    await http.delete(`/api/farms/${route.params.farmId}/houses/${deletingHouse.value.id}${contextQuery()}`)
    deleteDialog.value = false
    await fetchData()
  }
  catch (error) {
    errorMessage.value = error.data?.message ?? t('house.deleteFailed')
  }
  finally {
    deleteLoading.value = false
  }
}

onMounted(fetchData)
</script>

<template>
  <div>
    <div class="d-flex align-center justify-space-between flex-wrap gap-4 mb-6">
      <div>
        <VBtn
          variant="text"
          prepend-icon="bx-arrow-back"
          class="mb-2"
          @click="router.push({ name: 'farms', query: auth.isDeveloper ? { ['company_id']: route.query.company_id } : {} })"
        >
          {{ t('farm.backToFarms') }}
        </VBtn>
        <h1 class="text-h5 font-weight-semibold">
          {{ farm?.name ?? t('farm.detail') }}
        </h1>
        <p class="text-body-2 text-medium-emphasis mb-0">
          {{ farm?.farm_code }}<span v-if="farm?.address"> · {{ farm.address }}</span>
        </p>
      </div>
      <VChip
        v-if="farm"
        :color="statusColors[farm.status]"
        variant="tonal"
      >
        {{ t(`farm.${farm.status}`) }}
      </VChip>
    </div>

    <VAlert
      v-if="errorMessage && !dialog && !deleteDialog"
      type="error"
      variant="tonal"
      class="mb-4"
    >
      {{ errorMessage }}
    </VAlert>

    <VCard
      v-if="farm?.description"
      class="mb-6"
    >
      <VCardText>{{ farm.description }}</VCardText>
    </VCard>

    <VCard v-if="canViewHouses">
      <VCardText class="d-flex align-center justify-space-between flex-wrap gap-3">
        <div>
          <h2 class="text-h6 font-weight-semibold">
            {{ t('house.title') }}
          </h2>
          <p class="text-body-2 text-medium-emphasis mb-0">
            {{ t('house.farmHouses', { farm: farm?.name ?? '' }) }}
          </p>
        </div>
        <VBtn
          v-if="canCreateHouse"
          color="primary"
          prepend-icon="bx-plus"
          @click="openCreateDialog"
        >
          {{ t('house.add') }}
        </VBtn>
      </VCardText>
      <VDivider />
      <VDataTable
        :loading="loading"
        :items="houses"
        :headers="headers"
        item-key="id"
      >
        <template #item.environment_type="{ item }">
          {{ item.environment_type ? t(`house.environmentTypes.${item.environment_type}`) : '—' }}
        </template>
        <template #item.dimensions="{ item }">
          <span v-if="item.length_m && item.width_m && item.side_height_m">
            {{ item.length_m }} × {{ item.width_m }} × {{ item.side_height_m }} m
          </span>
          <span v-else>—</span>
        </template>
        <template #item.capacity="{ item }">
          {{ item.capacity ? Number(item.capacity).toLocaleString() : '—' }}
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
              :title="t('house.view')"
              @click="openHouse(item)"
            >
              <VIcon icon="bx-cube-alt" />
            </VBtn>
            <VBtn
              v-if="canUpdateHouse"
              icon
              size="small"
              variant="text"
              :title="t('common.edit')"
              @click="openEditDialog(item)"
            >
              <VIcon icon="bx-pencil" />
            </VBtn>
            <VBtn
              v-if="canDeleteHouse"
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
          <div class="text-center py-10 text-medium-emphasis">
            {{ t('house.noData') }}
          </div>
        </template>
      </VDataTable>
    </VCard>
    <VAlert
      v-else
      type="info"
      variant="tonal"
    >
      {{ t('house.noPermission') }}
    </VAlert>

    <VDialog
      v-model="dialog"
      max-width="900"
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
              md="8"
            >
              <VTextField
                v-model="form.name"
                :label="t('house.name')"
                required
              />
            </VCol>
            <VCol
              cols="12"
              md="4"
            >
              <VTextField
                v-model="form.code"
                :label="t('house.code')"
                required
              />
            </VCol>
            <VCol
              cols="12"
              md="6"
            >
              <VSelect
                v-model="form.environment_type"
                :items="environmentOptions"
                item-title="title"
                item-value="value"
                :label="t('house.environment')"
                required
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
              />
            </VCol>
            <VCol
              cols="12"
              md="4"
            >
              <VSelect
                v-model="form.housing_system"
                :items="housingOptions"
                item-title="title"
                item-value="value"
                :label="t('house.housingSystem')"
                clearable
              />
            </VCol>
            <VCol
              cols="12"
              md="4"
            >
              <VSelect
                v-model="form.floor_type"
                :items="floorOptions"
                item-title="title"
                item-value="value"
                :label="t('house.floorType')"
                clearable
              />
            </VCol>
            <VCol
              cols="12"
              md="4"
            >
              <VSelect
                v-model="form.house_function"
                :items="functionOptions"
                item-title="title"
                item-value="value"
                :label="t('house.function')"
                clearable
              />
            </VCol>
            <VCol
              cols="12"
              md="4"
            >
              <VSelect
                v-model="form.chicken_type"
                :items="chickenOptions"
                item-title="title"
                item-value="value"
                :label="t('house.chickenType')"
                clearable
              />
            </VCol>
            <VCol
              cols="12"
              md="4"
            >
              <VTextField
                v-model="form.capacity"
                :label="t('house.capacity')"
                type="number"
                min="1"
                required
              />
            </VCol>
            <VCol
              cols="12"
              md="4"
            >
              <VSelect
                v-model="form.roof_type"
                :items="roofOptions"
                item-title="title"
                item-value="value"
                :label="t('house.roofType')"
                required
              />
            </VCol>
            <VCol
              cols="12"
              md="3"
            >
              <VTextField
                v-model="form.length_m"
                :label="t('house.length')"
                type="number"
                min="0.01"
                step="0.01"
                required
              />
            </VCol>
            <VCol
              cols="12"
              md="3"
            >
              <VTextField
                v-model="form.width_m"
                :label="t('house.width')"
                type="number"
                min="0.01"
                step="0.01"
                required
              />
            </VCol>
            <VCol
              cols="12"
              md="3"
            >
              <VTextField
                v-model="form.side_height_m"
                :label="t('house.sideHeight')"
                type="number"
                min="0.01"
                step="0.01"
                required
              />
            </VCol>
            <VCol
              cols="12"
              md="3"
            >
              <VTextField
                v-model="form.roof_ridge_height_m"
                :label="t('house.ridgeHeight')"
                type="number"
                min="0.01"
                step="0.01"
                required
              />
            </VCol>
            <VCol
              cols="12"
              md="4"
            >
              <VTextField
                v-model="form.ventilation_type"
                :label="t('house.ventilation')"
              />
            </VCol>
            <VCol
              cols="12"
              md="4"
            >
              <VTextField
                v-model="form.feeding_system"
                :label="t('house.feeding')"
              />
            </VCol>
            <VCol
              cols="12"
              md="4"
            >
              <VTextField
                v-model="form.drinking_system"
                :label="t('house.drinking')"
              />
            </VCol>
            <VCol cols="12">
              <VTextarea
                v-model="form.description"
                :label="t('house.description')"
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
            @click="saveHouse"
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
        <VCardTitle>{{ t('house.deleteTitle') }}</VCardTitle>
        <VCardText>
          <VAlert
            v-if="errorMessage"
            type="error"
            variant="tonal"
            class="mb-3"
          >
            {{ errorMessage }}
          </VAlert>
          {{ t('house.deleteMessage', { name: deletingHouse?.name ?? '' }) }}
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
            @click="deleteHouse"
          >
            {{ t('common.delete') }}
          </VBtn>
        </VCardActions>
      </VCard>
    </VDialog>
  </div>
</template>
