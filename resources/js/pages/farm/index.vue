<script setup>
import { ref, computed, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { http } from '@/services/http'
import { useI18n } from 'vue-i18n'

const auth = useAuthStore()
const { t } = useI18n()
const canCreate = computed(() => auth.canAccessModule('farms', 'create'))
const canUpdate = computed(() => auth.canAccessModule('farms', 'update'))
const canDelete = computed(() => auth.canAccessModule('farms', 'delete'))

// Dialog states
const dialog = ref(false)
const deleteDialog = ref(false)
const loading = ref(false)
const dialogLoading = ref(false)
const deleteLoading = ref(false)

// Table data
const farms = ref([])
const editingId = ref(null)
const dialogTitleKey = ref('farm.add')
const dialogTitle = computed(() => t(dialogTitleKey.value))

const form = ref({
  id: null,
  name: '',
  capacity: '',
  status: 'active',
  notes: '',
})

const statusOptions = computed(() => [
  { value: 'active', label: t('farm.active') },
  { value: 'maintenance', label: t('farm.maintenance') },
  { value: 'inactive', label: t('farm.inactive') },
])

const statusColors = {
  active: 'success',
  maintenance: 'warning',
  inactive: 'error',
}

const headers = computed(() => [
  { title: t('farm.name'), key: 'name', align: 'start' },
  { title: t('farm.capacityHeader'), key: 'capacity', align: 'center' },
  { title: t('farm.status'), key: 'status', align: 'center' },
  { title: t('common.actions'), key: 'actions', align: 'center', sortable: false },
])

const fetchFarms = async () => {
  loading.value = true
  try {
    const res = await http.get('/api/farms')

    farms.value = res?.data ?? res ?? []
  } catch (error) {
    console.error(error)
  } finally {
    loading.value = false
  }
}

const openCreateDialog = () => {
  editingId.value = null
  dialogTitleKey.value = 'farm.add'
  form.value = { id: null, name: '', capacity: '', status: 'active', notes: '' }
  dialog.value = true
}

const openEditDialog = farm => {
  editingId.value = farm.id
  dialogTitleKey.value = 'farm.edit'
  form.value = { ...farm }
  dialog.value = true
}

const saveFarm = async () => {
  dialogLoading.value = true
  try {
    const payload = {
      name: form.value.name,
      capacity: parseInt(form.value.capacity, 10),
      status: form.value.status,
      notes: form.value.notes,
    }

    if (editingId.value) {
      await http.patch(`/api/farms/${editingId.value}`, payload)
    } else {
      await http.post('/api/farms', payload)
    }

    dialog.value = false
    await fetchFarms()
  } catch (error) {
    console.error(error)
    alert(error.data?.message ?? t('farm.saveFailed'))
  } finally {
    dialogLoading.value = false
  }
}

const confirmDelete = farm => {
  editingId.value = farm.id
  deleteDialog.value = true
}

const deleteFarm = async () => {
  deleteLoading.value = true
  try {
    await http.delete(`/api/farms/${editingId.value}`)
    deleteDialog.value = false
    await fetchFarms()
  } catch (error) {
    console.error(error)
    alert(error.data?.message ?? t('farm.deleteFailed'))
  } finally {
    deleteLoading.value = false
  }
}

onMounted(() => fetchFarms())
</script>

<template>
  <div>
    <div class="d-flex align-center justify-space-between mb-6">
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
        variant="tonal"
        prepend-icon="bx-plus"
        @click="openCreateDialog"
      >
        {{ t('farm.add') }}
      </VBtn>
    </div>

    <VCard>
      <VDataTable
        :loading="loading"
        :items="farms"
        :headers="headers"
        item-key="id"
        show-select
      >
        <template #item.name="{ item }">
          <div class="font-weight-medium">
            {{ item.name }}
          </div>
        </template>

        <template #item.capacity="{ item }">
          <span class="text-center">{{ item.capacity }}</span> {{ t('farm.capacityUnit') }}
        </template>

        <template #item.status="{ item }">
          <VChip
            :color="statusColors[item.status]"
            size="small"
            variant="tonal"
          >
            {{ t(`farm.${item.status === 'active' ? 'active' : item.status === 'maintenance' ? 'maintenance' : 'inactive'}`) }}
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
              icon="bx-farm"
              size="64"
              color="light-gray"
            />
            <div class="text-subtitle-1 text-medium-emphasis mt-4">
              {{ t('farm.noData') }}
            </div>
            <VBtn
              v-if="canCreate"
              color="primary"
              variant="tonal"
              prepend-icon="bx-plus"
              class="mt-4"
              @click="openCreateDialog"
            >
              {{ t('farm.addFirst') }}
            </VBtn>
          </div>
        </template>
      </VDataTable>
    </VCard>

    <!-- Add / Edit Dialog -->
    <VDialog
      v-model="dialog"
      max-width="500"
    >
      <VCard>
        <VCardTitle>{{ dialogTitle }}</VCardTitle>

        <VCardText>
          <VTextField
            v-model="form.name"
            :label="t('farm.name')"
            :placeholder="t('farm.namePlaceholder')"
            required
            autofocus
          />
          <VTextField
            v-model="form.capacity"
            :label="t('farm.capacity')"
            type="number"
            :placeholder="t('farm.capacityPlaceholder')"
            required
          />
          <VSelect
            v-model="form.status"
            :items="statusOptions"
            item-title="label"
            item-value="value"
            :label="t('farm.status')"
            required
          />
          <VTextarea
            v-model="form.notes"
            :label="t('farm.notes')"
            :placeholder="t('farm.notesPlaceholder')"
            rows="3"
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
            @click="saveFarm"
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
        <VCardTitle>{{ t('farm.deleteTitle') }}</VCardTitle>
        <VCardText>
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
