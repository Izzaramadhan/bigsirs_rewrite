<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import MasterDataPageHeader from '@/components/master-data/shared/MasterDataPageHeader.vue'
import AppToast from '@/components/common/AppToast.vue'
import {
  ADMISSION_CASE_TYPE_OPTIONS,
  ADMISSION_VISIT_TYPE_OPTIONS,
  classifyAdmissionApiError,
  filterRawatJalanPolyclinics,
  formatApiDateTimeToDisplay,
  interpretDoctorLookupResult,
  isBpjsGuarantor,
  isDatangSendiriReferral,
  isSelfPayGuarantor,
  splitAdmissionDateTimeToApi,
} from '@/composables/admission/admission.helpers'
import { useAdmissions } from '@/composables/useAdmissions'
import lookupService from '@/services/lookup.service'
import { formatDateIndo } from '@/utils/patientFormatters'

const route = useRoute()
const router = useRouter()

const {
  saving: isSubmitting,
  guarantors,
  fetchGuarantors,
  fetchAdmissionDetail,
  updateAdmissionRecord,
} = useAdmissions()

const isLoading = ref(true)
const loadError = ref('')
const submitError = ref('')
const canChangeClinic = ref(true)
const isServiceLocked = ref(false)
const isHeaderLocked = ref(false)
const cannotChangeReason = ref('')
const originalPolyclinicId = ref('')

const polyclinics = ref([])
const referralSources = ref([])
const doctors = ref([])
const doctorState = ref('idle')
const doctorPlaceholder = ref('Pilih Dokter')

let doctorSeq = 0
let redirectTimer = null

onBeforeUnmount(() => {
  clearTimeout(redirectTimer)
})

const patientSummary = ref({
  id: null,
  visit_id: null,
  queue_number: '—',
  medical_record_number: '—',
  patient_name: '—',
  gender: '—',
  birth_date: '',
  address: '—',
})

const form = ref({
  visit_id: null,
  admission_datetime: '',
  guarantor_id: '',
  insurance_number: '',
  referral_source_id: '',
  referral_name: '',
  visit_type: 'rawat-jalan',
  polyclinic_id: '',
  case_type: ADMISSION_CASE_TYPE_OPTIONS[0].value,
  doctor_id: '',
  reason: '',
  notes: '',
  kode_booking: '',
  family_name: '',
  family_relationship: '',
  family_phone: '',
  family_address: '',
})

const errors = ref({})

const toast = ref({
  show: false,
  type: 'success',
  title: '',
  message: '',
})

const showToast = ({ type = 'success', title, message }) => {
  toast.value = { show: true, type, title, message }
}

const closeToast = () => {
  toast.value.show = false
}

const selectedGuarantorObj = computed(
  () => guarantors.value.find((g) => String(g.id) === String(form.value.guarantor_id)) || null,
)

const isSelfPay = computed(() => {
  if (!form.value.guarantor_id) return true
  if (!selectedGuarantorObj.value) return false
  return isSelfPayGuarantor(selectedGuarantorObj.value)
})

const isBpjs = computed(() => isBpjsGuarantor(selectedGuarantorObj.value))

const isClinicChanged = computed(
  () => Boolean(originalPolyclinicId.value && form.value.polyclinic_id && String(form.value.polyclinic_id) !== String(originalPolyclinicId.value)),
)

const selectedReferralObj = computed(
  () => referralSources.value.find((r) => String(r.id) === String(form.value.referral_source_id)) || null,
)

const isReferralNameDisabled = computed(() => {
  if (!form.value.referral_source_id) return true
  return isDatangSendiriReferral(selectedReferralObj.value)
})

async function loadDoctorsForClinic(polyclinicId, datetimeValue) {
  const seq = ++doctorSeq
  if (!polyclinicId) {
    doctors.value = []
    doctorState.value = 'idle'
    doctorPlaceholder.value = 'Pilih Poliklinik terlebih dahulu'
    return
  }

  const { admission_date } = splitAdmissionDateTimeToApi(datetimeValue)
  doctorState.value = 'loading'
  doctorPlaceholder.value = 'Memuat daftar dokter...'
  try {
    const collection = await lookupService.getDoctorsByPolyclinic(Number(polyclinicId), {
      date: admission_date,
    })
    if (seq !== doctorSeq) return
    const interpreted = interpretDoctorLookupResult(collection)
    doctors.value = interpreted.doctors
    doctorState.value = interpreted.state
    doctorPlaceholder.value = interpreted.placeholder
  } catch {
    if (seq !== doctorSeq) return
    doctors.value = []
    doctorState.value = 'error'
    doctorPlaceholder.value = 'Gagal Memuat Dokter'
  }
}

function handleClinicChange() {
  if (!canChangeClinic.value) return
  form.value.doctor_id = ''
  errors.value = { ...errors.value, polyclinic_id: '', doctor_id: '', reason: '' }
  loadDoctorsForClinic(form.value.polyclinic_id, form.value.admission_datetime)
}

function handleDateTimeChange() {
  if (form.value.polyclinic_id) {
    loadDoctorsForClinic(form.value.polyclinic_id, form.value.admission_datetime)
  }
}

function handleGuarantorChange() {
  errors.value = { ...errors.value, guarantor_id: '', insurance_number: '' }
}

function handleReferralChange() {
  errors.value = { ...errors.value, referral_source_id: '', referral_name: '' }
  if (isReferralNameDisabled.value) {
    form.value.referral_name = ''
  }
}

async function loadRecord() {
  isLoading.value = true
  loadError.value = ''
  submitError.value = ''
  errors.value = {}

  const targetId = route.params.id
  try {
    const [record, polyList, refList] = await Promise.all([
      fetchAdmissionDetail(targetId),
      lookupService.getPolyclinics({ is_active: true, per_page: 100 }),
      lookupService.getReferralSources({ is_active: true }),
      guarantors.value.length === 0 ? fetchGuarantors() : Promise.resolve(),
    ])

    polyclinics.value = filterRawatJalanPolyclinics(polyList)
    if (record.polyclinic?.id && !polyclinics.value.some((p) => Number(p.id) === Number(record.polyclinic.id))) {
      polyclinics.value = [record.polyclinic, ...polyclinics.value]
    }
    referralSources.value = Array.isArray(refList) ? refList : []

    patientSummary.value = {
      id: record.id,
      visit_id: record.visit_id || null,
      queue_number: record.queue_number || '—',
      medical_record_number: record.medical_record_number || '—',
      patient_name: record.patient_name || '—',
      gender: record.gender || '—',
      birth_date: record.birth_date || '',
      address: record.address || '—',
    }

    canChangeClinic.value = record.can_change_clinic !== false && !record.is_service_locked
    isServiceLocked.value = Boolean(record.is_service_locked)
    isHeaderLocked.value = Boolean(record.is_header_locked ?? record.is_service_locked)
    cannotChangeReason.value = record.cannot_change_reason || ''
    originalPolyclinicId.value = record.polyclinic_id ? String(record.polyclinic_id) : ''

    const combinedDt =
      record.admission_date && record.admission_date !== '—'
        ? `${record.admission_date} ${record.admission_time && record.admission_time !== '—' ? record.admission_time : '00:00:00'}`
        : ''

    form.value = {
      visit_id: record.visit_id || null,
      admission_datetime: formatApiDateTimeToDisplay(combinedDt),
      guarantor_id: record.guarantor_id ? String(record.guarantor_id) : '',
      insurance_number: record.insurance_number || '',
      referral_source_id: record.referral_source_id ? String(record.referral_source_id) : '',
      referral_name: record.referral_name || '',
      visit_type: record.visit_type || 'rawat-jalan',
      polyclinic_id: record.polyclinic_id ? String(record.polyclinic_id) : '',
      case_type: record.case_type || ADMISSION_CASE_TYPE_OPTIONS[0].value,
      doctor_id: record.doctor_id ? String(record.doctor_id) : '',
      reason: '',
      notes: record.notes || '',
      kode_booking: record.kode_booking || '',
      family_name: record.emergency_contact?.name || '',
      family_relationship: record.emergency_contact?.relationship || '',
      family_phone: record.emergency_contact?.phone || '',
      family_address: record.emergency_contact?.address || '',
    }

    if (form.value.polyclinic_id) {
      await loadDoctorsForClinic(form.value.polyclinic_id, form.value.admission_datetime)
    }
  } catch (err) {
    loadError.value = classifyAdmissionApiError(err, 'Data admisi tidak ditemukan di server.')
    showToast({
      type: 'error',
      title: 'Gagal Memuat Admisi',
      message: loadError.value,
    })
  } finally {
    isLoading.value = false
  }
}

watch(() => route.params.id, loadRecord)

onMounted(() => {
  loadRecord()
})

const validateForm = () => {
  const newErrors = {}

  if (!String(form.value.admission_datetime || '').trim()) {
    newErrors.admission_datetime = 'Waktu Admisi wajib diisi.'
  }
  if (!form.value.guarantor_id) {
    newErrors.guarantor_id = 'Jenis Asuransi wajib dipilih.'
  }
  if (isBpjs.value && !String(form.value.insurance_number || '').trim()) {
    newErrors.insurance_number = 'Nomor kartu BPJS wajib diisi.'
  }
  if (!isReferralNameDisabled.value && !String(form.value.referral_name || '').trim()) {
    newErrors.referral_name = 'Nama Asal Rujukan wajib diisi.'
  }
  if (!form.value.polyclinic_id) {
    newErrors.polyclinic_id = 'Klinik wajib dipilih.'
  }
  if (!form.value.doctor_id) {
    newErrors.doctor_id = 'Dokter Klinik wajib dipilih.'
  }
  if (isClinicChanged.value && String(form.value.reason || '').trim().length < 3) {
    newErrors.reason = 'Alasan pindah poliklinik wajib diisi minimal 3 karakter (BR-12).'
  }

  errors.value = newErrors
  return Object.keys(newErrors).length === 0
}

const handleUpdate = async () => {
  if (isSubmitting.value) return
  submitError.value = ''

  if (!validateForm()) {
    showToast({
      type: 'warning',
      title: 'Validasi Form',
      message: 'Mohon lengkapi kolom wajib yang ditandai bintang (*).',
    })
    return
  }

  const { admission_date, admission_time } = splitAdmissionDateTimeToApi(form.value.admission_datetime)
  const payload = {
    visit_id: form.value.visit_id || undefined,
    guarantor_id: Number(form.value.guarantor_id),
    insurance_number: isSelfPay.value ? null : (String(form.value.insurance_number || '').trim() || null),
    referral_source_id: form.value.referral_source_id ? Number(form.value.referral_source_id) : null,
    referral_name: isReferralNameDisabled.value ? null : (String(form.value.referral_name || '').trim() || null),
    visit_type: form.value.visit_type,
    polyclinic_id: Number(form.value.polyclinic_id),
    case_type: form.value.case_type,
    doctor_id: Number(form.value.doctor_id),
    admission_date,
    admission_time,
    reason: String(form.value.reason || '').trim() || null,
    notes: String(form.value.notes || '').trim() || null,
    kode_booking: String(form.value.kode_booking || '').trim() || null,
    emergency_contact: {
      name: String(form.value.family_name || '').trim(),
      relationship: String(form.value.family_relationship || '').trim(),
      phone: String(form.value.family_phone || '').trim(),
      address: String(form.value.family_address || '').trim(),
    },
  }

  const res = await updateAdmissionRecord(route.params.id, payload, { refresh: false })
  if (!res.ok) {
    errors.value = res.error?.fieldErrors || {}
    submitError.value = res.error?.message || 'Gagal memperbarui data admisi.'
    showToast({
      type: 'error',
      title: res.error?.isValidation ? 'Validasi Gagal' : 'Gagal Memperbarui Admisi',
      message: submitError.value,
    })
    return
  }

  showToast({
    type: 'success',
    title: 'Data Admisi Diperbarui',
    message: `Data admisi ${patientSummary.value.patient_name} berhasil diperbarui.`,
  })

  redirectTimer = setTimeout(() => {
    router.push('/admisi')
  }, 550)
}

const handleCancel = () => {
  router.push('/admisi')
}
</script>

<template>
  <div class="page-container admission-edit-page">
    <AppToast
      :show="toast.show"
      :type="toast.type"
      :title="toast.title"
      :message="toast.message"
      @close="closeToast"
    />

    <MasterDataPageHeader
      title="Edit Data Admisi"
      subtitle="Perbarui rincian data admisi pasien, kunjungan poliklinik, asal rujukan, dan data keluarga terdekat."
      :breadcrumbs="[
        { label: 'Home', active: false },
        { label: 'Data Admisi Pasien', active: false },
        { label: 'Edit Data Admisi', active: true }
      ]"
      badge="Admisi Pasien"
    >
      <template #actions>
        <button
          type="button"
          class="btn-secondary btn-header-back"
          @click="handleCancel"
        >
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="15 18 9 12 15 6"></polyline>
          </svg>
          <span>Kembali ke Data Admisi</span>
        </button>
      </template>
    </MasterDataPageHeader>

    <div v-if="isLoading" class="card" style="padding: 2.5rem; text-align: center;">
      Memuat data detail admisi...
    </div>

    <div v-else-if="loadError" class="card" style="padding: 2rem; text-align: center;">
      <h2 class="card-title" style="margin-bottom: 0.5rem;">Gagal memuat data admisi.</h2>
      <p style="color: #dc2626; margin-bottom: 1.25rem;">{{ loadError }}</p>
      <div style="display: flex; justify-content: center; gap: 0.75rem;">
        <button type="button" class="btn-primary" @click="loadRecord">Coba Lagi</button>
        <button type="button" class="btn-secondary btn-header-back" @click="handleCancel">Kembali</button>
      </div>
    </div>

    <div v-else class="page-content">
      <div class="card patient-info-card">
        <div class="card-header-bar">
          <div class="header-left">
            <div class="header-icon-box" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
              </svg>
            </div>
            <div>
              <h2 class="card-title">DATA PASIEN</h2>
              <p class="card-subtitle">Ringkasan identitas pasien yang sedang diperbarui data admisinya</p>
            </div>
          </div>

          <div class="queue-pill-wrap">
            <span class="queue-badge-chip font-mono">No. Antrean: {{ patientSummary.queue_number }}</span>
          </div>
        </div>

        <div class="patient-summary-body">
          <div class="patient-kv-list">
            <div class="kv-row">
              <span class="kv-label">No. RM</span>
              <span class="kv-colon">:</span>
              <span class="kv-value">
                <span class="rm-tag font-mono">{{ patientSummary.medical_record_number }}</span>
              </span>
            </div>
            <div class="kv-row">
              <span class="kv-label">Nama</span>
              <span class="kv-colon">:</span>
              <span class="kv-value font-bold">{{ patientSummary.patient_name }} ({{ patientSummary.gender }})</span>
            </div>
            <div class="kv-row">
              <span class="kv-label">Tanggal Lahir</span>
              <span class="kv-colon">:</span>
              <span class="kv-value">{{ formatDateIndo(patientSummary.birth_date) }}</span>
            </div>
            <div class="kv-row">
              <span class="kv-label">Alamat</span>
              <span class="kv-colon">:</span>
              <span class="kv-value">{{ patientSummary.address }}</span>
            </div>
          </div>
        </div>
      </div>

      <div class="card form-edit-card">
        <div class="card-header-bar">
          <div class="header-left">
            <div class="header-icon-box" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
              </svg>
            </div>
            <div>
              <h2 class="card-title">FORM EDIT</h2>
              <p class="card-subtitle">Sesuaikan data admisi, data visit poliklinik, dan keluarga terdekat pasien</p>
            </div>
          </div>

          <div class="header-right">
            <span class="required-hint"><span class="required-mark">*</span> Wajib diisi</span>
          </div>
        </div>

        <form autocomplete="off" class="edit-admission-form" @submit.prevent="handleUpdate">
          <div
            v-if="!canChangeClinic || isServiceLocked || isHeaderLocked"
            style="margin: 1rem 1.5rem 0; padding: 0.75rem 1rem; border-radius: 8px; background: #fffbeb; border: 1px solid #fde68a; color: #92400e; font-size: 0.84rem;"
          >
            <strong>Pembatasan Perubahan Pelayanan:</strong>
            {{ cannotChangeReason || 'Kunjungan pada admisi ini sudah diproses. Data penjamin dan waktu admisi dikunci.' }}
          </div>

          <div
            v-if="submitError"
            role="alert"
            style="margin: 1rem 1.5rem 0; padding: 0.75rem 1rem; border-radius: 8px; background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; font-size: 0.84rem;"
          >
            {{ submitError }}
          </div>

          <div class="edit-form-grid">
            <div class="sub-panel">
              <div class="section-title-bar">
                <span class="section-badge">1</span>
                <span class="section-heading">Data Admisi Pasien</span>
              </div>

              <div class="panel-fields">
                <div class="h-form-row" :class="{ 'has-error': errors.admission_datetime }">
                  <label class="h-label" for="edit-admission-datetime">
                    Waktu Admisi <span class="required-mark">*</span>
                  </label>
                  <div class="h-control">
                    <input
                      id="edit-admission-datetime"
                      v-model="form.admission_datetime"
                      type="text"
                      class="form-input font-mono"
                      placeholder="DD-MM-YYYY HH:mm:ss"
                      :disabled="isSubmitting || isServiceLocked || isHeaderLocked"
                      autocomplete="off"
                      @change="handleDateTimeChange"
                    />
                    <span v-if="errors.admission_datetime" class="error-message">{{ errors.admission_datetime }}</span>
                  </div>
                </div>

                <div class="h-form-row" :class="{ 'has-error': errors.guarantor_id }">
                  <label class="h-label" for="edit-guarantor">
                    Jenis Asuransi <span class="required-mark">*</span>
                  </label>
                  <div class="h-control">
                    <div class="select-wrap">
                      <select
                        id="edit-guarantor"
                        v-model="form.guarantor_id"
                        class="form-select custom-select"
                        :disabled="isSubmitting || isServiceLocked || isHeaderLocked"
                        @change="handleGuarantorChange"
                      >
                        <option value="">-- Pilih Jenis Asuransi --</option>
                        <option v-for="g in guarantors" :key="g.id" :value="String(g.id)">
                          {{ g.name }}
                        </option>
                      </select>
                      <svg class="select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="6 9 12 15 18 9"></polyline>
                      </svg>
                    </div>
                    <span v-if="errors.guarantor_id || errors.guarantor" class="error-message">{{ errors.guarantor_id || errors.guarantor }}</span>
                  </div>
                </div>

                <div class="h-form-row" :class="{ 'has-error': errors.insurance_number }">
                  <label class="h-label" for="edit-insurance-number">
                    No. Asuransi <span v-if="isBpjs" class="required-mark">*</span>
                  </label>
                  <div class="h-control">
                    <input
                      id="edit-insurance-number"
                      v-model="form.insurance_number"
                      type="text"
                      maxlength="30"
                      class="form-input font-mono"
                      :disabled="isSubmitting || isSelfPay || isServiceLocked || isHeaderLocked"
                      :placeholder="isSelfPay ? 'Tidak diperlukan untuk UMUM' : 'Masukkan Nomor Kartu Asuransi / BPJS'"
                      autocomplete="off"
                    />
                    <span v-if="errors.insurance_number" class="error-message">{{ errors.insurance_number }}</span>
                  </div>
                </div>

                <div class="h-form-row" :class="{ 'has-error': errors.referral_source_id }">
                  <label class="h-label" for="edit-referral-source">Asal Rujukan</label>
                  <div class="h-control">
                    <div class="select-wrap">
                      <select
                        id="edit-referral-source"
                        v-model="form.referral_source_id"
                        class="form-select custom-select"
                        :disabled="isSubmitting"
                        @change="handleReferralChange"
                      >
                        <option value="">-- Pilih Asal Rujukan --</option>
                        <option v-for="r in referralSources" :key="r.id" :value="String(r.id)">
                          {{ r.name }}
                        </option>
                      </select>
                      <svg class="select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="6 9 12 15 18 9"></polyline>
                      </svg>
                    </div>
                  </div>
                </div>

                <div class="h-form-row" :class="{ 'has-error': errors.referral_name }">
                  <label class="h-label" for="edit-referral-name">
                    Nama Asal Rujukan <span v-if="!isReferralNameDisabled" class="required-mark">*</span>
                  </label>
                  <div class="h-control">
                    <input
                      id="edit-referral-name"
                      v-model="form.referral_name"
                      type="text"
                      maxlength="255"
                      class="form-input"
                      :disabled="isSubmitting || isReferralNameDisabled"
                      :placeholder="isReferralNameDisabled ? 'Datang Sendiri' : 'Nama Asal Rujukan'"
                      autocomplete="off"
                    />
                    <span v-if="errors.referral_name" class="error-message">{{ errors.referral_name }}</span>
                  </div>
                </div>

                <div class="h-form-row">
                  <label class="h-label" for="edit-notes">Catatan</label>
                  <div class="h-control">
                    <input
                      id="edit-notes"
                      v-model="form.notes"
                      type="text"
                      maxlength="2000"
                      class="form-input"
                      :disabled="isSubmitting"
                      placeholder="Catatan admisi"
                      autocomplete="off"
                    />
                  </div>
                </div>
              </div>
            </div>

            <div class="right-panels-stack">
              <div class="sub-panel">
                <div class="section-title-bar">
                  <span class="section-badge">2</span>
                  <span class="section-heading">Data Visit Pasien</span>
                </div>

                <div class="panel-fields">
                  <div class="h-form-row">
                    <label class="h-label" for="edit-visit-type">Jenis Visit</label>
                    <div class="h-control">
                      <div class="select-wrap">
                        <select id="edit-visit-type" v-model="form.visit_type" class="form-select custom-select" :disabled="isSubmitting">
                          <option v-for="v in ADMISSION_VISIT_TYPE_OPTIONS" :key="v.value" :value="v.value">
                            {{ v.label }}
                          </option>
                        </select>
                        <svg class="select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                          <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                      </div>
                    </div>
                  </div>

                  <div class="h-form-row" :class="{ 'has-error': errors.polyclinic_id || errors.polyclinic }">
                    <label class="h-label" for="edit-clinic">
                      Klinik <span class="required-mark">*</span>
                    </label>
                    <div class="h-control">
                      <div class="select-wrap">
                        <select
                          id="edit-clinic"
                          v-model="form.polyclinic_id"
                          class="form-select custom-select"
                          :disabled="isSubmitting || !canChangeClinic"
                          @change="handleClinicChange"
                        >
                          <option value="">-- silahkan pilih --</option>
                          <option v-for="poly in polyclinics" :key="poly.id" :value="String(poly.id)">
                            {{ poly.name }}
                          </option>
                        </select>
                        <svg class="select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                          <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                      </div>
                      <span v-if="errors.polyclinic_id || errors.polyclinic" class="error-message">{{ errors.polyclinic_id || errors.polyclinic }}</span>
                    </div>
                  </div>

                  <div v-if="isClinicChanged" class="h-form-row" :class="{ 'has-error': errors.reason }">
                    <label class="h-label" for="edit-clinic-reason">
                      Alasan Pindah Poli <span class="required-mark">*</span>
                    </label>
                    <div class="h-control">
                      <input
                        id="edit-clinic-reason"
                        v-model="form.reason"
                        type="text"
                        maxlength="500"
                        class="form-input"
                        :disabled="isSubmitting"
                        placeholder="Wajib diisi saat memindahkan poliklinik pasien"
                        autocomplete="off"
                      />
                      <span v-if="errors.reason" class="error-message">{{ errors.reason }}</span>
                    </div>
                  </div>

                  <div class="h-form-row" :class="{ 'has-error': errors.case_type }">
                    <label class="h-label" for="edit-case-type">Kasus</label>
                    <div class="h-control">
                      <div class="select-wrap">
                        <select id="edit-case-type" v-model="form.case_type" class="form-select custom-select" :disabled="isSubmitting">
                          <option v-for="c in ADMISSION_CASE_TYPE_OPTIONS" :key="c.value" :value="c.value">
                            {{ c.label }}
                          </option>
                        </select>
                        <svg class="select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                          <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                      </div>
                    </div>
                  </div>

                  <div class="h-form-row" :class="{ 'has-error': errors.doctor_id || errors.doctor }">
                    <label class="h-label" for="edit-doctor">
                      Dokter Klinik <span class="required-mark">*</span>
                    </label>
                    <div class="h-control">
                      <div class="select-wrap">
                        <select
                          id="edit-doctor"
                          v-model="form.doctor_id"
                          class="form-select custom-select"
                          :disabled="isSubmitting || isServiceLocked || !form.polyclinic_id || doctorState === 'loading' || doctors.length === 0"
                        >
                          <option value="">{{ doctorPlaceholder }}</option>
                          <option v-for="doc in doctors" :key="doc.id" :value="String(doc.id)">
                            {{ doc.label || doc.name }}
                          </option>
                        </select>
                        <svg class="select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                          <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                      </div>
                      <span v-if="errors.doctor_id || errors.doctor" class="error-message">{{ errors.doctor_id || errors.doctor }}</span>
                    </div>
                  </div>
                </div>
              </div>

              <div class="sub-panel">
                <div class="section-title-bar">
                  <span class="section-badge">3</span>
                  <span class="section-heading">Data Keluarga Terdekat Pasien</span>
                </div>

                <div class="panel-fields">
                  <div class="h-form-row">
                    <label class="h-label" for="edit-family-name">Nama</label>
                    <div class="h-control">
                      <input
                        id="edit-family-name"
                        v-model="form.family_name"
                        type="text"
                        maxlength="255"
                        class="form-input"
                        :disabled="isSubmitting"
                        placeholder="Nama keluarga terdekat"
                        autocomplete="off"
                      />
                    </div>
                  </div>

                  <div class="h-form-row">
                    <label class="h-label" for="edit-family-relationship">Hubungan</label>
                    <div class="h-control">
                      <input
                        id="edit-family-relationship"
                        v-model="form.family_relationship"
                        type="text"
                        maxlength="255"
                        class="form-input"
                        :disabled="isSubmitting"
                        placeholder="Contoh: Saudara, Suami, Istri, Orang Tua"
                        autocomplete="off"
                      />
                    </div>
                  </div>

                  <div class="h-form-row">
                    <label class="h-label" for="edit-family-phone">No. HP</label>
                    <div class="h-control">
                      <input
                        id="edit-family-phone"
                        v-model="form.family_phone"
                        type="tel"
                        maxlength="255"
                        class="form-input"
                        :disabled="isSubmitting"
                        placeholder="No. HP keluarga terdekat"
                        autocomplete="off"
                      />
                    </div>
                  </div>

                  <div class="h-form-row">
                    <label class="h-label" for="edit-family-address">Alamat</label>
                    <div class="h-control">
                      <input
                        id="edit-family-address"
                        v-model="form.family_address"
                        type="text"
                        maxlength="255"
                        class="form-input"
                        :disabled="isSubmitting"
                        placeholder="Alamat keluarga terdekat"
                        autocomplete="off"
                      />
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="form-footer-bar">
            <button
              type="button"
              class="btn-cancel btn-batal"
              :disabled="isSubmitting"
              @click="handleCancel"
            >
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
              </svg>
              <span>Batal</span>
            </button>

            <button
              type="submit"
              class="btn-primary btn-save btn-update"
              :disabled="isSubmitting"
            >
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                <polyline points="17 21 17 13 7 13 7 21"></polyline>
                <polyline points="7 3 7 8 15 8"></polyline>
              </svg>
              <span>{{ isSubmitting ? 'Menyimpan...' : 'Update' }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<style scoped>
.admission-edit-page {
  animation: fadeIn 0.25s ease-out;
}

@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(4px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.btn-header-back {
  height: 40px;
  padding: 0 1rem;
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  background: #ffffff;
  color: var(--color-text-navy);
  border: 1px solid var(--color-border-soft);
  border-radius: 8px;
  font-size: 0.85rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.15s ease;
  font-family: inherit;
  white-space: nowrap;
}

.btn-header-back:hover {
  background: #f8fafc;
  border-color: #cbd5e1;
}

.btn-header-back svg {
  width: 16px;
  height: 16px;
  flex-shrink: 0;
}

/* Shared Card Header */
.patient-info-card,
.form-edit-card {
  background: var(--color-card-bg);
  border: 1px solid var(--color-border-soft);
  border-radius: 12px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.02);
  overflow: hidden;
}

.card-header-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1.15rem 1.5rem;
  border-bottom: 1px solid var(--color-border-soft);
  background: #ffffff;
  gap: 1rem;
  flex-wrap: wrap;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 0.85rem;
}

.header-icon-box {
  width: 38px;
  height: 38px;
  border-radius: 10px;
  background: var(--color-primary-light);
  color: var(--color-primary);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.header-icon-box svg {
  width: 19px;
  height: 19px;
}

.card-title {
  margin: 0;
  font-size: 1.05rem;
  font-weight: 700;
  color: var(--color-text-navy);
  letter-spacing: -0.01em;
}

.card-subtitle {
  margin: 0.12rem 0 0 0;
  font-size: 0.825rem;
  color: var(--color-text-secondary);
}

.queue-badge-chip {
  display: inline-flex;
  align-items: center;
  background: var(--color-primary-light);
  color: var(--color-primary-dark);
  font-size: 0.8rem;
  font-weight: 700;
  padding: 0.25rem 0.75rem;
  border-radius: 9999px;
}

.required-hint {
  font-size: 0.8rem;
  color: var(--color-text-secondary);
  font-weight: 500;
}

.required-mark {
  color: var(--color-danger);
  font-weight: 700;
}

/* Patient Summary Card Body */
.patient-summary-body {
  padding: 1.15rem 1.5rem;
  background: #ffffff;
}

.patient-kv-list {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.kv-row {
  display: grid;
  grid-template-columns: 95px 14px 1fr;
  align-items: baseline;
  font-size: 0.875rem;
  line-height: 1.45;
}

.kv-label {
  font-weight: 600;
  color: var(--color-text-secondary);
}

.kv-colon {
  font-weight: 600;
  color: var(--color-text-secondary);
}

.kv-value {
  color: var(--color-text-navy);
}

.rm-tag {
  display: inline-block;
  background: #f1f5f9;
  color: var(--color-text-navy);
  font-weight: 700;
  font-size: 0.825rem;
  padding: 0.1rem 0.5rem;
  border-radius: 5px;
}

/* Form Edit Grid */
.edit-form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1.5rem;
  padding: 1.5rem;
  align-items: start;
}

.right-panels-stack {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.sub-panel {
  border: 1px solid var(--color-border-soft);
  border-radius: 10px;
  padding: 1.25rem 1.35rem;
  background: #ffffff;
}

.section-title-bar {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  padding-bottom: 0.7rem;
  border-bottom: 1px solid var(--color-border-soft);
  margin-bottom: 1.1rem;
}

.section-badge {
  width: 24px;
  height: 24px;
  border-radius: 50%;
  background: var(--color-primary-light);
  color: var(--color-primary);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.75rem;
  font-weight: 700;
  flex-shrink: 0;
}

.section-heading {
  font-size: 0.95rem;
  font-weight: 700;
  color: var(--color-text-navy);
}

.panel-fields {
  display: flex;
  flex-direction: column;
  gap: 0.9rem;
}

.h-form-row {
  display: grid;
  grid-template-columns: 155px 1fr;
  gap: 0.75rem;
  align-items: start;
}

.h-label {
  padding-top: 0.58rem;
  font-size: 0.84rem;
  font-weight: 600;
  color: var(--color-text-navy);
}

.h-control {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
  min-width: 0;
}

.form-input,
.form-select {
  width: 100%;
  height: 40px;
  padding: 0 0.85rem;
  border: 1px solid var(--color-border-soft);
  border-radius: 8px;
  font-size: 0.875rem;
  color: var(--color-text-navy);
  background-color: #ffffff;
  font-family: inherit;
  box-sizing: border-box;
  transition: all 0.15s ease;
}

.form-input:disabled {
  background-color: #f1f5f9;
  color: #94a3b8;
  cursor: not-allowed;
}

.form-input:focus,
.form-select:focus {
  outline: none;
  border-color: var(--color-primary);
  box-shadow: 0 0 0 3px var(--color-primary-light);
}

.select-wrap {
  position: relative;
  display: flex;
  align-items: center;
}

.custom-select {
  appearance: none;
  -webkit-appearance: none;
  padding-right: 2.25rem;
  cursor: pointer;
}

.select-chevron {
  position: absolute;
  right: 0.75rem;
  top: 50%;
  transform: translateY(-50%);
  width: 15px;
  height: 15px;
  color: var(--color-text-secondary);
  pointer-events: none;
}

.h-form-row.has-error .form-input,
.h-form-row.has-error .form-select {
  border-color: var(--color-danger);
}

.h-form-row.has-error .form-input:focus,
.h-form-row.has-error .form-select:focus {
  box-shadow: 0 0 0 3px var(--color-danger-bg);
}

.error-message {
  font-size: 0.78rem;
  color: var(--color-danger);
}

/* Form Footer Action Bar */
.form-footer-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 1.15rem 1.5rem;
  border-top: 1px solid var(--color-border-soft);
  background: #f8fafc;
  gap: 1rem;
  flex-wrap: wrap;
}

.btn-batal {
  height: 40px;
  padding: 0 1.25rem;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.45rem;
  background: #ffffff;
  color: var(--color-text-secondary);
  border: 1px solid var(--color-border-soft);
  border-radius: 8px;
  font-size: 0.875rem;
  font-weight: 600;
  font-family: inherit;
  cursor: pointer;
  transition: all 0.15s ease;
  white-space: nowrap;
}

.btn-batal:hover {
  background: #f1f5f9;
  border-color: #cbd5e1;
  color: var(--color-text-navy);
}

.btn-batal svg {
  width: 16px;
  height: 16px;
  flex-shrink: 0;
}

.btn-update {
  height: 40px;
  padding: 0 1.5rem;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  background: var(--color-primary);
  color: #ffffff;
  border: none;
  border-radius: 8px;
  font-size: 0.875rem;
  font-weight: 600;
  font-family: inherit;
  cursor: pointer;
  box-shadow: 0 2px 6px rgba(8, 127, 120, 0.2);
  transition: all 0.15s ease;
  white-space: nowrap;
}

.btn-update:hover:not(:disabled) {
  background: var(--color-primary-dark);
  box-shadow: 0 4px 12px rgba(8, 127, 120, 0.28);
  transform: translateY(-1px);
}

.btn-update:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.btn-update svg {
  width: 16px;
  height: 16px;
  flex-shrink: 0;
}

.font-mono {
  font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
}

.font-bold {
  font-weight: 700;
}

@media (max-width: 1024px) {
  .edit-form-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 640px) {
  .edit-form-grid {
    padding: 1.15rem;
  }

  .h-form-row {
    grid-template-columns: 1fr;
    gap: 0.35rem;
  }

  .h-label {
    padding-top: 0;
  }

  .form-footer-bar {
    flex-direction: column-reverse;
    align-items: stretch;
  }

  .btn-batal,
  .btn-update {
    width: 100%;
    justify-content: center;
  }
}
</style>

