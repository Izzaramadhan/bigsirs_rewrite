import { computed, getCurrentScope, onScopeDispose, reactive, ref, watch } from 'vue'
import {
  buildPharmacyListParams,
  classifyPharmacyApiError,
  filterPharmacyOrders,
  normalizePharmacyListItem,
  normalizePharmacyPolyclinicOptions,
  PHARMACY_PER_PAGE_OPTIONS,
  sortPharmacyOrders,
  todayIsoDate,
} from '@/composables/pharmacy/pharmacy.helpers'
import { isAbortOrCancelError } from '@/composables/registration/patient.helpers'
import {
  ensurePharmacyOrdersLoaded,
  getSharedPharmacyListState,
  getSharedPharmacyOrdersRef,
  persistSharedPharmacyListState,
} from '@/composables/pharmacy/pharmacy.store'
import { pharmacyService } from '@/services/pharmacy/pharmacy.service'
import lookupService from '@/services/lookup.service'

/**
 * Composable manajemen daftar antrean resep Farmasi Pasien (`/farmasi`).
 * Mode default (`api`) membaca daftar antrean resep dari backend Laravel dan
 * opsi poliklinik dari `/lookups/polyclinics`. Mode `mock` hanya dipakai untuk
 * simulasi UI tahap awal / unit test tertentu.
 *
 * @param {object} [options]
 * @param {'api'|'mock'} [options.mode]
 * @param {() => Array<Record<string, any>>|Promise<Array<Record<string, any>>>} [options.loader]
 * @param {Date} [options.referenceDate]
 */
export function usePharmacy(options = {}) {
  const referenceDate = options.referenceDate instanceof Date ? options.referenceDate : new Date()
  const today = todayIsoDate(referenceDate)
  const isMockMode =
    options.mode === 'mock' ||
    (options.mode !== 'api' &&
      (typeof options.loader === 'function' || options.referenceDate instanceof Date))
  const useSharedMockStore =
    isMockMode && typeof options.loader !== 'function' && !(options.referenceDate instanceof Date)

  const localOrders = ref([])
  const orders = useSharedMockStore ? getSharedPharmacyOrdersRef() : localOrders
  const loading = ref(false)
  const error = ref('')
  const dateRangeError = ref('')
  const polyclinicOptions = ref([])

  const sharedListState = useSharedMockStore ? getSharedPharmacyListState(referenceDate) : null

  const draftFilters = useSharedMockStore
    ? reactive(sharedListState.draftFilters)
    : reactive({
        search: '',
        startDate: today,
        endDate: today,
        status: 'Semua Status',
        polyclinic: 'Semua Klinik',
      })

  const appliedFilters = useSharedMockStore
    ? reactive(sharedListState.appliedFilters)
    : reactive({
        search: '',
        startDate: today,
        endDate: today,
        status: 'Semua Status',
        polyclinic: 'Semua Klinik',
      })

  const sort = useSharedMockStore
    ? reactive(sharedListState.sort)
    : reactive({
        key: 'orderAt',
        direction: 'desc',
      })

  const page = ref(useSharedMockStore ? sharedListState.page : 1)
  const perPage = ref(useSharedMockStore ? sharedListState.perPage : PHARMACY_PER_PAGE_OPTIONS[0])

  const serverMeta = reactive({
    page: 1,
    perPage: PHARMACY_PER_PAGE_OPTIONS[0],
    lastPage: 1,
    total: 0,
    from: 0,
    to: 0,
  })

  let activeAbortController = null
  let listRequestSeq = 0
  let polyclinicRequestSeq = 0

  if (getCurrentScope()) {
    onScopeDispose(() => {
      if (activeAbortController) {
        activeAbortController.abort()
        activeAbortController = null
      }
    })
  }

  const syncListState = () => {
    if (!useSharedMockStore || !sharedListState) return
    Object.assign(sharedListState.draftFilters, draftFilters)
    Object.assign(sharedListState.appliedFilters, appliedFilters)
    Object.assign(sharedListState.sort, sort)
    sharedListState.page = page.value
    sharedListState.perPage = perPage.value
    persistSharedPharmacyListState()
  }

  const loadPolyclinics = async () => {
    if (isMockMode) {
      return clinicOptions.value
    }

    const seq = ++polyclinicRequestSeq
    try {
      const response = await lookupService.getPolyclinics({ is_active: true, per_page: 100 })
      if (seq !== polyclinicRequestSeq) {
        return polyclinicOptions.value
      }
      polyclinicOptions.value = normalizePharmacyPolyclinicOptions(response)
      return polyclinicOptions.value
    } catch {
      if (seq !== polyclinicRequestSeq) {
        return polyclinicOptions.value
      }
      polyclinicOptions.value = []
      return []
    }
  }

  const loadOrders = async ({ preserveRowsOnError = false } = {}) => {
    if (isMockMode) {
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

    if (activeAbortController) {
      activeAbortController.abort()
    }
    const controller = new AbortController()
    activeAbortController = controller
    const seq = ++listRequestSeq

    loading.value = true
    error.value = ''

    try {
      const params = buildPharmacyListParams({
        page: page.value,
        perPage: perPage.value,
        sort,
        filters: appliedFilters,
      })
      const response = await pharmacyService.list(params, { signal: controller.signal })
      if (seq !== listRequestSeq) {
        return { ok: false, stale: true }
      }

      const rawRows = Array.isArray(response?.data) ? response.data : []
      orders.value = rawRows.map(normalizePharmacyListItem)

      const rawMeta = response?.meta ?? {}
      const totalCount = Number(rawMeta.total ?? orders.value.length) || 0
      const resolvedPerPage = Number(rawMeta.per_page ?? perPage.value) || perPage.value
      const resolvedLastPage = Math.max(
        1,
        Number(rawMeta.last_page ?? Math.ceil(totalCount / resolvedPerPage)) || 1,
      )
      const resolvedPage = Math.min(
        Math.max(1, Number(rawMeta.current_page ?? page.value) || 1),
        resolvedLastPage,
      )
      const resolvedFrom =
        totalCount === 0
          ? 0
          : Number(rawMeta.from ?? (resolvedPage - 1) * resolvedPerPage + 1)
      const resolvedTo =
        totalCount === 0
          ? 0
          : Number(rawMeta.to ?? Math.min(resolvedPage * resolvedPerPage, totalCount))

      page.value = resolvedPage
      perPage.value = resolvedPerPage
      serverMeta.page = resolvedPage
      serverMeta.perPage = resolvedPerPage
      serverMeta.lastPage = resolvedLastPage
      serverMeta.total = totalCount
      serverMeta.from = resolvedFrom
      serverMeta.to = resolvedTo

      return { ok: true, data: orders.value, meta: { ...serverMeta } }
    } catch (err) {
      if (isAbortOrCancelError(err) || seq !== listRequestSeq) {
        return { ok: false, cancelled: true }
      }

      if (!preserveRowsOnError) {
        orders.value = []
        serverMeta.total = 0
        serverMeta.lastPage = 1
        serverMeta.from = 0
        serverMeta.to = 0
      }

      const classified = classifyPharmacyApiError(err)
      if (!preserveRowsOnError) {
        error.value = classified.message
        if (classified.dateRangeError) {
          dateRangeError.value = classified.dateRangeError
        }
      }
      return { ok: false, error: classified.message }
    } finally {
      if (seq === listRequestSeq) {
        loading.value = false
      }
      if (activeAbortController === controller) {
        activeAbortController = null
      }
    }
  }

  const clinicOptions = computed(() => {
    if (!isMockMode) {
      return polyclinicOptions.value
    }

    return Array.from(
      new Set(
        orders.value
          .map((item) => String(item.clinic ?? '').trim())
          .filter(Boolean),
      ),
    ).sort((a, b) => a.localeCompare(b, 'id'))
  })

  const isSimulationMode = computed(() => isMockMode)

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

  const filteredOrders = computed(() =>
    isMockMode ? filterPharmacyOrders(orders.value, appliedFilters) : orders.value,
  )

  const sortedOrders = computed(() =>
    isMockMode ? sortPharmacyOrders(filteredOrders.value, sort.key, sort.direction) : orders.value,
  )

  const total = computed(() => (isMockMode ? sortedOrders.value.length : serverMeta.total))

  const lastPage = computed(() =>
    isMockMode ? Math.max(1, Math.ceil(total.value / perPage.value)) : serverMeta.lastPage,
  )

  watch(lastPage, (nextLastPage) => {
    if (!isMockMode) return
    if (page.value > nextLastPage) {
      page.value = nextLastPage
      syncListState()
    }
  })

  const paginatedOrders = computed(() => {
    if (!isMockMode) {
      return orders.value
    }
    const safePage = Math.min(Math.max(1, page.value), lastPage.value)
    const start = (safePage - 1) * perPage.value
    return sortedOrders.value.slice(start, start + perPage.value)
  })

  const meta = computed(() => {
    if (!isMockMode) {
      return {
        page: serverMeta.page,
        perPage: serverMeta.perPage,
        lastPage: serverMeta.lastPage,
        total: serverMeta.total,
        from: serverMeta.from,
        to: serverMeta.to,
      }
    }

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

    if (!isMockMode) {
      return loadOrders()
    }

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
    sort.key = 'orderAt'
    sort.direction = 'desc'
    page.value = 1
    syncListState()

    if (!isMockMode) {
      return loadOrders()
    }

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

    if (!isMockMode) {
      return loadOrders()
    }
  }

  const setPage = (nextPage) => {
    const parsed = Number(nextPage)
    if (!Number.isFinite(parsed)) return
    if (parsed < 1 || parsed > lastPage.value) return
    page.value = parsed
    syncListState()

    if (!isMockMode) {
      return loadOrders()
    }
  }

  const setPerPage = (nextPerPage) => {
    const parsed = Number(nextPerPage)
    if (!PHARMACY_PER_PAGE_OPTIONS.includes(parsed)) return
    perPage.value = parsed
    page.value = 1
    syncListState()

    if (!isMockMode) {
      return loadOrders()
    }
  }

  const retry = () => {
    if (!isMockMode && polyclinicOptions.value.length === 0) {
      loadPolyclinics()
    }
    return loadOrders()
  }

  const patchOrderDispensingFromServer = (dispensingDetail) => {
    if (!dispensingDetail?.id) return
    const targetId = String(dispensingDetail.id)
    const idx = orders.value.findIndex((item) => String(item?.id ?? '') === targetId)
    if (idx === -1) return

    const current = orders.value[idx]
    orders.value.splice(idx, 1, {
      ...current,
      dispensingStatusCode: dispensingDetail.dispensingStatusCode ?? current.dispensingStatusCode,
      dispensingStatus: dispensingDetail.dispensingStatus ?? current.dispensingStatus,
      prescriptionStatus: dispensingDetail.prescriptionStatus ?? current.prescriptionStatus,
      statusCode: dispensingDetail.statusCode ?? current.statusCode,
    })
  }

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
    isSimulationMode,
    isTodayPeriodApplied,
    panelTitle,
    hasSearchCriteria,
    filteredOrders,
    sortedOrders,
    paginatedOrders,
    meta,
    loadPolyclinics,
    loadOrders,
    patchOrderDispensingFromServer,
    updateDraftFilter,
    applyFilters,
    resetFilters,
    setSort,
    setPage,
    setPerPage,
    retry,
  }
}
