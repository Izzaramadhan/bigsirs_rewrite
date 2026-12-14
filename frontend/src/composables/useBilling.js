import { computed, reactive, ref } from 'vue'
import { billingService } from '@/services/billing/billing.service'
import lookupService from '@/services/lookup.service'
import { isAbortOrCancelError } from '@/composables/registration/patient.helpers'
import {
  buildBillingListParams,
  classifyBillingApiError,
  extractValidBillingDetail,
  generateBillingIdempotencyKey,
  normalizeBillingRecord,
  normalizePolyclinicLookup,
} from '@/composables/billing/billing.helpers'

/**
 * Composable Billing Rawat Jalan yang terhubung penuh ke API `/api/v1/billings`.
 */
export function useBilling() {
  const items = ref([])
  const loading = ref(false)
  const mutating = ref(false)
  const loadError = ref('')
  const polyclinics = ref([])
  const polyclinicsError = ref('')
  const readOnlyMode = ref(false)
  const paymentEnabled = ref(true)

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
    items.value.reduce((acc, item) => acc + (Number(item.net_total ?? item.verified_subtotal ?? item.total_amount) || 0), 0),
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

  async function runMutation(actionCall, fallbackError) {
    if (mutating.value) {
      return { success: false, busy: true, message: 'Permintaan sebelumnya masih diproses.' }
    }
    mutating.value = true
    try {
      const response = await actionCall()
      const detail = response?.data ? extractValidBillingDetail(response) : null
      return {
        success: true,
        message: response?.message || 'Operasi berhasil disimpan.',
        meta: response?.meta || {},
        data: detail,
      }
    } catch (err) {
      return {
        success: false,
        status: err?.response?.status ?? null,
        errors: err?.response?.data?.errors || {},
        message: classifyBillingApiError(err, fallbackError),
      }
    } finally {
      mutating.value = false
    }
  }

  const reconcileLegacy = (visitId, { billingId = null, resolution = null, restoreLinkIds = [], reason }) =>
    runMutation(
      () =>
        billingService.reconcileLegacy(
          visitId,
          billingId !== null && billingId !== undefined
            ? { billing_id: billingId, reason }
            : { resolution, restore_link_ids: restoreLinkIds, reason },
        ),
      'Gagal menyelesaikan rekonsiliasi tagihan lama.',
    )

  const generateBill = (visitId, { idempotencyKey } = {}) =>
    runMutation(
      () =>
        billingService.generate(visitId, {
          idempotency_key: idempotencyKey || generateBillingIdempotencyKey('gen'),
        }),
      'Gagal membentuk atau menyinkronkan tagihan kunjungan.',
    )

  const addCharge = (visitId, payload) =>
    runMutation(
      () =>
        billingService.addCharge(visitId, {
          ...payload,
          idempotency_key: payload.idempotency_key || generateBillingIdempotencyKey('chg'),
        }),
      'Gagal menambahkan komponen biaya tambahan.',
    )

  const updateItem = (visitId, detailId, payload) =>
    runMutation(
      () => billingService.updateItem(visitId, detailId, payload),
      'Gagal menyimpan koreksi komponen tagihan.',
    )

  const cancelItem = (visitId, detailId, reason) =>
    runMutation(
      () => billingService.cancelItem(visitId, detailId, { reason }),
      'Gagal membatalkan komponen tagihan.',
    )

  const updateBillDiscount = (visitId, { discount, reason }) =>
    runMutation(
      () => billingService.updateDiscount(visitId, { discount, reason }),
      'Gagal memperbarui diskon tagihan.',
    )

  const confirmBill = (visitId, { notes = '', idempotencyKey } = {}) =>
    runMutation(
      () =>
        billingService.confirm(visitId, {
          notes: notes || null,
          idempotency_key: idempotencyKey || generateBillingIdempotencyKey('cfm'),
        }),
      'Gagal mengonfirmasi komponen tagihan.',
    )

  const reopenBill = (visitId, reason) =>
    runMutation(
      () => billingService.reopen(visitId, { reason }),
      'Gagal membuka ulang konfirmasi tagihan.',
    )

  const verifyClaim = (visitId, { claimStatus, notes = '' }) =>
    runMutation(
      () => billingService.verifyClaim(visitId, { claim_status: claimStatus, notes: notes || null }),
      'Gagal memperbarui verifikasi penjamin.',
    )

  const processPayment = (visitId, payload) =>
    runMutation(
      () =>
        billingService.storePayment(visitId, {
          ...payload,
          idempotency_key: payload.idempotency_key || generateBillingIdempotencyKey('pay'),
        }),
      'Gagal menyimpan transaksi pembayaran.',
    )

  const reversePayment = (visitId, paymentId, { reason, idempotencyKey }) =>
    runMutation(
      () =>
        billingService.reversePayment(visitId, paymentId, {
          reason,
          idempotency_key: idempotencyKey || generateBillingIdempotencyKey('rev'),
        }),
      'Gagal membalikkan transaksi pembayaran.',
    )

  const cancelBill = (visitId, reason) =>
    runMutation(
      () => billingService.cancelBill(visitId, { reason }),
      'Gagal membatalkan tagihan.',
    )

  const fetchHistory = async (params = {}) => {
    try {
      const response = await billingService.history(params)
      return {
        success: true,
        data: Array.isArray(response?.data) ? response.data : [],
        meta: response?.meta || {},
      }
    } catch (err) {
      return {
        success: false,
        data: [],
        message: classifyBillingApiError(err, 'Gagal memuat riwayat transaksi kasir.'),
      }
    }
  }

  const fetchInvoiceDocument = async (visitId) => {
    try {
      const response = await billingService.getInvoice(visitId)
      return { success: true, data: response?.data || null }
    } catch (err) {
      return {
        success: false,
        message: classifyBillingApiError(err, 'Gagal memuat dokumen invoice resmi.'),
      }
    }
  }

  const fetchReceiptDocument = async (visitId, paymentId) => {
    try {
      const response = await billingService.getReceipt(visitId, paymentId)
      return { success: true, data: response?.data || null }
    } catch (err) {
      return {
        success: false,
        message: classifyBillingApiError(err, 'Gagal memuat kuitansi pembayaran resmi.'),
      }
    }
  }

  const exportCsv = async () => {
    try {
      const params = buildBillingListParams({
        page: 1,
        perPage: meta.perPage,
        search: filters.search,
        sortKey: sort.key,
        sortDirection: sort.direction,
        filters,
      })
      const response = await billingService.exportCsv(params)
      const blob = new Blob([response.data], { type: 'text/csv;charset=utf-8;' })
      const url = URL.createObjectURL(blob)
      const link = document.createElement('a')
      link.href = url
      link.download = `billing-rawat-jalan-${new Date().toISOString().slice(0, 10)}.csv`
      document.body.appendChild(link)
      link.click()
      link.remove()
      URL.revokeObjectURL(url)
      return { success: true }
    } catch (err) {
      return {
        success: false,
        message: classifyBillingApiError(err, 'Gagal mengekspor data billing ke CSV.'),
      }
    }
  }

  return {
    items,
    billingList: items,
    meta,
    filters,
    sort,
    loading,
    mutating,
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
    fetchHistory,
    fetchInvoiceDocument,
    fetchReceiptDocument,
    exportCsv,
    applyFilters,
    resetFilters,
    setSort,
    setPage,
    setPerPage,
    reconcileLegacy,
    generateBill,
    addCharge,
    updateItem,
    cancelItem,
    updateBillDiscount,
    confirmBill,
    reopenBill,
    verifyClaim,
    processPayment,
    reversePayment,
    cancelBill,
  }
}

export default useBilling
