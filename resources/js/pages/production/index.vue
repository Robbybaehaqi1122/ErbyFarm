<script setup>
/* eslint-disable camelcase -- Laravel API payloads and responses use snake_case */
import { ref, computed, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { http } from '@/services/http'
import { useI18n } from 'vue-i18n'

const auth = useAuthStore()
const { t, locale } = useI18n()
const canCreate = computed(() => auth.canAccessModule('production', 'create'))
const canUpdate = computed(() => auth.canAccessModule('production', 'update'))
const canDelete = computed(() => auth.canAccessModule('production', 'delete'))

// Dialog states
const dialog = ref(false)
const deleteDialog = ref(false)
const loading = ref(false)
const dialogLoading = ref(false)
const deleteLoading = ref(false)
const formError = ref('')

// Data
const productions = ref([])
const livestocks = ref([])
const editingId = ref(null)
const deletingLabel = ref('')
const dialogTitleKey = ref('production.add')
const dialogTitle = computed(() => t(dialogTitleKey.value))

const toDateInput = date => {
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')

  return `${year}-${month}-${day}`
}

const today = () => toDateInput(new Date())

const defaultFilters = () => {
  const now = new Date()

  return {
    from: toDateInput(new Date(now.getFullYear(), now.getMonth(), 1)),
    to: toDateInput(now),
    livestockId: null,
  }
}

const filters = ref(defaultFilters())

const emptyForm = () => ({
  livestock_id: null,
  date: today(),
  egg_count: '',
  egg_weight_kg: '',
  feed_consumed_kg: '',
  water_consumed_liter: '',
  mortality: 0,
})

const form = ref(emptyForm())

const livestockStatusLabels = computed(() => ({
  active: t('livestock.active'),
  culled: t('livestock.culled'),
  empty: t('livestock.empty'),
}))

const headers = computed(() => [
  { title: t('production.date'), key: 'date', align: 'start' },
  { title: t('production.farm'), key: 'farm', align: 'start', sortable: false },
  { title: t('production.eggs'), key: 'egg_count', align: 'end' },
  { title: t('production.eggWeight'), key: 'egg_weight_kg', align: 'end' },
  { title: t('production.feed'), key: 'feed_consumed_kg', align: 'end' },
  { title: t('production.water'), key: 'water_consumed_liter', align: 'end' },
  { title: t('production.mortality'), key: 'mortality', align: 'center' },
  { title: t('common.actions'), key: 'actions', align: 'center', sortable: false },
])

const formatNumber = value => Number(value ?? 0).toLocaleString(locale.value === 'id' ? 'id-ID' : 'en-US')

const formatDecimal = (value, digits = 2) => Number(value ?? 0).toLocaleString(locale.value === 'id' ? 'id-ID' : 'en-US', {
  minimumFractionDigits: digits,
  maximumFractionDigits: digits,
})

const formatDate = value => {
  if (!value) {
    return '-'
  }

  const [year, month, day] = String(value).slice(0, 10).split('-')

  return new Date(`${year}-${month}-${day}T00:00:00`).toLocaleDateString(locale.value === 'id' ? 'id-ID' : 'en-US')
}

const averageEggWeight = item => {
  const eggCount = Number(item.egg_count ?? 0)

  if (!eggCount) {
    return 0
  }

  return ((Number(item.egg_weight_kg ?? 0) * 1000) / eggCount).toFixed(1)
}

const livestockOptions = computed(() => livestocks.value.map(item => ({
  id: item.id,
  title: item.farm?.name ?? `${t('livestock.population')} #${item.id}`,
  subtitle: `${t('production.batchLabel', { date: formatDate(item.entry_date), count: formatNumber(item.current_population) })} • ${livestockStatusLabels.value[item.status] ?? item.status}`,
  status: item.status,
})))

const activeLivestocks = computed(() => livestocks.value.filter(item => item.status === 'active'))

const filteredProductions = computed(() => productions.value.filter(item => {
  const date = String(item.date ?? '').slice(0, 10)
  const matchesLivestock = !filters.value.livestockId || item.livestock_id === filters.value.livestockId
  const matchesFrom = !filters.value.from || date >= filters.value.from
  const matchesTo = !filters.value.to || date <= filters.value.to

  return matchesLivestock && matchesFrom && matchesTo
}))

const totals = computed(() => filteredProductions.value.reduce((result, item) => {
  result.eggs += Number(item.egg_count ?? 0)
  result.eggWeight += Number(item.egg_weight_kg ?? 0)
  result.feed += Number(item.feed_consumed_kg ?? 0)
  result.water += Number(item.water_consumed_liter ?? 0)
  result.mortality += Number(item.mortality ?? 0)

  return result
}, {
  eggs: 0,
  eggWeight: 0,
  feed: 0,
  water: 0,
  mortality: 0,
}))

const averageEggWeightTotal = computed(() => {
  if (!totals.value.eggs) {
    return 0
  }

  return (totals.value.eggWeight * 1000) / totals.value.eggs
})

const selectedLivestock = computed(() => livestocks.value.find(item => item.id === form.value.livestock_id))

const projectedPopulation = computed(() => {
  const livestock = selectedLivestock.value

  if (!livestock) {
    return null
  }

  let population = Number(livestock.current_population ?? 0)
  const original = productions.value.find(item => item.id === editingId.value)

  if (original && original.livestock_id === livestock.id) {
    population += Number(original.mortality ?? 0)
  }

  return Math.max(0, population - Number(form.value.mortality ?? 0))
})

const fetchProductions = async () => {
  loading.value = true
  try {
    const res = await http.get('/api/daily-productions?per_page=500')

    productions.value = res?.data ?? res ?? []
  } catch (error) {
    console.error(error)
  } finally {
    loading.value = false
  }
}

const fetchLivestocks = async () => {
  try {
    const res = await http.get('/api/livestocks?per_page=200')

    livestocks.value = res?.data ?? res ?? []
  } catch (error) {
    console.error(error)
  }
}

const resetFilters = () => {
  filters.value = defaultFilters()
}

const openCreateDialog = () => {
  editingId.value = null
  dialogTitleKey.value = 'production.add'
  formError.value = ''
  form.value = emptyForm()

  if (activeLivestocks.value.length === 1) {
    form.value.livestock_id = activeLivestocks.value[0].id
  }

  dialog.value = true
}

const openEditDialog = item => {
  editingId.value = item.id
  dialogTitleKey.value = 'production.edit'
  formError.value = ''
  form.value = {
    livestock_id: item.livestock_id,
    date: String(item.date ?? '').slice(0, 10),
    egg_count: item.egg_count,
    egg_weight_kg: item.egg_weight_kg,
    feed_consumed_kg: item.feed_consumed_kg,
    water_consumed_liter: item.water_consumed_liter,
    mortality: item.mortality,
  }
  dialog.value = true
}

const saveProduction = async () => {
  formError.value = ''

  if (!form.value.livestock_id || !form.value.date) {
    formError.value = t('production.required')

    return
  }

  dialogLoading.value = true
  try {
    const payload = {
      livestock_id: form.value.livestock_id,
      date: form.value.date,
      egg_count: parseInt(form.value.egg_count || 0, 10),
      egg_weight_kg: parseFloat(form.value.egg_weight_kg || 0),
      feed_consumed_kg: parseFloat(form.value.feed_consumed_kg || 0),
      water_consumed_liter: parseFloat(form.value.water_consumed_liter || 0),
      mortality: parseInt(form.value.mortality || 0, 10),
    }

    if (editingId.value) {
      await http.patch(`/api/daily-productions/${editingId.value}`, payload)
    } else {
      await http.post('/api/daily-productions', payload)
    }

    dialog.value = false
    await Promise.all([fetchProductions(), fetchLivestocks()])
  } catch (error) {
    const firstError = Object.values(error.errors ?? {})[0]?.[0]

    formError.value = firstError ?? error.data?.message ?? t('production.saveFailed')
  } finally {
    dialogLoading.value = false
  }
}

const confirmDelete = item => {
  editingId.value = item.id
  deletingLabel.value = `${item.livestock?.farm?.name ?? t('livestock.population').toLowerCase()} (${formatDate(item.date)})`
  deleteDialog.value = true
}

const deleteProduction = async () => {
  deleteLoading.value = true
  try {
    await http.delete(`/api/daily-productions/${editingId.value}`)
    deleteDialog.value = false
    await Promise.all([fetchProductions(), fetchLivestocks()])
  } catch (error) {
    alert(error.data?.message ?? t('production.deleteFailed'))
  } finally {
    deleteLoading.value = false
  }
}

onMounted(() => {
  fetchProductions()
  fetchLivestocks()
})
</script>

<template>
  <div>
    <div class="d-flex align-center justify-space-between mb-6">
      <div>
        <h1 class="text-h5 font-weight-semibold">
          {{ t('production.title') }}
        </h1>
        <p class="text-body-2 text-medium-emphasis mb-0">
          {{ t('production.description') }}
        </p>
      </div>

      <VBtn
        v-if="canCreate"
        color="primary"
        variant="tonal"
        prepend-icon="bx-plus"
        :disabled="!activeLivestocks.length"
        @click="openCreateDialog"
      >
        {{ t('production.add') }}
      </VBtn>
    </div>

    <VAlert
      v-if="!loading && !activeLivestocks.length"
      type="info"
      variant="tonal"
      class="mb-6"
    >
      {{ t('production.noActive') }}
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
                {{ t('production.totalEggs') }}
              </div>
              <div class="text-h5 font-weight-semibold">
                {{ formatNumber(totals.eggs) }}
              </div>
              <div class="text-caption text-medium-emphasis">
                {{ formatDecimal(averageEggWeightTotal, 1) }} g/{{ t('production.eggUnit') }}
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
                icon="bx-package"
                size="24"
              />
            </VAvatar>
            <div>
              <div class="text-caption text-medium-emphasis">
                {{ t('production.eggWeightLabel') }}
              </div>
              <div class="text-h5 font-weight-semibold">
                {{ formatDecimal(totals.eggWeight) }} kg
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
                icon="bx-bowl-hot"
                size="24"
              />
            </VAvatar>
            <div>
              <div class="text-caption text-medium-emphasis">
                {{ t('production.feedUsed') }}
              </div>
              <div class="text-h5 font-weight-semibold">
                {{ formatDecimal(totals.feed) }} kg
              </div>
              <div class="text-caption text-medium-emphasis">
                {{ t('production.waterSummary', { amount: formatDecimal(totals.water) }) }}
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
              color="error"
              variant="tonal"
              size="48"
            >
              <VIcon
                icon="bx-first-aid"
                size="24"
              />
            </VAvatar>
            <div>
              <div class="text-caption text-medium-emphasis">
                {{ t('production.mortalityLabel') }}
              </div>
              <div class="text-h5 font-weight-semibold">
                {{ formatNumber(totals.mortality) }} {{ t('production.birdUnit') }}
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
            sm="6"
            md="3"
          >
            <VTextField
              v-model="filters.from"
              :label="t('common.fromDate')"
              type="date"
              density="compact"
              hide-details
            />
          </VCol>

          <VCol
            cols="12"
            sm="6"
            md="3"
          >
            <VTextField
              v-model="filters.to"
              :label="t('common.toDate')"
              type="date"
              density="compact"
              hide-details
            />
          </VCol>

          <VCol
            cols="12"
            sm="6"
            md="4"
          >
            <VSelect
              v-model="filters.livestockId"
              :items="livestockOptions"
              item-title="title"
              item-value="id"
              :label="t('production.allFarms')"
              density="compact"
              hide-details
              clearable
            />
          </VCol>

          <VCol
            cols="12"
            sm="6"
            md="2"
            class="d-flex align-center justify-end"
          >
            <VBtn
              variant="text"
              color="medium-emphasis"
              prepend-icon="bx-reset"
              @click="resetFilters"
            >
              {{ t('production.thisMonth') }}
            </VBtn>
            <VBtn
              icon
              variant="text"
              color="primary"
              :title="t('common.reload')"
              :loading="loading"
              @click="fetchProductions"
            >
              <VIcon icon="bx-refresh" />
            </VBtn>
          </VCol>
        </VRow>
      </VCardText>

      <VDivider />

      <VDataTable
        :loading="loading"
        :items="filteredProductions"
        :headers="headers"
        item-key="id"
        :items-per-page="10"
      >
        <template #item.date="{ item }">
          <span class="font-weight-medium">{{ formatDate(item.date) }}</span>
        </template>

        <template #item.farm="{ item }">
          <div class="font-weight-medium">
            {{ item.livestock?.farm?.name ?? '-' }}
          </div>
          <div class="text-caption text-medium-emphasis">
            {{ t('production.batchLabel', { date: formatDate(item.livestock?.entry_date), count: formatNumber(item.livestock?.current_population) }) }}
          </div>
        </template>

        <template #item.egg_count="{ item }">
          <span class="font-weight-medium">{{ formatNumber(item.egg_count) }}</span> {{ t('production.eggUnit') }}
        </template>

        <template #item.egg_weight_kg="{ item }">
          <div>{{ formatDecimal(item.egg_weight_kg) }} kg</div>
          <div class="text-caption text-medium-emphasis">
            {{ averageEggWeight(item) }} g/{{ t('production.eggUnit') }}
          </div>
        </template>

        <template #item.feed_consumed_kg="{ item }">
          {{ formatDecimal(item.feed_consumed_kg) }} kg
        </template>

        <template #item.water_consumed_liter="{ item }">
          {{ formatDecimal(item.water_consumed_liter) }} L
        </template>

        <template #item.mortality="{ item }">
          <VChip
            :color="item.mortality > 0 ? 'error' : 'success'"
            size="small"
            variant="tonal"
          >
            {{ formatNumber(item.mortality) }} {{ t('production.birdUnit') }}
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
              icon="bx-clipboard"
              size="64"
              color="light-gray"
            />
            <div class="text-subtitle-1 text-medium-emphasis mt-4">
              {{ t('production.noRecords') }}
            </div>
            <VBtn
              v-if="canCreate && activeLivestocks.length"
              color="primary"
              variant="tonal"
              prepend-icon="bx-plus"
              class="mt-4"
              @click="openCreateDialog"
            >
              {{ t('production.addFirst') }}
            </VBtn>
          </div>
        </template>
      </VDataTable>
    </VCard>

    <!-- Add / Edit Dialog -->
    <VDialog
      v-model="dialog"
      max-width="600"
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
            v-model="form.livestock_id"
            :items="livestockOptions"
            item-title="title"
            item-value="id"
            :label="t('production.chooseFarmPopulation')"
            :placeholder="t('production.chooseFarm')"
            required
            autofocus
          >
            <template #item="{ props, item }">
              <VListItem
                v-bind="props"
                :subtitle="item.raw.subtitle"
                :disabled="item.raw.status !== 'active' && item.raw.id !== form.livestock_id"
              />
            </template>
          </VSelect>

          <VTextField
            v-model="form.date"
            :label="t('production.recordDate')"
            type="date"
            class="mt-2"
            required
          />

          <VRow>
            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="form.egg_count"
                :label="t('production.eggCount')"
                type="number"
                min="0"
                :suffix="t('production.eggUnit')"
                :placeholder="t('production.eggsPlaceholder')"
              />
            </VCol>

            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="form.egg_weight_kg"
                :label="t('production.eggWeightKg')"
                type="number"
                min="0"
                step="0.01"
                suffix="kg"
                :placeholder="t('production.weightPlaceholder')"
              />
            </VCol>
          </VRow>

          <VRow>
            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="form.feed_consumed_kg"
                :label="t('production.feedConsumption')"
                type="number"
                min="0"
                step="0.01"
                suffix="kg"
                :placeholder="t('production.feedPlaceholder')"
              />
            </VCol>

            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="form.water_consumed_liter"
                :label="t('production.waterConsumption')"
                type="number"
                min="0"
                step="0.01"
                suffix="L"
                :placeholder="t('production.waterPlaceholder')"
              />
            </VCol>
          </VRow>

          <VTextField
            v-model="form.mortality"
            :label="t('production.mortalityCull')"
            type="number"
            min="0"
            :suffix="t('production.birdUnit')"
            :hint="t('production.mortalityHint')"
            persistent-hint
          />

          <VAlert
            v-if="projectedPopulation !== null"
            :type="projectedPopulation > 0 ? 'info' : 'warning'"
            variant="tonal"
            density="compact"
            class="mt-4"
          >
            {{ t('production.projected') }}
            <strong>{{ formatNumber(projectedPopulation) }} {{ t('production.birdUnit') }}</strong>
          </VAlert>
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
            @click="saveProduction"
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
        <VCardTitle>{{ t('production.deleteTitle') }}</VCardTitle>
        <VCardText>
          {{ t('production.deleteMessage', { name: deletingLabel }) }} {{ t('production.deleteWarning') }}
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
            @click="deleteProduction"
          >
            {{ t('common.delete') }}
          </VBtn>
        </VCardActions>
      </VCard>
    </VDialog>
  </div>
</template>
