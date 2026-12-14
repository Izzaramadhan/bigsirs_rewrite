import { normalizeApiError } from '@/utils/http-error'
import { formatGender } from '@/utils/patientFormatters'

export const EXAMINATION_PER_PAGE_OPTIONS = [10, 25, 50, 100]

export function todayIsoDate() {
  const now = new Date()
  const year = now.getFullYear()
  const month = String(now.getMonth() + 1).padStart(2, '0')
  const day = String(now.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

export function extractCollectionArray(payload) {
  if (Array.isArray(payload)) return payload
  if (Array.isArray(payload?.data)) return payload.data
  if (Array.isArray(payload?.data?.data)) return payload.data.data
  return []
}

export function extractNamedLookupOptions(res, fallback = []) {
  const names = extractCollectionArray(res)
    .map((item) => (typeof item === 'string' ? item : item?.name || item?.nama || ''))
    .filter(Boolean)
  const unique = Array.from(new Set(names))
  return unique.length > 0 ? unique : [...fallback]
}

export function normalizeDoctorsCatalog(res) {
  const rows = extractCollectionArray(res)
  const seen = new Set()
  const list = []

  rows.forEach((doc) => {
    const id = Number(doc?.id || 0)
    const name = String(doc?.name || doc?.nama || doc?.person?.nama || '').trim()
    if (!name) return
    const key = id > 0 ? `id:${id}` : `name:${name.toLowerCase()}`
    if (seen.has(key)) return
    seen.add(key)
    list.push({ id: id > 0 ? id : null, name })
  })

  return list
}

export function normalizeEmployeesByRole(res) {
  const rows = extractCollectionArray(res)
  const normalized = rows
    .map((emp) => {
      const id = Number(emp?.id || 0)
      const name = String(emp?.person?.nama || emp?.name || emp?.nama || '').trim()
      const positionName = String(
        emp?.position?.name || emp?.position?.nama || emp?.position?.jabatan || emp?.jabatan || '',
      ).trim()
      return {
        id: id > 0 ? id : null,
        name,
        positionName,
      }
    })
    .filter((item) => item.id !== null && item.name !== '')

  const filterStrictByPosition = (pattern) => {
    const seen = new Set()
    return normalized.filter((item) => {
      if (!pattern.test(item.positionName.toLowerCase())) return false
      if (seen.has(item.id)) return false
      seen.add(item.id)
      return true
    })
  }

  return {
    allEmployees: normalized.filter((item, idx, arr) => arr.findIndex((x) => x.id === item.id) === idx),
    nurses: filterStrictByPosition(/perawat|ners|keperawatan/),
    midwives: filterStrictByPosition(/bidan|kebidanan/),
  }
}

export function classifyExaminationApiError(error, fallbackMessage = 'Terjadi kesalahan saat memanggil server.') {
  const status = error?.response?.status
  if (!error?.response) {
    if (error?.message && error.message.includes('kunjungan')) return error.message
    return 'Koneksi ke server backend gagal. Periksa jaringan lalu coba lagi.'
  }
  if (status === 401 || status === 403) {
    return error.response?.data?.message || 'Sesi tidak sah atau Anda tidak memiliki akses untuk modul pemeriksaan.'
  }
  if (status === 404) {
    return error.response?.data?.message || 'Data kunjungan pasien tidak ditemukan di server.'
  }

  const normalized = normalizeApiError(error, fallbackMessage)
  if (normalized.isValidation) {
    const firstErr = Object.values(normalized.fieldErrors)[0]
    return firstErr || normalized.message || 'Data yang dikirim tidak valid.'
  }
  return normalized.message || error?.message || fallbackMessage
}

export function buildExaminationListParams({
  page = 1,
  perPage = 10,
  search = '',
  sortColumn = '',
  sortDirection = 'asc',
  filters = {},
} = {}) {
  const params = {
    page,
    per_page: perPage,
  }

  const cleanSearch = String(search || '').trim().replace(/\s+/g, ' ')
  if (cleanSearch) params.search = cleanSearch

  if (filters.customStartDate) params.date_from = filters.customStartDate
  if (filters.customEndDate) params.date_to = filters.customEndDate
  if (filters.polyclinic && filters.polyclinic !== 'Semua Poliklinik' && filters.polyclinic !== 'all') {
    params.polyclinic = filters.polyclinic
  }
  if (filters.status && filters.status !== 'Semua Status' && filters.status !== 'all') {
    params.status = filters.status
  }

  if (sortColumn) {
    params.direction = sortDirection === 'desc' ? 'desc' : 'asc'
    params.sort = sortColumn
  }

  return params
}

export function normalizeExaminationListItem(item = {}) {
  return {
    ...item,
    id: item.id,
    visit_id: item.visit_id || item.id,
    admission_id: item.admission_id || null,
    patient_id: item.patient_id || item.patient?.id || null,
    queue_number: item.queue_number || '—',
    queue_called: Boolean(item.queue_called || item.queue_call_status === 'Dipanggil'),
    queue_call_status: item.queue_call_status || (item.queue_called ? 'Dipanggil' : 'Menunggu'),
    admission_date: item.admission_date || item.visit_date || '',
    admission_time: item.admission_time || item.visit_time || '',
    patient_name: item.patient_name || item.patient?.name || '—',
    medical_record_number: item.medical_record_number || item.patient?.medical_record_number || '—',
    gender: item.gender || item.patient?.gender || '',
    gender_label: formatGender(item.gender || item.patient?.gender || ''),
    birth_date: item.birth_date || item.patient?.birth_date || '',
    polyclinic: item.polyclinic || item.polyclinic_info?.name || '—',
    doctor: item.doctor || item.doctor_info?.name || '—',
    guarantor_type: item.guarantor_type || item.guarantor || 'UMUM',
    status: item.status || 'Menunggu',
    service_status: item.service_status || 'Tidak',
    service_locked: Boolean(item.service_locked),
  }
}

export function extractValidExaminationRecord(response, fallbackMessage = 'Data kunjungan pemeriksaan tidak ditemukan di server.') {
  const item =
    response?.data && typeof response.data === 'object' && !Array.isArray(response.data)
      ? response.data
      : response

  if (!item || typeof item !== 'object' || Array.isArray(item) || !item.id) {
    throw new Error(fallbackMessage)
  }

  return item
}

export function createEmptyClinicalForm() {
  const today = todayIsoDate()
  const now = new Date()
  const time = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`

  return {
    vitals: {
      systole: '',
      diastole: '',
      blood_pressure: '',
      heart_rate: '',
      temperature: '',
      respiratory_rate: '',
      spo2: '',
      weight: '',
      height: '',
      waist_circumference: '',
      gcs: '',
    },
    dokter: {
      date: today,
      time,
      chief_complaint: '',
      ppa_instruction: '',
      dpjp_id: null,
      dpjp: '',
    },
    soap: {
      subjective: '',
      objective: '',
      assessment: '',
      plan: '',
    },
    physical: {
      general: '',
      consciousness: '',
      head_neck: '',
      thorax: '',
      abdomen: '',
      extremities: '',
      localis: '',
    },
    nursing: {
      nurse_id: null,
      nurse_name: '',
      chief_complaint: '',
      smoking: '',
      general_condition: '',
      physical_exam_note: '',
      advice: '',
      external_file_name: '',
    },
    bidan: {
      date: today,
      time,
      chief_complaint: '',
      midwife_id: '',
      midwife: '',
      hpht: '',
      hpl: '',
      gestational_weeks: '',
      gestational_days: '',
      marriage_rows: [],
      past_pregnancies: [],
    },
    hais: {
      logs: [],
      modules: {},
    },
    resume: {
      follow_up_handling_id: null,
      follow_up_handling_name: '',
      disposition: '',
      doctor_id: null,
      doctor: '',
      paramedic_id: null,
      paramedic: '',
      final_condition: '',
      discharge_transport: '',
      discharge_transport_other: '',
      discharge_education: '',
      discharge_advice: '',
      internal_referral_reason: '',
      control_letter_consent: 'tidak',
      verified_at: null,
      completed_at: null,
      is_finalized: false,
    },
  }
}

export function createEmptyPatientWorkspaceState() {
  return {
    summary: {
      id: '',
      visit_id: '',
      admission_id: '',
      patient_id: '',
      queue_number: '—',
      medical_record_number: '—',
      patient_name: '—',
      gender: '',
      birth_place: '',
      birth_date: '',
      address: '—',
      guarantor: '—',
      guarantor_type: '—',
      polyclinic: '—',
      doctor_id: null,
      doctor: '—',
      nurse_id: null,
      nurse_name: '',
      status: 'Menunggu',
      service_status: 'Tidak',
      service_locked: false,
      admission_date: '',
      started_at: '',
      completed_at: '',
      blood_type: '-',
      initial_diagnosis: '—',
      billing_status: 'belum bayar',
      has_allergy: false,
      polyclinic_id: null,
      visit_history: [],
    },
    staffAvailability: {
      dokter: true,
      perawat: false,
      bidan: false,
      bidan_schema_mapped: false,
      hais_schema_mapped: false,
    },
    haisMapping: null,
    allergyNote: '',
    allergyInfo: {
      has_allergy: false,
      status: 'tidak',
      source: 'none',
      drug_allergy: '',
      food_allergy: '',
      other_allergy: '',
    },
    clinicalForm: createEmptyClinicalForm(),
    diagnoses: [],
    icd9List: [],
    odontograms: [],
    procedures: [],
    prescriptions: [],
    labOrders: [],
    radiologyOrders: [],
    surgerySchedules: [],
    vkLogs: [],
    surgeryReports: [],
  }
}

export function normalizePatientWorkspaceRecord(record = {}) {
  const empty = createEmptyPatientWorkspaceState()
  const clinical = empty.clinicalForm
  const docName = record.doctor || record.doctor_info?.name || '—'
  const docId = record.doctor_id ?? record.doctor_info?.id ?? null
  const complaintFromRecord = record.clinical_examination?.anamnesa || record.clinical_note || record.complaint || ''

  const bloodType = record.vitals?.blood_type || record.blood_type || record.patient?.blood_type || '-'

  const summary = {
    ...empty.summary,
    id: record.id,
    visit_id: record.visit_id || record.id,
    admission_id: record.admission_id || null,
    patient_id: record.patient_id || record.patient?.id || null,
    queue_number: record.queue_number || '—',
    medical_record_number: record.medical_record_number || record.patient?.medical_record_number || '—',
    patient_name: record.patient_name || record.patient?.name || '—',
    gender: record.gender || record.patient?.gender || '',
    birth_place: record.birth_place || record.patient?.birth_place || '',
    birth_date: record.birth_date || record.patient?.birth_date || '',
    address: record.address || record.patient?.address || '—',
    guarantor: record.guarantor || record.guarantor_info?.name || 'UMUM',
    guarantor_type: record.guarantor_type || record.guarantor_info?.type || 'UMUM',
    polyclinic_id: record.polyclinic_id ?? record.polyclinic_info?.id ?? null,
    polyclinic: record.polyclinic || record.polyclinic_info?.name || '—',
    doctor_id: docId,
    doctor: docName,
    nurse_id: record.nurse_id ?? record.nursing?.nurse_id ?? null,
    nurse_name: record.nurse_name || record.nursing?.nurse_name || '',
    status: record.status || 'Menunggu',
    service_status: record.service_status || 'Tidak',
    service_locked: Boolean(record.service_locked),
    admission_date: record.visit_date || record.admission_date || '',
    started_at: record.started_at || '',
    completed_at: record.completed_at || '',
    blood_type: bloodType === '-' ? '- (Belum Tahu)' : bloodType,
    initial_diagnosis: record.complaint || '—',
    billing_status: record.billing_status || 'belum bayar',
    has_allergy: Boolean(record.has_allergy ?? (typeof record.allergy_note === 'string' && record.allergy_note.trim() !== '')),
    visit_history: Array.isArray(record.visit_history) ? record.visit_history : [],
  }

  if (record.vitals) {
    clinical.vitals = {
      ...clinical.vitals,
      ...record.vitals,
    }
  }

  if (record.soap) {
    clinical.soap = {
      ...clinical.soap,
      ...record.soap,
    }
  }

  if (record.physical) {
    clinical.physical = {
      ...clinical.physical,
      ...record.physical,
      head_neck: record.physical.head_neck ?? record.physical.head ?? '',
      thorax: record.physical.thorax ?? record.physical.chest ?? '',
      localis: record.physical.localis ?? record.physical.other ?? '',
    }
  }

  clinical.dokter = {
    ...clinical.dokter,
    chief_complaint: record.dokter !== undefined ? (record.dokter?.chief_complaint ?? '') : complaintFromRecord,
    ppa_instruction: record.dokter?.ppa_instruction ?? '',
    dpjp_id: record.dokter?.dpjp_id ?? docId,
    dpjp: record.dokter?.dpjp || (docName !== '—' ? docName : ''),
  }

  clinical.nursing = {
    ...clinical.nursing,
    nurse_id: record.nursing?.nurse_id ?? record.nurse_id ?? null,
    nurse_name: record.nursing?.nurse_name ?? record.nurse_name ?? '',
    chief_complaint: record.nursing?.chief_complaint ?? '',
    smoking: record.nursing?.smoking ?? '',
    general_condition: record.nursing?.general_condition ?? '',
    physical_exam_note: record.nursing?.physical_exam_note ?? '',
    advice: record.nursing?.advice ?? '',
    external_file_name: '',
  }

  if (record.midwifery && typeof record.midwifery === 'object') {
    clinical.bidan = {
      ...clinical.bidan,
      ...record.midwifery,
      midwife_id: record.midwifery.midwife_id ? String(record.midwifery.midwife_id) : '',
      midwife: record.midwifery.midwife_name || record.midwifery.midwife || '',
      marriage_rows: Array.isArray(record.midwifery.marriage_rows) ? record.midwifery.marriage_rows : [],
      past_pregnancies: Array.isArray(record.midwifery.past_pregnancies) ? record.midwifery.past_pregnancies : [],
    }
  }

  const resData = record.resume || {}
  const verifiedAt = resData.verified_at ?? null
  const isCompletedStatus = (record.status || 'Menunggu') === 'Selesai'
  clinical.resume = {
    ...clinical.resume,
    follow_up_handling_id: resData.follow_up_handling_id ?? null,
    follow_up_handling_name: resData.follow_up_handling_name ?? '',
    disposition: resData.follow_up_handling_name ?? '',
    doctor_id: resData.doctor_id ?? docId ?? null,
    doctor: resData.doctor_name || (docName !== '—' ? docName : ''),
    paramedic_id: resData.paramedic_id ?? record.nurse_id ?? null,
    paramedic: resData.paramedic_name || record.nurse_name || '',
    final_condition: resData.final_condition ?? '',
    discharge_transport: resData.discharge_transport ?? '',
    discharge_transport_other: resData.discharge_transport_other ?? '',
    discharge_education: resData.discharge_education ?? '',
    discharge_advice: resData.discharge_instruction ?? '',
    internal_referral_reason: resData.internal_referral_reason ?? '',
    control_letter_consent: resData.control_letter_consent || 'tidak',
    verified_at: verifiedAt,
    completed_at: resData.completed_at ?? null,
    is_finalized: Boolean(resData.is_finalized && isCompletedStatus && verifiedAt),
  }

  return {
    summary,
    staffAvailability: {
      dokter: Boolean(record.staff_availability?.dokter ?? true),
      perawat: Boolean(record.staff_availability?.perawat ?? false),
      bidan: Boolean(record.staff_availability?.bidan ?? false),
      bidan_schema_mapped: Boolean(record.staff_availability?.bidan_schema_mapped ?? false),
      hais_schema_mapped: Boolean(record.staff_availability?.hais_schema_mapped ?? false),
    },
    haisMapping: record.hais_mapping ?? null,
    allergyNote: typeof record.allergy_note === 'string' ? record.allergy_note : '',
    allergyInfo: {
      has_allergy: Boolean(record.allergy_info?.has_allergy ?? record.has_allergy ?? (typeof record.allergy_note === 'string' && record.allergy_note.trim() !== '')),
      status: record.allergy_info?.status || record.patient?.allergy_status || 'tidak',
      source: record.allergy_info?.source || 'none',
      drug_allergy: record.allergy_info?.drug_allergy || '',
      food_allergy: record.allergy_info?.food_allergy || '',
      other_allergy: record.allergy_info?.other_allergy || '',
    },
    clinicalForm: clinical,
    diagnoses: Array.isArray(record.diagnoses)
      ? record.diagnoses.map((dx) => ({ ...dx, dirty: false }))
      : [],
    icd9List: Array.isArray(record.icd9_procedures)
      ? record.icd9_procedures.map((proc) => ({ ...proc, dirty: false }))
      : [],
    odontograms: Array.isArray(record.odontograms) ? record.odontograms : [],
    procedures: Array.isArray(record.procedures)
      ? record.procedures.map((item) => ({ ...item, dirty: false }))
      : [],
    prescriptions: Array.isArray(record.prescriptions) ? record.prescriptions : [],
    labOrders: Array.isArray(record.lab_orders) ? record.lab_orders : [],
    radiologyOrders: Array.isArray(record.radiology_orders) ? record.radiology_orders : [],
    surgerySchedules: Array.isArray(record.surgery_schedules) ? record.surgery_schedules : [],
    vkLogs: Array.isArray(record.vk_logs) ? record.vk_logs : [],
    surgeryReports: Array.isArray(record.surgery_reports) ? record.surgery_reports : [],
  }
}
