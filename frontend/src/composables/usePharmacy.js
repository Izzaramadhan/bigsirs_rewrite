import { computed, reactive, ref, watch } from 'vue'
import {
  filterPharmacyOrders,
  PHARMACY_PER_PAGE_OPTIONS,
  sortPharmacyOrders,
  todayIsoDate,
} from '@/composables/pharmacy/pharmacy.helpers'
import {
  ensurePharmacyOrdersLoaded,
  getSharedPharmacyListState,
  getSharedPharmacyOrdersRef,
  persistSharedPharmacyListState,
} from '@/composables/pharmacy/pharmacy.store'

/**
 * Composable manajemen daftar antrean resep Farmasi Pasien (`/farmasi`).
 * Menggunakan store simulasi bersama + sessionStorage agar perubahan pada
 * halaman Lakukan Pemeriksaan langsung tercermin di daftar dan Detail Pemeriksaan.
 *
 * @param {object} [options]
 * @param {() => Array<Record<string, any>>|Promise<Array<Record<string, any>>>} [options.loader]
 * @param {Date} [options.referenceDate]
 */
export function usePharmacy(options = {}) {
  const referenceDate = options.referenceDate instanceof Date ? options.referenceDate : new Date()
  const today = todayIsoDate(referenceDate)
  const useCustomMode = typeof options.loader === 'function' || options.referenceDate instanceof Date

  const localOrders = ref([])
  const orders = useCustomMode ? localOrders : getSharedPharmacyOrdersRef()
  const loading = ref(false)
  const error = ref('')
  const dateRangeError = ref('')

  const sharedListState = useCustomMode ? null : getSharedPharmacyListState(referenceDate)

  const draftFilters = useCustomMode
    ? reactive({
        search: '',
        startDate: today,
        endDate: today,
        status: 'Semua Status',
        polyclinic: 'Semua Klinik',
      })
    : reactive(sharedListState.draftFilters)

  const appliedFilters = useCustomMode
    ? reactive({
        search: '',
        startDate: today,
        endDate: today,
        status: 'Semua Status',
        polyclinic: 'Semua Klinik',
      })
    : reactive(sharedListState.appliedFilters)

  const sort = useCustomMode
    ? reactive({
        key: 'orderAt',
        direction: 'desc',
      })
    : reactive(sharedListState.sort)

  const page = ref(useCustomMode ? 1 : sharedListState.page)
  const perPage = ref(useCustomMode ? PHARMACY_PER_PAGE_OPTIONS[0] : sharedListState.perPage)

  const syncListState = () => {
    if (useCustomMode || !sharedListState) return
    Object.assign(sharedListState.draftFilters, draftFilters)
    Object.assign(sharedListState.appliedFilters, appliedFilters)
    Object.assign(sharedListState.sort, sort)
    sharedListState.page = page.value
    sharedListState.perPage = perPage.value
    persistSharedPharmacyListState()
  }

  const loadOrders = async () => {
    loading.value = true
    error.value = ''
    try {
      const result =
        typeof options.loader === 'function'
          ? await Promise.resolve(options.loader())
          : ensurePharmacyOrdersLoaded(referenceDate)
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

  watch(lastPage, (nextLastPage) => {
    if (page.value > nextLastPage) {
      page.value = nextLastPage
      syncListState()
    }
  })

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
    syncListState()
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
    syncListState()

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
    syncListState()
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
    syncListState()
  }

  const setPage = (nextPage) => {
    const parsed = Number(nextPage)
    if (!Number.isFinite(parsed)) return
    if (parsed < 1 || parsed > lastPage.value) return
    page.value = parsed
    syncListState()
  }

  const setPerPage = (nextPerPage) => {
    const parsed = Number(nextPerPage)
    if (!PHARMACY_PER_PAGE_OPTIONS.includes(parsed)) return
    perPage.value = parsed
    page.value = 1
    syncListState()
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
