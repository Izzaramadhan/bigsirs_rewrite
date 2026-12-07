<script setup>
import { ref, watch, onMounted } from 'vue'
import MasterDataSearchInput from '@/components/master-data/shared/MasterDataSearchInput.vue'
import lookupService from '@/services/lookup.service'
import { roomClassesService } from '@/services/master-data/roomClasses.service'

const props = defineProps({
  filters: {
    type: Object,
    required: true,
  },
  loading: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['filter', 'refresh'])

const localSearch = ref(props.filters.search || '')
const buildingOptions = ref([])
const floorOptions = ref([])
const wardOptions = ref([])
const roomClassOptions = ref([])
const loadingFloors = ref(false)
const loadingWards = ref(false)
let searchTimeout = null
let ignoreNextSearchWatch = false
let latestFloorRequest = 0
let latestWardRequest = 0

const loadBuildingFilterOptions = async () => {
  try {
    if (typeof lookupService.getBuildings === 'function') {
      const items = await lookupService.getBuildings()
      buildingOptions.value = Array.isArray(items) ? items : []
    }
  } catch {
    buildingOptions.value = []
  }
}

const loadFloorFilterOptions = async (buildingId = null) => {
  const requestId = ++latestFloorRequest
  loadingFloors.value = true
  try {
    if (typeof lookupService.getFloors === 'function') {
      const params = buildingId ? { building_id: buildingId } : {}
      const items = await lookupService.getFloors(params)
      if (requestId !== latestFloorRequest) return
      floorOptions.value = Array.isArray(items) ? items : []
    }
  } catch {
    if (requestId !== latestFloorRequest) return
    floorOptions.value = []
  } finally {
    if (requestId === latestFloorRequest) {
      loadingFloors.value = false
    }
  }
}

const loadWardFilterOptions = async (buildingId = null, floorId = null) => {
  const requestId = ++latestWardRequest
  loadingWards.value = true
  try {
    if (typeof lookupService.getWards === 'function') {
      const params = {}
      if (buildingId) params.building_id = buildingId
      if (floorId) params.floor_id = floorId
      const items = await lookupService.getWards(params)
      if (requestId !== latestWardRequest) return
      wardOptions.value = Array.isArray(items) ? items : []
    }
  } catch {
    if (requestId !== latestWardRequest) return
    wardOptions.value = []
  } finally {
    if (requestId === latestWardRequest) {
      loadingWards.value = false
    }
  }
}

const loadRoomClassFilterOptions = async () => {
  try {
    if (typeof lookupService.getRoomClasses === 'function') {
      const items = await lookupService.getRoomClasses()
      roomClassOptions.value = Array.isArray(items) ? items : []
      return
    }
    if (typeof roomClassesService.getRoomClassOptions === 'function') {
      const res = await roomClassesService.getRoomClassOptions()
      const items = res?.data ?? res
      roomClassOptions.value = Array.isArray(items) ? items : []
    }
  } catch {
    roomClassOptions.value = []
  }
}

onMounted(() => {
  loadBuildingFilterOptions()
  loadFloorFilterOptions(props.filters.building_id || null)
  loadWardFilterOptions(props.filters.building_id || null, props.filters.floor_id || null)
  loadRoomClassFilterOptions()
})

watch(localSearch, (newVal) => {
  if (ignoreNextSearchWatch) {
    ignoreNextSearchWatch = false
    return
  }
  if (searchTimeout) clearTimeout(searchTimeout)
  searchTimeout = setTimeout(() => {
    emit('filter', { key: 'search', value: newVal })
  }, 400)
})

watch(
  () => props.filters.search,
  (newVal) => {
    const normalized = newVal || ''
    if (localSearch.value !== normalized) {
      if (searchTimeout) {
        clearTimeout(searchTimeout)
        searchTimeout = null
      }
      ignoreNextSearchWatch = true
      localSearch.value = normalized
    }
  },
)

watch(
  () => props.filters.building_id,
  (newVal) => {
    floorOptions.value = []
    wardOptions.value = []
    loadFloorFilterOptions(newVal || null)
    loadWardFilterOptions(newVal || null, props.filters.floor_id || null)
  },
)

watch(
  () => props.filters.floor_id,
  (newVal) => {
    wardOptions.value = []
    loadWardFilterOptions(props.filters.building_id || null, newVal || null)
  },
)

const handleBuildingChange = (event) => {
  const val = event.target.value
  emit('filter', { key: 'building_id', value: val ? Number(val) : null })
}

const handleFloorChange = (event) => {
  const val = event.target.value
  emit('filter', { key: 'floor_id', value: val ? Number(val) : null })
}

const handleWardChange = (event) => {
  const val = event.target.value
  emit('filter', { key: 'ward_id', value: val ? Number(val) : null })
}

const handleRoomClassChange = (event) => {
  const val = event.target.value
  emit('filter', { key: 'room_class_id', value: val ? Number(val) : null })
}
</script>

<template>
  <div class="filters-container">
    <MasterDataSearchInput
      v-model="localSearch"
      placeholder="Cari kode kamar, nama kamar, atau bangsal..."
    />
    <div class="filter-controls">
      <select
        aria-label="Filter Gedung"
        class="filter-select"
        :value="filters.building_id || ''"
        :disabled="loading"
        @change="handleBuildingChange"
      >
        <option value="">Semua Gedung</option>
        <option v-for="b in buildingOptions" :key="b.id" :value="b.id">
          {{ b.name }}
        </option>
      </select>

      <select
        aria-label="Filter Lantai"
        class="filter-select"
        :value="filters.floor_id || ''"
        :disabled="loading || loadingFloors"
        @change="handleFloorChange"
      >
        <option value="">Semua Lantai</option>
        <option v-for="f in floorOptions" :key="f.id" :value="f.id">
          {{ f.display_name || f.name }}
        </option>
      </select>

      <select
        aria-label="Filter Bangsal"
        class="filter-select"
        :value="filters.ward_id || ''"
        :disabled="loading || loadingWards"
        @change="handleWardChange"
      >
        <option value="">Semua Bangsal</option>
        <option v-for="w in wardOptions" :key="w.id" :value="w.id">
          {{ w.ward_display_name || w.display_name || w.name }}
        </option>
      </select>

      <select
        aria-label="Filter Kelas"
        class="filter-select"
        :value="filters.room_class_id || ''"
        :disabled="loading"
        @change="handleRoomClassChange"
      >
        <option value="">Semua Kelas</option>
        <option v-for="c in roomClassOptions" :key="c.id" :value="c.id">
          {{ c.name }}
        </option>
      </select>

      <button
        type="button"
        class="btn-icon"
        :disabled="loading"
        title="Refresh Data"
        aria-label="Refresh data"
        @click="emit('refresh')"
      >
        <svg
          :class="{ spin: loading }"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
        >
          <polyline points="23 4 23 10 17 10"></polyline>
          <polyline points="1 20 1 14 7 14"></polyline>
          <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
        </svg>
      </button>
    </div>
  </div>
</template>

<style scoped>
.filters-container {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 1rem;
  flex-wrap: wrap;
  gap: 1rem;
}

.filter-controls {
  display: flex;
  flex-wrap: wrap;
  gap: 0.75rem;
  align-items: center;
}

.filter-select {
  height: 36px;
  padding: 0 0.75rem;
  border: 1px solid var(--color-border-soft);
  border-radius: 6px;
  background-color: #ffffff;
  color: var(--color-text-default);
  font-size: 0.875rem;
  max-width: 210px;
}

.btn-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 36px;
  height: 36px;
  background: #ffffff;
  border: 1px solid var(--color-border-soft);
  border-radius: 6px;
  color: var(--color-text-secondary);
  cursor: pointer;
  transition: all 0.2s;
}

.btn-icon:hover:not(:disabled) {
  background: var(--color-page-bg);
  color: var(--color-text-navy);
}

.btn-icon svg {
  width: 18px;
  height: 18px;
}

button:disabled,
select:disabled {
  opacity: 0.7;
  cursor: not-allowed;
}

.spin {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}
</style>
