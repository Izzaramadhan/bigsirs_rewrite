import { normalizeApiError } from '@/utils/http-error'

export const PATIENT_SEARCH_PER_PAGE = 15

export const PATIENT_GENDER_OPTIONS = [
  { value: 'L', label: 'LAKI-LAKI' },
  { value: 'P', label: 'PEREMPUAN' },
]

export const PATIENT_NATIONALITY_OPTIONS = [
  { value: 'WNI', label: 'WNI' },
  { value: 'WNA', label: 'WNA' },
]

export const PATIENT_BLOOD_TYPE_OPTIONS = [
  { value: 'A', label: 'A' },
  { value: 'B', label: 'B' },
  { value: 'AB', label: 'AB' },
  { value: 'O', label: 'O' },
  { value: '-', label: '- (Belum Tahu)' },
]

export const PATIENT_RELIGION_OPTIONS = [
  'ISLAM',
  'KRISTEN',
  'KATOLIK',
  'HINDU',
  'BUDHA',
  'KHONG HUCU',
]

export const PATIENT_MARITAL_STATUS_OPTIONS = [
  'BELUM KAWIN',
  'KAWIN',
  'CERAI HIDUP',
  'CERAI MATI',
  'DUDA',
  'JANDA',
]

export const EMERGENCY_RELATIONSHIP_OPTIONS = [
  'Suami',
  'Istri',
  'Orang Tua (Ayah/Ibu)',
  'Anak',
  'Saudara Kandung',
  'Keluarga / Kerabat',
  'Wali',
]

export const PATIENT_CATEGORY_OPTIONS = [
  { value: 'pasien_rs', label: 'PASIEN' },
  { value: 'pasien_luar', label: 'PASIEN LUAR' },
]

export function isAbortOrCancelError(error) {
  if (!error || typeof error !== 'object') return false
  return (
    error.name === 'AbortError' ||
    error.name === 'CanceledError' ||
    error.code === 'ERR_CANCELED' ||
    error.message === 'canceled'
  )
}

export function classifyPatientApiError(error, fallbackMessage = 'Terjadi kesalahan saat menghubungi server.') {
  const status = error?.response?.status
  if (!error?.response) {
    return 'Tidak dapat terhubung ke server. Periksa koneksi jaringan Anda.'
  }
  if (status === 401 || status === 403) {
    return error.response?.data?.message || 'Sesi berakhir atau grup aktif tidak memiliki akses modul Pendaftaran.'
  }
  if (status === 404) {
    return error.response?.data?.message || 'Data pasien tidak ditemukan.'
  }
  const normalized = normalizeApiError(error, fallbackMessage)
  if (normalized.isValidation) {
    const firstFieldMsg = Object.values(normalized.fieldErrors)[0]
    return firstFieldMsg || normalized.message || 'Data permintaan tidak valid.'
  }
  return normalized.message || fallbackMessage
}

export function extractPatientFormErrors(error, fallbackMessage = 'Periksa kembali data pasien yang diisi.') {
  const normalized = normalizeApiError(error, fallbackMessage)
  const raw = normalized.fieldErrors || {}
  const fieldErrors = { ...raw }

  if (raw['emergency_contact.name']) fieldErrors.emergency_contact_name = raw['emergency_contact.name']
  if (raw['emergency_contact.relationship']) {
    fieldErrors.emergency_contact_relationship = raw['emergency_contact.relationship']
  }
  if (raw['emergency_contact.phone']) fieldErrors.emergency_contact_phone = raw['emergency_contact.phone']
  if (raw['emergency_contact.address']) fieldErrors.emergency_contact_address = raw['emergency_contact.address']

  return {
    status: normalized.status,
    message: classifyPatientApiError(error, fallbackMessage),
    fieldErrors,
    isValidation: normalized.isValidation,
  }
}

export function validatePatientSearchCriteria({ keyword = '', birthDate = '' } = {}) {
  const q = String(keyword ?? '').trim().replace(/\s+/g, ' ')
  const bd = String(birthDate ?? '').trim()

  if (!q && !bd) {
    return {
      valid: false,
      keyword: q,
      birthDate: bd,
      title: 'Kata Kunci Kosong',
      error: 'Masukkan minimal No. KTP/NIK, No. RM, Nama Pasien, atau Tanggal Lahir.',
    }
  }

  if (q && q.length < 2 && !bd) {
    return {
      valid: false,
      keyword: q,
      birthDate: bd,
      title: 'Kata Kunci Terlalu Pendek',
      error: 'Masukkan minimal 2 karakter untuk mencari berdasarkan No. KTP/NIK, No. RM, atau Nama.',
    }
  }

  return {
    valid: true,
    keyword: q,
    birthDate: bd,
    title: '',
    error: '',
  }
}

export function isSelfPayGuarantor(guarantor) {
  if (!guarantor) return false
  const type = String(guarantor.type || '').toUpperCase()
  const name = String(guarantor.name || guarantor.jenis_asuransi || '').toUpperCase()
  return type === 'UMUM' || name === 'UMUM'
}

export function isBpjsOrInsuranceGuarantor(guarantor) {
  if (!guarantor || isSelfPayGuarantor(guarantor)) return false
  const type = String(guarantor.type || '').toUpperCase()
  const name = String(guarantor.name || guarantor.jenis_asuransi || '').toUpperCase()
  return type === 'BPJS' || type === 'PRIVATE' || name.includes('BPJS') || name.includes('JKN') || name.includes('ASURANSI')
}

export function computeAgeYearsMonths(birthDate) {
  if (!birthDate) return ''
  const birth = new Date(birthDate)
  if (Number.isNaN(birth.getTime())) return ''

  const now = new Date()
  if (birth > now) return ''

  let years = now.getFullYear() - birth.getFullYear()
  let months = now.getMonth() - birth.getMonth()
  if (months < 0 || (months === 0 && now.getDate() < birth.getDate())) {
    years -= 1
    months = (months + 12) % 12
  }
  return `${years} Thn ${months} Bln`
}

export function formatPatientRegion(region) {
  if (!region || typeof region !== 'object') return '—'
  const parts = [
    region.village?.name,
    region.district?.name,
    region.regency?.name,
    region.province?.name,
  ].filter(Boolean)
  return parts.length > 0 ? parts.join(', ') : '—'
}

export function createEmptyPatientForm() {
  return {
    nik: '',
    ihs_number: '',
    name: '',
    birth_place: '',
    birth_date: '',
    gender: 'L',
    nationality: 'WNI',
    address: '',
    province_id: '',
    regency_id: '',
    district_id: '',
    village_id: '',
    postal_code: '',
    phone: '',
    email: '',
    education_id: '',
    has_allergy: 'tidak',
    allergy_notes: '',
    is_fast_track: 'tidak',
    blood_type: '-',
    religion: 'ISLAM',
    marital_status: 'BELUM KAWIN',
    occupation_id: '',
    guarantor_id: '',
    insurance_number: '',
    hak_kelas: '',
    emergency_contact: {
      name: '',
      relationship: '',
      phone: '',
      address: '',
    },
    patient_category: 'pasien_rs',
  }
}

export function mapPatientDetailToForm(detail = {}) {
  const base = createEmptyPatientForm()
  if (!detail || typeof detail !== 'object') return base

  return {
    ...base,
    nik: detail.nik ? String(detail.nik) : '',
    ihs_number: detail.ihs_number ? String(detail.ihs_number) : '',
    name: detail.name || '',
    birth_place: detail.birth_place || '',
    birth_date: detail.birth_date || '',
    gender: detail.gender || 'L',
    nationality: detail.nationality || 'WNI',
    address: detail.address || '',
    province_id: detail.region?.province?.id ? String(detail.region.province.id) : '',
    regency_id: detail.region?.regency?.id ? String(detail.region.regency.id) : '',
    district_id: detail.region?.district?.id ? String(detail.region.district.id) : '',
    village_id: detail.region?.village?.id ? String(detail.region.village.id) : '',
    postal_code: detail.postal_code || '',
    phone: detail.phone || '',
    email: detail.email || '',
    education_id: detail.education?.id ? String(detail.education.id) : '',
    has_allergy: (() => {
      const rawStatus = String(detail.allergies?.status || '').trim().toLowerCase()
      if (rawStatus === 'ada') return 'ada'
      if (rawStatus === 'unknow' || rawStatus === 'unknown') return 'unknow'
      return 'tidak'
    })(),
    allergy_notes: detail.allergies?.notes || '',
    is_fast_track: detail.fast_track ? 'ya' : 'tidak',
    blood_type: detail.blood_type || '-',
    religion: detail.religion || 'ISLAM',
    marital_status: detail.marital_status || 'BELUM KAWIN',
    occupation_id: detail.occupation?.id ? String(detail.occupation.id) : '',
    guarantor_id: detail.guarantor?.id ? String(detail.guarantor.id) : '',
    insurance_number: detail.insurance_number || '',
    hak_kelas: detail.hak_kelas || '',
    emergency_contact: {
      name: detail.emergency_contact?.name || '',
      relationship: detail.emergency_contact?.relationship || '',
      phone: detail.emergency_contact?.phone || '',
      address: detail.emergency_contact?.address || '',
    },
    patient_category: detail.patient_category || 'pasien_rs',
  }
}

export function validatePatientForm(
  form,
  { isBpjsOrInsurance = false, today = new Date().toISOString().split('T')[0] } = {},
) {
  const err = {}
  const nik = String(form.nik || '').trim()

  if (!/^\d{16}$/.test(nik)) {
    err.nik = 'NIK wajib diisi 16 digit angka sesuai KTP/KIA.'
  }
  if (!String(form.name || '').trim()) {
    err.name = 'Nama lengkap wajib diisi.'
  } else if (String(form.name).trim().length > 50) {
    err.name = 'Nama lengkap maksimal 50 karakter.'
  }
  if (!String(form.birth_place || '').trim()) {
    err.birth_place = 'Tempat lahir wajib diisi.'
  }
  if (!form.birth_date) {
    err.birth_date = 'Tanggal lahir wajib diisi.'
  } else if (form.birth_date > today) {
    err.birth_date = 'Tanggal lahir tidak boleh melebihi hari ini.'
  }
  if (!form.gender) {
    err.gender = 'Jenis kelamin wajib dipilih.'
  }
  if (!String(form.address || '').trim()) {
    err.address = 'Alamat domisili wajib diisi.'
  }
  if (!form.province_id) {
    err.province_id = 'Provinsi wajib dipilih.'
  }
  if (!form.regency_id) {
    err.regency_id = 'Kabupaten/Kota wajib dipilih.'
  }
  if (!form.district_id) {
    err.district_id = 'Kecamatan wajib dipilih.'
  }
  if (!form.village_id) {
    err.village_id = 'Kelurahan/Desa wajib dipilih.'
  }
  if (!String(form.phone || '').trim()) {
    err.phone = 'Nomor HP wajib diisi.'
  }
  if (!form.guarantor_id) {
    err.guarantor_id = 'Jenis jaminan wajib dipilih.'
  }
  if (isBpjsOrInsurance && !String(form.insurance_number || '').trim()) {
    err.insurance_number = 'No. Jaminan wajib diisi untuk penjamin non-Umum.'
  }
  if (form.emergency_contact?.phone && String(form.emergency_contact.phone).trim().length > 15) {
    err.emergency_contact_phone = 'Nomor HP keluarga terdekat maksimal 15 karakter.'
  }

  return {
    valid: Object.keys(err).length === 0,
    errors: err,
  }
}

export function buildPatientPayload(form, { selectedGuarantor = null } = {}) {
  const selfPay = isSelfPayGuarantor(selectedGuarantor)
  const rawAllergy = String(form.has_allergy || '').trim().toLowerCase()
  const allergyStatus = rawAllergy === 'ada' ? 'ada' : (rawAllergy === 'unknow' || rawAllergy === 'unknown' ? 'unknow' : 'tidak')

  return {
    nik: String(form.nik || '').trim(),
    ihs_number: form.ihs_number ? String(form.ihs_number).trim() : null,
    name: String(form.name || '').trim(),
    birth_place: String(form.birth_place || '').trim(),
    birth_date: form.birth_date,
    gender: form.gender,
    nationality: form.nationality || 'WNI',
    address: String(form.address || '').trim(),
    province_id: form.province_id ? String(form.province_id) : null,
    regency_id: form.regency_id ? String(form.regency_id) : null,
    district_id: form.district_id ? String(form.district_id) : null,
    village_id: form.village_id ? Number(form.village_id) : null,
    postal_code: form.postal_code ? String(form.postal_code).trim() : null,
    phone: String(form.phone || '').trim(),
    email: form.email ? String(form.email).trim() : null,
    education_id: form.education_id ? Number(form.education_id) : null,
    occupation_id: form.occupation_id ? Number(form.occupation_id) : null,
    blood_type: form.blood_type || '-',
    religion: form.religion || null,
    marital_status: form.marital_status || null,
    guarantor_id: Number(form.guarantor_id),
    insurance_number: selfPay ? null : (form.insurance_number ? String(form.insurance_number).trim() : null),
    hak_kelas: selfPay ? null : (form.hak_kelas ? String(form.hak_kelas).trim() : null),
    has_allergy: allergyStatus,
    allergy_notes: allergyStatus === 'ada' ? (form.allergy_notes ? String(form.allergy_notes).trim() : '') : '',
    is_fast_track: form.is_fast_track === 'ya' ? 'ya' : 'tidak',
    patient_category: form.patient_category || 'pasien_rs',
    emergency_contact: {
      name: form.emergency_contact?.name ? String(form.emergency_contact.name).trim() : null,
      relationship: form.emergency_contact?.relationship
        ? String(form.emergency_contact.relationship).trim()
        : null,
      phone: form.emergency_contact?.phone ? String(form.emergency_contact.phone).trim() : null,
      address: form.emergency_contact?.address ? String(form.emergency_contact.address).trim() : null,
    },
  }
}
