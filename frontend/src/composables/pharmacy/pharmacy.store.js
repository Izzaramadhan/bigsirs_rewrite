import { reactive, ref } from 'vue'
import { createMockPharmacyOrders } from '@/mocks/pharmacy'
import {
  clonePharmacyData,
  PHARMACY_PER_PAGE_OPTIONS,
  PHARMACY_STATUS,
  todayIsoDate,
} from '@/composables/pharmacy/pharmacy.helpers'

export const PHARMACY_SIM_STORAGE_KEY = 'bigsirs.pharmacy.sim.v1'
export const PHARMACY_LIST_STATE_KEY = 'bigsirs.pharmacy.listState.v1'

const sharedOrders = ref([])
let initialized = false

const sharedListState = reactive({
  initialized: false,
  today: todayIsoDate(),
  draftFilters: {
    search: '',
    startDate: todayIsoDate(),
    endDate: todayIsoDate(),
    status: 'Semua Status',
    polyclinic: 'Semua Klinik',
  },
  appliedFilters: {
    search: '',
    startDate: todayIsoDate(),
    endDate: todayIsoDate(),
    status: 'Semua Status',
    polyclinic: 'Semua Klinik',
  },
  sort: {
    key: 'orderAt',
    direction: 'desc',
  },
  page: 1,
  perPage: PHARMACY_PER_PAGE_OPTIONS[0],
})

function safeReadSessionJson(key) {
  try {
    if (typeof sessionStorage === 'undefined') return null
    const raw = sessionStorage.getItem(key)
    if (!raw) return null
    return JSON.parse(raw)
  } catch {
    return null
  }
}

function safeWriteSessionJson(key, value) {
  try {
    if (typeof sessionStorage === 'undefined') return
    sessionStorage.setItem(key, JSON.stringify(value))
  } catch {
    // Abaikan kegagalan kuota/privasi storage di browser terbatas.
  }
}

function readSavedOrderOverrides() {
  const parsed = safeReadSessionJson(PHARMACY_SIM_STORAGE_KEY)
  if (!parsed || parsed.version !== 1 || !parsed.ordersById || typeof parsed.ordersById !== 'object') {
    return {}
  }
  return parsed.ordersById
}

function persistOrderOverride(order) {
  if (!order?.id) return
  const currentMap = readSavedOrderOverrides()
  currentMap[order.id] = clonePharmacyData(order)
  safeWriteSessionJson(PHARMACY_SIM_STORAGE_KEY, {
    version: 1,
    ordersById: currentMap,
  })
}

export function mergeWithSavedOverrides(baseOrders) {
  const overrides = readSavedOrderOverrides()
  if (Object.keys(overrides).length === 0) return baseOrders
  return baseOrders.map((base) => {
    const saved = overrides[base.id]
    if (!saved || typeof saved !== 'object') return base
    return clonePharmacyData({ ...base, ...saved, id: base.id })
  })
}

/**
 * Memastikan sumber data simulasi bersama terinisialisasi tanpa menimpa draf yang sudah disimpan.
 *
 * @param {Date} [referenceDate]
 * @returns {Array<Record<string, any>>}
 */
export function ensurePharmacyOrdersLoaded(referenceDate = new Date()) {
  if (!initialized || sharedOrders.value.length === 0) {
    const fresh = createMockPharmacyOrders(referenceDate)
    sharedOrders.value = mergeWithSavedOverrides(fresh)
    initialized = true
  } else {
    sharedOrders.value = mergeWithSavedOverrides(sharedOrders.value)
  }
  return sharedOrders.value
}

export function getSharedPharmacyOrdersRef() {
  ensurePharmacyOrdersLoaded()
  return sharedOrders
}

export function findPharmacyOrderById(orderId, referenceDate = new Date()) {
  if (!orderId) return null
  const list = ensurePharmacyOrdersLoaded(referenceDate)
  const targetId = String(orderId)
  const found = list.find((item) => String(item.id) === targetId)
  return found ? clonePharmacyData(found) : null
}

/**
 * Menyimpan perubahan draf pemeriksaan Farmasi ke state bersama dan sessionStorage
 * berdasarkan ID order tanpa menyentuh order lain milik pasien yang sama.
 *
 * @param {string} orderId
 * @param {Record<string, any>} payload
 * @param {{ markCompleted?: boolean }} [options]
 * @returns {Record<string, any>}
 */
export function savePharmacyOrderExamination(orderId, payload, options = {}) {
  const list = ensurePharmacyOrdersLoaded()
  const idx = list.findIndex((item) => String(item.id) === String(orderId))
  if (idx === -1) {
    throw new Error(`Order resep ${orderId} tidak ditemukan di penyimpanan simulasi.`)
  }

  const current = list[idx]
  if (current.prescriptionStatus === PHARMACY_STATUS.SELESAI) {
    throw new Error('Order berstatus Selesai bersifat baca-saja dan tidak dapat diubah.')
  }

  const updated = clonePharmacyData({
    ...current,
    doctorId: payload.doctorId ?? current.doctorId,
    doctor: payload.doctor ?? current.doctor,
    pharmacistId: payload.pharmacistId ?? current.pharmacistId,
    pharmacistName: payload.pharmacistName ?? current.pharmacistName,
    assistantPharmacistId: payload.assistantPharmacistId ?? '',
    assistantPharmacistName: payload.assistantPharmacistName ?? '',
    prescriptions: Array.isArray(payload.prescriptions) ? payload.prescriptions : current.prescriptions,
    compounds: Array.isArray(payload.compounds) ? payload.compounds : current.compounds,
    prescriptionStatus: options.markCompleted
      ? PHARMACY_STATUS.SELESAI
      : current.prescriptionStatus,
  })

  sharedOrders.value.splice(idx, 1, updated)
  persistOrderOverride(updated)
  return clonePharmacyData(updated)
}

export function getSharedPharmacyListState(referenceDate = new Date()) {
  const today = todayIsoDate(referenceDate)
  if (!sharedListState.initialized) {
    const saved = safeReadSessionJson(PHARMACY_LIST_STATE_KEY)
    if (saved && saved.version === 1 && saved.today === today) {
      Object.assign(sharedListState.draftFilters, saved.draftFilters || {})
      Object.assign(sharedListState.appliedFilters, saved.appliedFilters || {})
      Object.assign(sharedListState.sort, saved.sort || {})
      sharedListState.page = Number(saved.page) || 1
      sharedListState.perPage = PHARMACY_PER_PAGE_OPTIONS.includes(Number(saved.perPage))
        ? Number(saved.perPage)
        : PHARMACY_PER_PAGE_OPTIONS[0]
    } else {
      sharedListState.today = today
      sharedListState.draftFilters = {
        search: '',
        startDate: today,
        endDate: today,
        status: 'Semua Status',
        polyclinic: 'Semua Klinik',
      }
      sharedListState.appliedFilters = {
        search: '',
        startDate: today,
        endDate: today,
        status: 'Semua Status',
        polyclinic: 'Semua Klinik',
      }
    }
    sharedListState.initialized = true
  }
  return sharedListState
}

export function persistSharedPharmacyListState() {
  safeWriteSessionJson(PHARMACY_LIST_STATE_KEY, {
    version: 1,
    today: sharedListState.today,
    draftFilters: { ...sharedListState.draftFilters },
    appliedFilters: { ...sharedListState.appliedFilters },
    sort: { ...sharedListState.sort },
    page: sharedListState.page,
    perPage: sharedListState.perPage,
  })
}

export function resetPharmacySimulationStore({ clearStorage = true } = {}) {
  initialized = false
  sharedOrders.value = []
  sharedListState.initialized = false
  const today = todayIsoDate()
  sharedListState.today = today
  sharedListState.draftFilters = {
    search: '',
    startDate: today,
    endDate: today,
    status: 'Semua Status',
    polyclinic: 'Semua Klinik',
  }
  sharedListState.appliedFilters = {
    search: '',
    startDate: today,
    endDate: today,
    status: 'Semua Status',
    polyclinic: 'Semua Klinik',
  }
  sharedListState.sort = { key: 'orderAt', direction: 'desc' }
  sharedListState.page = 1
  sharedListState.perPage = PHARMACY_PER_PAGE_OPTIONS[0]

  if (clearStorage && typeof sessionStorage !== 'undefined') {
    try {
      sessionStorage.removeItem(PHARMACY_SIM_STORAGE_KEY)
      sessionStorage.removeItem(PHARMACY_LIST_STATE_KEY)
    } catch {
      // ignore
    }
  }
}
