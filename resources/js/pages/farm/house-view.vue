<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useStorage } from '@vueuse/core'
import { OrbitControls } from '@tresjs/cientos'
import { TresCanvas } from '@tresjs/core'
import { http } from '@/services/http'
import { useAuthStore } from '@/stores/auth'
import { useI18n } from 'vue-i18n'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const { t } = useI18n()
const house = ref(null)
const farm = ref(null)
const loading = ref(false)
const errorMessage = ref('')
const controlsRef = ref(null)
const cameraTarget = ref([0, 0, 0])
const cameraUp = ref([0, 1, 0])
const cameraPosition = ref([18, 12, 20])

const defaultDisplaySettings = {
  showRoof: true,
  showWalls: true,
  showFloor: true,
  showDimensions: true,
  showFeeding: true,
  showDrinking: true,
}

const housePreferences = useStorage('poultryos.house-view-preferences', {})

watch(() => route.params.houseId, houseId => {
  if (!housePreferences.value[houseId])
    housePreferences.value[houseId] = { ...defaultDisplaySettings }
}, { immediate: true })

const displaySettings = computed(() => housePreferences.value[route.params.houseId])

const length = computed(() => Number(house.value?.length_m ?? 0))
const width = computed(() => Number(house.value?.width_m ?? 0))
const sideHeight = computed(() => Number(house.value?.side_height_m ?? 0))
const ridgeHeight = computed(() => Number(house.value?.roof_ridge_height_m ?? 0))
const hasDimensions = computed(() => length.value > 0 && width.value > 0 && sideHeight.value > 0 && ridgeHeight.value > 0)
const wallThickness = computed(() => Math.max(0.1, Math.min(0.3, Math.min(length.value, width.value) * 0.015)))
const roofPanelWidth = computed(() => Math.hypot(width.value / 2, ridgeHeight.value - sideHeight.value))
const roofAngle = computed(() => Math.atan2(ridgeHeight.value - sideHeight.value, width.value / 2))
const modelCenterHeight = computed(() => (sideHeight.value + ridgeHeight.value) / 2)
const cameraDistance = computed(() => Math.max(length.value, width.value, ridgeHeight.value, 1) * 0.85)
const dimensionText = computed(() => `${length.value} × ${width.value} × ${sideHeight.value} m`)

const environmentColor = computed(() => {
  if (house.value?.environment_type === 'closed_house')
    return '#a9bdcb'

  if (house.value?.environment_type === 'semi_closed_house')
    return '#bdcbd3'

  return '#d9e3df'
})

const contextQuery = () => auth.isDeveloper && route.query.company_id
  ? `?company_id=${route.query.company_id}`
  : ''

const fetchData = async () => {
  loading.value = true
  errorMessage.value = ''
  try {
    const houseResponse = await http.get(`/api/farms/${route.params.farmId}/houses/${route.params.houseId}${contextQuery()}`)

    house.value = houseResponse.data ?? houseResponse
    farm.value = house.value.farm
    cameraTarget.value = [0, modelCenterHeight.value, 0]
    resetCamera()
  }
  catch (error) {
    console.error(error)
    errorMessage.value = error.data?.message ?? t('farm.loadFailed')
  }
  finally {
    loading.value = false
  }
}

const controlsInstance = () => controlsRef.value?.instance?.value

const setCamera = (position, up = [0, 1, 0]) => {
  cameraPosition.value = position
  cameraUp.value = up

  const controls = controlsInstance()
  const camera = controls?.object

  if (camera) {
    camera.up.set(...up)
    camera.position.set(...position)
    camera.lookAt(...cameraTarget.value)
    camera.updateProjectionMatrix()
  }

  if (controls) {
    controls.target.set(...cameraTarget.value)
    controls.update()
  }
}

const resetCamera = () => {
  const distance = cameraDistance.value

  setCamera([
    distance * 0.7,
    modelCenterHeight.value + distance * 0.45,
    distance * 0.8,
  ])
}

const setTopView = () => {
  setCamera([0, Math.max(length.value, width.value) * 1.45, 0.01], [0, 0, -1])
}

const setFrontView = () => {
  setCamera([0, modelCenterHeight.value, cameraDistance.value * 1.5])
}

const setSideView = () => {
  setCamera([Math.max(width.value, ridgeHeight.value) * 2.2, modelCenterHeight.value, 0])
}

const setPerspectiveView = () => resetCamera()

const zoomCamera = factor => {
  const controls = controlsInstance()
  const camera = controls?.object

  if (!camera || !controls)
    return

  camera.position.sub(controls.target).multiplyScalar(factor).add(controls.target)
  controls.update()
}

const goBack = () => router.push({
  name: 'farm-detail',
  params: { farmId: route.params.farmId },
  query: auth.isDeveloper ? { ['company_id']: route.query.company_id } : {},
})

onMounted(fetchData)
</script>

<template>
  <div>
    <div class="mb-5">
      <VBtn
        variant="text"
        prepend-icon="bx-arrow-back"
        class="mb-2"
        @click="goBack"
      >
        {{ farm?.name ?? t('farm.backToFarms') }}
      </VBtn>
      <h1 class="text-h5 font-weight-semibold">
        {{ t('house.viewerTitle') }}<span v-if="house"> — {{ house.name }}</span>
      </h1>
      <p
        v-if="house"
        class="text-body-2 text-medium-emphasis mb-0"
      >
        {{ house.code }} · {{ t(`house.environmentTypes.${house.environment_type}`) }}
      </p>
    </div>

    <VAlert
      v-if="errorMessage"
      type="error"
      variant="tonal"
      class="mb-4"
    >
      {{ errorMessage }}
    </VAlert>
    <VProgressLinear
      v-if="loading"
      indeterminate
      color="primary"
      class="mb-4"
    />
    <VAlert
      v-if="house && !hasDimensions"
      type="info"
      variant="tonal"
      class="mb-4"
    >
      {{ t('house.legacyDimensions') }}
    </VAlert>

    <VRow v-if="house && hasDimensions">
      <VCol
        cols="12"
        lg="8"
      >
        <VCard>
          <div class="house-viewer">
            <TresCanvas
              clear-color="#edf1f6"
              shadows
              :dpr="[1, 1.5]"
            >
              <TresPerspectiveCamera
                :position="cameraPosition"
                :up="cameraUp"
                :fov="42"
                :near="0.1"
                :far="cameraDistance * 8"
                make-default
              />
              <OrbitControls
                ref="controlsRef"
                make-default
                :target="cameraTarget"
                :min-distance="Math.max(1, Math.min(length, width) * 0.2)"
                :max-distance="cameraDistance * 5"
                enable-damping
              />

              <TresAmbientLight :intensity="1.2" />
              <TresDirectionalLight
                :position="[length, ridgeHeight * 2, width]"
                :intensity="2.2"
                cast-shadow
              />
              <TresMesh
                v-if="displaySettings.showFloor"
                :position="[0, 0, 0]"
                :rotation="[-Math.PI / 2, 0, 0]"
                receive-shadow
              >
                <TresPlaneGeometry :args="[length, width]" />
                <TresMeshStandardMaterial
                  color="#c6bda8"
                  :roughness="0.92"
                />
              </TresMesh>

              <template v-if="displaySettings.showWalls">
                <TresMesh
                  :position="[0, sideHeight / 2, width / 2]"
                  cast-shadow
                  receive-shadow
                >
                  <TresBoxGeometry :args="[length, sideHeight, wallThickness]" />
                  <TresMeshStandardMaterial
                    :color="environmentColor"
                    :transparent="house.environment_type === 'open_house'"
                    :opacity="house.environment_type === 'open_house' ? 0.55 : 0.82"
                  />
                </TresMesh>
                <TresMesh
                  :position="[0, sideHeight / 2, -width / 2]"
                  cast-shadow
                  receive-shadow
                >
                  <TresBoxGeometry :args="[length, sideHeight, wallThickness]" />
                  <TresMeshStandardMaterial
                    :color="environmentColor"
                    :transparent="house.environment_type === 'open_house'"
                    :opacity="house.environment_type === 'open_house' ? 0.55 : 0.82"
                  />
                </TresMesh>
                <TresMesh
                  :position="[length / 2, sideHeight / 2, 0]"
                  cast-shadow
                  receive-shadow
                >
                  <TresBoxGeometry :args="[wallThickness, sideHeight, width]" />
                  <TresMeshStandardMaterial
                    :color="environmentColor"
                    :transparent="house.environment_type === 'open_house'"
                    :opacity="house.environment_type === 'open_house' ? 0.55 : 0.82"
                  />
                </TresMesh>
                <TresMesh
                  :position="[-length / 2, sideHeight / 2, 0]"
                  cast-shadow
                  receive-shadow
                >
                  <TresBoxGeometry :args="[wallThickness, sideHeight, width]" />
                  <TresMeshStandardMaterial
                    :color="environmentColor"
                    :transparent="house.environment_type === 'open_house'"
                    :opacity="house.environment_type === 'open_house' ? 0.55 : 0.82"
                  />
                </TresMesh>
              </template>

              <template v-if="displaySettings.showRoof">
                <TresMesh
                  v-if="house.roof_type === 'gable'"
                  :position="[0, modelCenterHeight, width / 4]"
                  :rotation="[roofAngle, 0, 0]"
                  cast-shadow
                >
                  <TresBoxGeometry :args="[length, roofPanelWidth, wallThickness * 1.6]" />
                  <TresMeshStandardMaterial
                    color="#7255ad"
                    :roughness="0.72"
                  />
                </TresMesh>
                <TresMesh
                  v-if="house.roof_type === 'gable'"
                  :position="[0, modelCenterHeight, -width / 4]"
                  :rotation="[-roofAngle, 0, 0]"
                  cast-shadow
                >
                  <TresBoxGeometry :args="[length, roofPanelWidth, wallThickness * 1.6]" />
                  <TresMeshStandardMaterial
                    color="#7255ad"
                    :roughness="0.72"
                  />
                </TresMesh>
                <TresMesh
                  v-else-if="house.roof_type === 'mono_pitch'"
                  :position="[0, modelCenterHeight, width / 2]"
                  :rotation="[roofAngle, 0, 0]"
                  cast-shadow
                >
                  <TresBoxGeometry :args="[length, Math.hypot(width, ridgeHeight - sideHeight), wallThickness * 1.6]" />
                  <TresMeshStandardMaterial
                    color="#7255ad"
                    :roughness="0.72"
                  />
                </TresMesh>
                <TresMesh
                  v-else
                  :position="[0, ridgeHeight, 0]"
                  cast-shadow
                >
                  <TresBoxGeometry :args="[length, wallThickness * 1.6, width]" />
                  <TresMeshStandardMaterial
                    color="#7255ad"
                    :roughness="0.72"
                  />
                </TresMesh>
              </template>

              <TresMesh
                v-if="displaySettings.showFeeding && house.feeding_system"
                :position="[0, 0.65, 0]"
              >
                <TresBoxGeometry :args="[length * 0.82, 0.12, 0.12]" />
                <TresMeshStandardMaterial color="#d58a32" />
              </TresMesh>
              <TresMesh
                v-if="displaySettings.showDrinking && house.drinking_system"
                :position="[0, 0.95, width * 0.18]"
              >
                <TresBoxGeometry :args="[length * 0.82, 0.08, 0.08]" />
                <TresMeshStandardMaterial color="#4d9ec4" />
              </TresMesh>

              <template v-if="displaySettings.showDimensions">
                <TresMesh :position="[0, 0.04, width / 2 + 0.35]">
                  <TresBoxGeometry :args="[length, 0.04, 0.04]" />
                  <TresMeshStandardMaterial color="#211d4d" />
                </TresMesh>
                <TresMesh :position="[length / 2 + 0.35, 0.04, 0]">
                  <TresBoxGeometry :args="[0.04, 0.04, width]" />
                  <TresMeshStandardMaterial color="#211d4d" />
                </TresMesh>
              </template>
            </TresCanvas>
          </div>
          <VCardText class="d-flex align-center justify-space-between flex-wrap gap-3">
            <VChip
              v-if="displaySettings.showDimensions"
              color="primary"
              variant="tonal"
            >
              {{ dimensionText }}
            </VChip>
            <div class="d-flex flex-wrap gap-2 ms-auto">
              <VBtn
                size="small"
                variant="tonal"
                @click="zoomCamera(0.8)"
              >
                <VIcon icon="bx-zoom-in" />
              </VBtn>
              <VBtn
                size="small"
                variant="tonal"
                @click="zoomCamera(1.25)"
              >
                <VIcon icon="bx-zoom-out" />
              </VBtn>
              <VBtn
                size="small"
                variant="tonal"
                @click="resetCamera"
              >
                {{ t('house.resetCamera') }}
              </VBtn>
            </div>
          </VCardText>
          <VDivider />
          <VCardText class="d-flex flex-wrap gap-2">
            <VBtn
              size="small"
              variant="outlined"
              @click="setTopView"
            >
              {{ t('house.topView') }}
            </VBtn>
            <VBtn
              size="small"
              variant="outlined"
              @click="setFrontView"
            >
              {{ t('house.frontView') }}
            </VBtn>
            <VBtn
              size="small"
              variant="outlined"
              @click="setSideView"
            >
              {{ t('house.sideView') }}
            </VBtn>
            <VBtn
              size="small"
              variant="outlined"
              @click="setPerspectiveView"
            >
              {{ t('house.perspectiveView') }}
            </VBtn>
          </VCardText>
        </VCard>
      </VCol>

      <VCol
        cols="12"
        lg="4"
      >
        <VCard>
          <VCardTitle>{{ t('house.settings') }}</VCardTitle>
          <VCardText>
            <VSwitch
              v-model="displaySettings.showRoof"
              :label="t('house.showRoof')"
              color="primary"
              hide-details
            />
            <VSwitch
              v-model="displaySettings.showWalls"
              :label="t('house.showWalls')"
              color="primary"
              hide-details
            />
            <VSwitch
              v-model="displaySettings.showFloor"
              :label="t('house.showFloor')"
              color="primary"
              hide-details
            />
            <VSwitch
              v-model="displaySettings.showDimensions"
              :label="t('house.showDimensions')"
              color="primary"
              hide-details
            />
            <VSwitch
              v-model="displaySettings.showFeeding"
              :label="t('house.showFeeding')"
              color="primary"
              hide-details
            />
            <VSwitch
              v-model="displaySettings.showDrinking"
              :label="t('house.showDrinking')"
              color="primary"
              hide-details
            />
            <VDivider class="my-4" />
            <div class="text-subtitle-2 mb-2">
              {{ t('house.camera') }}
            </div>
            <VBtn
              block
              variant="tonal"
              prepend-icon="bx-reset"
              @click="resetCamera"
            >
              {{ t('house.resetCamera') }}
            </VBtn>
          </VCardText>
        </VCard>
      </VCol>
    </VRow>
  </div>
</template>

<style scoped>
.house-viewer {
  height: min(58vh, 560px);
  min-height: 340px;
  overflow: hidden;
  background: #edf1f6;
}

.house-viewer :deep(canvas) {
  display: block;
  width: 100%;
  height: 100%;
}
</style>
