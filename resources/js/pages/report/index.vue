<script setup>
/* eslint-disable camelcase -- Laravel API payloads and responses use snake_case */
import { ref, computed, onMounted } from 'vue'
import { http } from '@/services/http'
import { useI18n } from 'vue-i18n'

const { t, locale } = useI18n()

const loading = ref(false)
const errorMessage = ref('')
const farms = ref([])

const report = ref({
  meta: {},
  summary: {},
  by_farm: [],
  periods: [],
})

const toDateInput = date => {
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')

  return `${year}-${month}-${day}`
}

const defaultFilters = () => {
  const now = new Date()

  return {
    from: toDateInput(new Date(now.getFullYear(), now.getMonth(), 1)),
    to: toDateInput(now),
    farmId: null,
    groupBy: 'day',
  }
}

const filters = ref(defaultFilters())

const groupOptions = computed(() => [
  { value: 'day', label: t('report.daily') },
  { value: 'month', label: t('report.monthly') },
])

const formatNumber = value => Number(value ?? 0).toLocaleString(locale.value === 'id' ? 'id-ID' : 'en-US')

const formatDecimal = (value, digits = 2) => Number(value ?? 0).toLocaleString(locale.value === 'id' ? 'id-ID' : 'en-US', {
  minimumFractionDigits: digits,
  maximumFractionDigits: digits,
})

const formatPercent = value => `${formatDecimal(value, 1)}%`

const formatDate = value => {
  if (!value) {
    return '-'
  }

  const [year, month, day] = String(value).slice(0, 10).split('-')

  return new Date(`${year}-${month}-${day}T00:00:00`).toLocaleDateString(locale.value === 'id' ? 'id-ID' : 'en-US')
}

const formatPeriod = value => {
  if (!value) {
    return '-'
  }

  if (report.value.meta?.group_by === 'month') {
    const [year, month] = value.split('-')

    return new Date(Number(year), Number(month) - 1, 1).toLocaleDateString(locale.value === 'id' ? 'id-ID' : 'en-US', {
      month: 'long',
      year: 'numeric',
    })
  }

  return formatDate(value)
}

const henDayColor = value => {
  if (value >= 80) {
    return 'success'
  }

  if (value >= 60) {
    return 'warning'
  }

  return 'error'
}

const summary = computed(() => report.value.summary ?? {})
const byFarm = computed(() => report.value.by_farm ?? [])
const periods = computed(() => report.value.periods ?? [])

const hasData = computed(() => byFarm.value.length > 0 || periods.value.length > 0)

const reportPeriodLabel = computed(() => {
  const meta = report.value.meta ?? {}

  if (!meta.from || !meta.to) {
    return '-'
  }

  return `${formatDate(meta.from)} – ${formatDate(meta.to)}`
})

const farmHeaders = computed(() => [
  { title: t('report.farm'), key: 'farm_name', align: 'start' },
  { title: t('report.days'), key: 'recorded_days', align: 'center' },
  { title: t('report.totalEggs'), key: 'total_eggs', align: 'end' },
  { title: t('report.eggWeight'), key: 'egg_weight_kg', align: 'end' },
  { title: t('report.feedPerDay'), key: 'average_feed_kg', align: 'end' },
  { title: t('report.mortality'), key: 'total_mortality', align: 'center' },
  { title: t('report.henDay'), key: 'hen_day', align: 'start', sortable: false },
])

const periodHeaders = computed(() => [
  { title: t('report.periodLabel'), key: 'period', align: 'start' },
  { title: t('report.totalEggs'), key: 'total_eggs', align: 'end' },
  { title: t('report.eggWeight'), key: 'egg_weight_kg', align: 'end' },
  { title: t('report.feed'), key: 'total_feed_kg', align: 'end' },
  { title: t('report.water'), key: 'total_water_liter', align: 'end' },
  { title: t('report.mortality'), key: 'total_mortality', align: 'center' },
  { title: t('report.henDay'), key: 'hen_day', align: 'start', sortable: false },
])

const fetchFarms = async () => {
  try {
    const res = await http.get('/api/farms?per_page=200')

    farms.value = res?.data ?? res ?? []
  } catch (error) {
    console.error(error)
  }
}

const fetchReport = async () => {
  errorMessage.value = ''

  if (filters.value.from && filters.value.to && filters.value.from > filters.value.to) {
    errorMessage.value = t('report.invalidRange')

    return
  }

  loading.value = true
  try {
    const params = new URLSearchParams()

    if (filters.value.from) {
      params.set('from', filters.value.from)
    }

    if (filters.value.to) {
      params.set('to', filters.value.to)
    }

    if (filters.value.farmId) {
      params.set('farm_id', filters.value.farmId)
    }

    params.set('group_by', filters.value.groupBy)

    const res = await http.get(`/api/reports?${params.toString()}`)

    report.value = {
      meta: res.meta ?? {},
      summary: res.summary ?? {},
      by_farm: res.by_farm ?? [],
      periods: res.periods ?? [],
    }
  } catch (error) {
    const firstError = Object.values(error.errors ?? {})[0]?.[0]

    errorMessage.value = firstError ?? error.data?.message ?? t('report.loadFailed')
  } finally {
    loading.value = false
  }
}

const resetFilters = async () => {
  filters.value = defaultFilters()
  await fetchReport()
}

onMounted(() => {
  fetchFarms()
  fetchReport()
})
</script>

<template>
  <div>
    <div class="d-flex align-center justify-space-between mb-6">
      <div>
        <h1 class="text-h5 font-weight-semibold">
          {{ t('report.title') }}
        </h1>
        <p class="text-body-2 text-medium-emphasis mb-0">
          {{ t('report.descriptionFull') }}
        </p>
      </div>

      <VChip
        v-if="hasData"
        color="primary"
        variant="tonal"
        prepend-icon="bx-calendar"
      >
        {{ reportPeriodLabel }}
      </VChip>
    </div>

    <VAlert
      v-if="errorMessage"
      type="error"
      variant="tonal"
      density="compact"
      closable
      class="mb-6"
      @click:close="errorMessage = ''"
    >
      {{ errorMessage }}
    </VAlert>

    <VCard class="mb-6">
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
            md="3"
          >
            <VSelect
              v-model="filters.farmId"
              :items="farms"
              item-title="name"
              item-value="id"
              :label="t('report.allFarms')"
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
              v-model="filters.groupBy"
              :items="groupOptions"
              item-title="label"
              item-value="value"
              :label="t('report.periodGroup')"
              density="compact"
              hide-details
            />
          </VCol>
        </VRow>

        <div class="d-flex align-center justify-end gap-2 mt-4">
          <VBtn
            variant="text"
            color="medium-emphasis"
            prepend-icon="bx-reset"
            @click="resetFilters"
          >
            {{ t('report.thisMonth') }}
          </VBtn>
          <VBtn
            color="primary"
            prepend-icon="bx-filter-alt"
            :loading="loading"
            @click="fetchReport"
          >
            {{ t('report.showReport') }}
          </VBtn>
        </div>
      </VCardText>
    </VCard>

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
                {{ t('report.totalEggs') }}
              </div>
              <div class="text-h5 font-weight-semibold">
                {{ formatNumber(summary.total_eggs) }}
              </div>
              <div class="text-caption text-medium-emphasis">
                {{ t('report.average') }} {{ formatDecimal(summary.average_egg_weight_gram, 1) }} g/{{ t('report.eggsUnit') }}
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
              :color="henDayColor(summary.hen_day)"
              variant="tonal"
              size="48"
            >
              <VIcon
                icon="bx-line-chart"
                size="24"
              />
            </VAvatar>
            <div>
              <div class="text-caption text-medium-emphasis">
                Hen Day (HD)
              </div>
              <div class="text-h5 font-weight-semibold">
                {{ formatPercent(summary.hen_day) }}
              </div>
              <div class="text-caption text-medium-emphasis">
                {{ t('report.henDayDescription') }}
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
                {{ t('report.feedPerDay') }}
              </div>
              <div class="text-h5 font-weight-semibold">
                {{ formatDecimal(summary.average_feed_kg) }} kg
              </div>
              <div class="text-caption text-medium-emphasis">
                {{ t('report.waterSummary', { amount: formatDecimal(summary.average_water_liter) }) }}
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
                {{ t('report.totalMortality') }}
              </div>
              <div class="text-h5 font-weight-semibold">
                {{ formatNumber(summary.total_mortality) }} {{ t('production.birdUnit') }}
              </div>
              <div class="text-caption text-medium-emphasis">
                {{ t('report.mortalityDaily', { amount: formatDecimal(summary.average_mortality, 1) }) }}
              </div>
            </div>
          </VCardText>
        </VCard>
      </VCol>
    </VRow>

    <VAlert
      type="info"
      variant="tonal"
      density="compact"
      class="mb-6"
    >
      {{ t('report.henDayFormula') }}
    </VAlert>

    <VCard class="mb-6">
      <VCardTitle class="d-flex align-center justify-space-between">
        <span>{{ t('report.farmBreakdown') }}</span>
        <VChip
          size="small"
          variant="tonal"
          color="primary"
        >
          {{ t('report.farmCount', { count: formatNumber(summary.farm_count) }) }}
        </VChip>
      </VCardTitle>

      <VDataTable
        :loading="loading"
        :items="byFarm"
        :headers="farmHeaders"
        item-key="farm_id"
        :items-per-page="10"
      >
        <template #item.farm_name="{ item }">
          <span class="font-weight-medium">{{ item.farm_name }}</span>
        </template>

        <template #item.recorded_days="{ item }">
          {{ t('report.dayCount', { count: formatNumber(item.recorded_days) }) }}
        </template>

        <template #item.total_eggs="{ item }">
          <span class="font-weight-medium">{{ t('report.eggCount', { count: formatNumber(item.total_eggs) }) }}</span>
        </template>

        <template #item.egg_weight_kg="{ item }">
          {{ formatDecimal(item.egg_weight_kg) }} kg
        </template>

        <template #item.average_feed_kg="{ item }">
          {{ formatDecimal(item.average_feed_kg) }} kg
        </template>

        <template #item.total_mortality="{ item }">
          <VChip
            :color="item.total_mortality > 0 ? 'error' : 'success'"
            size="small"
            variant="tonal"
          >
            {{ formatNumber(item.total_mortality) }} {{ t('production.birdUnit') }}
          </VChip>
        </template>

        <template #item.hen_day="{ item }">
          <div
            class="d-flex align-center gap-3"
            style="min-width: 150px"
          >
            <VProgressLinear
              :model-value="Math.min(item.hen_day, 100)"
              :color="henDayColor(item.hen_day)"
              height="6"
              rounded
              class="flex-grow-1"
            />
            <span
              class="text-body-2 font-weight-medium text-end"
              style="min-width: 48px"
            >
              {{ formatPercent(item.hen_day) }}
            </span>
          </div>
        </template>

        <template #no-data>
          <div class="text-center py-10">
            <VIcon
              icon="bx-bar-chart-alt-2"
              size="56"
              color="light-gray"
            />
            <div class="text-subtitle-1 text-medium-emphasis mt-3">
              {{ t('report.noPeriodData') }}
            </div>
          </div>
        </template>
      </VDataTable>
    </VCard>

    <VCard>
      <VCardTitle class="d-flex align-center justify-space-between">
        <span>{{ t(report.meta?.group_by === 'month' ? 'report.monthlyTrend' : 'report.dailyTrend') }}</span>
        <VChip
          size="small"
          variant="tonal"
          color="info"
        >
          {{ t('report.recordedDays', { count: formatNumber(summary.recorded_days) }) }}
        </VChip>
      </VCardTitle>

      <VDataTable
        :loading="loading"
        :items="periods"
        :headers="periodHeaders"
        item-key="period"
        :items-per-page="10"
      >
        <template #item.period="{ item }">
          <span class="font-weight-medium">{{ formatPeriod(item.period) }}</span>
        </template>

        <template #item.total_eggs="{ item }">
          <span class="font-weight-medium">{{ t('report.eggCount', { count: formatNumber(item.total_eggs) }) }}</span>
        </template>

        <template #item.egg_weight_kg="{ item }">
          {{ formatDecimal(item.egg_weight_kg) }} kg
        </template>

        <template #item.total_feed_kg="{ item }">
          {{ formatDecimal(item.total_feed_kg) }} kg
        </template>

        <template #item.total_water_liter="{ item }">
          {{ formatDecimal(item.total_water_liter) }} L
        </template>

        <template #item.total_mortality="{ item }">
          {{ formatNumber(item.total_mortality) }} {{ t('production.birdUnit') }}
        </template>

        <template #item.hen_day="{ item }">
          <div
            class="d-flex align-center gap-3"
            style="min-width: 150px"
          >
            <VProgressLinear
              :model-value="Math.min(item.hen_day, 100)"
              :color="henDayColor(item.hen_day)"
              height="6"
              rounded
              class="flex-grow-1"
            />
            <span
              class="text-body-2 font-weight-medium text-end"
              style="min-width: 48px"
            >
              {{ formatPercent(item.hen_day) }}
            </span>
          </div>
        </template>

        <template #no-data>
          <div class="text-center py-10">
            <VIcon
              icon="bx-line-chart"
              size="56"
              color="light-gray"
            />
            <div class="text-subtitle-1 text-medium-emphasis mt-3">
              {{ t('report.noPeriodData') }}
            </div>
          </div>
        </template>
      </VDataTable>
    </VCard>
  </div>
</template>
