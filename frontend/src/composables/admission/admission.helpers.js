import { normalizeApiError } from '@/utils/http-error'
import { isAbortOrCancelError } from '@/composables/registration/patient.helpers'

export { isAbortOrCancelError }

export const ADMISSION_PER_PAGE_OPTIONS = [10, 25, 50, 100]

export const ADMISSION_CASE_TYPE_OPTIONS = [
  { value: 'pemeriksaan kasus baru', label: 'Pemeriksaan Kasus Baru' },
  { value: 'perawatan lanjutan', label: 'Perawatan Lanjutan' },
  { value: 'riwayat penyakit kronis/akut', label: 'Riwayat Penyakit Kronis/Akut' },
  { value: 'kontrol ulang', label: 'Kontrol Ulang' },
  { value: 'konsultasi', label: 'Konsultasi' },
]

export const ADMISSION_VISIT_TYPE_OPTIONS = [
  { value: 'rawat-jalan', label: 'Rawat Jalan' },
  { value: 'igd', label: 'IGD' },
]

const pad2 = (n) => String(n).padStart(2, '0')

export function formatNowDateTimeDisplay(now = new Date()) {
  const d = now instanceof Date && !Number.isNaN(now.getTime()) ? now : new Date()
  return `${pad2(d.getDate())}-${pad2(d.getMonth() + 1)}-${d.getFullYear()} ${pad2(d.getHours())}:${pad2(d.getMinutes())}:${pad2(d.getSeconds())}`
}

export function formatApiDateTimeToDisplay(val, fallback = new Date()) {
  if (!val) return formatNowDateTimeDisplay(fallback)
  const raw = String(val).trim()

  const dmyMatch = raw.match(/^(\d{2})-(\d{2})-(\d{4})(?:[T\s](\d{2}):(\d{2})(?::(\d{2}))?)?$/)
  if (dmyMatch) {
    return `${dmyMatch[1]}-${dmyMatch[2]}-${dmyMatch[3]} ${dmyMatch[4] || '00'}:${dmyMatch[5] || '00'}:${dmyMatch[6] || '00'}`
  }

  const isoMatch = raw.match(/^(\d{4})-(\d{2})-(\d{2})(?:[T\s](\d{2}):(\d{2})(?::(\d{2}))?)?/)
  if (isoMatch) {
    return `${isoMatch[3]}-${isoMatch[2]}-${isoMatch[1]} ${isoMatch[4] || '00'}:${isoMatch[5] || '00'}:${isoMatch[6] || '00'}`
  }

  return raw
}

export function splitAdmissionDateTimeToApi(datetimeStr, fallback = new Date()) {
  const raw = String(datetimeStr || '').trim()
  const dmyMatch = raw.match(/^(\d{2})-(\d{2})-(\d{4})(?:[T\s](\d{2}):(\d{2})(?::(\d{2}))?)?$/)
  if (dmyMatch) {
    return {
      admission_date: `${dmyMatch[3]}-${dmyMatch[2]}-${dmyMatch[1]}`,
      admission_time: `${dmyMatch[4] || '00'}:${dmyMatch[5] || '00'}:${dmyMatch[6] || '00'}`,
    }
  }

  const isoMatch = raw.match(/^(\d{4})-(\d{2})-(\d{2})(?:[T\s](\d{2}):(\d{2})(?::(\d{2}))?)?/)
  if (isoMatch) {
    return {
      admission_date: `${isoMatch[1]}-${isoMatch[2]}-${isoMatch[3]}`,
      admission_time: `${isoMatch[4] || '00'}:${isoMatch[5] || '00'}:${isoMatch[6] || '00'}`,
    }
  }

  const d = fallback instanceof Date && !Number.isNaN(fallback.getTime()) ? fallback : new Date()
  return {
    admission_date: `${d.getFullYear()}-${pad2(d.getMonth() + 1)}-${pad2(d.getDate())}`,
    admission_time: `${pad2(d.getHours())}:${pad2(d.getMinutes())}:${pad2(d.getSeconds())}`,
  }
}

export function isSelfPayGuarantor(guarantor) {
  if (!guarantor) return false
  if (typeof guarantor === 'object') {
    if (String(guarantor.type || '').toUpperCase() === 'UMUM') return true
    return /umum|mandiri|pribadi/i.test(`${guarantor.code || ''} ${guarantor.name || ''} ${guarantor.jenis_asuransi || ''}`)
  }
  return /umum|mandiri|pribadi/i.test(String(guarantor))
}

export function isBpjsGuarantor(guarantor) {
  if (!guarantor) return false
  if (typeof guarantor === 'object') {
    if (String(guarantor.type || '').toUpperCase() === 'BPJS') return true
    return /bpjs|jkn/i.test(`${guarantor.code || ''} ${guarantor.name || ''} ${guarantor.jenis_asuransi || ''}`)
  }
  return /bpjs|jkn/i.test(String(guarantor))
}

export function findMatchingGuarantor(list = [], { id = null, name = null } = {}) {
  const items = Array.isArray(list) ? list : []
  if (id !== null && id !== undefined && String(id) !== '') {
    const byId = items.find((g) => String(g.id) === String(id))
    if (byId) return byId
  }
  if (name) {
    const lower = String(name).trim().toLowerCase()
    const byName = items.find((g) => String(g.name || g.jenis_asuransi || '').trim().toLowerCase() === lower)
    if (byName) return byName
  }
  return null
}

export function resolveDefaultGuarantorId(patient, guarantors) {
  const list = Array.isArray(guarantors) ? guarantors : []
  const matched = findMatchingGuarantor(list, {
    id: patient?.guarantor_id ?? patient?.guarantor?.id,
    name: typeof patient?.guarantor === 'string' ? patient.guarantor : patient?.guarantor?.name,
  })
  if (matched) return String(matched.id)
  const selfPay = list.find((g) => isSelfPayGuarantor(g))
  if (selfPay) return String(selfPay.id)
  return list[0] ? String(list[0].id) : ''
}

export function isDatangSendiriReferral(referralOrName) {
  if (!referralOrName) return true
  const text =
    typeof referralOrName === 'object'
      ? `${referralOrName.code || ''} ${referralOrName.name || ''}`
      : String(referralOrName)
  return /datang sendiri|\bds\b|self/i.test(text.trim())
}

export function filterRawatJalanPolyclinics(list) {
  if (!Array.isArray(list)) return []
  return list.filter((p) => {
    if (!p || p.is_active === false || String(p.status ?? '1') === '0') return false
    const st = String(p.service_type || p.service_type?.name || '').toLowerCase()
    if (!st) return true
    return st === 'rawat-jalan' || st.includes('rawat jalan') || st.includes('poli')
  })
}

export function interpretDoctorLookupResult(collection) {
  const list = Array.isArray(collection) ? collection : []
  const meta = collection?.meta || {}

  if (list.length > 0) {
    return { state: 'ready', doctors: list, placeholder: 'Pilih Dokter' }
  }
  if (meta.has_assigned_doctors === false || meta.total_assigned_doctors === 0) {
    return { state: 'condition_a', doctors: [], placeholder: 'Belum Ada Dokter Terdaftar' }
  }
  return { state: 'condition_b', doctors: [], placeholder: 'Tidak Ada Dokter Tersedia' }
}

export function extractUnpaidBillingInfo(record) {
  if (!record || typeof record !== 'object') {
    return { blocked: false, message: '' }
  }
  const hasUnpaid = Boolean(record.has_unpaid_bills || record.has_outstanding_billing)
  const message =
    record.unpaid_billing_message ||
    (hasUnpaid
      ? 'Pasien ini belum lunas pembayaran. Silahkan lakukan pembayaran di Billing. Atau silahkan hubungi petugas jika mengalami kesulitan.'
      : '')
  return { blocked: hasUnpaid, message }
}

export function normalizeAdmissionRecord(adm = {}) {
  const patientObj = adm.patient || null
  const polyclinicName =
    typeof adm.polyclinic === 'string'
      ? adm.polyclinic
      : adm.polyclinic_name || adm.polyclinic?.name || '—'
  const doctorName =
    typeof adm.doctor === 'string'
      ? adm.doctor
      : adm.doctor_name || adm.doctor?.name || '—'
  const guarantorName =
    adm.guarantor_name ||
    adm.guarantor_type ||
    (typeof adm.guarantor === 'string' ? adm.guarantor : adm.guarantor?.name) ||
    'UMUM'

  return {
    ...adm,
    id: adm.id,
    admission_number: adm.admission_number || '',
    visit_id: adm.visit_id || null,
    patient_id: adm.patient_id ?? patientObj?.id ?? null,
    queue_number: adm.queue_number || '—',
    admission_date: adm.admission_date || '—',
    admission_time: adm.admission_time || '—',
    patient_name: adm.patient_name || patientObj?.name || '—',
    medical_record_number: adm.medical_record_number || patientObj?.medical_record_number || '—',
    nik: adm.nik || patientObj?.nik || '',
    nik_masked: adm.nik_masked || patientObj?.nik_masked || '',
    gender: adm.gender || patientObj?.gender || '—',
    birth_date: adm.birth_date || patientObj?.birth_date || '',
    phone: adm.phone || patientObj?.phone || '—',
    address: adm.address || patientObj?.address || '—',
    polyclinic_id: adm.polyclinic_id ?? adm.polyclinic?.id ?? null,
    polyclinic: polyclinicName,
    doctor_id: adm.doctor_id ?? adm.doctor?.id ?? null,
    doctor: doctorName,
    guarantor_id: adm.guarantor_id ?? adm.guarantor?.id ?? null,
    guarantor_type: guarantorName,
    guarantor_name: guarantorName,
    insurance_number: adm.insurance_number || '',
    notes: adm.notes || '',
    case_type: adm.case_type || 'pemeriksaan kasus baru',
    visit_type: adm.visit_type || 'rawat-jalan',
    referral_source_id: adm.referral_source_id ?? adm.referral_source?.id ?? '',
    referral_name: adm.referral_name || '',
    kode_booking: adm.kode_booking || '',
    status: adm.status || 'Menunggu',
    can_change_clinic: adm.can_change_clinic !== false,
    cannot_change_reason: adm.cannot_change_reason || '',
    is_service_locked: Boolean(adm.is_service_locked),
    can_cancel: adm.can_cancel !== false,
    emergency_contact: adm.emergency_contact || {},
  }
}

export function classifyAdmissionApiError(
  error,
  fallbackMessage = 'Terjadi kesalahan saat memanggil server.',
) {
  if (!error?.response) {
    if (error?.message && error.message.includes('ID admisi')) return error.message
    return 'Tidak dapat terhubung ke server. Periksa koneksi jaringan Anda.'
  }

  const status = error.response.status
  if (status === 401 || status === 403) {
    return (
      error.response?.data?.message ||
      'Sesi berakhir atau grup aktif tidak memiliki akses modul Admisi.'
    )
  }
  if (status === 404) {
    return error.response?.data?.message || 'Data admisi tidak ditemukan di server.'
  }

  const normalized = normalizeApiError(error, fallbackMessage)
  if (normalized.isValidation) {
    const firstMsg = Object.values(normalized.fieldErrors)[0]
    return firstMsg || normalized.message || 'Validasi gagal pada isian formulir.'
  }
  return normalized.message || error.message || fallbackMessage
}

export function extractAdmissionFormErrors(
  error,
  fallbackMessage = 'Periksa kembali isian formulir admisi.',
) {
  const normalized = normalizeApiError(error, fallbackMessage)
  const raw = normalized.fieldErrors || {}
  const fieldErrors = { ...raw }

  if (raw.polyclinic_id) fieldErrors.polyclinic = raw.polyclinic_id
  if (raw.doctor_id) fieldErrors.doctor = raw.doctor_id
  if (raw.guarantor_id) fieldErrors.guarantor = raw.guarantor_id
  if (raw.admission_date || raw.admission_time) {
    fieldErrors.admission_datetime = raw.admission_date || raw.admission_time
  }
  if (raw['emergency_contact.name']) fieldErrors.family_name = raw['emergency_contact.name']
  if (raw['emergency_contact.relationship']) {
    fieldErrors.family_relationship = raw['emergency_contact.relationship']
  }
  if (raw['emergency_contact.phone']) fieldErrors.family_phone = raw['emergency_contact.phone']
  if (raw['emergency_contact.address']) fieldErrors.family_address = raw['emergency_contact.address']

  return {
    status: normalized.status,
    message: classifyAdmissionApiError(error, fallbackMessage),
    fieldErrors,
    isValidation: normalized.isValidation,
  }
}

export function generateAdmissionIdempotencyKey() {
  if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
    return `adm_${crypto.randomUUID()}`
  }
  return `adm_${Date.now()}_${Math.random().toString(36).slice(2, 10)}`
}
