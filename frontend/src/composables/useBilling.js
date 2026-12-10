import { computed, reactive, ref } from 'vue'
import { billingService } from '@/services/billing/billing.service'
import lookupService from '@/services/lookup.service'
import { isAbortOrCancelError } from '@/composables/registration/patient.helpers'
import {
  BILLING_READ_ONLY_MESSAGE,
  buildBillingListParams,
  classifyBillingApiError,
  extractValidBillingDetail,
  normalizeBillingRecord,
  normalizePolyclinicLookup,
} from '@/composables/billing/billing.helpers'

/**
 * Composable Billing Rawat Jalan (Tahap Baca) yang terhubung ke `/api/v1/billings`.
 */
export function useBilling() {
  const items = ref([])
  const loading = ref(false)
  const loadError = ref('')
  const polyclinics = ref([])
  const polyclinicsError = ref('')
  const readOnlyMode = ref(true)
  const paymentEnabled = ref(false)

  const filters = reactive({
    search: '',
    customStartDate: '',
    customEndDate: '',
    polyclinic: 'Semua Poliklinik',
    guarantor: 'Semua Jenis Penjamin',
    status: 'Semua',
  })

  const meta = reactive({
    page: 1,
    perPage: 10,
    lastPage: 1,
    total: 0,
    from: 0,
    to: 0,
  })

  const sort = reactive({
    key: '',
    direction: 'asc',
  })

  let listSeq = 0
  let listController = null

  const loadPolyclinics = async () => {
    polyclinicsError.value = ''
    try {
      const response = await lookupService.getPolyclinics({ is_active: true, per_page: 100 })
      polyclinics.value = normalizePolyclinicLookup(response)
    } catch (err) {
      polyclinicsError.value = classifyBillingApiError(err, 'Gagal memuat daftar poliklinik.')
      polyclinics.value = []
    }
  }

  const fetchBillings = async (overrides = {}) => {
    const seq = ++listSeq
    if (listController) {
      listController.abort()
    }
    const controller = typeof AbortController !== 'undefined' ? new AbortController() : null
    listController = controller

    loading.value = true
    loadError.value = ''

    const targetPage = overrides.page ?? meta.page
    const targetPerPage = overrides.per_page ?? overrides.perPage ?? meta.perPage

    const params = buildBillingListParams({
      page: targetPage,
      perPage: targetPerPage,
      search: overrides.q ?? overrides.search ?? filters.search,
      sortKey: overrides.sort ?? sort.key,
      sortDirection: overrides.direction ?? sort.direction,
      filters,
    })

    try {
      const response = await billingService.list(
        params,
        controller ? { signal: controller.signal } : {},
      )
      if (seq !== listSeq) return { ok: false, stale: true }

      const rawRows = Array.isArray(response?.data) ? response.data : null
      const resMeta = response?.meta && typeof response.meta === 'object' ? response.meta : null
      if (!rawRows || !resMeta) {
        throw new Error('Respons daftar billing pasien tidak valid.')
      }

      const normalized = rawRows.map(normalizeBillingRecord)
      items.value = normalized

      meta.page = Number(resMeta.current_page ?? targetPage) || 1
      meta.perPage = Number(resMeta.per_page ?? targetPerPage) || 10
      meta.lastPage = Number(resMeta.last_page ?? 1) || 1
      meta.total = Number(resMeta.total ?? normalized.length) || 0
      meta.from = Number(resMeta.from ?? 0) || 0
      meta.to = Number(resMeta.to ?? 0) || 0

      const anyPaymentEnabled = Boolean(
        resMeta.payment_enabled === true && resMeta.read_only_mode === false,
      )
      paymentEnabled.value = anyPaymentEnabled
      readOnlyMode.value = !anyPaymentEnabled

      return { ok: true, data: normalized }
    } catch (err) {
      if (isAbortOrCancelError(err) || seq !== listSeq) {
        return { ok: false, aborted: true }
      }
      items.value = []
      loadError.value = classifyBillingApiError(err)
      return { ok: false, error: loadError.value }
    } finally {
      if (seq === listSeq) {
        loading.value = false
      }
    }
  }

  const pageVerifiedSubtotal = computed(() =>
    items.value.reduce((acc, item) => acc + (Number(item.verified_subtotal ?? item.total_amount) || 0), 0),
  )

  const pageRemainingBalance = computed(() =>
    items.value.reduce((acc, item) => acc + (Number(item.remaining_balance) || 0), 0),
  )

  const applyFilters = (patch = {}) => {
    Object.assign(filters, patch)
    meta.page = 1
    return fetchBillings({ page: 1 })
  }

  const resetFilters = () => {
    filters.search = ''
    filters.customStartDate = ''
    filters.customEndDate = ''
    filters.polyclinic = 'Semua Poliklinik'
    filters.guarantor = 'Semua Jenis Penjamin'
    filters.status = 'Semua'
    sort.key = ''
    sort.direction = 'asc'
    meta.page = 1
    return fetchBillings({ page: 1 })
  }

  const setSort = (key) => {
    if (sort.key === key) {
      if (sort.direction === 'asc') {
        sort.direction = 'desc'
      } else {
        sort.key = ''
        sort.direction = 'asc'
      }
    } else {
      sort.key = key
      sort.direction = 'asc'
    }
    meta.page = 1
    return fetchBillings({ page: 1 })
  }

  const setPage = (page) => {
    if (page < 1 || page > meta.lastPage || page === meta.page) return Promise.resolve({ ok: false })
    meta.page = page
    return fetchBillings({ page })
  }

  const setPerPage = (perPage) => {
    meta.perPage = Number(perPage) || 10
    meta.page = 1
    return fetchBillings({ page: 1, perPage: meta.perPage })
  }

  const fetchBillingDetail = async (visitId) => {
    if (!visitId || !/^\d+$/.test(String(visitId).trim())) {
      return {
        success: false,
        status: 404,
        message: 'Identifier kunjungan (visit_id) tidak valid.',
      }
    }
    try {
      const response = await billingService.get(visitId)
      const detail = extractValidBillingDetail(response)
      return { success: true, data: detail }
    } catch (err) {
      return {
        success: false,
        status: err?.response?.status ?? null,
        message: classifyBillingApiError(err, 'Gagal memuat rincian tagihan kunjungan.'),
      }
    }
  }

  const blockedReadOnlyResult = () => ({
    success: false,
    disabled: true,
    readOnly: true,
    message: BILLING_READ_ONLY_MESSAGE,
  })

  return {
    items,
    billingList: items,
    meta,
    filters,
    sort,
    loading,
    loadError,
    polyclinics,
    polyclinicsError,
    readOnlyMode,
    paymentEnabled,
    pageVerifiedSubtotal,
    pageRemainingBalance,
    loadPolyclinics,
    fetchBillings,
    fetchBillingDetail,
    applyFilters,
    resetFilters,
    setSort,
    setPage,
    setPerPage,
    processPayment: blockedReadOnlyResult,
    verifyBill: blockedReadOnlyResult,
    settleRemainder: blockedReadOnlyResult,
    notifyClinic: blockedReadOnlyResult,
    saveBillOrders: blockedReadOnlyResult,
  }
}

export default useBilling
