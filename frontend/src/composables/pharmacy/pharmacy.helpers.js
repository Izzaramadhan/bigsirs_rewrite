import { normalizeApiError } from '@/utils/http-error'

export const PHARMACY_PER_PAGE_OPTIONS = [10, 25, 50, 100]

export const PHARMACY_STATUS = {
  ORDER: 'Order',
  PROSES: 'Proses',
  MENUNGGU_BAYAR: 'Menunggu Bayar',
  SELESAI: 'Selesai',
  TIDAK_DIKETAHUI: 'Status belum diketahui',
}

export const DISPENSING_STATUS = {
  BELUM_DISERAHKAN: 'Belum diserahkan',
  SUDAH_DISERAHKAN: 'Sudah diserahkan',
  BELUM_DIKETAHUI: 'Belum diketahui',
}

export const PHARMACY_STATUS_OPTIONS = [
  'Semua Status',
  PHARMACY_STATUS.ORDER,
  PHARMACY_STATUS.PROSES,
  PHARMACY_STATUS.MENUNGGU_BAYAR,
  PHARMACY_STATUS.SELESAI,
]

const STATUS_TO_API_CODE = {
  [PHARMACY_STATUS.ORDER]: 'order',
  [PHARMACY_STATUS.PROSES]: 'proses',
  [PHARMACY_STATUS.MENUNGGU_BAYAR]: 'menunggu_bayar',
  [PHARMACY_STATUS.SELESAI]: 'selesai',
}

const SORT_KEY_TO_API = {
  queueNumber: 'queue_number',
  admissionAt: 'admission_at',
  orderAt: 'order_at',
  patientName: 'patient_name',
  clinic: 'clinic',
  doctor: 'doctor',
  dispensingStatus: 'dispensing_status',
  prescriptionStatus: 'status',
}

/**
 * Mengubah kode `status_resep` dari database menjadi label UI di satu tempat.
 * `order` dipetakan tersendiri sebagai `Order` (tidak disamakan dengan `Proses`).
 *
 * @param {string|null|undefined} rawCode
 * @param {string|null|undefined} [fallbackLabel]
 * @returns {string}
 */
export function mapPharmacyStatusFromApi(rawCode, fallbackLabel = '') {
  const code = String(rawCode ?? '').trim().toLowerCase()
  if (code === 'order') return PHARMACY_STATUS.ORDER
  if (code === 'proses') return PHARMACY_STATUS.PROSES
  if (code === 'menunggu_bayar' || code === 'menunggu bayar') return PHARMACY_STATUS.MENUNGGU_BAYAR
  if (code === 'selesai') return PHARMACY_STATUS.SELESAI

  const fallback = String(fallbackLabel ?? '').trim()
  if (
    fallback === PHARMACY_STATUS.ORDER ||
    fallback === PHARMACY_STATUS.PROSES ||
    fallback === PHARMACY_STATUS.MENUNGGU_BAYAR ||
    fallback === PHARMACY_STATUS.SELESAI
  ) {
    return fallback
  }

  return PHARMACY_STATUS.TIDAK_DIKETAHUI
}

/**
 * Mengubah kode `penyerahan_obat` (`Belum`/`Sudah`) menjadi label UI konsisten.
 *
 * @param {string|null|undefined} rawCode
 * @param {string|null|undefined} [fallbackLabel]
 * @returns {string}
 */
export function mapDispensingStatusFromApi(rawCode, fallbackLabel = '') {
  const code = String(rawCode ?? '').trim().toLowerCase()
  if (code === 'belum' || code === 'belum diserahkan') return DISPENSING_STATUS.BELUM_DISERAHKAN
  if (code === 'sudah' || code === 'sudah diserahkan') return DISPENSING_STATUS.SUDAH_DISERAHKAN

  const fallback = String(fallbackLabel ?? '').trim()
  if (
    fallback === DISPENSING_STATUS.BELUM_DISERAHKAN ||
    fallback === DISPENSING_STATUS.SUDAH_DISERAHKAN
  ) {
    return fallback
  }

  return DISPENSING_STATUS.BELUM_DIKETAHUI
}

/**
 * Adapter baris API `GET /api/v1/pharmacies` menuju kontrak tampilan 10 kolom daftar Farmasi.
 * Data pasien asli dipisahkan tegas dari sumber mock (ditandai `source: 'api'`).
 *
 * @param {Record<string, any>} raw
 * @returns {Record<string, any>}
 */
export function normalizePharmacyListItem(raw) {
  const item = raw && typeof raw === 'object' ? raw : {}
  const admissionAt = String(item.admission_at ?? '').trim()
  const orderAt = String(item.order_at ?? '').trim()

  return {
    id: String(item.id ?? item.order_id ?? ''),
    orderId: item.order_id !== undefined && item.order_id !== null ? Number(item.order_id) : null,
    visitId: item.visit_id !== undefined && item.visit_id !== null ? Number(item.visit_id) : null,
    admissionId: item.admission_id !== undefined && item.admission_id !== null ? Number(item.admission_id) : null,
    source: 'api',
    queueNumber:
      item.queue_number !== null && item.queue_number !== undefined ? String(item.queue_number) : '',
    admissionDate: String(item.admission_date ?? admissionAt.slice(0, 10) ?? ''),
    admissionTime: String(item.admission_time ?? (admissionAt.length >= 19 ? admissionAt.slice(11, 19) : '')),
    orderDate: String(item.order_date ?? orderAt.slice(0, 10) ?? ''),
    orderTime: String(item.order_time ?? (orderAt.length >= 19 ? orderAt.slice(11, 19) : '')),
    patientName: String(item.patient_name ?? '').trim() || '—',
    medicalRecordNumber:
      item.medical_record_number !== null && item.medical_record_number !== undefined
        ? String(item.medical_record_number)
        : '',
    gender: String(item.gender ?? '').trim(),
    birthDate: String(item.birth_date ?? '').slice(0, 10),
    guarantor: String(item.guarantor ?? '').trim(),
    polyclinicId:
      item.polyclinic_id !== null && item.polyclinic_id !== undefined ? Number(item.polyclinic_id) : null,
    clinic: String(item.polyclinic ?? '').trim(),
    doctor: String(item.doctor ?? '').trim(),
    dispensingStatusCode: item.dispensing_status_code ?? null,
    dispensingStatus: mapDispensingStatusFromApi(item.dispensing_status_code, item.dispensing_status),
    statusCode: item.status_code ?? null,
    prescriptionStatus: mapPharmacyStatusFromApi(item.status_code, item.status),
  }
}

/**
 * Mengubah hasil `/lookups/polyclinics` menjadi daftar `{ id, name }` terurut untuk dropdown filter.
 *
 * @param {any} payload
 * @returns {Array<{ id: number, name: string }>}
 */
export function normalizePharmacyPolyclinicOptions(payload) {
  const rows = Array.isArray(payload)
    ? payload
    : Array.isArray(payload?.data)
      ? payload.data
      : []

  const seen = new Set()
  const list = []

  for (const row of rows) {
    const id = Number(row?.id ?? 0)
    const name = String(row?.name ?? row?.nama ?? '').trim()
    if (!Number.isFinite(id) || id <= 0 || !name || seen.has(id)) continue
    seen.add(id)
    list.push({ id, name })
  }

  return list.sort((a, b) => a.name.localeCompare(b.name, 'id'))
}

/**
 * Menyusun parameter query API `GET /api/v1/pharmacies` sesuai konvensi backend.
 * Tidak mengirim teks "Semua Klinik" maupun "Semua Status".
 */
export function buildPharmacyListParams({
  page = 1,
  perPage = 10,
  sort = { key: 'orderAt', direction: 'desc' },
  filters = {},
} = {}) {
  const params = {
    page: Number(page) || 1,
    per_page: Number(perPage) || 10,
    sort: SORT_KEY_TO_API[sort?.key] || 'order_at',
    direction: sort?.direction === 'asc' ? 'asc' : 'desc',
  }

  const cleanSearch = String(filters.search ?? '').trim()
  if (cleanSearch) {
    params.search = cleanSearch
  }

  if (filters.startDate) {
    params.date_from = String(filters.startDate).slice(0, 10)
  }
  if (filters.endDate) {
    params.date_to = String(filters.endDate).slice(0, 10)
  }

  const rawStatus = String(filters.status ?? '').trim()
  if (rawStatus && rawStatus !== 'Semua Status' && rawStatus !== 'all') {
    params.status = STATUS_TO_API_CODE[rawStatus] || rawStatus.toLowerCase()
  }

  const rawPolyclinic = String(filters.polyclinic ?? '').trim()
  if (
    rawPolyclinic &&
    rawPolyclinic !== 'Semua Klinik' &&
    rawPolyclinic !== 'Semua Poliklinik' &&
    rawPolyclinic !== 'all'
  ) {
    if (/^\d+$/.test(rawPolyclinic)) {
      params.polyclinic_id = Number(rawPolyclinic)
    }
  }

  return params
}

/**
 * Mengklasifikasikan error API Farmasi (jaringan, 401, 403, 422, 500) menjadi pesan Indonesia.
 *
 * @param {any} error
 * @param {string} [fallbackMessage]
 * @returns {{ message: string, dateRangeError: string }}
 */
export function classifyPharmacyApiError(error, fallbackMessage = 'Gagal memuat daftar resep farmasi dari server.') {
  const status = error?.response?.status
  if (!error?.response) {
    return {
      message: 'Koneksi ke server backend gagal. Periksa jaringan lalu coba lagi.',
      dateRangeError: '',
    }
  }
  if (status === 401) {
    return {
      message: error.response?.data?.message || 'Sesi Anda telah berakhir. Silakan login kembali.',
      dateRangeError: '',
    }
  }
  if (status === 403) {
    return {
      message: error.response?.data?.message || 'Anda tidak memiliki hak akses untuk membuka modul Farmasi.',
      dateRangeError: '',
    }
  }

  const normalized = normalizeApiError(error, fallbackMessage)
  if (normalized.isValidation) {
    const dateErr = normalized.fieldErrors?.date_to || normalized.fieldErrors?.date_from || ''
    const firstErr = Object.values(normalized.fieldErrors || {})[0]
    return {
      message: firstErr || normalized.message || 'Parameter pencarian tidak valid.',
      dateRangeError: dateErr,
    }
  }

  return {
    message: normalized.message || error?.message || fallbackMessage,
    dateRangeError: '',
  }
}

/**
 * Mengubah payload `PharmacyExaminationResource` dari server ke bentuk data halaman pemeriksaan.
 * Mempertahankan ID asli order, detail, racikan, stok, dan petugas.
 *
 * @param {any} payload
 * @returns {Record<string, any>}
 */
export function normalizePharmacyExaminationData(payload) {
  const raw = payload?.data && typeof payload.data === 'object' ? payload.data : payload || {}
  const patient = raw.patient && typeof raw.patient === 'object' ? raw.patient : {}
  const allergy = raw.allergy && typeof raw.allergy === 'object' ? raw.allergy : {}
  const header = raw.header && typeof raw.header === 'object' ? raw.header : {}

  const prescriptions = (Array.isArray(raw.items) ? raw.items : []).map((it, idx) => ({
    id: it.id !== undefined && it.id !== null ? it.id : `API-ITM-${idx + 1}`,
    serverId: it.id !== undefined && it.id !== null ? Number(it.id) : null,
    stockLogId: it.stock_log_id !== undefined && it.stock_log_id !== null ? Number(it.stock_log_id) : null,
    medicineId: it.medicine_id !== undefined && it.medicine_id !== null ? Number(it.medicine_id) : null,
    code: String(it.code ?? ''),
    medicineName: String(it.medicine_name ?? 'Obat Resep'),
    strength: String(it.strength ?? ''),
    unitId: it.unit_id !== undefined && it.unit_id !== null ? Number(it.unit_id) : null,
    unit: String(it.unit ?? 'Tablet'),
    warehouseId: it.warehouse_id !== undefined && it.warehouse_id !== null ? String(it.warehouse_id) : '',
    warehouseName: String(it.warehouse_name ?? 'Gudang Utama'),
    availableStock: it.available_stock !== undefined && it.available_stock !== null ? Number(it.available_stock) : null,
    doctorQty: it.doctor_qty !== undefined && it.doctor_qty !== null ? Number(it.doctor_qty) : 0,
    pharmacyQty: it.pharmacy_qty !== undefined && it.pharmacy_qty !== null ? Number(it.pharmacy_qty) : 0,
    qty: it.qty !== undefined && it.qty !== null ? Number(it.qty) : 0,
    price: it.price === null || it.price === undefined || it.price === '' ? null : Number(it.price),
    subtotal: it.subtotal === null || it.subtotal === undefined || it.subtotal === '' ? null : Number(it.subtotal),
    signa: String(it.signa ?? ''),
    usageRule: String(it.usage_rule ?? ''),
    notes: String(it.notes ?? ''),
    orderDate: String(it.order_date ?? header.order_date ?? ''),
    type: String(it.type ?? 'satuan'),
    isBpjs: Boolean(it.is_bpjs),
    isChronic: Boolean(it.is_chronic),
    isCancelled: Boolean(it.is_cancelled),
    hasIntegration: Boolean(it.has_integration),
    canDelete: it.can_delete !== false,
  }))

  const compounds = (Array.isArray(raw.compounds) ? raw.compounds : []).map((cmp, cIdx) => ({
    id: cmp.id !== undefined && cmp.id !== null ? cmp.id : `API-RCK-${cIdx + 1}`,
    serverId: cmp.id !== undefined && cmp.id !== null ? Number(cmp.id) : null,
    name: String(cmp.name ?? ''),
    doctorQty: cmp.doctor_qty !== undefined && cmp.doctor_qty !== null ? Number(cmp.doctor_qty) : 0,
    pharmacyQty: cmp.pharmacy_qty !== undefined && cmp.pharmacy_qty !== null ? Number(cmp.pharmacy_qty) : 0,
    qty: cmp.qty !== undefined && cmp.qty !== null ? Number(cmp.qty) : 1,
    signa: String(cmp.signa ?? ''),
    usageRule: String(cmp.usage_rule ?? ''),
    notes: String(cmp.notes ?? ''),
    totalPrice:
      cmp.total_price === null || cmp.total_price === undefined || cmp.total_price === ''
        ? null
        : Number(cmp.total_price),
    warehouseId: cmp.warehouse_id !== undefined && cmp.warehouse_id !== null ? String(cmp.warehouse_id) : '',
    warehouseName: String(cmp.warehouse_name ?? 'Gudang Utama'),
    canDelete: cmp.can_delete !== false,
    ingredients: (Array.isArray(cmp.ingredients) ? cmp.ingredients : []).map((ing, iIdx) => ({
      id: ing.id !== undefined && ing.id !== null ? ing.id : `API-ING-${cIdx + 1}-${iIdx + 1}`,
      serverId: ing.id !== undefined && ing.id !== null ? Number(ing.id) : null,
      stockLogId: ing.stock_log_id !== undefined && ing.stock_log_id !== null ? Number(ing.stock_log_id) : null,
      medicineId: ing.medicine_id !== undefined && ing.medicine_id !== null ? Number(ing.medicine_id) : null,
      code: String(ing.code ?? ''),
      name: String(ing.name ?? 'Obat Racikan'),
      unitId: ing.unit_id !== undefined && ing.unit_id !== null ? Number(ing.unit_id) : null,
      unit: String(ing.unit ?? 'Unit'),
      warehouseId: ing.warehouse_id !== undefined && ing.warehouse_id !== null ? String(ing.warehouse_id) : '',
      warehouseName: String(ing.warehouse_name ?? 'Gudang Utama'),
      availableStock: ing.available_stock !== undefined && ing.available_stock !== null ? Number(ing.available_stock) : null,
      doctorQty: ing.doctor_qty !== undefined && ing.doctor_qty !== null ? Number(ing.doctor_qty) : 0,
      pharmacyQty: ing.pharmacy_qty !== undefined && ing.pharmacy_qty !== null ? Number(ing.pharmacy_qty) : 0,
      qty: ing.qty !== undefined && ing.qty !== null ? Number(ing.qty) : 0,
      price: ing.price === null || ing.price === undefined || ing.price === '' ? null : Number(ing.price),
      subtotal: ing.subtotal === null || ing.subtotal === undefined || ing.subtotal === '' ? null : Number(ing.subtotal),
      notes: String(ing.notes ?? ''),
    })),
  }))

  return {
    id: String(raw.id ?? raw.order_id ?? ''),
    orderId: raw.order_id !== undefined && raw.order_id !== null ? Number(raw.order_id) : null,
    visitId: raw.visit_id !== undefined && raw.visit_id !== null ? Number(raw.visit_id) : null,
    admissionId: raw.admission_id !== undefined && raw.admission_id !== null ? Number(raw.admission_id) : null,
    version: raw.version !== undefined && raw.version !== null ? Number(raw.version) : 1,
    source: 'api',
    statusCode: raw.status_code ?? null,
    prescriptionStatus: mapPharmacyStatusFromApi(raw.status_code, raw.status),
    dispensingStatusCode: raw.dispensing_status_code ?? null,
    dispensingStatus: mapDispensingStatusFromApi(raw.dispensing_status_code, raw.dispensing_status),
    canEdit: Boolean(raw.can_edit),
    canWrite: Boolean(raw.can_write),
    canComplete: Boolean(raw.can_complete),
    canEditDoctor: Boolean(raw.can_edit_doctor),
    isReadOnly: Boolean(raw.is_read_only),
    editBlockReason: String(raw.edit_block_reason ?? ''),
    billingLocked: Boolean(raw.billing_locked),
    hasIntegration: Boolean(raw.has_integration),
    medicalRecordNumber: String(patient.medical_record_number ?? ''),
    patientName: String(patient.name ?? ''),
    gender: String(patient.gender ?? ''),
    birthPlace: String(patient.birth_place ?? ''),
    birthDate: String(patient.birth_date ?? ''),
    address: String(patient.address ?? ''),
    guarantor: String(patient.guarantor ?? ''),
    memberNumber: String(patient.member_number ?? ''),
    sepNumber: String(patient.sep_number ?? ''),
    allergyStatus: String(allergy.status ?? 'unknown'),
    allergyText: String(allergy.text ?? ''),
    clinic: String(header.clinic ?? ''),
    orderDate: String(header.order_date ?? ''),
    orderTime: String(header.order_time ?? ''),
    doctorId: header.doctor_id !== undefined && header.doctor_id !== null ? String(header.doctor_id) : '',
    doctor: String(header.doctor ?? ''),
    pharmacistId: header.pharmacist_id !== undefined && header.pharmacist_id !== null ? String(header.pharmacist_id) : '',
    pharmacistName: String(header.pharmacist_name ?? ''),
    assistantPharmacistId:
      header.assistant_pharmacist_id !== undefined && header.assistant_pharmacist_id !== null
        ? String(header.assistant_pharmacist_id)
        : '',
    assistantPharmacistName: String(header.assistant_pharmacist_name ?? ''),
    totalCalculable: raw.total_calculable !== false,
    totalAmount: raw.grand_total !== undefined && raw.grand_total !== null ? Number(raw.grand_total) : null,
    usageRuleOptions:
      Array.isArray(raw.usage_rule_options) && raw.usage_rule_options.length > 0
        ? raw.usage_rule_options
        : PHARMACY_USAGE_RULES,
    prescriptions,
    compounds,
  }
}

/**
 * Mengubah entri riwayat resep dari server menjadi bentuk UI baca saja.
 *
 * @param {Record<string, any>} raw
 * @returns {Record<string, any>}
 */
export function normalizePharmacyHistoryEntry(raw) {
  const item = raw && typeof raw === 'object' ? raw : {}
  return {
    id: String(item.id ?? item.order_id ?? ''),
    date: String(item.date ?? ''),
    clinic: String(item.clinic ?? ''),
    doctor: String(item.doctor ?? ''),
    status: mapPharmacyStatusFromApi(item.status_code, item.status),
    items: (Array.isArray(item.items) ? item.items : []).map((row) => ({
      name: String(row.name ?? 'Obat Resep'),
      qty: Number(row.qty ?? 0),
      unit: String(row.unit ?? 'Unit'),
      signa: String(row.signa ?? ''),
      usageRule: String(row.usage_rule ?? ''),
    })),
  }
}

/**
 * Mengubah baris `WarehouseStockResource` menjadi opsi katalog obat/stok untuk Form Pemeriksaan Farmasi.
 *
 * @param {Record<string, any>} raw
 * @returns {Record<string, any>}
 */
export function normalizeWarehouseStockOption(raw) {
  const item = raw && typeof raw === 'object' ? raw : {}
  const price =
    item.pos_sale_unit_price !== undefined && item.pos_sale_unit_price !== null
      ? Number(item.pos_sale_unit_price)
      : item.selling_price !== undefined && item.selling_price !== null
        ? Number(item.selling_price)
        : 0

  return {
    id: String(item.id ?? ''),
    stockLogId: Number(item.id ?? 0),
    medicineId: item.medicine_id !== undefined && item.medicine_id !== null ? Number(item.medicine_id) : null,
    code: String(item.medicine_code ?? ''),
    name: String(item.medicine_name ?? 'Obat'),
    unit: String(item.unit ?? 'Tablet'),
    warehouseId: item.warehouse_id !== undefined && item.warehouse_id !== null ? String(item.warehouse_id) : '',
    warehouseName: String(item.warehouse_name ?? ''),
    batchNumber: String(item.batch_number ?? ''),
    expiredDate: item.expired_date ? String(item.expired_date) : '',
    stock: Number(item.available_stock ?? 0),
    price: Number.isFinite(price) && price >= 0 ? Math.round(price) : 0,
    isBpjs: false,
  }
}

/**
 * Menyusun payload permintaan `PUT /examination` dan `POST /complete` hanya dengan ID & input petugas
 * (tidak pernah mengirim harga, subtotal, atau total hitung browser).
 */
export function buildPharmacyExaminationApiPayload({ draft, version = 1, idempotencyKey = '' } = {}) {
  const items = (Array.isArray(draft?.items) ? draft.items : []).map((it) => ({
    id: it.serverId !== undefined && it.serverId !== null ? Number(it.serverId) : /^\d+$/.test(String(it.id ?? '')) ? Number(it.id) : null,
    stock_log_id: Number(it.stockLogId ?? it.stock_log_id ?? 0),
    unit_id: it.unitId !== undefined && it.unitId !== null && Number(it.unitId) > 0 ? Number(it.unitId) : null,
    qty: Math.max(0, Math.floor(Number(it.qty ?? 0) || 0)),
    signa: String(it.signa ?? '').trim(),
    usage_rule: String(it.usageRule ?? '').trim(),
    notes: String(it.notes ?? '').trim(),
    is_chronic: Boolean(it.isChronic),
  }))

  const compounds = (Array.isArray(draft?.compounds) ? draft.compounds : []).map((cmp) => ({
    id: cmp.serverId !== undefined && cmp.serverId !== null ? Number(cmp.serverId) : /^\d+$/.test(String(cmp.id ?? '')) ? Number(cmp.id) : null,
    name: String(cmp.name ?? '').trim(),
    qty: Math.max(0, Math.floor(Number(cmp.qty ?? 0) || 0)),
    signa: String(cmp.signa ?? '').trim(),
    usage_rule: String(cmp.usageRule ?? '').trim(),
    notes: String(cmp.notes ?? '').trim(),
    ingredients: (Array.isArray(cmp.ingredients) ? cmp.ingredients : []).map((ing) => ({
      id: ing.serverId !== undefined && ing.serverId !== null ? Number(ing.serverId) : /^\d+$/.test(String(ing.id ?? '')) ? Number(ing.id) : null,
      stock_log_id: Number(ing.stockLogId ?? ing.stock_log_id ?? 0),
      qty: Math.max(0, Math.floor(Number(ing.qty ?? 0) || 0)),
      notes: String(ing.notes ?? '').trim(),
    })),
  }))

  return {
    expected_version: Number(version) || 1,
    idempotency_key: String(idempotencyKey ?? '').trim() || null,
    doctor_id: draft?.doctorId && /^\d+$/.test(String(draft.doctorId)) ? Number(draft.doctorId) : null,
    pharmacist_id: draft?.pharmacistId && /^\d+$/.test(String(draft.pharmacistId)) ? Number(draft.pharmacistId) : null,
    assistant_pharmacist_id:
      draft?.assistantPharmacistId && /^\d+$/.test(String(draft.assistantPharmacistId))
        ? Number(draft.assistantPharmacistId)
        : null,
    items,
    compounds,
  }
}

/**
 * Mengklasifikasikan error simpan/selesai pemeriksaan API (401, 403, 404, 409 konflik, 422 per-baris, 500).
 */
export function classifyPharmacyMutationError(error, draft = null) {
  const status = error?.response?.status ?? null
  if (!error?.response) {
    return {
      status: null,
      isConflict: false,
      currentVersion: null,
      message: 'Koneksi ke server backend gagal. Periksa jaringan lalu coba lagi.',
      headerErrors: {},
      itemRowErrors: {},
      compoundErrors: {},
      ingredientErrors: {},
    }
  }

  if (status === 401) {
    return {
      status,
      isConflict: false,
      currentVersion: null,
      message: error.response?.data?.message || 'Sesi Anda telah berakhir. Silakan login kembali.',
      headerErrors: {},
      itemRowErrors: {},
      compoundErrors: {},
      ingredientErrors: {},
    }
  }

  if (status === 403) {
    return {
      status,
      isConflict: false,
      currentVersion: null,
      message: error.response?.data?.message || 'Anda tidak memiliki hak akses untuk mengubah atau menyelesaikan pemeriksaan Farmasi.',
      headerErrors: {},
      itemRowErrors: {},
      compoundErrors: {},
      ingredientErrors: {},
    }
  }

  if (status === 404) {
    return {
      status,
      isConflict: false,
      currentVersion: null,
      message: error.response?.data?.message || 'Order resep tidak ditemukan di server.',
      headerErrors: {},
      itemRowErrors: {},
      compoundErrors: {},
      ingredientErrors: {},
    }
  }

  if (status === 409) {
    return {
      status,
      isConflict: true,
      currentVersion: error.response?.data?.current_version ?? null,
      message:
        error.response?.data?.message ||
        'Data pemeriksaan telah diperbarui oleh petugas lain. Muat ulang data terbaru sebelum menyimpan.',
      headerErrors: {},
      itemRowErrors: {},
      compoundErrors: {},
      ingredientErrors: {},
    }
  }

  const normalized = normalizeApiError(error, 'Gagal menyimpan data pemeriksaan resep ke server.')
  const headerErrors = {}
  const itemRowErrors = {}
  const compoundErrors = {}
  const ingredientErrors = {}
  let firstDetailError = ''

  for (const [key, msg] of Object.entries(normalized.fieldErrors || {})) {
    if (!firstDetailError) firstDetailError = msg
    if (key === 'doctor_id') headerErrors.doctorId = msg
    else if (key === 'pharmacist_id') headerErrors.pharmacistId = msg
    else if (key === 'assistant_pharmacist_id') headerErrors.assistantPharmacistId = msg
    else if (/^items\.(\d+)(?:\.|$)/.test(key)) {
      const idx = Number(key.match(/^items\.(\d+)/)[1])
      const target = draft?.items?.[idx]
      const mapKey = target ? String(target.id) : String(idx)
      if (!itemRowErrors[mapKey]) itemRowErrors[mapKey] = msg
    } else if (/^compounds\.(\d+)\.ingredients\.(\d+)(?:\.|$)/.test(key)) {
      const match = key.match(/^compounds\.(\d+)\.ingredients\.(\d+)/)
      const cIdx = Number(match[1])
      const iIdx = Number(match[2])
      const cmp = draft?.compounds?.[cIdx]
      const ing = cmp?.ingredients?.[iIdx]
      if (ing && !ingredientErrors[String(ing.id)]) {
        ingredientErrors[String(ing.id)] = msg
      } else if (cmp && !compoundErrors[String(cmp.id)]) {
        compoundErrors[String(cmp.id)] = msg
      }
    } else if (/^compounds\.(\d+)(?:\.|$)/.test(key)) {
      const cIdx = Number(key.match(/^compounds\.(\d+)/)[1])
      const cmp = draft?.compounds?.[cIdx]
      const mapKey = cmp ? String(cmp.id) : String(cIdx)
      if (!compoundErrors[mapKey]) compoundErrors[mapKey] = msg
    }
  }

  return {
    status,
    isConflict: false,
    currentVersion: null,
    message: firstDetailError || normalized.message,
    headerErrors,
    itemRowErrors,
    compoundErrors,
    ingredientErrors,
  }
}

export const PHARMACY_USAGE_RULES = [
  'Sebelum Makan',
  'Sesudah Makan',
  'Saat Makan',
  'Pagi Hari',
  'Malam Sebelum Tidur',
  'Pemakaian Luar',
]

export const PHARMACY_DOCUMENT_GROUPS = {
  left: ['Informed Consent', 'Nota', 'Buku Obat'],
  right: ['Etiket', 'Resep', 'Copy Resep', 'Resep Obat Kronis'],
}

/**
 * Mengembalikan daftar aksi baris berdasarkan `prescriptionStatus` order.
 * Status `Penyerahan Obat` maupun filter halaman tidak menentukan daftar aksi.
 *
 * @param {Record<string, any>|null|undefined} order
 * @returns {Array<{ key: string, label: string, tone?: 'danger' }>}
 */
export function getPharmacyRowActions(order) {
  if (!order) return []

  const isCompleted = order.prescriptionStatus === PHARMACY_STATUS.SELESAI
  const actions = [
    isCompleted
      ? { key: 'detail', label: 'Detail Pemeriksaan' }
      : { key: 'examine', label: 'Lakukan Pemeriksaan' },
    { key: 'call_queue', label: 'Panggil Antrian Pasien' },
    { key: 'dispense', label: 'Penyerahan Obat' },
  ]

  if (isCompleted) {
    actions.push({ key: 'cancel_complete', label: 'Batal Selesai Farmasi', tone: 'danger' })
  }

  return actions
}

const INDONESIAN_MONTHS = [
  'Januari',
  'Februari',
  'Maret',
  'April',
  'Mei',
  'Juni',
  'Juli',
  'Agustus',
  'September',
  'Oktober',
  'November',
  'Desember',
]

const INDONESIAN_SHORT_MONTHS = [
  'Jan',
  'Feb',
  'Mar',
  'Apr',
  'Mei',
  'Jun',
  'Jul',
  'Agu',
  'Sep',
  'Okt',
  'Nov',
  'Des',
]

/**
 * Mengembalikan tanggal hari ini sesuai waktu lokal browser/aplikasi (`YYYY-MM-DD`).
 *
 * @param {Date} [referenceDate]
 * @returns {string}
 */
export function todayIsoDate(referenceDate = new Date()) {
  const year = referenceDate.getFullYear()
  const month = String(referenceDate.getMonth() + 1).padStart(2, '0')
  const day = String(referenceDate.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

/**
 * Memformat tanggal ISO `YYYY-MM-DD` menjadi format panjang Indonesia, mis. `31 Desember 2026`.
 *
 * @param {string|null|undefined} isoDate
 * @returns {string}
 */
export function formatIndonesianDateLong(isoDate) {
  if (!isoDate) return '—'
  const parts = String(isoDate).slice(0, 10).split('-')
  if (parts.length !== 3) return String(isoDate)
  const [year, monthStr, dayStr] = parts
  const monthIdx = Number(monthStr) - 1
  const monthLabel = INDONESIAN_MONTHS[monthIdx]
  if (!monthLabel) return String(isoDate)
  return `${dayStr.padStart(2, '0')} ${monthLabel} ${year}`
}

/**
 * Memformat tanggal ISO `YYYY-MM-DD` menjadi format ringkas Indonesia, mis. `31 Des 2026`
 * (konsisten dengan tabel Pemeriksaan agar kolom tanggal tetap ringkas).
 *
 * @param {string|null|undefined} isoDate
 * @returns {string}
 */
export function formatIndonesianDateShort(isoDate) {
  if (!isoDate) return '—'
  const parts = String(isoDate).slice(0, 10).split('-')
  if (parts.length !== 3) return String(isoDate)
  const [year, monthStr, dayStr] = parts
  const monthIdx = Number(monthStr) - 1
  const monthLabel = INDONESIAN_SHORT_MONTHS[monthIdx]
  if (!monthLabel) return String(isoDate)
  return `${dayStr.padStart(2, '0')} ${monthLabel} ${year}`
}

/**
 * Memformat tanggal lahir ISO `YYYY-MM-DD` menjadi `DD-MM-YYYY`.
 *
 * @param {string|null|undefined} isoDate
 * @returns {string}
 */
export function formatBirthDateDMY(isoDate) {
  if (!isoDate) return '—'
  const parts = String(isoDate).slice(0, 10).split('-')
  if (parts.length !== 3) return String(isoDate)
  return `${parts[2]}-${parts[1]}-${parts[0]}`
}

/**
 * Memastikan jam tampil dalam format `HH:mm:ss`.
 *
 * @param {string|null|undefined} timeStr
 * @returns {string}
 */
export function formatTimeHMS(timeStr) {
  if (!timeStr) return '00:00:00'
  const clean = String(timeStr).replace(/\s*WIB/i, '').trim()
  if (/^\d{2}:\d{2}$/.test(clean)) return `${clean}:00`
  if (/^\d{2}:\d{2}:\d{2}$/.test(clean)) return clean
  return clean || '00:00:00'
}

/**
 * Menggabungkan tanggal & jam order dalam format standar `YYYY-MM-DD HH:mm:ss`.
 *
 * @param {string|null|undefined} isoDate
 * @param {string|null|undefined} timeStr
 * @returns {string}
 */
export function formatOrderDateTime(isoDate, timeStr) {
  if (!isoDate) return '—'
  return `${String(isoDate).slice(0, 10)} ${formatTimeHMS(timeStr)}`
}

/**
 * Mengembalikan stempel waktu lokal saat ini dalam format `YYYY-MM-DD HH:mm:ss`.
 *
 * @param {Date} [referenceDate]
 * @returns {string}
 */
export function formatLocalDateTimeNow(referenceDate = new Date()) {
  const datePart = todayIsoDate(referenceDate)
  const hours = String(referenceDate.getHours()).padStart(2, '0')
  const minutes = String(referenceDate.getMinutes()).padStart(2, '0')
  const seconds = String(referenceDate.getSeconds()).padStart(2, '0')
  return `${datePart} ${hours}:${minutes}:${seconds}`
}

/**
 * Mencocokkan pengguna simulasi yang sedang login ke daftar petugas penyerahan obat
 * hanya apabila terdapat relasi terverifikasi (ID pegawai/user/username).
 * Jika tidak cocok, mengembalikan string kosong.
 *
 * @param {Record<string, any>|null|undefined} user
 * @param {Array<Record<string, any>>} dispensingStaffList
 * @returns {string}
 */
export function resolveMatchedDispensingStaffId(user, dispensingStaffList = []) {
  if (!user || !Array.isArray(dispensingStaffList) || dispensingStaffList.length === 0) {
    return ''
  }

  const employeeId = user.employee_id ?? user.pegawai_id ?? user.id_pegawai ?? null
  const userId = user.id ?? null
  const username = user.username ? String(user.username).trim().toLowerCase() : ''

  const matched = dispensingStaffList.find((staff) => {
    if (!staff) return false
    if (employeeId !== null && staff.employeeId && String(staff.employeeId) === String(employeeId)) {
      return true
    }
    if (userId !== null && staff.userId !== null && staff.userId !== undefined && String(staff.userId) === String(userId)) {
      return true
    }
    if (username && staff.username && String(staff.username).trim().toLowerCase() === username) {
      return true
    }
    return false
  })

  return matched ? String(matched.id) : ''
}

/**
 * Nilai waktu numerik (epoch ms lokal) untuk pengurutan kronologis yang akurat.
 *
 * @param {string|null|undefined} isoDate
 * @param {string|null|undefined} timeStr
 * @returns {number}
 */
export function toDateTimeTimestamp(isoDate, timeStr) {
  if (!isoDate) return 0
  const datePart = String(isoDate).slice(0, 10)
  const timePart = formatTimeHMS(timeStr)
  const timestamp = new Date(`${datePart}T${timePart}`).getTime()
  return Number.isFinite(timestamp) ? timestamp : 0
}

/**
 * Menghitung angka kuantitas aman (>= 0, 0 bila kosong/tidak valid) dan validitasnya.
 *
 * @param {unknown} rawQty
 * @returns {number}
 */
export function sanitizeQuantity(rawQty) {
  if (rawQty === '' || rawQty === null || rawQty === undefined) return 0
  const num = Number(rawQty)
  if (!Number.isFinite(num) || num < 0) return 0
  return Math.floor(num)
}

/**
 * Memastikan input numerik jumlah tidak bernilai negatif maupun NaN.
 *
 * @param {unknown} rawQty
 * @returns {boolean}
 */
export function isValidQuantityInput(rawQty) {
  if (rawQty === '' || rawQty === null || rawQty === undefined) return false
  const num = Number(rawQty)
  return Number.isFinite(num) && num >= 0
}

/**
 * Subtotal item satuan / bahan = jumlah × harga satuan (selalu angka non-NaN).
 *
 * @param {unknown} qty
 * @param {unknown} price
 * @returns {number}
 */
export function computeItemSubtotal(qty, price) {
  const safeQty = sanitizeQuantity(qty)
  const safePrice = Number(price)
  if (!Number.isFinite(safePrice) || safePrice < 0) return 0
  return Math.round(safeQty * safePrice)
}

/**
 * Mengembalikan subtotal item: memakai `subtotal` tersimpan bila ada, atau `qty * price`.
 * Membedakan `0` dari nilai kosong (`null`/`undefined`) agar data harga hilang tidak dianggap Rp 0.
 *
 * @param {Record<string, any>} item
 * @returns {number|null}
 */
export function resolveItemSubtotal(item) {
  if (!item) return 0
  if (item.subtotal !== undefined && item.subtotal !== null && item.subtotal !== '') {
    const stored = Number(item.subtotal)
    if (Number.isFinite(stored) && stored >= 0) return Math.round(stored)
  }
  const hasPrice =
    item.price !== undefined && item.price !== null && item.price !== '' && Number.isFinite(Number(item.price))
  if (hasPrice) {
    return computeItemSubtotal(item.qty, item.price)
  }
  if (sanitizeQuantity(item.qty) === 0) return 0
  return null
}

/**
 * Mengikuti pola `ExaminationTabOrderResep.vue`: jumlah kebutuhan satu racikan
 * dihitung dari total seluruh subtotal bahan (`jumlah bahan × harga satuan`).
 *
 * @param {Array<{ qty?: unknown, price?: unknown, subtotal?: unknown }>} ingredients
 * @returns {number|null}
 */
export function resolveCompoundPriceFromIngredients(ingredients = []) {
  if (!Array.isArray(ingredients) || ingredients.length === 0) return 0
  let total = 0
  for (const ing of ingredients) {
    const sub = resolveItemSubtotal(ing)
    if (sub === null) return null
    total += sub
  }
  return total
}

export function computeCompoundPriceFromIngredients(ingredients = []) {
  if (!Array.isArray(ingredients)) return 0
  return ingredients.reduce(
    (sum, ing) => sum + computeItemSubtotal(ing?.qty, ing?.price),
    0,
  )
}

/**
 * Menghitung total order beserta status apakah seluruh harga komponen tersedia (`calculable`).
 * Menggunakan harga/subtotal yang tersimpan pada order, bukan harga katalog terkini.
 *
 * @param {Array<Record<string, any>>} items
 * @param {Array<Record<string, any>>} compounds
 * @param {unknown} [storedTotalAmount]
 * @returns {{ calculable: boolean, total: number }}
 */
export function computeOrderTotalState(items = [], compounds = [], storedTotalAmount = null) {
  let missingPrice = false
  let singleSum = 0

  for (const item of Array.isArray(items) ? items : []) {
    const sub = resolveItemSubtotal(item)
    if (sub === null) {
      missingPrice = true
    } else {
      singleSum += sub
    }
  }

  let compoundSum = 0
  for (const cmp of Array.isArray(compounds) ? compounds : []) {
    if (cmp?.totalPrice !== undefined && cmp?.totalPrice !== null && cmp?.totalPrice !== '' && Number.isFinite(Number(cmp.totalPrice))) {
      compoundSum += Math.round(Number(cmp.totalPrice))
    } else {
      const resolvedCmp = resolveCompoundPriceFromIngredients(cmp?.ingredients)
      if (resolvedCmp === null) {
        missingPrice = true
      } else {
        compoundSum += resolvedCmp
      }
    }
  }

  if (missingPrice) {
    if (storedTotalAmount !== undefined && storedTotalAmount !== null && storedTotalAmount !== '' && Number.isFinite(Number(storedTotalAmount))) {
      return { calculable: true, total: Math.round(Number(storedTotalAmount)) }
    }
    return { calculable: false, total: singleSum + compoundSum }
  }

  return { calculable: true, total: singleSum + compoundSum }
}

/**
 * Total seluruh order aktif: jumlah subtotal obat satuan + harga racikan (masing-masing racikan
 * dihitung satu kali; bahan tidak dihitung ganda).
 *
 * @param {Array<{ qty?: unknown, price?: unknown, subtotal?: unknown }>} items
 * @param {Array<{ ingredients?: Array<any>, totalPrice?: unknown }>} compounds
 * @returns {number}
 */
export function computeOrderGrandTotal(items = [], compounds = []) {
  return computeOrderTotalState(items, compounds).total
}

/**
 * Mengelompokkan item obat satuan berdasarkan `orderDate` beserta total per kelompok tanggal.
 *
 * @param {Array<Record<string, any>>} items
 * @param {string} [fallbackDate]
 * @returns {Array<{ date: string, label: string, total: number|null, items: Array<Record<string, any>> }>}
 */
export function groupItemsByOrderDate(items = [], fallbackDate = '') {
  const groupsMap = new Map()

  for (const item of Array.isArray(items) ? items : []) {
    const dateKey = String(item?.orderDate || fallbackDate || '').slice(0, 10) || 'tanpa-tanggal'
    if (!groupsMap.has(dateKey)) {
      groupsMap.set(dateKey, {
        date: dateKey,
        label: dateKey === 'tanpa-tanggal' ? 'Tanggal Tidak Tercatat' : formatIndonesianDateLong(dateKey),
        total: 0,
        missingPrice: false,
        items: [],
      })
    }
    const group = groupsMap.get(dateKey)
    group.items.push(item)
    const sub = resolveItemSubtotal(item)
    if (sub === null) {
      group.missingPrice = true
    } else {
      group.total += sub
    }
  }

  return Array.from(groupsMap.values()).map(({ missingPrice, ...rest }) => ({
    ...rest,
    total: missingPrice ? null : rest.total,
  }))
}

/**
 * Salinan mendalam data order simulasi agar perubahan draf tidak memutasi sumber langsung.
 *
 * @template T
 * @param {T} value
 * @returns {T}
 */
export function clonePharmacyData(value) {
  return JSON.parse(JSON.stringify(value))
}

/**
 * Menentukan tone token warna BigSIRS untuk badge Status Resep.
 *
 * @param {string} status
 * @returns {'success'|'warning'|'primary'|'neutral'}
 */
export function getPharmacyStatusTone(status) {
  if (status === PHARMACY_STATUS.SELESAI) return 'success'
  if (status === PHARMACY_STATUS.PROSES) return 'primary'
  if (status === PHARMACY_STATUS.MENUNGGU_BAYAR) return 'warning'
  if (status === PHARMACY_STATUS.ORDER) return 'info'
  return 'neutral'
}

/**
 * Kelas CSS badge berbasis token BigSIRS (`tokens.css`) yang kontras dan mudah dibedakan.
 *
 * @param {'success'|'warning'|'primary'|'info'|'neutral'} tone
 * @returns {string}
 */
export function getPharmacyBadgeClass(tone) {
  switch (tone) {
    case 'success':
      return 'border border-success/25 bg-success-subtle text-success-strong'
    case 'warning':
      return 'border border-warning/30 bg-warning-subtle text-warning-strong'
    case 'primary':
      return 'border border-primary/25 bg-primary-subtle text-primary-strong'
    case 'info':
      return 'border border-line-strong bg-surface text-primary'
    default:
      return 'border border-line bg-canvas text-fg-muted'
  }
}

/**
 * Menyaring daftar order resep berdasarkan kata kunci identitas pasien, rentang tanggal admisi,
 * status resep, dan poliklinik pengirim.
 *
 * @param {Array<Record<string, any>>} orders
 * @param {{ search?: string, startDate?: string, endDate?: string, status?: string, polyclinic?: string }} filters
 * @returns {Array<Record<string, any>>}
 */
export function filterPharmacyOrders(orders, filters = {}) {
  const query = String(filters.search ?? '').trim().toLowerCase()
  const compactQuery = query.replace(/[\s-]/g, '')
  const startTs = filters.startDate ? toDateTimeTimestamp(filters.startDate, '00:00:00') : null
  const endTs = filters.endDate ? toDateTimeTimestamp(filters.endDate, '23:59:59') : null
  const statusFilter = String(filters.status ?? 'Semua Status')
  const polyclinicFilter = String(filters.polyclinic ?? 'Semua Klinik')

  return orders.filter((item) => {
    if (query) {
      const name = String(item.patientName ?? '').toLowerCase()
      const rm = String(item.medicalRecordNumber ?? '').toLowerCase()
      const compactRm = rm.replace(/[\s-]/g, '')
      const nik = String(item.nik ?? '').toLowerCase()
      const matchedIdentity =
        name.includes(query) ||
        rm.includes(query) ||
        (compactQuery !== '' && compactRm.includes(compactQuery)) ||
        nik.includes(query)
      if (!matchedIdentity) return false
    }

    if (startTs !== null || endTs !== null) {
      const admTs = toDateTimeTimestamp(item.admissionDate, item.admissionTime)
      if (startTs !== null && admTs < startTs) return false
      if (endTs !== null && admTs > endTs) return false
    }

    if (statusFilter && statusFilter !== 'Semua Status') {
      if (item.prescriptionStatus !== statusFilter) return false
    }

    if (polyclinicFilter && polyclinicFilter !== 'Semua Klinik') {
      if (item.clinic !== polyclinicFilter) return false
    }

    return true
  })
}

/**
 * Mengurutkan order resep sebelum paginasi.
 * Kolom waktu diurutkan dari nilai tanggal + jam, bukan teks tanggal Indonesia.
 *
 * @param {Array<Record<string, any>>} orders
 * @param {string} sortKey
 * @param {'asc'|'desc'} sortDirection
 * @returns {Array<Record<string, any>>}
 */
export function sortPharmacyOrders(orders, sortKey = 'orderAt', sortDirection = 'desc') {
  const dir = sortDirection === 'asc' ? 1 : -1

  return [...orders].sort((a, b) => {
    if (sortKey === 'admissionAt') {
      const diff =
        toDateTimeTimestamp(a.admissionDate, a.admissionTime) -
        toDateTimeTimestamp(b.admissionDate, b.admissionTime)
      if (diff !== 0) return diff * dir
    } else if (sortKey === 'orderAt') {
      const diff =
        toDateTimeTimestamp(a.orderDate, a.orderTime) -
        toDateTimeTimestamp(b.orderDate, b.orderTime)
      if (diff !== 0) return diff * dir
    } else if (sortKey === 'queueNumber') {
      const qa = String(a.queueNumber ?? '').trim()
      const qb = String(b.queueNumber ?? '').trim()
      if (!qa && !qb) return 0
      if (!qa) return 1
      if (!qb) return -1
      const diff = qa.localeCompare(qb, 'id', { numeric: true, sensitivity: 'base' })
      if (diff !== 0) return diff * dir
    } else {
      const va = String(a[sortKey] ?? '').trim()
      const vb = String(b[sortKey] ?? '').trim()
      if (!va && !vb) return 0
      if (!va) return 1
      if (!vb) return -1
      const diff = va.localeCompare(vb, 'id', { sensitivity: 'base' })
      if (diff !== 0) return diff * dir
    }

    return String(a.id).localeCompare(String(b.id)) * dir
  })
}

/**
 * Mengubah payload `PharmacyDispensingResource` menjadi struktur konsisten untuk modal Penyerahan Obat.
 * Mempertahankan nilai historis (`dispensedAt = null` -> tampil `'—'`, bukan waktu buka modal).
 *
 * @param {any} payload
 * @param {Record<string, any>|null} [fallbackOrder]
 * @returns {Record<string, any>|null}
 */
export function normalizePharmacyDispensingDetail(payload, fallbackOrder = null) {
  const raw = payload?.data && typeof payload.data === 'object' ? payload.data : payload
  if (!raw || typeof raw !== 'object') {
    return fallbackOrder ? { ...fallbackOrder } : null
  }

  const orderId = raw.order_id ?? raw.id ?? fallbackOrder?.orderId ?? fallbackOrder?.id
  const patientName =
    raw.patient_name !== undefined && raw.patient_name !== null && String(raw.patient_name).trim() !== ''
      ? String(raw.patient_name)
      : String(fallbackOrder?.patientName ?? '')
  const mrn =
    raw.medical_record_number !== undefined && raw.medical_record_number !== null
      ? String(raw.medical_record_number)
      : String(fallbackOrder?.medicalRecordNumber ?? '')

  return {
    ...fallbackOrder,
    id: String(orderId ?? ''),
    orderId: orderId !== undefined && orderId !== null && /^\d+$/.test(String(orderId)) ? Number(orderId) : null,
    visitId: raw.visit_id !== undefined && raw.visit_id !== null ? Number(raw.visit_id) : fallbackOrder?.visitId ?? null,
    version: raw.version !== undefined && raw.version !== null ? Number(raw.version) : 1,
    source: 'api',
    patientName,
    medicalRecordNumber: mrn,
    statusCode: raw.status_code ?? fallbackOrder?.statusCode ?? null,
    prescriptionStatus: mapPharmacyStatusFromApi(raw.status_code, raw.status ?? fallbackOrder?.prescriptionStatus),
    dispensingStatusCode: raw.dispensing_status_code ?? fallbackOrder?.dispensingStatusCode ?? null,
    dispensingStatus: mapDispensingStatusFromApi(
      raw.dispensing_status_code,
      raw.dispensing_status ?? fallbackOrder?.dispensingStatus,
    ),
    dispensingStaffId:
      raw.dispensing_staff_id !== undefined && raw.dispensing_staff_id !== null
        ? String(raw.dispensing_staff_id)
        : '',
    dispensingStaffName:
      raw.dispensing_staff_name !== undefined && raw.dispensing_staff_name !== null
        ? String(raw.dispensing_staff_name)
        : '',
    dispensedAt: raw.dispensed_at ? String(raw.dispensed_at) : null,
    canDispense: raw.can_dispense === true,
    canWrite: raw.can_write !== false,
    blockedReason: raw.blocked_reason ? String(raw.blocked_reason) : '',
  }
}

/**
 * Mengubah respons lookup petugas penyerahan obat (`EmployeeOptionResource`) menjadi opsi dropdown.
 *
 * @param {any} payload
 * @returns {Array<{ id: string, employeeId: number, name: string, role: string, code: string }>}
 */
export function normalizeDispensingStaffOptions(payload) {
  const rows = Array.isArray(payload)
    ? payload
    : Array.isArray(payload?.data)
      ? payload.data
      : []

  const seen = new Set()
  const list = []

  for (const row of rows) {
    const id = Number(row?.id ?? 0)
    const name = String(row?.name ?? row?.nama ?? '').trim()
    if (!Number.isFinite(id) || id <= 0 || !name || seen.has(id)) continue
    seen.add(id)
    list.push({
      id: String(id),
      employeeId: id,
      name,
      role: String(row?.position?.name ?? row?.profession ?? '').trim(),
      code: String(row?.code ?? '').trim(),
    })
  }

  return list
}

/**
 * Mengklasifikasikan error API Penyerahan Obat (`GET /dispensing` & `POST /dispense`).
 * Membedakan kegagalan jaringan/timeout, 401, 403, 404, 409 konflik/sudah diserahkan, dan 422.
 *
 * @param {any} error
 * @param {Record<string, any>|null} [fallbackOrder]
 */
export function classifyPharmacyDispensingError(error, fallbackOrder = null) {
  const status = error?.response?.status ?? null
  if (!error?.response) {
    return {
      status: null,
      isNetworkError: true,
      isConflict: false,
      alreadyDispensed: false,
      latestOrder: null,
      fieldError: '',
      message:
        'Permintaan ke server gagal atau melebihi batas waktu. Periksa status terbaru sebelum mengirim ulang agar tidak tercatat ganda.',
    }
  }

  if (status === 401) {
    return {
      status,
      isNetworkError: false,
      isConflict: false,
      alreadyDispensed: false,
      latestOrder: null,
      fieldError: '',
      message: error.response?.data?.message || 'Sesi Anda telah berakhir. Silakan login kembali.',
    }
  }

  if (status === 403) {
    return {
      status,
      isNetworkError: false,
      isConflict: false,
      alreadyDispensed: false,
      latestOrder: null,
      fieldError: '',
      message: error.response?.data?.message || 'Anda tidak memiliki hak akses untuk mencatat penyerahan obat.',
    }
  }

  if (status === 404) {
    return {
      status,
      isNetworkError: false,
      isConflict: false,
      alreadyDispensed: false,
      latestOrder: null,
      fieldError: '',
      message: error.response?.data?.message || 'Order resep tidak ditemukan atau sudah tidak aktif.',
    }
  }

  if (status === 409) {
    const rawLatest = error.response?.data?.data ?? null
    const latestOrder = rawLatest ? normalizePharmacyDispensingDetail(rawLatest, fallbackOrder) : null
    const alreadyDispensed =
      latestOrder?.dispensingStatus === DISPENSING_STATUS.SUDAH_DISERAHKAN

    return {
      status,
      isNetworkError: false,
      isConflict: true,
      alreadyDispensed,
      latestOrder,
      fieldError: '',
      message:
        error.response?.data?.message ||
        'Data penyerahan obat telah diperbarui oleh petugas lain. Data terbaru telah dimuat.',
    }
  }

  const normalized = normalizeApiError(error, 'Gagal menyimpan penyerahan obat ke server.')
  const staffFieldErr = normalized.fieldErrors?.staff_id || ''

  return {
    status,
    isNetworkError: false,
    isConflict: false,
    alreadyDispensed: false,
    latestOrder: null,
    fieldError: staffFieldErr,
    message: staffFieldErr || normalized.message,
  }
}
