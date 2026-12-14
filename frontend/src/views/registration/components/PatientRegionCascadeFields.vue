<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import lookupService from '@/services/lookup.service'

const props = defineProps({
  provinceId: {
    type: String,
    default: '',
  },
  regencyId: {
    type: String,
    default: '',
  },
  districtId: {
    type: String,
    default: '',
  },
  villageId: {
    type: [String, Number],
    default: '',
  },
  errors: {
    type: Object,
    default: () => ({}),
  },
  disabled: {
    type: Boolean,
    default: false,
  },
  initialRegion: {
    type: Object,
    default: () => null,
  },
})

const emit = defineEmits([
  'update:provinceId',
  'update:regencyId',
  'update:districtId',
  'update:villageId',
])

const provinces = ref([])
const loadingProvinces = ref(false)
const provincesError = ref('')

const regencies = ref([])
const loadingRegencies = ref(false)
const regenciesError = ref('')

const districts = ref([])
const loadingDistricts = ref(false)
const districtsError = ref('')
const districtSearch = ref('')
const districtMeta = ref({ current_page: 1, last_page: 1, total: 0 })

const villages = ref([])
const loadingVillages = ref(false)
const villagesError = ref('')
const villageSearch = ref('')
const villageMeta = ref({ current_page: 1, last_page: 1, total: 0 })

let regencySeq = 0
let districtSeq = 0
let villageSeq = 0
let loadedProvinceForRegencies = ''
let loadedRegencyForDistricts = ''
let loadedDistrictForVillages = ''
let districtSearchTimer = null
let villageSearchTimer = null

const displayedRegencies = computed(() => {
  const extra = props.initialRegion?.regency
  if (extra?.id && !regencies.value.some((r) => String(r.id) === String(extra.id))) {
    return [extra, ...regencies.value]
  }
  return regencies.value
})

const displayedDistricts = computed(() => {
  const extra = props.initialRegion?.district
  if (extra?.id && !districts.value.some((d) => String(d.id) === String(extra.id))) {
    return [extra, ...districts.value]
  }
  return districts.value
})

const displayedVillages = computed(() => {
  const extra = props.initialRegion?.village
  if (extra?.id && !villages.value.some((v) => String(v.id) === String(extra.id))) {
    return [extra, ...villages.value]
  }
  return villages.value
})

onBeforeUnmount(() => {
  clearTimeout(districtSearchTimer)
  clearTimeout(villageSearchTimer)
})

async function loadProvinces() {
  loadingProvinces.value = true
  provincesError.value = ''
  try {
    const res = await lookupService.getProvinces()
    provinces.value = Array.isArray(res) ? res : []
  } catch {
    provinces.value = []
    provincesError.value = 'Gagal memuat daftar provinsi.'
  } finally {
    loadingProvinces.value = false
  }
}

async function loadRegencies(provinceId) {
  const seq = ++regencySeq
  loadedProvinceForRegencies = String(provinceId || '')
  regencies.value = []
  regenciesError.value = ''
  if (!provinceId) {
    loadingRegencies.value = false
    return
  }

  loadingRegencies.value = true
  try {
    const res = await lookupService.getRegencies({ province_id: provinceId })
    if (seq !== regencySeq) return
    regencies.value = Array.isArray(res) ? res : []
  } catch {
    if (seq !== regencySeq) return
    regencies.value = []
    regenciesError.value = 'Gagal memuat daftar kabupaten/kota.'
  } finally {
    if (seq === regencySeq) {
      loadingRegencies.value = false
    }
  }
}

async function loadDistricts(regencyId, { page = 1, append = false } = {}) {
  const seq = ++districtSeq
  loadedRegencyForDistricts = String(regencyId || '')
  if (!append) {
    districts.value = []
    districtMeta.value = { current_page: 1, last_page: 1, total: 0 }
  }
  districtsError.value = ''
  if (!regencyId) {
    loadingDistricts.value = false
    return
  }

  loadingDistricts.value = true
  try {
    const params = { regency_id: regencyId, page }
    if (districtSearch.value.trim()) params.search = districtSearch.value.trim()
    const res = await lookupService.getDistrictsPage(params)
    if (seq !== districtSeq) return
    const items = Array.isArray(res?.data) ? res.data : []
    districts.value = append ? [...districts.value, ...items] : items
    districtMeta.value = {
      current_page: Number(res?.meta?.current_page ?? page),
      last_page: Math.max(1, Number(res?.meta?.last_page ?? 1)),
      total: Number(res?.meta?.total ?? districts.value.length),
    }
  } catch {
    if (seq !== districtSeq) return
    if (!append) districts.value = []
    districtsError.value = 'Gagal memuat daftar kecamatan.'
  } finally {
    if (seq === districtSeq) {
      loadingDistricts.value = false
    }
  }
}

async function loadVillages(districtId, { page = 1, append = false } = {}) {
  const seq = ++villageSeq
  loadedDistrictForVillages = String(districtId || '')
  if (!append) {
    villages.value = []
    villageMeta.value = { current_page: 1, last_page: 1, total: 0 }
  }
  villagesError.value = ''
  if (!districtId) {
    loadingVillages.value = false
    return
  }

  loadingVillages.value = true
  try {
    const params = { district_id: districtId, page }
    if (villageSearch.value.trim()) params.search = villageSearch.value.trim()
    const res = await lookupService.getVillagesPage(params)
    if (seq !== villageSeq) return
    const items = Array.isArray(res?.data) ? res.data : []
    villages.value = append ? [...villages.value, ...items] : items
    villageMeta.value = {
      current_page: Number(res?.meta?.current_page ?? page),
      last_page: Math.max(1, Number(res?.meta?.last_page ?? 1)),
      total: Number(res?.meta?.total ?? villages.value.length),
    }
  } catch {
    if (seq !== villageSeq) return
    if (!append) villages.value = []
    villagesError.value = 'Gagal memuat daftar kelurahan/desa.'
  } finally {
    if (seq === villageSeq) {
      loadingVillages.value = false
    }
  }
}

function handleProvinceChange(val) {
  emit('update:provinceId', val)
  emit('update:regencyId', '')
  emit('update:districtId', '')
  emit('update:villageId', '')
  districtSearch.value = ''
  villageSearch.value = ''
  districts.value = []
  villages.value = []
  districtMeta.value = { current_page: 1, last_page: 1, total: 0 }
  villageMeta.value = { current_page: 1, last_page: 1, total: 0 }
  loadRegencies(val)
}

function handleRegencyChange(val) {
  emit('update:regencyId', val)
  emit('update:districtId', '')
  emit('update:villageId', '')
  districtSearch.value = ''
  villageSearch.value = ''
  villages.value = []
  villageMeta.value = { current_page: 1, last_page: 1, total: 0 }
  loadDistricts(val, { page: 1, append: false })
}

function handleDistrictChange(val) {
  emit('update:districtId', val)
  emit('update:villageId', '')
  villageSearch.value = ''
  loadVillages(val, { page: 1, append: false })
}

function handleDistrictSearchInput() {
  clearTimeout(districtSearchTimer)
  districtSearchTimer = setTimeout(() => {
    if (props.regencyId) {
      loadDistricts(props.regencyId, { page: 1, append: false })
    }
  }, 250)
}

function handleVillageSearchInput() {
  clearTimeout(villageSearchTimer)
  villageSearchTimer = setTimeout(() => {
    if (props.districtId) {
      loadVillages(props.districtId, { page: 1, append: false })
    }
  }, 250)
}

watch(
  () => props.provinceId,
  (next) => {
    if (!next) {
      regencySeq += 1
      districtSeq += 1
      villageSeq += 1
      loadedProvinceForRegencies = ''
      loadedRegencyForDistricts = ''
      loadedDistrictForVillages = ''
      regencies.value = []
      districts.value = []
      villages.value = []
      return
    }
    if (String(next) !== loadedProvinceForRegencies) {
      loadRegencies(next)
    }
  },
  { immediate: true },
)

watch(
  () => props.regencyId,
  (next) => {
    if (!next) {
      districtSeq += 1
      villageSeq += 1
      loadedRegencyForDistricts = ''
      loadedDistrictForVillages = ''
      districts.value = []
      villages.value = []
      return
    }
    if (String(next) !== loadedRegencyForDistricts) {
      loadDistricts(next, { page: 1, append: false })
    }
  },
  { immediate: true },
)

watch(
  () => props.districtId,
  (next) => {
    if (!next) {
      villageSeq += 1
      loadedDistrictForVillages = ''
      villages.value = []
      return
    }
    if (String(next) !== loadedDistrictForVillages) {
      loadVillages(next, { page: 1, append: false })
    }
  },
  { immediate: true },
)

onMounted(() => {
  loadProvinces()
})
</script>

<template>
  <div class="region-cascade-box">
    <div class="region-grid">
      <div class="form-group" :class="{ 'has-error': errors.province_id }">
        <label class="form-label" for="province_id">
          Provinsi <span class="required-mark">*</span>
        </label>
        <select
          id="province_id"
          :value="provinceId"
          class="form-select"
          :disabled="disabled || loadingProvinces"
          @change="handleProvinceChange($event.target.value)"
        >
          <option value="">
            {{ loadingProvinces ? 'Memuat provinsi...' : '-- pilih provinsi --' }}
          </option>
          <option v-for="prov in provinces" :key="prov.id" :value="String(prov.id)">
            {{ prov.name }}
          </option>
        </select>
        <span v-if="errors.province_id" class="error-message">{{ errors.province_id }}</span>
        <button v-if="provincesError" type="button" class="retry-link" @click="loadProvinces">
          {{ provincesError }} Muat ulang
        </button>
      </div>

      <div class="form-group" :class="{ 'has-error': errors.regency_id }">
        <label class="form-label" for="regency_id">
          Kabupaten / Kota <span class="required-mark">*</span>
        </label>
        <select
          id="regency_id"
          :value="regencyId"
          class="form-select"
          :disabled="disabled || !provinceId || loadingRegencies"
          @change="handleRegencyChange($event.target.value)"
        >
          <option value="">
            {{ loadingRegencies ? 'Memuat kabupaten/kota...' : '-- pilih kabupaten/kota --' }}
          </option>
          <option v-for="reg in displayedRegencies" :key="reg.id" :value="String(reg.id)">
            {{ reg.name }}
          </option>
        </select>
        <span v-if="errors.regency_id" class="error-message">{{ errors.regency_id }}</span>
        <button v-if="regenciesError" type="button" class="retry-link" @click="loadRegencies(provinceId)">
          {{ regenciesError }} Muat ulang
        </button>
      </div>

      <div class="form-group" :class="{ 'has-error': errors.district_id }">
        <label class="form-label" for="district_id">
          Kecamatan <span class="required-mark">*</span>
        </label>
        <input
          v-if="regencyId"
          id="district-search"
          v-model="districtSearch"
          type="text"
          class="form-input cascade-filter-input"
          placeholder="Filter kecamatan..."
          :disabled="disabled"
          autocomplete="off"
          @input="handleDistrictSearchInput"
        />
        <select
          id="district_id"
          :value="districtId"
          class="form-select"
          :disabled="disabled || !regencyId || loadingDistricts"
          @change="handleDistrictChange($event.target.value)"
        >
          <option value="">
            {{ loadingDistricts ? 'Memuat kecamatan...' : '-- pilih kecamatan --' }}
          </option>
          <option v-for="dist in displayedDistricts" :key="dist.id" :value="String(dist.id)">
            {{ dist.name }}
          </option>
        </select>
        <button
          v-if="regencyId && districtMeta.current_page < districtMeta.last_page"
          type="button"
          class="load-more-link"
          :disabled="loadingDistricts"
          @click="loadDistricts(regencyId, { page: districtMeta.current_page + 1, append: true })"
        >
          {{ loadingDistricts ? 'Memuat...' : `Muat kecamatan berikutnya (${districts.length}/${districtMeta.total})` }}
        </button>
        <span v-if="errors.district_id" class="error-message">{{ errors.district_id }}</span>
        <button v-if="districtsError" type="button" class="retry-link" @click="loadDistricts(regencyId, { page: 1, append: false })">
          {{ districtsError }} Muat ulang
        </button>
      </div>

      <div class="form-group" :class="{ 'has-error': errors.village_id }">
        <label class="form-label" for="village_id">
          Kelurahan / Desa <span class="required-mark">*</span>
        </label>
        <input
          v-if="districtId"
          id="village-search"
          v-model="villageSearch"
          type="text"
          class="form-input cascade-filter-input"
          placeholder="Filter kelurahan..."
          :disabled="disabled"
          autocomplete="off"
          @input="handleVillageSearchInput"
        />
        <select
          id="village_id"
          :value="String(villageId || '')"
          class="form-select"
          :disabled="disabled || !districtId || loadingVillages"
          @change="emit('update:villageId', $event.target.value)"
        >
          <option value="">
            {{ loadingVillages ? 'Memuat kelurahan...' : '-- pilih kelurahan/desa --' }}
          </option>
          <option v-for="vil in displayedVillages" :key="vil.id" :value="String(vil.id)">
            {{ vil.name }}
          </option>
        </select>
        <button
          v-if="districtId && villageMeta.current_page < villageMeta.last_page"
          type="button"
          class="load-more-link"
          :disabled="loadingVillages"
          @click="loadVillages(districtId, { page: villageMeta.current_page + 1, append: true })"
        >
          {{ loadingVillages ? 'Memuat...' : `Muat kelurahan berikutnya (${villages.length}/${villageMeta.total})` }}
        </button>
        <span v-if="errors.village_id" class="error-message">{{ errors.village_id }}</span>
        <button v-if="villagesError" type="button" class="retry-link" @click="loadVillages(districtId, { page: 1, append: false })">
          {{ villagesError }} Muat ulang
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.region-cascade-box {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 0.9rem;
}

.region-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.85rem 1rem;
}

.cascade-filter-input {
  margin-bottom: 0.35rem;
  font-size: 0.78rem;
  padding: 0.32rem 0.6rem;
}

.load-more-link,
.retry-link {
  margin-top: 0.25rem;
  background: none;
  border: none;
  padding: 0;
  font-size: 0.75rem;
  text-align: left;
  cursor: pointer;
}

.load-more-link {
  color: var(--color-primary);
}

.retry-link {
  color: #dc2626;
}

@media (max-width: 640px) {
  .region-grid {
    grid-template-columns: 1fr;
  }
}
</style>
