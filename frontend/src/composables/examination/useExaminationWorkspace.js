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
  const allergyNote = ref(initialState.allergyNote)
  const clinicalForm = ref(initialState.clinicalForm)

  const doctors = ref([])
  const nurses = ref([])
  const midwives = ref([])
  const loadingCatalogs = ref(false)
  const catalogError = ref('')

  const isLoadingPatient = ref(false)
  const loadPatientError = ref('')
  const loadPatientStatus = ref(null)
  const activeVisitId = ref('')
  const loadGeneration = ref(0)

  const savingFlags = ref({
    status: false,
    allergy: false,
    clinical: false,
  })

  let latestLoadSeq = 0
  let latestCatalogSeq = 0

  const hasAllergy = computed(() => Boolean(String(allergyNote.value || '').trim()))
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
    allergyNote.value = nextState.allergyNote
    clinicalForm.value = nextState.clinicalForm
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
    } else {
      nurses.value = []
      midwives.value = []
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
      return { ok: true, note: updatedNote }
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
    if (role === 'dokter' && !canUseDoctorForm.value) {
      return { ok: false, error: 'Form asesmen dokter belum aktif atau data dokter tidak tersedia.' }
    }

    const originVisitId = activeVisitId.value
    const originSeq = latestLoadSeq
    savingFlags.value = { ...savingFlags.value, clinical: true }

    try {
      const v = clinicalForm.value.vitals
      const rawBt = String(patientSummary.value.blood_type || '').trim()
      const bloodType = rawBt === '- (Belum Tahu)' ? '-' : ['A', 'B', 'AB', 'O', '-'].includes(rawBt) ? rawBt : null

      const vitalsPayload = {
        systole: v.systole !== '' ? Number(v.systole) : null,
        diastole: v.diastole !== '' ? Number(v.diastole) : null,
        blood_pressure: v.blood_pressure || undefined,
        heart_rate: v.heart_rate !== '' ? Number(v.heart_rate) : null,
        respiratory_rate: v.respiratory_rate !== '' ? Number(v.respiratory_rate) : null,
        temperature: v.temperature !== '' ? Number(v.temperature) : null,
        spo2: v.spo2 !== '' ? Number(v.spo2) : null,
        weight: v.weight !== '' ? Number(v.weight) : null,
        height: v.height !== '' ? Number(v.height) : null,
        waist_circumference: v.waist_circumference !== '' ? Number(v.waist_circumference) : null,
        gcs: v.gcs || undefined,
        ...(bloodType !== null ? { blood_type: bloodType } : {}),
      }

      const d = clinicalForm.value.dokter
      const soap = clinicalForm.value.soap
      const phys = clinicalForm.value.physical
      const n = clinicalForm.value.nursing

      const matchedDoctor = doctors.value.find((doc) => doc.name === d.dpjp)
      const doctorId = d.dpjp_id || matchedDoctor?.id || null

      const clinicalPayload =
        role === 'perawat'
          ? {
              role: 'perawat',
              nurse_id: n.nurse_id || null,
              chief_complaint: n.chief_complaint || '',
              smoking_status: n.smoking === 'Ya' ? 'Ya' : 'Tidak',
              consciousness: n.general_condition || 'Compos mentis',
              physical_general: n.physical_exam_note || '',
              ppa_instruction: n.advice || '',
              nursing_notes: n.physical_exam_note || '',
            }
          : {
              role: 'dokter',
              doctor_id: doctorId,
              chief_complaint: d.chief_complaint || '',
              subjective: soap.subjective || '',
              objective: soap.objective || '',
              assessment: soap.assessment || '',
              plan: soap.plan || '',
              ppa_instruction: d.ppa_instruction || '',
              physical_general: phys.general || 'Baik',
              consciousness: phys.consciousness || 'Compos mentis',
              physical_head: phys.head_neck || '',
              physical_neck: phys.neck || '',
              physical_chest: phys.thorax || '',
              physical_abdomen: phys.abdomen || '',
              physical_extremities: phys.extremities || '',
              physical_localis: phys.localis || '',
            }

      await Promise.all([
        examinationService.saveVitals(originVisitId, vitalsPayload),
        examinationService.saveClinical(originVisitId, clinicalPayload),
      ])

      if (originSeq !== latestLoadSeq || activeVisitId.value !== originVisitId) {
        return { ok: false, stale: true }
      }

      await loadPatientData(originVisitId)
      return { ok: true }
    } catch (err) {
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

  return {
    patientSummary,
    staffAvailability,
    allergyNote,
    clinicalForm,
    doctors,
    nurses,
    midwives,
    loadingCatalogs,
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
    loadPatientData,
    updateServiceStatus,
    saveAllergy,
    saveClinicalAssessment,
  }
}
