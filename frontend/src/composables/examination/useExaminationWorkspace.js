import { computed, ref } from 'vue'
import examinationService from '@/services/examination/examination.service'
import lookupService from '@/services/lookup.service'
import {
  classifyExaminationApiError,
  createEmptyPatientWorkspaceState,
  extractValidExaminationRecord,
  normalizeDoctorsCatalog,
  normalizeEmployeesByRole,
  normalizePatientWorkspaceRecord,
} from '@/composables/examination/examination.helpers'

/**
 * Mengelola state workspace Pemeriksaan Pasien (`/pemeriksaan/:id`) tahap pertama:
 * detail per visit, status pelayanan, alergi, dan asesmen dasar (TTV, Dokter, Perawat).
 */
export function useExaminationWorkspace() {
  const initialState = createEmptyPatientWorkspaceState()
  const patientSummary = ref(initialState.summary)
  const staffAvailability = ref(initialState.staffAvailability)
  const haisMapping = ref(initialState.haisMapping)
  const allergyNote = ref(initialState.allergyNote)
  const allergyInfo = ref(initialState.allergyInfo)
  const clinicalForm = ref(initialState.clinicalForm)
  const diagnoses = ref(initialState.diagnoses)
  const icd9List = ref(initialState.icd9List)
  const odontograms = ref(initialState.odontograms)
  const procedures = ref(initialState.procedures)
  const prescriptions = ref(initialState.prescriptions)
  const labOrders = ref(initialState.labOrders)
  const radiologyOrders = ref(initialState.radiologyOrders)
  const surgerySchedules = ref(initialState.surgerySchedules)
  const vkLogs = ref(initialState.vkLogs)
  const surgeryReports = ref(initialState.surgeryReports)

  const doctors = ref([])
  const nurses = ref([])
  const midwives = ref([])
  const allEmployees = ref([])
  const icd10Catalog = ref([])
  const icd9Catalog = ref([])
  const procedureCatalog = ref([])
  const procedurePackageCatalog = ref([])
  const warehouseOptions = ref([])
  const pharmacyStockCatalog = ref([])
  const medicinePackageCatalog = ref([])
  const signaCatalog = ref([])
  const labCatalog = ref([])
  const radiologyCatalog = ref([])
  const specializationCatalog = ref([])
  const bedCatalog = ref([])
  const followUpHandlingCatalog = ref([])
  const loadingCatalogs = ref(false)
  const loadingOrderCatalogs = ref(false)
  const searchingIcd10 = ref(false)
  const searchingIcd9 = ref(false)
  const searchingProcedures = ref(false)
  const searchingPharmacy = ref(false)
  const catalogError = ref('')

  const isLoadingPatient = ref(false)
  const loadPatientError = ref('')
  const loadPatientStatus = ref(null)
  const billingSummary = ref(null)
  const loadingBilling = ref(false)
  const billingError = ref('')
  const activeVisitId = ref('')
  const loadGeneration = ref(0)

  const savingFlags = ref({
    status: false,
    allergy: false,
    clinical: false,
    diagnosis: false,
    procedure: false,
    prescription: false,
    lab: false,
    radiology: false,
    operation: false,
    resume: false,
  })

  let latestLoadSeq = 0
  let latestCatalogSeq = 0
  let latestIcd10Seq = 0
  let latestIcd9Seq = 0
  let latestProcedureSeq = 0
  let latestPharmacySeq = 0
  let latestOrderCatalogSeq = 0
  let latestOperationCatalogSeq = 0

  const createIdempotencyKey = (prefix = 'ex') => {
    if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
      return `${prefix}-${crypto.randomUUID()}`
    }
    return `${prefix}-${Date.now()}-${Math.random().toString(36).slice(2, 10)}`
  }

  const hasAllergy = computed(
    () => Boolean(String(allergyNote.value || '').trim()) || Boolean(allergyInfo.value?.has_allergy),
  )
  const isServiceLocked = computed(
    () => Boolean(patientSummary.value.service_locked) || patientSummary.value.status === 'Selesai',
  )
  const isSaveLocked = computed(
    () =>
      isLoadingPatient.value ||
      Boolean(loadPatientError.value) ||
      !activeVisitId.value ||
      isServiceLocked.value,
  )
  const workspaceVisitKey = computed(() =>
    activeVisitId.value ? `${activeVisitId.value}-${loadGeneration.value}` : `empty-${loadGeneration.value}`,
  )

  const canUseDoctorForm = computed(() => !isSaveLocked.value && staffAvailability.value.dokter && doctors.value.length > 0)
  const canUseNurseForm = computed(() => !isSaveLocked.value && staffAvailability.value.perawat && nurses.value.length > 0)
  const canUseBidanForm = computed(
    () =>
      !isSaveLocked.value &&
      staffAvailability.value.bidan &&
      staffAvailability.value.bidan_schema_mapped &&
      midwives.value.length > 0,
  )

  function applyWorkspaceState(nextState, { reset = false } = {}) {
    patientSummary.value = nextState.summary
    staffAvailability.value = nextState.staffAvailability
    haisMapping.value = nextState.haisMapping || null
    allergyNote.value = nextState.allergyNote
    allergyInfo.value = nextState.allergyInfo || createEmptyPatientWorkspaceState().allergyInfo
    clinicalForm.value = nextState.clinicalForm
    diagnoses.value = Array.isArray(nextState.diagnoses) ? nextState.diagnoses : []
    icd9List.value = Array.isArray(nextState.icd9List) ? nextState.icd9List : []
    odontograms.value = Array.isArray(nextState.odontograms) ? nextState.odontograms : []
    procedures.value = Array.isArray(nextState.procedures) ? nextState.procedures : []
    prescriptions.value = Array.isArray(nextState.prescriptions) ? nextState.prescriptions : []
    labOrders.value = Array.isArray(nextState.labOrders) ? nextState.labOrders : []
    radiologyOrders.value = Array.isArray(nextState.radiologyOrders) ? nextState.radiologyOrders : []
    surgerySchedules.value = Array.isArray(nextState.surgerySchedules) ? nextState.surgerySchedules : []
    vkLogs.value = Array.isArray(nextState.vkLogs) ? nextState.vkLogs : []
    surgeryReports.value = Array.isArray(nextState.surgeryReports) ? nextState.surgeryReports : []
    billingSummary.value = null
    billingError.value = ''
    loadingBilling.value = false
    activeVisitId.value = reset ? '' : String(nextState.summary.visit_id || nextState.summary.id || '')
  }

  async function loadStaffCatalogs() {
    const seq = ++latestCatalogSeq
    loadingCatalogs.value = true
    catalogError.value = ''

    const [docRes, empRes] = await Promise.allSettled([
      lookupService.getDoctors({ is_active: true, per_page: 100 }),
      lookupService.getEmployees({ is_active: true, per_page: 100 }),
    ])

    if (seq !== latestCatalogSeq) return

    const failed = []
    if (docRes.status === 'fulfilled') {
      doctors.value = normalizeDoctorsCatalog(docRes.value)
    } else {
      doctors.value = []
      failed.push('dokter')
    }

    if (empRes.status === 'fulfilled') {
      const roles = normalizeEmployeesByRole(empRes.value)
      nurses.value = roles.nurses
      midwives.value = roles.midwives
      allEmployees.value = roles.allEmployees
    } else {
      nurses.value = []
      midwives.value = []
      allEmployees.value = []
      failed.push('pegawai')
    }

    if (failed.length > 0) {
      catalogError.value = `Sebagian lookup tenaga klinis (${failed.join(', ')}) gagal dimuat dari server.`
    }
    loadingCatalogs.value = false
  }

  async function loadPatientData(rawVisitId) {
    const rawId = String(rawVisitId || '').trim()
    const seq = ++latestLoadSeq
    loadGeneration.value = seq
    savingFlags.value = {
      status: false,
      allergy: false,
      clinical: false,
      diagnosis: false,
      procedure: false,
      prescription: false,
      lab: false,
      radiology: false,
      operation: false,
      resume: false,
    }
    applyWorkspaceState(createEmptyPatientWorkspaceState(), { reset: true })
    loadPatientStatus.value = null

    if (!rawId || !/^\d+$/.test(rawId)) {
      isLoadingPatient.value = false
      loadPatientStatus.value = 404
      loadPatientError.value = 'ID kunjungan tidak valid.'
      return { ok: false, error: loadPatientError.value }
    }

    isLoadingPatient.value = true
    loadPatientError.value = ''

    try {
      const response = await examinationService.get(rawId)
      if (seq !== latestLoadSeq) return { ok: false, stale: true }
      const record = extractValidExaminationRecord(response)
      applyWorkspaceState(normalizePatientWorkspaceRecord(record))
      return { ok: true, data: record }
    } catch (err) {
      if (seq !== latestLoadSeq) return { ok: false, stale: true }
      applyWorkspaceState(createEmptyPatientWorkspaceState(), { reset: true })
      loadPatientStatus.value = err?.response?.status ?? null
      loadPatientError.value = classifyExaminationApiError(
        err,
        'Data kunjungan pasien tidak ditemukan di server.',
      )
      return { ok: false, error: loadPatientError.value }
    } finally {
      if (seq === latestLoadSeq) {
        isLoadingPatient.value = false
      }
    }
  }

  async function updateServiceStatus(nextStatus) {
    if (isLoadingPatient.value || !activeVisitId.value || savingFlags.value.status) {
      return { ok: false }
    }
    const originVisitId = activeVisitId.value
    const originSeq = latestLoadSeq
    savingFlags.value = { ...savingFlags.value, status: true }

    try {
      const res = await examinationService.updateStatus(originVisitId, nextStatus)
      if (originSeq !== latestLoadSeq || activeVisitId.value !== originVisitId) {
        return { ok: false, stale: true }
      }
      const updated = res?.data ?? res ?? {}
      patientSummary.value = {
        ...patientSummary.value,
        status: updated.status || patientSummary.value.status,
        service_status: updated.service_status || patientSummary.value.service_status,
        service_locked: Boolean(updated.service_locked),
        started_at: updated.started_at || patientSummary.value.started_at,
        completed_at: updated.completed_at || patientSummary.value.completed_at,
      }
      return { ok: true, data: updated }
    } catch (err) {
      return {
        ok: false,
        error: classifyExaminationApiError(err, 'Gagal memperbarui status pelayanan kunjungan.'),
      }
    } finally {
      if (originSeq === latestLoadSeq) {
        savingFlags.value = { ...savingFlags.value, status: false }
      }
    }
  }

  async function saveAllergy(note) {
    if (isSaveLocked.value || savingFlags.value.allergy) {
      return { ok: false, error: 'Catatan kunjungan terkunci atau sedang dimuat.' }
    }
    const originVisitId = activeVisitId.value
    const originSeq = latestLoadSeq
    savingFlags.value = { ...savingFlags.value, allergy: true }

    try {
      const res = await examinationService.saveAllergies(originVisitId, {
        allergy_note: note,
        notes: note,
      })
      if (originSeq !== latestLoadSeq || activeVisitId.value !== originVisitId) {
        return { ok: false, stale: true }
      }
      const data = res?.data ?? res ?? {}
      const updatedNote = data.allergy_note ?? data.notes ?? ''
      allergyNote.value = updatedNote
      allergyInfo.value = {
        ...allergyInfo.value,
        has_allergy: Boolean(data.has_allergy ?? String(updatedNote).trim() !== ''),
        status: data.status || (String(updatedNote).trim() !== '' ? 'ada' : 'tidak'),
        source: data.allergy_source || (String(updatedNote).trim() !== '' ? 'visit' : 'none'),
        drug_allergy: data.drug_allergy ?? allergyInfo.value.drug_allergy ?? '',
        food_allergy: data.food_allergy ?? allergyInfo.value.food_allergy ?? '',
        other_allergy: data.other_allergy ?? allergyInfo.value.other_allergy ?? '',
      }
      patientSummary.value = {
        ...patientSummary.value,
        has_allergy: Boolean(data.has_allergy ?? String(updatedNote).trim() !== ''),
      }
      return {
        ok: true,
        note: updatedNote,
        hasAllergy: Boolean(data.has_allergy),
        allergySource: data.allergy_source || 'none',
      }
    } catch (err) {
      return {
        ok: false,
        error: classifyExaminationApiError(err, 'Gagal menyimpan data alergi pasien ke server.'),
      }
    } finally {
      if (originSeq === latestLoadSeq) {
        savingFlags.value = { ...savingFlags.value, allergy: false }
      }
    }
  }

  async function saveClinicalAssessment(role = 'dokter') {
    if (isSaveLocked.value || savingFlags.value.clinical) {
      return { ok: false, error: 'Catatan kunjungan terkunci atau sedang dimuat.' }
    }
    if (role === 'perawat' && !canUseNurseForm.value) {
      return { ok: false, error: 'Form asesmen perawat belum aktif atau data perawat tidak tersedia.' }
    }
    if (role === 'bidan' && !canUseBidanForm.value) {
      return { ok: false, error: 'Form asesmen bidan belum aktif atau data bidan tidak tersedia.' }
    }
    if (role === 'dokter' && !canUseDoctorForm.value) {
      return { ok: false, error: 'Form asesmen dokter belum aktif atau data dokter tidak tersedia.' }
    }

    const originVisitId = activeVisitId.value
    const originSeq = latestLoadSeq
    savingFlags.value = { ...savingFlags.value, clinical: true }

    try {
      const v = clinicalForm.value.vitals
      const parseNum = (val) => {
        const trimmed = String(val ?? '').trim()
        return trimmed === '' ? null : Number(trimmed)
      }

      const vitalsPayload = {
        systole: parseNum(v.systole),
        diastole: parseNum(v.diastole),
        ...(String(v.blood_pressure || '').trim() ? { blood_pressure: String(v.blood_pressure).trim() } : {}),
        heart_rate: parseNum(v.heart_rate),
        respiratory_rate: parseNum(v.respiratory_rate),
        temperature: parseNum(v.temperature),
        spo2: parseNum(v.spo2),
        weight: parseNum(v.weight),
        height: parseNum(v.height),
      }

      const d = clinicalForm.value.dokter
      const soap = clinicalForm.value.soap
      const n = clinicalForm.value.nursing

      let assessmentPayload
      if (role === 'perawat') {
        const rawBt = String(patientSummary.value.blood_type || '').trim()
        const bloodType = rawBt === '- (Belum Tahu)' ? '-' : ['A', 'B', 'AB', 'O', '-'].includes(rawBt) ? rawBt : null

        vitalsPayload.waist_circumference = parseNum(v.waist_circumference)
        if (bloodType !== null) {
          vitalsPayload.blood_type = bloodType
        }

        assessmentPayload = {
          role: 'perawat',
          nurse_id: n.nurse_id || null,
          chief_complaint: n.chief_complaint || '',
          ...(n.smoking ? { smoking_status: n.smoking } : {}),
          ...(n.general_condition ? { consciousness: n.general_condition } : {}),
          nursing_notes: n.physical_exam_note || '',
          ppa_instruction: n.advice || '',
          vitals: vitalsPayload,
        }
      } else if (role === 'bidan') {
        const b = clinicalForm.value.bidan || {}
        const rawMidwife = b.midwife_id || b.midwife || ''
        const matchedMidwife = midwives.value.find(
          (mw) => String(mw?.id ?? mw) === String(rawMidwife) || String(mw?.name ?? '') === String(rawMidwife),
        )
        const midwifeId = matchedMidwife?.id || (Number(rawMidwife) > 0 ? Number(rawMidwife) : null)

        assessmentPayload = {
          role: 'bidan',
          ...(midwifeId !== null ? { midwife_id: midwifeId } : {}),
          chief_complaint: b.chief_complaint || '',
          midwifery_data: {
            ...b,
            midwife_id: midwifeId !== null ? String(midwifeId) : String(b.midwife_id || ''),
            midwife: matchedMidwife?.name || b.midwife || '',
          },
          vitals: vitalsPayload,
        }
      } else {
        const matchedDoctor = doctors.value.find((doc) => doc.name === d.dpjp)
        const doctorId = d.dpjp_id || matchedDoctor?.id || null

        if (String(v.gcs || '').trim() !== '') {
          vitalsPayload.gcs = String(v.gcs).trim()
        }

        assessmentPayload = {
          role: 'dokter',
          ...(doctorId !== null ? { doctor_id: doctorId } : {}),
          chief_complaint: d.chief_complaint || '',
          subjective: soap.subjective || '',
          objective: soap.objective || '',
          assessment: soap.assessment || '',
          plan: soap.plan || '',
          ppa_instruction: d.ppa_instruction || '',
          vitals: vitalsPayload,
        }
      }

      const res = await examinationService.saveAssessment(originVisitId, assessmentPayload)

      if (originSeq !== latestLoadSeq || activeVisitId.value !== originVisitId) {
        return { ok: false, stale: true }
      }

      const updatedRecord = res?.data && typeof res.data === 'object' ? res.data : null
      if (updatedRecord && updatedRecord.id) {
        applyWorkspaceState(normalizePatientWorkspaceRecord(updatedRecord))
      } else {
        await loadPatientData(originVisitId)
      }
      return { ok: true }
    } catch (err) {
      if (originSeq !== latestLoadSeq || activeVisitId.value !== originVisitId) {
        return { ok: false, stale: true }
      }
      return {
        ok: false,
        error: classifyExaminationApiError(err, 'Gagal menyimpan catatan pemeriksaan ke server.'),
      }
    } finally {
      if (originSeq === latestLoadSeq) {
        savingFlags.value = { ...savingFlags.value, clinical: false }
      }
    }
  }

  async function searchIcd10Options(search = '') {
    if (typeof lookupService.getIcd10Codes !== 'function') return
    const seq = ++latestIcd10Seq
    searchingIcd10.value = true
    try {
      const rows = await lookupService.getIcd10Codes({
        search: String(search || '').trim() || undefined,
        is_active: true,
        per_page: 25,
      })
      if (seq !== latestIcd10Seq) return
      icd10Catalog.value = Array.isArray(rows) ? rows : []
    } catch {
      if (seq === latestIcd10Seq) icd10Catalog.value = []
    } finally {
      if (seq === latestIcd10Seq) searchingIcd10.value = false
    }
  }

  async function searchIcd9Options(search = '') {
    if (typeof lookupService.getIcd9Cms !== 'function') return
    const seq = ++latestIcd9Seq
    searchingIcd9.value = true
    try {
      const rows = await lookupService.getIcd9Cms({
        search: String(search || '').trim() || undefined,
        is_active: true,
        per_page: 25,
      })
      if (seq !== latestIcd9Seq) return
      icd9Catalog.value = Array.isArray(rows) ? rows : []
    } catch {
      if (seq === latestIcd9Seq) icd9Catalog.value = []
    } finally {
      if (seq === latestIcd9Seq) searchingIcd9.value = false
    }
  }

  async function addDiagnosis(item) {
    if (isSaveLocked.value || savingFlags.value.diagnosis) {
      return { ok: false, error: 'Catatan kunjungan terkunci atau sedang memproses.' }
    }
    const originVisitId = activeVisitId.value
    const originSeq = latestLoadSeq
    savingFlags.value = { ...savingFlags.value, diagnosis: true }
    try {
      const res = await examinationService.addDiagnosis(originVisitId, {
        diagnosis_id: item.diagnosis_id ?? item.id,
        type: item.type || (diagnoses.value.length === 0 ? 'Utama' : 'Sekunder'),
        case_type: item.case_type || 'Kasus Baru',
        category: item.category || 'Diagnosis Kerja',
        group: item.group || undefined,
        odontogram_id: item.odontogram_id || undefined,
        note: item.note || '',
      })
      if (originSeq !== latestLoadSeq || activeVisitId.value !== originVisitId) {
        return { ok: false, stale: true }
      }
      const created = res?.data ?? res
      if (created?.id) {
        diagnoses.value = [...diagnoses.value, { ...created, dirty: false }]
      }
      return { ok: true, data: created }
    } catch (err) {
      return {
        ok: false,
        error: classifyExaminationApiError(err, 'Gagal menambahkan diagnosis ICD-10 ke server.'),
      }
    } finally {
      if (originSeq === latestLoadSeq) {
        savingFlags.value = { ...savingFlags.value, diagnosis: false }
      }
    }
  }

  async function updateDiagnosis(item) {
    if (isSaveLocked.value || savingFlags.value.diagnosis || !item?.id) {
      return { ok: false, error: 'Catatan kunjungan terkunci atau sedang memproses.' }
    }
    const originVisitId = activeVisitId.value
    const originSeq = latestLoadSeq
    savingFlags.value = { ...savingFlags.value, diagnosis: true }
    try {
      const res = await examinationService.updateDiagnosis(originVisitId, item.id, {
        diagnosis_id: item.diagnosis_id,
        type: item.type,
        case_type: item.case_type,
        category: item.category,
        group: item.group || undefined,
        odontogram_id: item.odontogram_id || null,
        note: item.note || '',
      })
      if (originSeq !== latestLoadSeq || activeVisitId.value !== originVisitId) {
        return { ok: false, stale: true }
      }
      const updated = res?.data ?? res
      if (updated?.id) {
        diagnoses.value = diagnoses.value.map((dx) =>
          dx.id === updated.id ? { ...updated, dirty: false } : dx,
        )
      }
      return { ok: true, data: updated }
    } catch (err) {
      return {
        ok: false,
        error: classifyExaminationApiError(err, 'Gagal memperbarui diagnosis ICD-10 di server.'),
      }
    } finally {
      if (originSeq === latestLoadSeq) {
        savingFlags.value = { ...savingFlags.value, diagnosis: false }
      }
    }
  }

  async function removeDiagnosis(diagnosisId) {
    if (isSaveLocked.value || savingFlags.value.diagnosis) {
      return { ok: false, error: 'Catatan kunjungan terkunci atau sedang memproses.' }
    }
    const originVisitId = activeVisitId.value
    const originSeq = latestLoadSeq
    savingFlags.value = { ...savingFlags.value, diagnosis: true }
    try {
      await examinationService.deleteDiagnosis(originVisitId, diagnosisId)
      if (originSeq !== latestLoadSeq || activeVisitId.value !== originVisitId) {
        return { ok: false, stale: true }
      }
      diagnoses.value = diagnoses.value.filter((dx) => dx.id !== diagnosisId)
      return { ok: true }
    } catch (err) {
      return {
        ok: false,
        error: classifyExaminationApiError(err, 'Gagal menghapus diagnosis ICD-10 dari server.'),
      }
    } finally {
      if (originSeq === latestLoadSeq) {
        savingFlags.value = { ...savingFlags.value, diagnosis: false }
      }
    }
  }

  async function addIcd9(item) {
    if (isSaveLocked.value || savingFlags.value.diagnosis) {
      return { ok: false, error: 'Catatan kunjungan terkunci atau sedang memproses.' }
    }
    const originVisitId = activeVisitId.value
    const originSeq = latestLoadSeq
    savingFlags.value = { ...savingFlags.value, diagnosis: true }
    try {
      const res = await examinationService.addIcd9(originVisitId, {
        icd9_id: item.icd9_id ?? item.id,
        group: item.group || undefined,
        odontogram_id: item.odontogram_id ?? 0,
      })
      if (originSeq !== latestLoadSeq || activeVisitId.value !== originVisitId) {
        return { ok: false, stale: true }
      }
      const created = res?.data ?? res
      if (created?.id) {
        icd9List.value = [...icd9List.value, { ...created, dirty: false }]
      }
      return { ok: true, data: created }
    } catch (err) {
      return {
        ok: false,
        error: classifyExaminationApiError(err, 'Gagal menambahkan prosedur ICD-9 ke server.'),
      }
    } finally {
      if (originSeq === latestLoadSeq) {
        savingFlags.value = { ...savingFlags.value, diagnosis: false }
      }
    }
  }

  async function updateIcd9(item) {
    if (isSaveLocked.value || savingFlags.value.diagnosis || !item?.id) {
      return { ok: false, error: 'Catatan kunjungan terkunci atau sedang memproses.' }
    }
    const originVisitId = activeVisitId.value
    const originSeq = latestLoadSeq
    savingFlags.value = { ...savingFlags.value, diagnosis: true }
    try {
      const res = await examinationService.updateIcd9(originVisitId, item.id, {
        icd9_id: item.icd9_id,
        group: item.group || 'umum',
        odontogram_id: item.odontogram_id ?? 0,
      })
      if (originSeq !== latestLoadSeq || activeVisitId.value !== originVisitId) {
        return { ok: false, stale: true }
      }
      const updated = res?.data ?? res
      if (updated?.id) {
        icd9List.value = icd9List.value.map((proc) =>
          proc.id === updated.id ? { ...updated, dirty: false } : proc,
        )
      }
      return { ok: true, data: updated }
    } catch (err) {
      return {
        ok: false,
        error: classifyExaminationApiError(err, 'Gagal memperbarui prosedur ICD-9 di server.'),
      }
    } finally {
      if (originSeq === latestLoadSeq) {
        savingFlags.value = { ...savingFlags.value, diagnosis: false }
      }
    }
  }

  async function removeIcd9(recordId) {
    if (isSaveLocked.value || savingFlags.value.diagnosis) {
      return { ok: false, error: 'Catatan kunjungan terkunci atau sedang memproses.' }
    }
    const originVisitId = activeVisitId.value
    const originSeq = latestLoadSeq
    savingFlags.value = { ...savingFlags.value, diagnosis: true }
    try {
      await examinationService.deleteIcd9(originVisitId, recordId)
      if (originSeq !== latestLoadSeq || activeVisitId.value !== originVisitId) {
        return { ok: false, stale: true }
      }
      icd9List.value = icd9List.value.filter((proc) => proc.id !== recordId)
      return { ok: true }
    } catch (err) {
      return {
        ok: false,
        error: classifyExaminationApiError(err, 'Gagal menghapus prosedur ICD-9 dari server.'),
      }
    } finally {
      if (originSeq === latestLoadSeq) {
        savingFlags.value = { ...savingFlags.value, diagnosis: false }
      }
    }
  }

  async function searchProcedureOptions(mode = 'Satuan', search = '') {
    const seq = ++latestProcedureSeq
    searchingProcedures.value = true
    const cleanSearch = String(search || '').trim() || undefined

    try {
      if (mode === 'Paket') {
        if (typeof lookupService.getProcedurePackages !== 'function') return
        const rows = await lookupService.getProcedurePackages({
          search: cleanSearch,
          is_active: true,
          per_page: 25,
        })
        if (seq !== latestProcedureSeq) return
        procedurePackageCatalog.value = Array.isArray(rows) ? rows : []
      } else {
        if (typeof lookupService.getProcedures !== 'function') return
        const rows = await lookupService.getProcedures({
          search: cleanSearch,
          is_visible: true,
          polyclinic_id: patientSummary.value.polyclinic_id || undefined,
          per_page: 25,
        })
        if (seq !== latestProcedureSeq) return
        procedureCatalog.value = Array.isArray(rows) ? rows : []
      }
    } catch {
      if (seq === latestProcedureSeq) {
        if (mode === 'Paket') procedurePackageCatalog.value = []
        else procedureCatalog.value = []
      }
    } finally {
      if (seq === latestProcedureSeq) {
        searchingProcedures.value = false
      }
    }
  }

  async function addProcedureItem(payload) {
    if (isSaveLocked.value || savingFlags.value.procedure) {
      return { ok: false, error: 'Catatan kunjungan terkunci atau sedang memproses.' }
    }
    const originVisitId = activeVisitId.value
    const originSeq = latestLoadSeq
    savingFlags.value = { ...savingFlags.value, procedure: true }

    try {
      const res = await examinationService.addProcedure(originVisitId, {
        ...(payload.package_id ? { package_id: payload.package_id } : { procedure_id: payload.procedure_id }),
        qty: Number(payload.qty || 1),
        discount: Number(payload.discount || 0),
        doctor_id: payload.doctor_id || undefined,
        paramedic_id: payload.paramedic_id || undefined,
        notes: payload.notes || '',
        idempotency_key: payload.idempotency_key || createIdempotencyKey('proc'),
      })
      if (originSeq !== latestLoadSeq || activeVisitId.value !== originVisitId) {
        return { ok: false, stale: true }
      }
      const addedList = Array.isArray(res?.items)
        ? res.items
        : Array.isArray(res?.data)
          ? res.data
          : res?.data?.id
            ? [res.data]
            : []
      const existingIds = new Set(procedures.value.map((p) => p.id))
      const appended = addedList
        .filter((item) => item?.id && !existingIds.has(item.id))
        .map((item) => ({ ...item, dirty: false }))
      if (appended.length > 0) {
        procedures.value = [...procedures.value, ...appended]
      }
      return { ok: true, count: addedList.length }
    } catch (err) {
      return {
        ok: false,
        error: classifyExaminationApiError(err, 'Gagal menambahkan tindakan ke server.'),
      }
    } finally {
      if (originSeq === latestLoadSeq) {
        savingFlags.value = { ...savingFlags.value, procedure: false }
      }
    }
  }

  async function updateProcedureItem(item) {
    if (isSaveLocked.value || savingFlags.value.procedure || !item?.id) {
      return { ok: false, error: 'Catatan kunjungan terkunci atau sedang memproses.' }
    }
    const originVisitId = activeVisitId.value
    const originSeq = latestLoadSeq
    savingFlags.value = { ...savingFlags.value, procedure: true }

    try {
      const res = await examinationService.updateProcedure(originVisitId, item.id, {
        procedure_id: item.procedure_id,
        qty: Number(item.qty || 1),
        discount: Number(item.discount || 0),
        doctor_id: item.doctor_id || null,
        paramedic_id: item.paramedic_id || null,
        notes: item.notes || '',
      })
      if (originSeq !== latestLoadSeq || activeVisitId.value !== originVisitId) {
        return { ok: false, stale: true }
      }
      const updated = res?.data ?? res
      if (updated?.id) {
        procedures.value = procedures.value.map((p) =>
          p.id === updated.id ? { ...updated, dirty: false } : p,
        )
      }
      return { ok: true, data: updated }
    } catch (err) {
      return {
        ok: false,
        error: classifyExaminationApiError(err, 'Gagal memperbarui tindakan di server.'),
      }
    } finally {
      if (originSeq === latestLoadSeq) {
        savingFlags.value = { ...savingFlags.value, procedure: false }
      }
    }
  }

  async function removeProcedureItem(procedureOrderId) {
    if (isSaveLocked.value || savingFlags.value.procedure) {
      return { ok: false, error: 'Catatan kunjungan terkunci atau sedang memproses.' }
    }
    const originVisitId = activeVisitId.value
    const originSeq = latestLoadSeq
    savingFlags.value = { ...savingFlags.value, procedure: true }

    try {
      await examinationService.deleteProcedure(originVisitId, procedureOrderId)
      if (originSeq !== latestLoadSeq || activeVisitId.value !== originVisitId) {
        return { ok: false, stale: true }
      }
      procedures.value = procedures.value.filter((p) => p.id !== procedureOrderId)
      return { ok: true }
    } catch (err) {
      return {
        ok: false,
        error: classifyExaminationApiError(err, 'Gagal menghapus tindakan dari server.'),
      }
    } finally {
      if (originSeq === latestLoadSeq) {
        savingFlags.value = { ...savingFlags.value, procedure: false }
      }
    }
  }

  async function loadOrderCatalogs(scope = 'all') {
    const seq = ++latestOrderCatalogSeq
    loadingOrderCatalogs.value = true

    try {
      const tasks = []

      if (scope === 'all' || scope === 'pharmacy') {
        if (typeof lookupService.getWarehouses === 'function') {
          tasks.push(
            lookupService.getWarehouses({ is_active: true }).then((rows) => {
              if (seq === latestOrderCatalogSeq) {
                warehouseOptions.value = Array.isArray(rows)
                  ? rows.filter((w) => w && (w.is_active === undefined || w.is_active))
                  : []
              }
            }),
          )
        }
        if (typeof lookupService.getMedicationSignas === 'function') {
          tasks.push(
            lookupService.getMedicationSignas({ is_active: true }).then((rows) => {
              if (seq === latestOrderCatalogSeq) {
                signaCatalog.value = Array.isArray(rows) ? rows : []
              }
            }),
          )
        }
        if (typeof lookupService.getMedicinePackages === 'function') {
          tasks.push(
            lookupService.getMedicinePackages({ is_active: true, per_page: 50 }).then((rows) => {
              if (seq === latestOrderCatalogSeq) {
                medicinePackageCatalog.value = Array.isArray(rows) ? rows : []
              }
            }),
          )
        }
      }

      if ((scope === 'all' || scope === 'lab') && typeof lookupService.getLaboratoryGroups === 'function') {
        tasks.push(
          lookupService.getLaboratoryGroups({ is_active: true }).then((rows) => {
            if (seq === latestOrderCatalogSeq) {
              labCatalog.value = Array.isArray(rows) ? rows : []
            }
          }),
        )
      }

      if ((scope === 'all' || scope === 'radiology') && typeof lookupService.getRadiologyGroups === 'function') {
        tasks.push(
          lookupService.getRadiologyGroups({ is_active: true }).then((rows) => {
            if (seq === latestOrderCatalogSeq) {
              radiologyCatalog.value = Array.isArray(rows) ? rows : []
            }
          }),
        )
      }

      await Promise.allSettled(tasks)
    } finally {
      if (seq === latestOrderCatalogSeq) {
        loadingOrderCatalogs.value = false
      }
    }
  }

  async function searchPharmacyOptions({ mode = 'Satuan', search = '', warehouseId = null } = {}) {
    const seq = ++latestPharmacySeq
    searchingPharmacy.value = true
    const cleanSearch = String(search || '').trim() || undefined

    try {
      if (mode === 'Paket') {
        if (typeof lookupService.getMedicinePackages !== 'function') return
        const rows = await lookupService.getMedicinePackages({
          search: cleanSearch,
          is_active: true,
          per_page: 30,
        })
        if (seq !== latestPharmacySeq) return
        medicinePackageCatalog.value = Array.isArray(rows) ? rows : []
      } else {
        if (typeof lookupService.getWarehouseStocks !== 'function' || !warehouseId) {
          if (seq === latestPharmacySeq) {
            pharmacyStockCatalog.value = []
          }
          return
        }
        const rows = await lookupService.getWarehouseStocks({
          search: cleanSearch,
          warehouse_id: warehouseId,
          per_page: 40,
        })
        if (seq !== latestPharmacySeq) return
        pharmacyStockCatalog.value = Array.isArray(rows) ? rows : []
      }
    } catch {
      if (seq === latestPharmacySeq) {
        if (mode === 'Paket') medicinePackageCatalog.value = []
        else pharmacyStockCatalog.value = []
      }
    } finally {
      if (seq === latestPharmacySeq) {
        searchingPharmacy.value = false
      }
    }
  }

  async function savePrescriptionOrder(payload, prescriptionId = null) {
    if (isSaveLocked.value || savingFlags.value.prescription) {
      return { ok: false, error: 'Catatan kunjungan terkunci atau sedang memproses.' }
    }
    const originVisitId = activeVisitId.value
    const originSeq = latestLoadSeq
    savingFlags.value = { ...savingFlags.value, prescription: true }

    try {
      const requestBody = {
        ...payload,
        ...(prescriptionId ? {} : { idempotency_key: payload?.idempotency_key || createIdempotencyKey('rx') }),
      }
      const res = prescriptionId
        ? await examinationService.updatePrescription(originVisitId, prescriptionId, requestBody)
        : await examinationService.addPrescription(originVisitId, requestBody)

      if (originSeq !== latestLoadSeq || activeVisitId.value !== originVisitId) {
        return { ok: false, stale: true }
      }
      const saved = res?.data ?? res
      if (saved?.id) {
        if (prescriptionId) {
          prescriptions.value = prescriptions.value.map((rx) => (rx.id === saved.id ? saved : rx))
        } else {
          const exists = prescriptions.value.some((rx) => rx.id === saved.id)
          prescriptions.value = exists
            ? prescriptions.value.map((rx) => (rx.id === saved.id ? saved : rx))
            : [saved, ...prescriptions.value]
        }
      }
      return { ok: true, data: saved }
    } catch (err) {
      return {
        ok: false,
        error: classifyExaminationApiError(err, 'Gagal menyimpan order resep ke server.'),
      }
    } finally {
      if (originSeq === latestLoadSeq) {
        savingFlags.value = { ...savingFlags.value, prescription: false }
      }
    }
  }

  async function removePrescriptionOrder(prescriptionId) {
    if (isSaveLocked.value || savingFlags.value.prescription || !prescriptionId) {
      return { ok: false, error: 'Catatan kunjungan terkunci atau sedang memproses.' }
    }
    const originVisitId = activeVisitId.value
    const originSeq = latestLoadSeq
    savingFlags.value = { ...savingFlags.value, prescription: true }

    try {
      await examinationService.deletePrescription(originVisitId, prescriptionId)
      if (originSeq !== latestLoadSeq || activeVisitId.value !== originVisitId) {
        return { ok: false, stale: true }
      }
      prescriptions.value = prescriptions.value.filter((rx) => rx.id !== prescriptionId)
      return { ok: true }
    } catch (err) {
      return {
        ok: false,
        error: classifyExaminationApiError(err, 'Gagal membatalkan order resep dari server.'),
      }
    } finally {
      if (originSeq === latestLoadSeq) {
        savingFlags.value = { ...savingFlags.value, prescription: false }
      }
    }
  }

  async function saveLabOrder(payload, labId = null) {
    if (isSaveLocked.value || savingFlags.value.lab) {
      return { ok: false, error: 'Catatan kunjungan terkunci atau sedang memproses.' }
    }
    const originVisitId = activeVisitId.value
    const originSeq = latestLoadSeq
    savingFlags.value = { ...savingFlags.value, lab: true }

    try {
      const requestBody = {
        ...payload,
        ...(labId ? {} : { idempotency_key: payload?.idempotency_key || createIdempotencyKey('lab') }),
      }
      const res = labId
        ? await examinationService.updateLabOrder(originVisitId, labId, requestBody)
        : await examinationService.addLabOrder(originVisitId, requestBody)

      if (originSeq !== latestLoadSeq || activeVisitId.value !== originVisitId) {
        return { ok: false, stale: true }
      }
      const saved = res?.data ?? res
      if (saved?.id) {
        if (labId) {
          labOrders.value = labOrders.value.map((o) => (o.id === saved.id ? saved : o))
        } else {
          const exists = labOrders.value.some((o) => o.id === saved.id)
          labOrders.value = exists
            ? labOrders.value.map((o) => (o.id === saved.id ? saved : o))
            : [saved, ...labOrders.value]
        }
      }
      return { ok: true, data: saved }
    } catch (err) {
      return {
        ok: false,
        error: classifyExaminationApiError(err, 'Gagal menyimpan order laboratorium ke server.'),
      }
    } finally {
      if (originSeq === latestLoadSeq) {
        savingFlags.value = { ...savingFlags.value, lab: false }
      }
    }
  }

  async function removeLabOrder(labId) {
    if (isSaveLocked.value || savingFlags.value.lab || !labId) {
      return { ok: false, error: 'Catatan kunjungan terkunci atau sedang memproses.' }
    }
    const originVisitId = activeVisitId.value
    const originSeq = latestLoadSeq
    savingFlags.value = { ...savingFlags.value, lab: true }

    try {
      await examinationService.deleteLabOrder(originVisitId, labId)
      if (originSeq !== latestLoadSeq || activeVisitId.value !== originVisitId) {
        return { ok: false, stale: true }
      }
      labOrders.value = labOrders.value.filter((o) => o.id !== labId)
      return { ok: true }
    } catch (err) {
      return {
        ok: false,
        error: classifyExaminationApiError(err, 'Gagal membatalkan order laboratorium dari server.'),
      }
    } finally {
      if (originSeq === latestLoadSeq) {
        savingFlags.value = { ...savingFlags.value, lab: false }
      }
    }
  }

  async function saveRadiologyOrder(payload, radiologyId = null) {
    if (isSaveLocked.value || savingFlags.value.radiology) {
      return { ok: false, error: 'Catatan kunjungan terkunci atau sedang memproses.' }
    }
    const originVisitId = activeVisitId.value
    const originSeq = latestLoadSeq
    savingFlags.value = { ...savingFlags.value, radiology: true }

    try {
      const requestBody = {
        ...payload,
        ...(radiologyId ? {} : { idempotency_key: payload?.idempotency_key || createIdempotencyKey('rad') }),
      }
      const res = radiologyId
        ? await examinationService.updateRadiologyOrder(originVisitId, radiologyId, requestBody)
        : await examinationService.addRadiologyOrder(originVisitId, requestBody)

      if (originSeq !== latestLoadSeq || activeVisitId.value !== originVisitId) {
        return { ok: false, stale: true }
      }
      const saved = res?.data ?? res
      if (saved?.id) {
        if (radiologyId) {
          radiologyOrders.value = radiologyOrders.value.map((o) => (o.id === saved.id ? saved : o))
        } else {
          const exists = radiologyOrders.value.some((o) => o.id === saved.id)
          radiologyOrders.value = exists
            ? radiologyOrders.value.map((o) => (o.id === saved.id ? saved : o))
            : [saved, ...radiologyOrders.value]
        }
      }
      return { ok: true, data: saved }
    } catch (err) {
      return {
        ok: false,
        error: classifyExaminationApiError(err, 'Gagal menyimpan order radiologi ke server.'),
      }
    } finally {
      if (originSeq === latestLoadSeq) {
        savingFlags.value = { ...savingFlags.value, radiology: false }
      }
    }
  }

  async function removeRadiologyOrder(radiologyId) {
    if (isSaveLocked.value || savingFlags.value.radiology || !radiologyId) {
      return { ok: false, error: 'Catatan kunjungan terkunci atau sedang memproses.' }
    }
    const originVisitId = activeVisitId.value
    const originSeq = latestLoadSeq
    savingFlags.value = { ...savingFlags.value, radiology: true }

    try {
      await examinationService.deleteRadiologyOrder(originVisitId, radiologyId)
      if (originSeq !== latestLoadSeq || activeVisitId.value !== originVisitId) {
        return { ok: false, stale: true }
      }
      radiologyOrders.value = radiologyOrders.value.filter((o) => o.id !== radiologyId)
      return { ok: true }
    } catch (err) {
      return {
        ok: false,
        error: classifyExaminationApiError(err, 'Gagal membatalkan order radiologi dari server.'),
      }
    } finally {
      if (originSeq === latestLoadSeq) {
        savingFlags.value = { ...savingFlags.value, radiology: false }
      }
    }
  }

  async function loadOperationAndResumeCatalogs() {
    const seq = ++latestOperationCatalogSeq
    const tasks = []

    if (typeof lookupService.getSpecializations === 'function') {
      tasks.push(
        lookupService.getSpecializations({ is_active: true }).then((rows) => {
          if (seq === latestOperationCatalogSeq) {
            specializationCatalog.value = Array.isArray(rows) ? rows : []
          }
        }),
      )
    }

    if (typeof lookupService.getBeds === 'function') {
      tasks.push(
        lookupService.getBeds({ is_active: true, availability: 'kosong' }).then((rows) => {
          if (seq === latestOperationCatalogSeq) {
            bedCatalog.value = Array.isArray(rows) ? rows : []
          }
        }),
      )
    }

    if (typeof lookupService.getFollowUpHandlings === 'function') {
      tasks.push(
        lookupService.getFollowUpHandlings({ is_active: true }).then((rows) => {
          if (seq === latestOperationCatalogSeq) {
            followUpHandlingCatalog.value = Array.isArray(rows) ? rows : []
          }
        }),
      )
    }

    await Promise.allSettled(tasks)
  }

  async function saveSurgerySchedule(payload, scheduleId = null) {
    if (isSaveLocked.value || savingFlags.value.operation) {
      return { ok: false, error: 'Catatan kunjungan terkunci atau sedang memproses.' }
    }
    const originVisitId = activeVisitId.value
    const originSeq = latestLoadSeq
    savingFlags.value = { ...savingFlags.value, operation: true }

    try {
      const body = {
        ...payload,
        ...(scheduleId ? {} : { idempotency_key: payload?.idempotency_key || createIdempotencyKey('ibs') }),
      }
      const res = scheduleId
        ? await examinationService.updateSurgerySchedule(originVisitId, scheduleId, body)
        : await examinationService.addSurgerySchedule(originVisitId, body)

      if (originSeq !== latestLoadSeq || activeVisitId.value !== originVisitId) {
        return { ok: false, stale: true }
      }
      const saved = res?.data ?? res
      if (saved?.id) {
        if (scheduleId) {
          surgerySchedules.value = surgerySchedules.value.map((s) => (s.id === saved.id ? saved : s))
        } else {
          const exists = surgerySchedules.value.some((s) => s.id === saved.id)
          surgerySchedules.value = exists
            ? surgerySchedules.value.map((s) => (s.id === saved.id ? saved : s))
            : [saved, ...surgerySchedules.value]
        }
      }
      return { ok: true, data: saved }
    } catch (err) {
      return {
        ok: false,
        error: classifyExaminationApiError(err, 'Gagal menyimpan jadwal operasi IBS ke server.'),
      }
    } finally {
      if (originSeq === latestLoadSeq) {
        savingFlags.value = { ...savingFlags.value, operation: false }
      }
    }
  }

  async function removeSurgerySchedule(scheduleId) {
    if (isSaveLocked.value || savingFlags.value.operation || !scheduleId) {
      return { ok: false, error: 'Catatan kunjungan terkunci atau sedang memproses.' }
    }
    const originVisitId = activeVisitId.value
    const originSeq = latestLoadSeq
    savingFlags.value = { ...savingFlags.value, operation: true }

    try {
      await examinationService.deleteSurgerySchedule(originVisitId, scheduleId)
      if (originSeq !== latestLoadSeq || activeVisitId.value !== originVisitId) {
        return { ok: false, stale: true }
      }
      surgerySchedules.value = surgerySchedules.value.filter((s) => s.id !== scheduleId)
      return { ok: true }
    } catch (err) {
      return {
        ok: false,
        error: classifyExaminationApiError(err, 'Gagal membatalkan jadwal operasi IBS.'),
      }
    } finally {
      if (originSeq === latestLoadSeq) {
        savingFlags.value = { ...savingFlags.value, operation: false }
      }
    }
  }

  async function saveVkLog(payload, vkLogId = null) {
    if (isSaveLocked.value || savingFlags.value.operation) {
      return { ok: false, error: 'Catatan kunjungan terkunci atau sedang memproses.' }
    }
    const originVisitId = activeVisitId.value
    const originSeq = latestLoadSeq
    savingFlags.value = { ...savingFlags.value, operation: true }

    try {
      const body = {
        ...payload,
        ...(vkLogId ? {} : { idempotency_key: payload?.idempotency_key || createIdempotencyKey('vk') }),
      }
      const res = vkLogId
        ? await examinationService.updateVkLog(originVisitId, vkLogId, body)
        : await examinationService.addVkLog(originVisitId, body)

      if (originSeq !== latestLoadSeq || activeVisitId.value !== originVisitId) {
        return { ok: false, stale: true }
      }
      const saved = res?.data ?? res
      if (saved?.id) {
        if (vkLogId) {
          vkLogs.value = vkLogs.value.map((l) => (l.id === saved.id ? saved : l))
        } else {
          const exists = vkLogs.value.some((l) => l.id === saved.id)
          vkLogs.value = exists
            ? vkLogs.value.map((l) => (l.id === saved.id ? saved : l))
            : [saved, ...vkLogs.value]
        }
      }
      return { ok: true, data: saved }
    } catch (err) {
      return {
        ok: false,
        error: classifyExaminationApiError(err, 'Gagal menyimpan catatan tindakan VK ke server.'),
      }
    } finally {
      if (originSeq === latestLoadSeq) {
        savingFlags.value = { ...savingFlags.value, operation: false }
      }
    }
  }

  async function removeVkLog(vkLogId) {
    if (isSaveLocked.value || savingFlags.value.operation || !vkLogId) {
      return { ok: false, error: 'Catatan kunjungan terkunci atau sedang memproses.' }
    }
    const originVisitId = activeVisitId.value
    const originSeq = latestLoadSeq
    savingFlags.value = { ...savingFlags.value, operation: true }

    try {
      await examinationService.deleteVkLog(originVisitId, vkLogId)
      if (originSeq !== latestLoadSeq || activeVisitId.value !== originVisitId) {
        return { ok: false, stale: true }
      }
      vkLogs.value = vkLogs.value.filter((l) => l.id !== vkLogId)
      return { ok: true }
    } catch (err) {
      return {
        ok: false,
        error: classifyExaminationApiError(err, 'Gagal menghapus catatan tindakan VK.'),
      }
    } finally {
      if (originSeq === latestLoadSeq) {
        savingFlags.value = { ...savingFlags.value, operation: false }
      }
    }
  }

  async function saveSurgeryReport(payload, reportId = null) {
    if (isSaveLocked.value || savingFlags.value.operation) {
      return { ok: false, error: 'Catatan kunjungan terkunci atau sedang memproses.' }
    }
    const originVisitId = activeVisitId.value
    const originSeq = latestLoadSeq
    savingFlags.value = { ...savingFlags.value, operation: true }

    try {
      const body = {
        ...payload,
        ...(reportId ? {} : { idempotency_key: payload?.idempotency_key || createIdempotencyKey('oprep') }),
      }
      const res = reportId
        ? await examinationService.updateSurgeryReport(originVisitId, reportId, body)
        : await examinationService.addSurgeryReport(originVisitId, body)

      if (originSeq !== latestLoadSeq || activeVisitId.value !== originVisitId) {
        return { ok: false, stale: true }
      }
      const saved = res?.data ?? res
      if (saved?.id) {
        if (reportId) {
          surgeryReports.value = surgeryReports.value.map((r) => (r.id === saved.id ? saved : r))
        } else {
          const exists = surgeryReports.value.some((r) => r.id === saved.id)
          surgeryReports.value = exists
            ? surgeryReports.value.map((r) => (r.id === saved.id ? saved : r))
            : [saved, ...surgeryReports.value]
        }
      }
      return { ok: true, data: saved }
    } catch (err) {
      return {
        ok: false,
        error: classifyExaminationApiError(err, 'Gagal menyimpan laporan operasi ke server.'),
      }
    } finally {
      if (originSeq === latestLoadSeq) {
        savingFlags.value = { ...savingFlags.value, operation: false }
      }
    }
  }

  async function removeSurgeryReport(reportId) {
    if (isSaveLocked.value || savingFlags.value.operation || !reportId) {
      return { ok: false, error: 'Catatan kunjungan terkunci atau sedang memproses.' }
    }
    const originVisitId = activeVisitId.value
    const originSeq = latestLoadSeq
    savingFlags.value = { ...savingFlags.value, operation: true }

    try {
      await examinationService.deleteSurgeryReport(originVisitId, reportId)
      if (originSeq !== latestLoadSeq || activeVisitId.value !== originVisitId) {
        return { ok: false, stale: true }
      }
      surgeryReports.value = surgeryReports.value.filter((r) => r.id !== reportId)
      return { ok: true }
    } catch (err) {
      return {
        ok: false,
        error: classifyExaminationApiError(err, 'Gagal menghapus laporan operasi.'),
      }
    } finally {
      if (originSeq === latestLoadSeq) {
        savingFlags.value = { ...savingFlags.value, operation: false }
      }
    }
  }

  async function saveResume(payload) {
    if (isSaveLocked.value || savingFlags.value.resume) {
      return { ok: false, error: 'Catatan kunjungan terkunci atau sedang memproses.' }
    }
    const originVisitId = activeVisitId.value
    const originSeq = latestLoadSeq
    savingFlags.value = { ...savingFlags.value, resume: true }

    try {
      const res = await examinationService.saveResume(originVisitId, payload)
      if (originSeq !== latestLoadSeq || activeVisitId.value !== originVisitId) {
        return { ok: false, stale: true }
      }
      const record = extractValidExaminationRecord(res)
      applyWorkspaceState(normalizePatientWorkspaceRecord(record))
      return { ok: true, data: record }
    } catch (err) {
      return {
        ok: false,
        error: classifyExaminationApiError(err, 'Gagal menyimpan resume medis ke server.'),
      }
    } finally {
      if (originSeq === latestLoadSeq) {
        savingFlags.value = { ...savingFlags.value, resume: false }
      }
    }
  }

  async function loadBillingSummary() {
    if (!activeVisitId.value) return { ok: false }
    const originVisitId = activeVisitId.value
    const originSeq = latestLoadSeq
    loadingBilling.value = true
    billingError.value = ''

    try {
      const res = await examinationService.getBillingSummary(originVisitId)
      if (originSeq !== latestLoadSeq || activeVisitId.value !== originVisitId) {
        return { ok: false, stale: true }
      }
      billingSummary.value = res?.data ?? res ?? null
      return { ok: true, data: billingSummary.value }
    } catch (err) {
      if (originSeq === latestLoadSeq && activeVisitId.value === originVisitId) {
        billingError.value = classifyExaminationApiError(err, 'Gagal memuat ringkasan tagihan kunjungan.')
      }
      return { ok: false, error: billingError.value }
    } finally {
      if (originSeq === latestLoadSeq) {
        loadingBilling.value = false
      }
    }
  }

  return {
    patientSummary,
    staffAvailability,
    haisMapping,
    allergyNote,
    allergyInfo,
    clinicalForm,
    diagnoses,
    icd9List,
    odontograms,
    procedures,
    prescriptions,
    labOrders,
    radiologyOrders,
    surgerySchedules,
    vkLogs,
    surgeryReports,
    billingSummary,
    loadingBilling,
    billingError,
    doctors,
    nurses,
    midwives,
    allEmployees,
    icd10Catalog,
    icd9Catalog,
    procedureCatalog,
    procedurePackageCatalog,
    warehouseOptions,
    pharmacyStockCatalog,
    medicinePackageCatalog,
    signaCatalog,
    labCatalog,
    radiologyCatalog,
    specializationCatalog,
    bedCatalog,
    followUpHandlingCatalog,
    loadingCatalogs,
    loadingOrderCatalogs,
    searchingIcd10,
    searchingIcd9,
    searchingProcedures,
    searchingPharmacy,
    catalogError,
    isLoadingPatient,
    loadPatientError,
    loadPatientStatus,
    activeVisitId,
    workspaceVisitKey,
    savingFlags,
    hasAllergy,
    isServiceLocked,
    isSaveLocked,
    canUseDoctorForm,
    canUseNurseForm,
    canUseBidanForm,
    loadStaffCatalogs,
    loadOrderCatalogs,
    loadOperationAndResumeCatalogs,
    loadPatientData,
    updateServiceStatus,
    saveAllergy,
    saveClinicalAssessment,
    searchIcd10Options,
    searchIcd9Options,
    addDiagnosis,
    updateDiagnosis,
    removeDiagnosis,
    addIcd9,
    updateIcd9,
    removeIcd9,
    searchProcedureOptions,
    addProcedureItem,
    updateProcedureItem,
    removeProcedureItem,
    searchPharmacyOptions,
    savePrescriptionOrder,
    removePrescriptionOrder,
    saveLabOrder,
    removeLabOrder,
    saveRadiologyOrder,
    removeRadiologyOrder,
    saveSurgerySchedule,
    removeSurgerySchedule,
    saveVkLog,
    removeVkLog,
    saveSurgeryReport,
    removeSurgeryReport,
    saveResume,
    loadBillingSummary,
  }
}
