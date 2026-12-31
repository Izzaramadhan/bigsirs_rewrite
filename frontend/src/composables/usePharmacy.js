import { computed, reactive, ref } from 'vue'
import { createMockPharmacyOrders } from '@/mocks/pharmacy'
import {
  filterPharmacyOrders,
  PHARMACY_PER_PAGE_OPTIONS,
  sortPharmacyOrders,
  todayIsoDate,
} from '@/composables/pharmacy/pharmacy.helpers'

/**
 * Composable manajemen daftar antrean resep Farmasi Pasien (`/farmasi`).
 * Tahap pertama menggunakan data simulasi fiktif yang terpisah dari komponen UI
 * agar siap diganti dengan layanan API backend tanpa mengubah struktur tampilan.
 *
 * @param {object} [options]
 * @param {() => Array<Record<string, any>>|Promise<Array<Record<string, any>>>} [options.loader]
 * @param {Date} [options.referenceDate]
 */
export function usePharmacy(options = {}) {
  const referenceDate = options.referenceDate instanceof Date ? options.referenceDate : new Date()
  const today = todayIsoDate(referenceDate)
  const loader =
    typeof options.loader === 'function'
      ? options.loader
      : () => createMockPharmacyOrders(referenceDate)

  const orders = ref([])
  const loading = ref(false)
  const error = ref('')
  const dateRangeError = ref('')

  const draftFilters = reactive({
    search: '',
    startDate: today,
    endDate: today,
    status: 'Semua Status',
    polyclinic: 'Semua Klinik',
  })

  const appliedFilters = reactive({
    search: '',
    startDate: today,
    endDate: today,
    status: 'Semua Status',
    polyclinic: 'Semua Klinik',
  })

  const sort = reactive({
    key: 'orderAt',
    direction: 'desc',
  })

  const page = ref(1)
  const perPage = ref(PHARMACY_PER_PAGE_OPTIONS[0])

  const loadOrders = async () => {
    loading.value = true
    error.value = ''
    try {
      const result = await Promise.resolve(loader())
      if (!Array.isArray(result)) {
        throw new Error('Format data simulasi farmasi tidak valid.')
      }
      orders.value = result
      return { ok: true, data: orders.value }
    } catch (err) {
      orders.value = []
      error.value = err?.message || 'Gagal memuat data resep farmasi simulasi.'
      return { ok: false, error: error.value }
    } finally {
      loading.value = false
    }
  }

  const clinicOptions = computed(() =>
    Array.from(
      new Set(
        orders.value
          .map((item) => String(item.clinic ?? '').trim())
          .filter(Boolean),
      ),
    ).sort((a, b) => a.localeCompare(b, 'id')),
  )

  const isTodayPeriodApplied = computed(
    () => appliedFilters.startDate === today && appliedFilters.endDate === today,
  )

  const panelTitle = computed(() =>
    isTodayPeriodApplied.value ? 'Daftar Pasien Hari Ini' : 'Daftar Pasien',
  )

  const hasSearchCriteria = computed(
    () =>
      Boolean(String(appliedFilters.search ?? '').trim()) ||
      appliedFilters.status !== 'Semua Status' ||
      appliedFilters.polyclinic !== 'Semua Klinik',
  )

  const filteredOrders = computed(() => filterPharmacyOrders(orders.value, appliedFilters))

  const sortedOrders = computed(() =>
    sortPharmacyOrders(filteredOrders.value, sort.key, sort.direction),
  )

  const total = computed(() => sortedOrders.value.length)

  const lastPage = computed(() => Math.max(1, Math.ceil(total.value / perPage.value)))

  const paginatedOrders = computed(() => {
    const safePage = Math.min(Math.max(1, page.value), lastPage.value)
    const start = (safePage - 1) * perPage.value
    return sortedOrders.value.slice(start, start + perPage.value)
  })

  const meta = computed(() => {
    const totalCount = total.value
    const safePage = Math.min(Math.max(1, page.value), lastPage.value)
    const from = totalCount === 0 ? 0 : (safePage - 1) * perPage.value + 1
    const to = totalCount === 0 ? 0 : Math.min(safePage * perPage.value, totalCount)

    return {
      page: safePage,
      perPage: perPage.value,
      lastPage: lastPage.value,
      total: totalCount,
      from,
      to,
    }
  })

  const validateDraftDateRange = () => {
    if (
      draftFilters.startDate &&
      draftFilters.endDate &&
      draftFilters.startDate > draftFilters.endDate
    ) {
      dateRangeError.value = 'Tanggal mulai tidak boleh melewati tanggal akhir.'
      return false
    }
    dateRangeError.value = ''
    return true
  }

  const updateDraftFilter = (key, value) => {
    if (!(key in draftFilters)) return
    draftFilters[key] = value
    if (key === 'startDate' || key === 'endDate') {
      validateDraftDateRange()
    }
  }

  const applyFilters = () => {
    if (!validateDraftDateRange()) {
      return { ok: false, validationError: dateRangeError.value }
    }

    appliedFilters.search = String(draftFilters.search ?? '').trim()
    appliedFilters.startDate = draftFilters.startDate
    appliedFilters.endDate = draftFilters.endDate
    appliedFilters.status = draftFilters.status
    appliedFilters.polyclinic = draftFilters.polyclinic
    page.value = 1

    return { ok: true, total: total.value }
  }

  const resetFilters = () => {
    dateRangeError.value = ''
    const defaults = {
      search: '',
      startDate: today,
      endDate: today,
      status: 'Semua Status',
      polyclinic: 'Semua Klinik',
    }
    Object.assign(draftFilters, defaults)
    Object.assign(appliedFilters, defaults)
    page.value = 1
    return { ok: true, total: total.value }
  }

  const setSort = (key) => {
    if (!key) return
    if (sort.key === key) {
      sort.direction = sort.direction === 'asc' ? 'desc' : 'asc'
    } else {
      sort.key = key
      sort.direction = key === 'orderAt' || key === 'admissionAt' ? 'desc' : 'asc'
    }
    page.value = 1
  }

  const setPage = (nextPage) => {
    const parsed = Number(nextPage)
    if (!Number.isFinite(parsed)) return
    if (parsed < 1 || parsed > lastPage.value) return
    page.value = parsed
  }

  const setPerPage = (nextPerPage) => {
    const parsed = Number(nextPerPage)
    if (!PHARMACY_PER_PAGE_OPTIONS.includes(parsed)) return
    perPage.value = parsed
    page.value = 1
  }

  const retry = () => loadOrders()

  return {
    today,
    orders,
    loading,
    error,
    dateRangeError,
    draftFilters,
    appliedFilters,
    sort,
    page,
    perPage,
    clinicOptions,
    isTodayPeriodApplied,
    panelTitle,
    hasSearchCriteria,
    filteredOrders,
    sortedOrders,
    paginatedOrders,
    meta,
    loadOrders,
    updateDraftFilter,
    applyFilters,
    resetFilters,
    setSort,
    setPage,
    setPerPage,
    retry,
  }
}
