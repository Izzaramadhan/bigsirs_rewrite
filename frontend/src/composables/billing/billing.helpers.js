import { formatRupiah, formatBillingDate } from '@/utils/billingFormatters'
import { normalizeApiError } from '@/utils/http-error'

export { formatRupiah, formatBillingDate }

export const BILLING_PER_PAGE_OPTIONS = [10, 25, 50, 100]

export const BILLING_STATUS_OPTIONS = [
  'Belum Bayar',
  'Menunggu Verifikasi',
  'Dibayar Sebagian',
  'Lunas',
  'Dibatalkan',
  'Perlu Rekonsiliasi',
]

export const BILLING_GUARANTOR_OPTIONS = [
  { value: 'Pasien Umum', label: 'UMUM' },
  { value: 'BPJS Kesehatan', label: 'BPJS Kesehatan' },
  { value: 'Mandiri Inhealth', label: 'Mandiri Inhealth' },
  { value: 'Asuransi Lainnya', label: 'Asuransi Swasta Lainnya' },
]

export const BILLING_ORDER_TABS = [
  { key: 'orders', label: 'Semua Order' },
  { key: 'tindakan', label: 'Tindakan', jenisMatch: ['TDK', 'TND'] },
  { key: 'resep', label: 'Resep', jenisMatch: ['OBT', 'RCK', 'RSP'] },
  { key: 'laboratorium', label: 'Laboratorium', jenisMatch: ['LAB'] },
  { key: 'radiologi', label: 'Radiologi', jenisMatch: ['RAD'] },
  { key: 'administrasi', label: 'Administrasi & Lainnya', jenisMatch: ['ADM', 'AMB'] },
]

export const BILLING_PAYMENT_METHODS = [
  { value: 'Tunai', label: 'Tunai (Cash)' },
  { value: 'QRIS', label: 'QRIS' },
  { value: 'EDC', label: 'Kartu Debit / EDC' },
  { value: 'Transfer', label: 'Transfer Bank' },
]

export const BILLING_CLAIM_STATUS_OPTIONS = [
  { value: 'not_required', label: 'Tidak Perlu Verifikasi Penjamin' },
  { value: 'pending', label: 'Menunggu Verifikasi Berkas / SEP' },
  { value: 'verified', label: 'Berkas Penjamin Terverifikasi Lokal' },
  { value: 'rejected', label: 'Klaim Penjamin Ditolak' },
]

export const BILLING_READ_ONLY_MESSAGE =
  'Ringkasan tagihan ini bersifat baca-saja untuk konteks non-kasir.'

const LONG_MONTH_NAMES = [
  'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
]

export function formatDateLong(isoDate, { emptyText = '—', padDay = true } = {}) {
  if (!isoDate) return emptyText
  const parts = String(isoDate).slice(0, 10).split('-')
  if (parts.length !== 3) return String(isoDate)
  const [year, monthStr, dayStr] = parts
  const monthIdx = Number(monthStr) - 1
  const day = padDay ? dayStr.padStart(2, '0') : String(Number(dayStr))
  return `${day} ${LONG_MONTH_NAMES[monthIdx] || monthStr} ${year}`
}

export function verifiedBillingPriceOrNull(val) {
  if (val === null || val === undefined || val === '') return null
  const num = Number(val)
  return Number.isFinite(num) && num >= 0 ? Math.round(num) : null
}

export function formatBillingTimeWithSeconds(timeStr) {
  if (!timeStr) return '00:00:00'
  const clean = String(timeStr).replace(/\s*WIB/i, '').trim()
  if (/^\d{2}:\d{2}$/.test(clean)) return `${clean}:00`
  return clean || '00:00:00'
}

export function formatGuarantorShort(val) {
  if (!val) return '—'
  const lower = String(val).toLowerCase()
  if (lower.includes('inhealth')) return 'Mandiri Inhealth'
  if (lower.includes('umum') || lower.includes('tunai') || lower.includes('mandiri')) return 'UMUM'
  return String(val)
}

export function getBillingBadgeClass(tone) {
  switch (tone) {
    case 'success':
      return 'border border-success/20 bg-success-subtle text-success-strong'
    case 'warning':
      return 'border border-warning/25 bg-warning-subtle text-warning-strong'
    case 'danger':
      return 'border border-danger/20 bg-danger-subtle text-danger-strong'
    case 'primary':
      return 'bg-primary-subtle text-primary-strong border border-primary/20'
    default:
      return 'bg-canvas text-fg-muted border border-line'
  }
}

export function getBillingPaymentTone(status) {
  if (status === 'Lunas') return 'success'
  if (status === 'Dibayar Sebagian' || status === 'Menunggu Verifikasi' || status === 'Perlu Rekonsiliasi') return 'warning'
  if (status === 'Dibatalkan') return 'neutral'
  return 'danger'
}

export function getBillingExamTone(status) {
  if (status === 'Sudah Dilayani' || status === 'Selesai Dilayani') return 'success'
  if (status === 'Sedang Diperiksa' || status === 'Sedang Dilayani') return 'primary'
  return 'neutral'
}

export function getBillingPharmacyTone(status) {
  if (status === 'Sudah Diterima' || status === 'Resep Selesai') return 'success'
  if (status === 'Menunggu Obat') return 'warning'
  return 'neutral'
}

export function getPriceStageBadge(item) {
  const stage = item?.price_stage
  if (stage === 'confirmed') {
    return { label: 'Terkonfirmasi', tone: 'success' }
  }
  if (stage === 'snapshot') {
    return { label: 'Snapshot Tagihan', tone: 'primary' }
  }
  if (stage === 'estimated') {
    return { label: 'Perkiraan Order', tone: 'warning' }
  }
  if (stage === 'unpriced' || isOrderItemUnpriced(item)) {
    return { label: 'Belum Bertarif', tone: 'danger' }
  }
  return { label: 'Snapshot Tagihan', tone: 'primary' }
}

export function getClaimStatusLabel(status) {
  switch (status) {
    case 'pending':
      return 'Menunggu Verifikasi Berkas'
    case 'verified':
      return 'Penjamin Terverifikasi'
    case 'rejected':
      return 'Klaim Ditolak'
    default:
      return 'Tidak Perlu Verifikasi'
  }
}

export function isOrderItemUnpriced(item) {
  return (
    item?.pricing_status === 'unpriced' ||
    item?.is_verified_price === false ||
    verifiedBillingPriceOrNull(item?.price) === null
  )
}

export function computeOrderLineTotal(item) {
  if (isOrderItemUnpriced(item)) return null
  const qty = Math.max(1, Number(item.qty) || 1)
  const price = verifiedBillingPriceOrNull(item.price)
  if (price === null) return null
  if (item.subtotal !== null && item.subtotal !== undefined && item.pricing_status === 'verified') {
    const serverSub = verifiedBillingPriceOrNull(item.subtotal)
    if (serverSub !== null) return serverSub
  }
  const discPct = Math.min(100, Math.max(0, Number(item.discount_percent) || 0))
  const flatDisc = Math.max(0, Number(item.discount) || 0)
  return Math.max(0, Math.round(qty * price * (1 - discPct / 100)) - flatDisc)
}

export function summarizeBillingItems(items = []) {
  const list = Array.isArray(items) ? items : []
  let verifiedSubtotal = 0
  let unpricedCount = 0
  let verifiedCount = 0

  for (const item of list) {
    const lineTotal = computeOrderLineTotal(item)
    if (lineTotal === null) {
      unpricedCount += 1
    } else {
      verifiedCount += 1
      verifiedSubtotal += lineTotal
    }
  }

  return {
    verifiedSubtotal,
    unpricedCount,
    verifiedCount,
    totalItems: list.length,
  }
}

export function buildBillingListParams({
  page = 1,
  perPage = 10,
  search = '',
  sortKey = '',
  sortDirection = 'asc',
  filters = {},
} = {}) {
  const params = {
    page,
    per_page: perPage,
  }

  const cleanSearch = String(search || '').trim().replace(/\s+/g, ' ')
  if (cleanSearch) params.q = cleanSearch

  if (filters.customStartDate) params.date_from = filters.customStartDate
  if (filters.customEndDate) params.date_to = filters.customEndDate

  if (filters.polyclinic && filters.polyclinic !== 'Semua Poliklinik' && filters.polyclinic !== 'all') {
    params.polyclinic = filters.polyclinic
  }
  if (filters.guarantor && filters.guarantor !== 'Semua Jenis Penjamin' && filters.guarantor !== 'all') {
    params.guarantor = filters.guarantor
  }
  if (filters.status && filters.status !== 'Semua' && filters.status !== 'all') {
    params.status = filters.status
  }

  if (sortKey) {
    params.sort = sortKey
    params.direction = sortDirection === 'desc' ? 'desc' : 'asc'
  }

  return params
}

export function normalizeBillingRecord(raw = {}) {
  const verifiedSubtotal = verifiedBillingPriceOrNull(raw.verified_subtotal ?? raw.total_amount) ?? 0
  const billDiscount = verifiedBillingPriceOrNull(raw.bill_discount ?? raw.recorded_discount ?? raw.discount) ?? 0
  const netTotal = verifiedBillingPriceOrNull(raw.net_total) ?? Math.max(0, verifiedSubtotal - billDiscount)
  const paidAmount = verifiedBillingPriceOrNull(raw.paid_amount) ?? 0
  const serverRemaining = verifiedBillingPriceOrNull(raw.remaining_balance)
  const paymentEnabled = Boolean(raw.payment_enabled === true && raw.read_only_mode === false)
  const items = Array.isArray(raw.items) ? raw.items.map((item) => ({ ...item })) : undefined

  return {
    ...raw,
    id: raw.id ?? raw.visit_id,
    visit_id: raw.visit_id ?? raw.id,
    queue_number: raw.queue_number || raw.visit_number || '—',
    patient_name: raw.patient_name || '—',
    medical_record_number: raw.medical_record_number || '—',
    polyclinic: raw.polyclinic || '—',
    doctor: raw.doctor || '—',
    guarantor_type: raw.guarantor_type || 'UMUM',
    guarantor_detail: raw.guarantor_detail || raw.guarantor_type || 'UMUM',
    status: raw.status || 'Belum Bayar',
    bill_status: raw.bill_status || 'open',
    guarantor_claim_status: raw.guarantor_claim_status || 'not_required',
    needs_reconciliation: Boolean(raw.needs_reconciliation),
    ambiguous_billings: Array.isArray(raw.ambiguous_billings) ? raw.ambiguous_billings : [],
    ambiguous_cancellation_items: Array.isArray(raw.ambiguous_cancellation_items)
      ? raw.ambiguous_cancellation_items
      : [],
    gross_subtotal: verifiedBillingPriceOrNull(raw.gross_subtotal) ?? verifiedSubtotal,
    detail_discount_total: verifiedBillingPriceOrNull(raw.detail_discount_total) ?? 0,
    verified_subtotal: verifiedSubtotal,
    total_amount: verifiedSubtotal,
    bill_discount: billDiscount,
    recorded_discount: billDiscount,
    total_discount: verifiedBillingPriceOrNull(raw.total_discount) ?? billDiscount,
    net_total: netTotal,
    paid_amount: paidAmount,
    tendered_amount: verifiedBillingPriceOrNull(raw.tendered_amount) ?? paidAmount,
    change_amount: verifiedBillingPriceOrNull(raw.change_amount) ?? 0,
    remaining_balance: serverRemaining ?? Math.max(0, netTotal - paidAmount),
    unpriced_item_count: Math.max(0, Number(raw.unpriced_item_count) || 0),
    unbilled_priced_count: Math.max(0, Number(raw.unbilled_priced_count) || 0),
    can_confirm: Boolean(raw.can_confirm),
    can_pay: Boolean(raw.can_pay),
    can_cancel_bill: Boolean(raw.can_cancel_bill),
    permissions: raw.permissions || {
      can_write: paymentEnabled,
      can_cancel: paymentEnabled,
      can_reverse: paymentEnabled,
    },
    cancelled_items: Array.isArray(raw.cancelled_items) ? raw.cancelled_items : [],
    payments: Array.isArray(raw.payments) ? raw.payments : [],
    audit_logs: Array.isArray(raw.audit_logs) ? raw.audit_logs : [],
    read_only_mode: !paymentEnabled,
    payment_enabled: paymentEnabled,
    ...(items ? { items } : {}),
  }
}

export function extractValidBillingDetail(
  response,
  fallbackMessage = 'Data tagihan kunjungan tidak ditemukan di database.',
) {
  const payload =
    response?.data && typeof response.data === 'object' && !Array.isArray(response.data)
      ? response.data
      : response

  if (!payload || typeof payload !== 'object' || Array.isArray(payload) || (!payload.visit_id && !payload.id)) {
    throw new Error(fallbackMessage)
  }

  return normalizeBillingRecord(payload)
}

export function normalizePolyclinicLookup(res) {
  const list = Array.isArray(res) ? res : Array.isArray(res?.data) ? res.data : []
  return Array.from(
    new Set(
      list
        .map((p) => (typeof p === 'string' ? p : p?.name || p?.nama || p?.nama_poliklinik))
        .filter(Boolean),
    ),
  )
}

export function generateBillingIdempotencyKey(prefix = 'bill') {
  if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
    return `${prefix}-${crypto.randomUUID()}`
  }
  return `${prefix}-${Date.now()}-${Math.random().toString(36).slice(2, 10)}`
}

export function classifyBillingApiError(err, fallback = 'Gagal memuat data billing dari server.') {
  const status = err?.response?.status
  if (!err?.response) {
    return 'Koneksi ke server terputus. Periksa jaringan lalu coba lagi.'
  }
  if (status === 401) {
    return 'Sesi berakhir. Silakan login kembali.'
  }
  if (status === 403) {
    return err?.response?.data?.message || 'Akun Anda tidak memiliki izin untuk operasi Billing ini.'
  }
  if (status === 404) {
    return err?.response?.data?.message || 'Data tagihan kunjungan atau item tidak ditemukan.'
  }
  return normalizeApiError(err, fallback).message
}
