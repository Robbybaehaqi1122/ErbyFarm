<script setup>
/* eslint-disable camelcase -- Laravel API payloads and responses use snake_case */
import { ref, computed, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { http } from '@/services/http'
import { useI18n } from 'vue-i18n'

const auth = useAuthStore()
const { t, locale } = useI18n()
const canCreate = computed(() => auth.canAccessModule('livestock', 'create'))
const canUpdate = computed(() => auth.canAccessModule('livestock', 'update'))
const canDelete = computed(() => auth.canAccessModule('livestock', 'delete'))

// Dialog states
const dialog = ref(false)
const deleteDialog = ref(false)
const loading = ref(false)
const dialogLoading = ref(false)
const deleteLoading = ref(false)
const formError = ref('')

// Table data
const livestocks = ref([])
const farms = ref([])
const houses = ref([])
const editingId = ref(null)
const deletingName = ref('')
const dialogTitleKey = ref('livestock.add')
const dialogTitle = computed(() => t(dialogTitleKey.value))

const filters = ref({
  search: '',
  farmId: null,
  status: null,
})

const today = () => new Date().toISOString().slice(0, 10)

const emptyForm = () => ({
  id: null,
  farm_id: null,
  house_id: null,
  initial_population: '',
  current_population: '',
  entry_date: today(),
  age_weeks: '',
  status: 'active',
})

const form = ref(emptyForm())

const statusOptions = computed(() => [
  { value: 'active', label: t('livestock.active') },
  { value: 'culled', label: t('livestock.culled') },
  { value: 'empty', label: t('livestock.empty') },
])

const statusLabels = computed(() => ({
  active: t('livestock.active'),
  culled: t('livestock.culled'),
  empty: t('livestock.empty'),
}))

const statusColors = {
  active: 'success',
  culled: 'error',
  empty: 'secondary',
}

const headers = computed(() => [
  { title: t('livestock.house'), key: 'farm', align: 'start', sortable: false },
  { title: t('livestock.population'), key: 'population', align: 'start', sortable: false },
  { title: t('livestock.entryDate'), key: 'entry_date', align: 'center' },
  { title: t('livestock.age'), key: 'age_weeks', align: 'center' },
  { title: t('livestock.status'), key: 'status', align: 'center' },
  { title: t('common.actions'), key: 'actions', align: 'center', sortable: false },
])

const filteredLivestocks = computed(() => {
  const search = filters.value.search.trim().toLowerCase()

  return livestocks.value.filter(item => {
    const matchesSearch = !search
      || (item.farm?.name ?? '').toLowerCase().includes(search)
      || (item.house?.name ?? '').toLowerCase().includes(search)

    const matchesFarm = !filters.value.farmId || item.farm_id === filters.value.farmId
    const matchesStatus = !filters.value.status || item.status === filters.value.status

    return matchesSearch && matchesFarm && matchesStatus
  })
})

const totals = computed(() => {
  const active = livestocks.value.filter(item => item.status === 'active')

  return {
    current: active.reduce((sum, item) => sum + item.current_population, 0),
    initial: active.reduce((sum, item) => sum + item.initial_population, 0),
    flocks: active.length,
    farms: new Set(active.map(item => item.farm_id)).size,
  }
})

const hasFilters = computed(() => Boolean(filters.value.search || filters.value.farmId || filters.value.status))

const survivalRate = item => {
  if (!item.initial_population) {
    return 0
  }

  return Math.round((item.current_population / item.initial_population) * 100)
}

const survivalColor = rate => {
  if (rate >= 95) {
    return 'success'
  }

  if (rate >= 85) {
    return 'warning'
  }

  return 'error'
}

const formatNumber = value => Number(value ?? 0).toLocaleString(locale.value === 'id' ? 'id-ID' : 'en-US')

const formatDate = value => {
  if (!value) {
    return '-'
  }

  const [year, month, day] = String(value).slice(0, 10).split('-')

  return new Date(`${year}-${month}-${day}T00:00:00`).toLocaleDateString(locale.value === 'id' ? 'id-ID' : 'en-US')
}

const fetchLivestocks = async () => {
  loading.value = true
  try {
    const res = await http.get('/api/livestocks?per_page=200')

    livestocks.value = res?.data ?? res ?? []
  } catch (error) {
    console.error(error)
  } finally {
    loading.value = false
  }
}

const fetchFarms = async () => {
  try {
    const res = await http.get('/api/farms?per_page=200')

    farms.value = res?.data ?? res ?? []
  } catch (error) {
    console.error(error)
  }
}

const fetchHouses = async farmId => {
  houses.value = []

  if (!farmId)
    return

  try {
    const response = await http.get(`/api/farms/${farmId}/houses?per_page=200`)

    houses.value = response.data ?? response ?? []
  }
  catch (error) {
    console.error(error)
    formError.value = error.data?.message ?? t('livestock.loadHousesFailed')
  }
}

const changeFarm = async farmId => {
  form.value.farm_id = farmId
  form.value.house_id = null
  formError.value = ''
  await fetchHouses(farmId)
}

const resetFilters = () => {
  filters.value = { search: '', farmId: null, status: null }
}

const openCreateDialog = () => {
  editingId.value = null
  dialogTitleKey.value = 'livestock.add'
  formError.value = ''
  form.value = emptyForm()
  houses.value = []

  if (farms.value.length === 1) {
    form.value.farm_id = farms.value[0].id
    fetchHouses(form.value.farm_id)
  }

  dialog.value = true
}

const openEditDialog = item => {
  editingId.value = item.id
  dialogTitleKey.value = 'livestock.edit'
  formError.value = ''
  form.value = {
    id: item.id,
    farm_id: item.farm_id,
    house_id: item.house_id,
    initial_population: item.initial_population,
    current_population: item.current_population,
    entry_date: String(item.entry_date ?? '').slice(0, 10),
    age_weeks: item.age_weeks,
    status: item.status,
  }
  fetchHouses(item.farm_id)
  dialog.value = true
}

const saveLivestock = async () => {
  formError.value = ''

  if (!form.value.farm_id || !form.value.house_id || !form.value.initial_population || !form.value.entry_date) {
    formError.value = t('livestock.required')

    return
  }

  dialogLoading.value = true
  try {
    const initialPopulation = parseInt(form.value.initial_population, 10)

    const currentPopulation = form.value.current_population === '' || form.value.current_population === null
      ? initialPopulation
      : parseInt(form.value.current_population, 10)

    const payload = {
      farm_id: form.value.farm_id,
      house_id: form.value.house_id,
      initial_population: initialPopulation,
      current_population: currentPopulation,
      entry_date: form.value.entry_date,
      status: form.value.status,
    }

    if (auth.isDeveloper) {
      payload.company_id = farms.value.find(farm => farm.id === form.value.farm_id)?.company_id
    }

    if (form.value.age_weeks !== '' && form.value.age_weeks !== null) {
      payload.age_weeks = parseInt(form.value.age_weeks, 10)
    }

    if (editingId.value) {
      await http.patch(`/api/livestocks/${editingId.value}`, payload)
    } else {
      await http.post('/api/livestocks', payload)
    }

    dialog.value = false
    await fetchLivestocks()
  } catch (error) {
    const firstError = Object.values(error.errors ?? {})[0]?.[0]

    formError.value = firstError ?? error.data?.message ?? t('livestock.saveFailed')
  } finally {
    dialogLoading.value = false
  }
}

const confirmDelete = item => {
  editingId.value = item.id
  deletingName.value = item.farm?.name ?? t('livestock.population').toLowerCase()
  deleteDialog.value = true
}

const deleteLivestock = async () => {
  deleteLoading.value = true
  try {
    await http.delete(`/api/livestocks/${editingId.value}`)
    deleteDialog.value = false
    await fetchLivestocks()
  } catch (error) {
    alert(error.data?.message ?? t('livestock.deleteFailed'))
  } finally {
    deleteLoading.value = false
  }
}

onMounted(() => {
  fetchLivestocks()
  fetchFarms()
})
</script>

<template>
  <div>
    <div class="d-flex align-center justify-space-between mb-6">
      <div>
        <h1 class="text-h5 font-weight-semibold">
          {{ t('livestock.title') }}
        </h1>
        <p class="text-body-2 text-medium-emphasis mb-0">
          {{ t('livestock.description') }}
        </p>
      </div>

      <VBtn
        v-if="canCreate"
        color="primary"
        variant="tonal"
        prepend-icon="bx-plus"
        :disabled="!farms.length"
        @click="openCreateDialog"
      >
        {{ t('livestock.add') }}
      </VBtn>
    </div>

    <VAlert
      v-if="!loading && !farms.length"
      type="info"
      variant="tonal"
      class="mb-6"
    >
      {{ t('livestock.noFarm') }}
    </VAlert>

    <VRow class="mb-6">
      <VCol
        cols="12"
        sm="6"
        lg="3"
      >
        <VCard>
          <VCardText class="d-flex align-center gap-4">
            <VAvatar
              color="primary"
              variant="tonal"
              size="48"
            >
              <VIcon
                icon="bx-layer"
                size="24"
              />
            </VAvatar>
            <div>
              <div class="text-caption text-medium-emphasis">
                {{ t('livestock.liveTotal') }}
              </div>
              <div class="text-h5 font-weight-semibold">
                {{ formatNumber(totals.current) }}
              </div>
            </div>
          </VCardText>
        </VCard>
      </VCol>

      <VCol
        cols="12"
        sm="6"
        lg="3"
      >
        <VCard>
          <VCardText class="d-flex align-center gap-4">
            <VAvatar
              color="info"
              variant="tonal"
              size="48"
            >
              <VIcon
                icon="bx-spreadsheet"
                size="24"
              />
            </VAvatar>
            <div>
              <div class="text-caption text-medium-emphasis">
                {{ t('livestock.initialTotal') }}
              </div>
              <div class="text-h5 font-weight-semibold">
                {{ formatNumber(totals.initial) }}
              </div>
            </div>
          </VCardText>
        </VCard>
      </VCol>

      <VCol
        cols="12"
        sm="6"
        lg="3"
      >
        <VCard>
          <VCardText class="d-flex align-center gap-4">
            <VAvatar
              color="success"
              variant="tonal"
              size="48"
            >
              <VIcon
                icon="bx-list-check"
                size="24"
              />
            </VAvatar>
            <div>
              <div class="text-caption text-medium-emphasis">
                {{ t('livestock.activeFlocks') }}
              </div>
              <div class="text-h5 font-weight-semibold">
                {{ formatNumber(totals.flocks) }}
              </div>
            </div>
          </VCardText>
        </VCard>
      </VCol>

      <VCol
        cols="12"
        sm="6"
        lg="3"
      >
        <VCard>
          <VCardText class="d-flex align-center gap-4">
            <VAvatar
              color="warning"
              variant="tonal"
              size="48"
            >
              <VIcon
                icon="bx-buildings"
                size="24"
              />
            </VAvatar>
            <div>
              <div class="text-caption text-medium-emphasis">
                {{ t('livestock.farmsUsed') }}
              </div>
              <div class="text-h5 font-weight-semibold">
                {{ formatNumber(totals.farms) }}
              </div>
            </div>
          </VCardText>
        </VCard>
      </VCol>
    </VRow>

    <VCard>
      <VCardText>
        <VRow>
          <VCol
            cols="12"
            md="5"
          >
            <VTextField
              v-model="filters.search"
              :label="t('livestock.search')"
              prepend-inner-icon="bx-search"
              density="compact"
              hide-details
              clearable
            />
          </VCol>

          <VCol
            cols="12"
            sm="6"
            md="3"
          >
            <VSelect
              v-model="filters.farmId"
              :items="farms"
              item-title="name"
              item-value="id"
              :label="t('livestock.allFarms')"
              density="compact"
              hide-details
              clearable
            />
          </VCol>

          <VCol
            cols="12"
            sm="6"
            md="3"
          >
            <VSelect
              v-model="filters.status"
              :items="statusOptions"
              item-title="label"
              item-value="value"
              :label="t('livestock.allStatus')"
              density="compact"
              hide-details
              clearable
            />
          </VCol>

          <VCol
            cols="12"
            md="1"
            class="d-flex align-center justify-end"
          >
            <VBtn
              v-if="hasFilters"
              icon
              variant="text"
              color="medium-emphasis"
              :title="t('common.resetFilter')"
              @click="resetFilters"
            >
              <VIcon icon="bx-reset" />
            </VBtn>
            <VBtn
              icon
              variant="text"
              color="primary"
              :title="t('common.reload')"
              :loading="loading"
              @click="fetchLivestocks"
            >
              <VIcon icon="bx-refresh" />
            </VBtn>
          </VCol>
        </VRow>
      </VCardText>

      <VDivider />

      <VDataTable
        :loading="loading"
        :items="filteredLivestocks"
        :headers="headers"
        item-key="id"
        :items-per-page="10"
      >
        <template #item.farm="{ item }">
          <div class="font-weight-medium">
            {{ item.house?.name ?? item.farm?.name ?? '-' }}
          </div>
          <div class="text-caption text-medium-emphasis">
            {{ item.farm?.name }}<span v-if="item.house?.code"> · {{ item.house.code }}</span>
          </div>
          <div class="text-caption text-medium-emphasis">
            {{ t('livestock.capacityBirds', { count: formatNumber(item.house?.capacity ?? item.farm?.capacity) }) }}
          </div>
        </template>

        <template #item.population="{ item }">
          <div
            class="d-flex align-center justify-space-between mb-1"
            style="min-width: 140px"
          >
            <span class="font-weight-medium">{{ formatNumber(item.current_population) }}</span>
            <span class="text-caption text-medium-emphasis">
              {{ t('livestock.fromPopulation', { count: formatNumber(item.initial_population) }) }}
            </span>
          </div>
          <VProgressLinear
            :model-value="survivalRate(item)"
            :color="survivalColor(survivalRate(item))"
            height="6"
            rounded
          />
          <div class="text-caption text-medium-emphasis mt-1">
            {{ t('livestock.survivalRate', { rate: survivalRate(item) }) }}
          </div>
        </template>

        <template #item.entry_date="{ item }">
          {{ formatDate(item.entry_date) }}
        </template>

        <template #item.age_weeks="{ item }">
          {{ t('livestock.ageWeeks', { count: item.age_weeks }) }}
        </template>

        <template #item.status="{ item }">
          <VChip
            :color="statusColors[item.status]"
            size="small"
            variant="tonal"
          >
            {{ statusLabels[item.status] }}
          </VChip>
        </template>

        <template #item.actions="{ item }">
          <div class="d-flex justify-center gap-2">
            <VBtn
              v-if="canUpdate"
              icon
              size="small"
              variant="outlined"
              color="primary"
              @click="openEditDialog(item)"
            >
              <VIcon icon="bx-pencil" />
            </VBtn>
            <VBtn
              v-if="canDelete"
              icon
              size="small"
              variant="outlined"
              color="error"
              @click="confirmDelete(item)"
            >
              <VIcon icon="bx-trash" />
            </VBtn>
          </div>
        </template>

        <template #no-data>
          <div class="text-center py-12">
            <VIcon
              icon="bx-layer"
              size="64"
              color="light-gray"
            />
            <div class="text-subtitle-1 text-medium-emphasis mt-4">
              {{ hasFilters ? t('livestock.noFilteredData') : t('common.noData') }}
            </div>
            <VBtn
              v-if="!hasFilters && canCreate && farms.length"
              color="primary"
              variant="tonal"
              prepend-icon="bx-plus"
              class="mt-4"
              @click="openCreateDialog"
            >
              {{ t('livestock.addFirst') }}
            </VBtn>
          </div>
        </template>
      </VDataTable>
    </VCard>

    <!-- Add / Edit Dialog -->
    <VDialog
      v-model="dialog"
      max-width="560"
    >
      <VCard>
        <VCardTitle>{{ dialogTitle }}</VCardTitle>

        <VCardText>
          <VAlert
            v-if="formError"
            type="error"
            variant="tonal"
            density="compact"
            class="mb-4"
          >
            {{ formError }}
          </VAlert>

          <VSelect
            v-model="form.farm_id"
            :items="farms"
            item-title="name"
            item-value="id"
            :label="t('livestock.farm')"
            :placeholder="t('livestock.chooseFarm')"
            required
            autofocus
            @update:model-value="changeFarm"
          >
            <template #item="{ props, item }">
              <VListItem
                v-bind="props"
                :subtitle="t('livestock.capacityBirds', { count: formatNumber(item.raw.capacity) })"
              />
            </template>
          </VSelect>

          <VSelect
            v-model="form.house_id"
            :items="houses"
            item-title="name"
            item-value="id"
            :label="t('livestock.house')"
            :placeholder="t('livestock.chooseHouse')"
            :disabled="!form.farm_id || !houses.length"
            required
          >
            <template #item="{ props, item }">
              <VListItem
                v-bind="props"
                :subtitle="`${item.raw.code} · ${t('livestock.capacityBirds', { count: formatNumber(item.raw.capacity) })}`"
              />
            </template>
          </VSelect>

          <VAlert
            v-if="form.farm_id && !houses.length"
            type="info"
            variant="tonal"
            density="compact"
            class="mb-4"
          >
            {{ t('livestock.noHouse') }}
          </VAlert>

          <VRow class="mt-1">
            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="form.initial_population"
                :label="t('livestock.initialPopulation')"
                type="number"
                min="1"
                :placeholder="t('livestock.initialPlaceholder')"
                required
              />
            </VCol>

            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="form.current_population"
                :label="t('livestock.currentPopulation')"
                type="number"
                min="0"
                :placeholder="t('livestock.currentPlaceholder')"
                :hint="t('livestock.currentHint')"
                persistent-hint
              />
            </VCol>
          </VRow>

          <VRow>
            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="form.entry_date"
                :label="t('livestock.entryDate')"
                type="date"
                required
              />
            </VCol>

            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="form.age_weeks"
                :label="`${t('livestock.age')} (${t('livestock.weeks')})`"
                type="number"
                min="0"
                :placeholder="t('livestock.agePlaceholder')"
                :hint="t('livestock.ageHint')"
                persistent-hint
              />
            </VCol>
          </VRow>

          <VSelect
            v-model="form.status"
            :items="statusOptions"
            item-title="label"
            item-value="value"
            :label="t('livestock.status')"
            class="mt-2"
            required
          />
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
            @click="saveLivestock"
          >
            {{ t('common.save') }}
          </VBtn>
        </VCardActions>
      </VCard>
    </VDialog>

    <!-- Delete Confirmation Dialog -->
    <VDialog
      v-model="deleteDialog"
      max-width="400"
    >
      <VCard>
        <VCardTitle>{{ t('livestock.deleteTitle') }}</VCardTitle>
        <VCardText>
          {{ t('livestock.deleteMessage', { name: deletingName }) }} {{ t('livestock.deleteWarning') }}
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
            @click="deleteLivestock"
          >
            {{ t('common.delete') }}
          </VBtn>
        </VCardActions>
      </VCard>
    </VDialog>
  </div>
</template>
