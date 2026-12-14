<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import MasterDataPageHeader from '@/components/master-data/shared/MasterDataPageHeader.vue'
import { useToast } from '@/composables/core/useToast'
import {
  EMERGENCY_RELATIONSHIP_OPTIONS,
  PATIENT_BLOOD_TYPE_OPTIONS,
  PATIENT_CATEGORY_OPTIONS,
  PATIENT_GENDER_OPTIONS,
  PATIENT_MARITAL_STATUS_OPTIONS,
  PATIENT_NATIONALITY_OPTIONS,
  PATIENT_RELIGION_OPTIONS,
  buildPatientPayload,
  computeAgeYearsMonths,
  createEmptyPatientForm,
  isBpjsOrInsuranceGuarantor,
  isSelfPayGuarantor,
  mapPatientDetailToForm,
  validatePatientForm,
} from '@/composables/registration/patient.helpers'
import { usePatients } from '@/composables/registration/usePatients'
import lookupService from '@/services/lookup.service'
import PatientRegionCascadeFields from './components/PatientRegionCascadeFields.vue'

const route = useRoute()
const router = useRouter()
const toast = useToast()

const editingPatientId = computed(() => {
  const id = route?.params?.id
  return id ? String(id) : ''
})
const isEditMode = computed(() => Boolean(editingPatientId.value))

const {
  saving: isSubmitting,
  guarantors,
  guarantorsLoading,
  guarantorsError,
  fetchGuarantors,
  fetchPatientDetail,
  createPatientRecord,
  updatePatientRecord,
} = usePatients()

const form = ref(createEmptyPatientForm())
const originalFormSnapshot = ref(createEmptyPatientForm())
const existingMedicalRecordNumber = ref('')
const initialRegion = ref(null)
const isLoadingDetail = ref(false)
const detailLoadError = ref('')
const errors = ref({})
const submitError = ref('')
const isSuccessModalOpen = ref(false)
const registeredPatient = ref(null)
const ihsNotice = ref('')

const educations = ref([])
const loadingEducations = ref(false)
const educationsError = ref('')

const occupations = ref([])
const loadingOccupations = ref(false)
const occupationsError = ref('')

const selectedGuarantor = computed(
  () => guarantors.value.find((g) => String(g.id) === String(form.value.guarantor_id)) || null,
)
const isSelfPay = computed(() => isSelfPayGuarantor(selectedGuarantor.value))
const isBpjsOrInsurance = computed(() => isBpjsOrInsuranceGuarantor(selectedGuarantor.value))
const computedAge = computed(() => computeAgeYearsMonths(form.value.birth_date))

watch(
  () => form.value.guarantor_id,
  () => {
    delete errors.value.guarantor_id
    if (isSelfPay.value) {
      form.value.insurance_number = ''
      form.value.hak_kelas = ''
      delete errors.value.insurance_number
      delete errors.value.hak_kelas
    }
  },
)

async function loadEducations() {
  loadingEducations.value = true
  educationsError.value = ''
  try {
    const res = await lookupService.getEducations()
    educations.value = Array.isArray(res) ? res : []
  } catch {
    educations.value = []
    educationsError.value = 'Gagal memuat pilihan pendidikan.'
  } finally {
    loadingEducations.value = false
  }
}

async function loadOccupations() {
  loadingOccupations.value = true
  occupationsError.value = ''
  try {
    const res = await lookupService.getOccupations()
    occupations.value = Array.isArray(res) ? res : []
  } catch {
    occupations.value = []
    occupationsError.value = 'Gagal memuat pilihan pekerjaan.'
  } finally {
    loadingOccupations.value = false
  }
}

async function loadPatientForEdit(id) {
  if (!id) {
    existingMedicalRecordNumber.value = ''
    initialRegion.value = null
    detailLoadError.value = ''
    originalFormSnapshot.value = createEmptyPatientForm()
    form.value = createEmptyPatientForm()
    return
  }

  isLoadingDetail.value = true
  detailLoadError.value = ''
  try {
    const detail = await fetchPatientDetail(id)
    existingMedicalRecordNumber.value = detail.medical_record_number || ''
    initialRegion.value = detail.region || null
    const mapped = mapPatientDetailToForm(detail)
    originalFormSnapshot.value = {
      ...mapped,
      emergency_contact: { ...mapped.emergency_contact },
    }
    form.value = {
      ...mapped,
      emergency_contact: { ...mapped.emergency_contact },
    }
  } catch (err) {
    detailLoadError.value = err?.response?.data?.message || err?.message || 'Data pasien tidak ditemukan.'
  } finally {
    isLoadingDetail.value = false
  }
}

onMounted(() => {
  fetchGuarantors()
  loadEducations()
  loadOccupations()
  if (editingPatientId.value) {
    loadPatientForEdit(editingPatientId.value)
  }
})

watch(editingPatientId, (nextId, prevId) => {
  if (nextId !== prevId) {
    loadPatientForEdit(nextId)
  }
})

function clearFieldError(field) {
  if (errors.value[field]) {
    delete errors.value[field]
  }
}

function handleCheckIhsStatus() {
  const cleanNik = String(form.value.nik || '').trim()
  if (!/^\d{16}$/.test(cleanNik)) {
    ihsNotice.value = 'Masukkan 16 digit NIK terlebih dahulu sebelum memeriksa integrasi No. IHS.'
    toast.error(ihsNotice.value, 'NIK Belum Lengkap')
    return
  }

  ihsNotice.value =
    'Integrasi SATUSEHAT belum dikonfigurasi pada server ini. No. IHS tidak diisi secara simulasi dan hanya terisi jika integrasi resmi aktif atau diisi manual.'
  toast.error(ihsNotice.value, 'Integrasi SATUSEHAT Belum Aktif')
}

function handleReset() {
  if (isEditMode.value) {
    form.value = {
      ...originalFormSnapshot.value,
      emergency_contact: { ...originalFormSnapshot.value.emergency_contact },
    }
  } else {
    form.value = createEmptyPatientForm()
  }
  errors.value = {}
  submitError.value = ''
  ihsNotice.value = ''
}

async function handleSubmit() {
  if (isSubmitting.value) return

  const check = validatePatientForm(form.value, {
    isBpjsOrInsurance: isBpjsOrInsurance.value,
  })
  if (!check.valid) {
    errors.value = check.errors
    submitError.value = 'Periksa field bertanda bintang (*) yang belum terisi dengan benar.'
    toast.error(submitError.value, 'Validasi Belum Lengkap')
    return
  }

  errors.value = {}
  submitError.value = ''

  const payload = buildPatientPayload(form.value, {
    selectedGuarantor: selectedGuarantor.value,
  })

  const result = isEditMode.value
    ? await updatePatientRecord(editingPatientId.value, payload)
    : await createPatientRecord(payload)

  if (!result.ok) {
    if (result.inFlight) return
    const errInfo = result.error || {}
    errors.value = errInfo.fieldErrors || {}
    submitError.value = errInfo.message || 'Gagal menyimpan data pasien.'
    toast.error(submitError.value, errInfo.isValidation ? 'Validasi Gagal' : 'Gagal Menyimpan')
    return
  }

  registeredPatient.value = result.data
  isSuccessModalOpen.value = true
  toast.success(
    isEditMode.value
      ? `Data pasien ${result.data.name} (No. RM ${result.data.medical_record_number}) berhasil diperbarui.`
      : `Pasien ${result.data.name} terdaftar dengan No. RM ${result.data.medical_record_number}.`,
    isEditMode.value ? 'Perubahan Disimpan' : 'Pendaftaran Berhasil',
  )
}

function handleBatal() {
  router.push('/pendaftaran')
}

function registerAnother() {
  isSuccessModalOpen.value = false
  handleReset()
}

function goToSearch() {
  isSuccessModalOpen.value = false
  router.push('/pendaftaran')
}

function goToAdmission() {
  const patientId = registeredPatient.value?.id
  isSuccessModalOpen.value = false
  if (patientId) {
    router.push({ path: '/admisi', query: { patient_id: patientId } })
  } else {
    router.push('/admisi')
  }
}
</script>

<template>
  <div class="page-container new-patient-page">
    <MasterDataPageHeader
      :title="isEditMode ? 'Edit Data Pasien' : 'Pendaftaran Pasien Baru'"
      :subtitle="isEditMode ? 'Pembaruan profil identitas pasien lama tanpa mengubah nomor rekam medis' : 'Formulir registrasi profil pasien SIMRS — data identitas kependudukan dan pasien'"
      :breadcrumbs="[
        { label: 'Home', active: false },
        { label: 'Data Pasien', active: false },
        { label: isEditMode ? 'Edit Data Pasien' : 'Pendaftaran Pasien Baru', active: true },
      ]"
      :badge="isEditMode ? 'Edit Pasien' : 'Registrasi Pasien'"
    >
      <template #actions>
        <button
          type="button"
          class="btn-secondary btn-header-action"
          @click="handleBatal"
        >
          <span>Kembali ke Pencarian</span>
        </button>
      </template>
    </MasterDataPageHeader>

    <div class="page-content">
      <div class="card form-card-container">
        <div class="form-card-header">
          <div>
            <h2 class="card-title">{{ isEditMode ? 'FORM EDIT PASIEN' : 'FORM TAMBAH' }}</h2>
            <p class="card-subtitle">
              {{ isEditMode ? `No. Rekam Medis: ${existingMedicalRecordNumber || '—'} (tetap sesuai BR-07)` : 'Lengkapi identitas kependudukan, alamat wilayah berjenjang, data sosial, dan penjamin pasien' }}
            </p>
          </div>
          <span class="required-hint"><span class="required-mark">*</span> Wajib diisi</span>
        </div>

        <div v-if="isLoadingDetail" style="padding: 2rem; text-align: center; color: #64748b;">
          Memuat data identitas pasien...
        </div>

        <div v-else-if="detailLoadError" class="submit-error-banner" role="alert" style="margin: 1.5rem;">
          {{ detailLoadError }}
        </div>

        <form v-else autocomplete="off" class="registration-form" @submit.prevent="handleSubmit">
          <div v-if="submitError" class="submit-error-banner" role="alert">
            {{ submitError }}
          </div>

          <div class="form-grid-layout">
            <div class="form-col">
              <div class="section-title-bar">
                <span class="section-badge">1</span>
                <span class="section-heading">Data Identitas &amp; Kependudukan</span>
              </div>

              <div class="form-group" :class="{ 'has-error': errors.nik }">
                <div class="label-wrapper">
                  <label class="form-label" for="nik">
                    NIK/No. KTP/KIA <span class="required-mark">*</span>
                  </label>
                  <span class="counter-text" :class="{ 'counter-valid': form.nik.length === 16 }">
                    {{ form.nik.length }}/16 Digit
                  </span>
                </div>
                <input
                  id="nik"
                  v-model="form.nik"
                  type="text"
                  maxlength="16"
                  class="form-input font-mono"
                  placeholder="16 digit NIK"
                  autocomplete="off"
                  @input="clearFieldError('nik')"
                />
                <span v-if="errors.nik" class="error-message">{{ errors.nik }}</span>
              </div>

              <div class="form-group">
                <label class="form-label" for="ihs">No. IHS (Opsional)</label>
                <div class="input-action-group">
                  <input
                    id="ihs"
                    v-model="form.ihs_number"
                    type="text"
                    class="form-input"
                    placeholder="Isi jika No. IHS resmi sudah tersedia"
                    autocomplete="off"
                    @input="clearFieldError('ihs_number')"
                  />
                  <button
                    type="button"
                    class="btn-refresh-ihs"
                    @click="handleCheckIhsStatus"
                  >
                    Cek SATUSEHAT
                  </button>
                </div>
                <span v-if="ihsNotice" class="hint-warning">{{ ihsNotice }}</span>
              </div>

              <div class="form-group" :class="{ 'has-error': errors.name }">
                <label class="form-label" for="name">
                  Nama Lengkap <span class="required-mark">*</span>
                </label>
                <input
                  id="name"
                  v-model="form.name"
                  type="text"
                  maxlength="50"
                  class="form-input"
                  placeholder="Nama lengkap pasien"
                  autocomplete="off"
                  @input="clearFieldError('name')"
                />
                <span v-if="errors.name" class="error-message">{{ errors.name }}</span>
              </div>

              <div class="form-row-2">
                <div class="form-group" :class="{ 'has-error': errors.birth_place }">
                  <label class="form-label" for="birth_place">
                    Tempat Lahir <span class="required-mark">*</span>
                  </label>
                  <input
                    id="birth_place"
                    v-model="form.birth_place"
                    type="text"
                    maxlength="50"
                    class="form-input"
                    placeholder="Tempat lahir"
                    autocomplete="off"
                    @input="clearFieldError('birth_place')"
                  />
                  <span v-if="errors.birth_place" class="error-message">{{ errors.birth_place }}</span>
                </div>

                <div class="form-group" :class="{ 'has-error': errors.birth_date }">
                  <div class="label-wrapper">
                    <label class="form-label" for="birth_date">
                      Tanggal Lahir <span class="required-mark">*</span>
                    </label>
                    <span v-if="computedAge" class="age-badge">{{ computedAge }}</span>
                  </div>
                  <input
                    id="birth_date"
                    v-model="form.birth_date"
                    type="date"
                    class="form-input"
                    @input="clearFieldError('birth_date')"
                  />
                  <span v-if="errors.birth_date" class="error-message">{{ errors.birth_date }}</span>
                </div>
              </div>

              <div class="form-row-2">
                <div class="form-group" :class="{ 'has-error': errors.gender }">
                  <label class="form-label">
                    Jenis Kelamin <span class="required-mark">*</span>
                  </label>
                  <div class="radio-cards-row">
                    <label
                      v-for="opt in PATIENT_GENDER_OPTIONS"
                      :key="opt.value"
                      class="radio-item"
                      :class="{ active: form.gender === opt.value }"
                    >
                      <input
                        v-model="form.gender"
                        type="radio"
                        :value="opt.value"
                        name="gender"
                        @change="clearFieldError('gender')"
                      />
                      <span>{{ opt.label }}</span>
                    </label>
                  </div>
                  <span v-if="errors.gender" class="error-message">{{ errors.gender }}</span>
                </div>

                <div class="form-group">
                  <label class="form-label">Kebangsaan</label>
                  <div class="radio-cards-row">
                    <label
                      v-for="nat in PATIENT_NATIONALITY_OPTIONS"
                      :key="nat.value"
                      class="radio-item"
                      :class="{ active: form.nationality === nat.value }"
                    >
                      <input
                        v-model="form.nationality"
                        type="radio"
                        :value="nat.value"
                        name="nationality"
                      />
                      <span>{{ nat.label }}</span>
                    </label>
                  </div>
                </div>
              </div>

              <div class="form-group" :class="{ 'has-error': errors.address }">
                <label class="form-label" for="address">
                  Alamat <span class="required-mark">*</span>
                </label>
                <textarea
                  id="address"
                  v-model="form.address"
                  class="form-textarea"
                  rows="3"
                  maxlength="255"
                  placeholder="Alamat lengkap (Jalan/RT/RW)"
                  @input="clearFieldError('address')"
                />
                <span v-if="errors.address" class="error-message">{{ errors.address }}</span>
              </div>

              <div class="form-group">
                <label class="form-label">
                  Wilayah Administratif <span class="required-mark">*</span>
                </label>
                <PatientRegionCascadeFields
                  v-model:province-id="form.province_id"
                  v-model:regency-id="form.regency_id"
                  v-model:district-id="form.district_id"
                  v-model:village-id="form.village_id"
                  :initial-region="initialRegion"
                  :errors="errors"
                  :disabled="isSubmitting"
                  @update:province-id="clearFieldError('province_id')"
                  @update:regency-id="clearFieldError('regency_id')"
                  @update:district-id="clearFieldError('district_id')"
                  @update:village-id="clearFieldError('village_id')"
                />
              </div>

              <div class="form-row-2">
                <div class="form-group">
                  <label class="form-label" for="postal_code">Kode Pos</label>
                  <input
                    id="postal_code"
                    v-model="form.postal_code"
                    type="text"
                    maxlength="50"
                    class="form-input"
                    placeholder="Kode pos"
                    autocomplete="off"
                  />
                </div>

                <div class="form-group" :class="{ 'has-error': errors.phone }">
                  <label class="form-label" for="phone">
                    No. HP <span class="required-mark">*</span>
                  </label>
                  <input
                    id="phone"
                    v-model="form.phone"
                    type="text"
                    maxlength="50"
                    class="form-input"
                    placeholder="Nomor telepon / HP"
                    autocomplete="off"
                    @input="clearFieldError('phone')"
                  />
                  <span v-if="errors.phone" class="error-message">{{ errors.phone }}</span>
                </div>
              </div>

              <div class="form-row-2">
                <div class="form-group" :class="{ 'has-error': errors.email }">
                  <label class="form-label" for="email">Email (Opsional)</label>
                  <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    maxlength="50"
                    class="form-input"
                    placeholder="nama@contoh.id"
                    autocomplete="off"
                    @input="clearFieldError('email')"
                  />
                  <span v-if="errors.email" class="error-message">{{ errors.email }}</span>
                </div>

                <div class="form-group" :class="{ 'has-error': errors.education_id }">
                  <label class="form-label" for="education">Tingkat Pendidikan</label>
                  <select
                    id="education"
                    v-model="form.education_id"
                    class="form-select"
                    :disabled="loadingEducations || isSubmitting"
                    @change="clearFieldError('education_id')"
                  >
                    <option value="">
                      {{ loadingEducations ? 'Memuat pendidikan...' : '-- pilih pendidikan --' }}
                    </option>
                    <option v-for="edu in educations" :key="edu.id" :value="String(edu.id)">
                      {{ edu.name }}
                    </option>
                  </select>
                  <span v-if="errors.education_id" class="error-message">{{ errors.education_id }}</span>
                  <button v-if="educationsError" type="button" class="retry-link" @click="loadEducations">
                    {{ educationsError }} Muat ulang
                  </button>
                </div>
              </div>
            </div>

            <div class="form-col">
              <div class="section-title-bar">
                <span class="section-badge">2</span>
                <span class="section-heading">Data Medis, Sosial &amp; Jaminan</span>
              </div>

              <div class="form-row-2">
                <div class="form-group">
                  <label class="form-label">Alergi</label>
                  <div class="radio-cards-row">
                    <label class="radio-item" :class="{ active: form.has_allergy === 'tidak' }">
                      <input v-model="form.has_allergy" type="radio" value="tidak" name="has_allergy" />
                      <span>Tidak Ada</span>
                    </label>
                    <label class="radio-item" :class="{ active: form.has_allergy === 'ada' }">
                      <input v-model="form.has_allergy" type="radio" value="ada" name="has_allergy" />
                      <span>Ada</span>
                    </label>
                    <label
                      v-if="isEditMode || form.has_allergy === 'unknow'"
                      class="radio-item"
                      :class="{ active: form.has_allergy === 'unknow' }"
                    >
                      <input v-model="form.has_allergy" type="radio" value="unknow" name="has_allergy" />
                      <span>Belum Diketahui</span>
                    </label>
                  </div>
                </div>

                <div class="form-group">
                  <label class="form-label">Pasien Fast Track</label>
                  <div class="radio-cards-row">
                    <label class="radio-item" :class="{ active: form.is_fast_track === 'tidak' }">
                      <input v-model="form.is_fast_track" type="radio" value="tidak" name="is_fast_track" />
                      <span>Tidak</span>
                    </label>
                    <label class="radio-item" :class="{ active: form.is_fast_track === 'ya' }">
                      <input v-model="form.is_fast_track" type="radio" value="ya" name="is_fast_track" />
                      <span>Ya</span>
                    </label>
                  </div>
                </div>
              </div>

              <div v-if="form.has_allergy === 'ada'" class="form-group">
                <label class="form-label" for="allergy_notes">Keterangan Alergi</label>
                <input
                  id="allergy_notes"
                  v-model="form.allergy_notes"
                  type="text"
                  class="form-input"
                  placeholder="Sebutkan alergi obat, makanan, dll."
                />
              </div>

              <div class="form-group">
                <label class="form-label">Golongan Darah</label>
                <div class="radio-choice-grid">
                  <label
                    v-for="bt in PATIENT_BLOOD_TYPE_OPTIONS"
                    :key="bt.value"
                    class="choice-label"
                  >
                    <input v-model="form.blood_type" type="radio" :value="bt.value" name="blood_type" />
                    <span>{{ bt.label }}</span>
                  </label>
                </div>
              </div>

              <div class="form-group">
                <label class="form-label">Agama</label>
                <div class="radio-choice-grid">
                  <label v-for="rel in PATIENT_RELIGION_OPTIONS" :key="rel" class="choice-label">
                    <input v-model="form.religion" type="radio" :value="rel" name="religion" />
                    <span>{{ rel }}</span>
                  </label>
                </div>
              </div>

              <div class="form-group">
                <label class="form-label">Status Perkawinan</label>
                <div class="radio-choice-grid">
                  <label
                    v-for="st in PATIENT_MARITAL_STATUS_OPTIONS"
                    :key="st"
                    class="choice-label"
                  >
                    <input v-model="form.marital_status" type="radio" :value="st" name="marital_status" />
                    <span>{{ st }}</span>
                  </label>
                </div>
              </div>

              <div class="form-group" :class="{ 'has-error': errors.occupation_id }">
                <label class="form-label" for="occupation">Pekerjaan</label>
                <select
                  id="occupation"
                  v-model="form.occupation_id"
                  class="form-select"
                  :disabled="loadingOccupations || isSubmitting"
                  @change="clearFieldError('occupation_id')"
                >
                  <option value="">
                    {{ loadingOccupations ? 'Memuat pekerjaan...' : '-- pilih pekerjaan --' }}
                  </option>
                  <option v-for="occ in occupations" :key="occ.id" :value="String(occ.id)">
                    {{ occ.name }}
                  </option>
                </select>
                <span v-if="errors.occupation_id" class="error-message">{{ errors.occupation_id }}</span>
                <button v-if="occupationsError" type="button" class="retry-link" @click="loadOccupations">
                  {{ occupationsError }} Muat ulang
                </button>
              </div>

              <div class="form-row-2">
                <div class="form-group" :class="{ 'has-error': errors.guarantor_id }">
                  <label class="form-label" for="guarantor">
                    Jenis Jaminan <span class="required-mark">*</span>
                  </label>
                  <select
                    id="guarantor"
                    v-model="form.guarantor_id"
                    class="form-select"
                    :disabled="guarantorsLoading || isSubmitting"
                  >
                    <option value="">
                      {{ guarantorsLoading ? 'Memuat jaminan...' : '-- pilih jenis jaminan --' }}
                    </option>
                    <option v-for="g in guarantors" :key="g.id" :value="String(g.id)">
                      {{ g.name }}
                    </option>
                  </select>
                  <span v-if="errors.guarantor_id" class="error-message">{{ errors.guarantor_id }}</span>
                  <button v-if="guarantorsError" type="button" class="retry-link" @click="fetchGuarantors">
                    {{ guarantorsError }} Muat ulang
                  </button>
                </div>

                <div class="form-group" :class="{ 'has-error': errors.insurance_number }">
                  <label class="form-label" for="insurance_number">
                    No. Jaminan <span v-if="isBpjsOrInsurance" class="required-mark">*</span>
                  </label>
                  <input
                    id="insurance_number"
                    v-model="form.insurance_number"
                    type="text"
                    maxlength="50"
                    class="form-input"
                    :disabled="isSelfPay || isSubmitting"
                    :placeholder="isSelfPay ? 'Tidak diperlukan untuk UMUM' : 'No. kartu / polis'"
                    autocomplete="off"
                    @input="clearFieldError('insurance_number')"
                  />
                  <span v-if="errors.insurance_number" class="error-message">{{ errors.insurance_number }}</span>
                </div>
              </div>

              <div v-if="!isSelfPay" class="form-group" :class="{ 'has-error': errors.hak_kelas }">
                <label class="form-label" for="hak_kelas">Hak Kelas Rawat</label>
                <select id="hak_kelas" v-model="form.hak_kelas" class="form-select">
                  <option value="">-- pilih hak kelas (opsional) --</option>
                  <option value="Kelas 1">Kelas 1</option>
                  <option value="Kelas 2">Kelas 2</option>
                  <option value="Kelas 3">Kelas 3</option>
                  <option value="VIP">VIP</option>
                </select>
                <span v-if="errors.hak_kelas" class="error-message">{{ errors.hak_kelas }}</span>
              </div>

              <div class="emergency-contact-card emergency-contact-box">
                <h3 class="subcard-title">Keluarga Terdekat</h3>
                <p class="subcard-desc">Kontak penanggung jawab atau keluarga darurat pasien</p>

                <div class="form-group">
                  <label class="form-label" for="emergency_name">Nama Keluarga Terdekat</label>
                  <input
                    id="emergency_name"
                    v-model="form.emergency_contact.name"
                    type="text"
                    maxlength="255"
                    class="form-input"
                    placeholder="Nama keluarga terdekat"
                    autocomplete="off"
                  />
                </div>

                <div class="form-row-2">
                  <div class="form-group">
                    <label class="form-label" for="emergency_relation">Hubungan Keluarga</label>
                    <select
                      id="emergency_relation"
                      v-model="form.emergency_contact.relationship"
                      class="form-select"
                    >
                      <option value="">-- silahkan pilih --</option>
                      <option
                        v-for="rel in EMERGENCY_RELATIONSHIP_OPTIONS"
                        :key="rel"
                        :value="rel"
                      >
                        {{ rel }}
                      </option>
                    </select>
                  </div>

                  <div class="form-group" :class="{ 'has-error': errors.emergency_contact_phone }">
                    <label class="form-label" for="emergency_phone">No. HP Keluarga Terdekat</label>
                    <input
                      id="emergency_phone"
                      v-model="form.emergency_contact.phone"
                      type="text"
                      maxlength="15"
                      class="form-input"
                      placeholder="Maks. 15 digit"
                      autocomplete="off"
                      @input="clearFieldError('emergency_contact_phone')"
                    />
                    <span v-if="errors.emergency_contact_phone" class="error-message">
                      {{ errors.emergency_contact_phone }}
                    </span>
                  </div>
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                  <label class="form-label" for="emergency_address">Alamat Keluarga Terdekat</label>
                  <textarea
                    id="emergency_address"
                    v-model="form.emergency_contact.address"
                    class="form-textarea"
                    rows="2"
                    placeholder="Alamat keluarga terdekat"
                  />
                </div>
              </div>
            </div>
          </div>

          <div class="form-footer-bar">
            <div class="footer-left-actions">
              <button
                type="button"
                class="btn-cancel btn-batal"
                :disabled="isSubmitting"
                @click="handleBatal"
              >
                <span>Batal</span>
              </button>
              <button
                type="button"
                class="btn-reset-form"
                :disabled="isSubmitting"
                @click="handleReset"
              >
                <span>Reset</span>
              </button>
            </div>

            <div class="footer-right-actions">
              <select
                v-model="form.patient_category"
                aria-label="Kategori Pasien"
                class="category-dropdown category-select"
                :disabled="isSubmitting"
              >
                <option
                  v-for="cat in PATIENT_CATEGORY_OPTIONS"
                  :key="cat.value"
                  :value="cat.value"
                >
                  {{ cat.label }}
                </option>
              </select>

              <button
                type="submit"
                class="btn-primary btn-simpan"
                :disabled="isSubmitting"
              >
                <span>{{ isSubmitting ? 'Menyimpan...' : (isEditMode ? 'Simpan Perubahan' : 'Simpan') }}</span>
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <Teleport to="body">
      <div v-if="isSuccessModalOpen && registeredPatient" class="modal-overlay" @click.self="goToSearch">
        <div class="modal-content modal-md" role="dialog" aria-modal="true" aria-labelledby="success-reg-title">
          <div class="modal-header">
            <div>
              <h3 id="success-reg-title">{{ isEditMode ? 'Data Pasien Berhasil Diperbarui!' : 'Pendaftaran Pasien Berhasil!' }}</h3>
              <p class="header-sub">Identitas MPI dan nomor rekam medis pasien telah tersimpan di SIMRS.</p>
            </div>
            <button type="button" class="btn-close" aria-label="Tutup" @click="goToSearch">
              &times;
            </button>
          </div>
          <div class="modal-body">
            <div class="rm-highlight-box">
              <span>Nomor Rekam Medis (No. RM)</span>
              <strong class="font-mono">{{ registeredPatient.medical_record_number }}</strong>
            </div>
            <div class="summary-grid">
              <div>
                <small>Nama Pasien</small>
                <strong>{{ registeredPatient.name }}</strong>
              </div>
              <div>
                <small>NIK</small>
                <strong class="font-mono">{{ registeredPatient.nik }}</strong>
              </div>
              <div>
                <small>Jenis Jaminan</small>
                <strong>{{ registeredPatient.guarantor?.name || '—' }}</strong>
              </div>
              <div>
                <small>Alamat</small>
                <strong>{{ registeredPatient.address }}</strong>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn-cancel" @click="goToSearch">
              Kembali ke Pencarian
            </button>
            <button v-if="!isEditMode" type="button" class="btn-secondary" @click="registerAnother">
              Daftarkan Pasien Lainnya
            </button>
            <button type="button" class="btn-primary" @click="goToAdmission">
              Lanjut ke Admisi
            </button>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<style scoped>
.form-card-container {
  background: var(--color-card-bg);
  border: 1px solid var(--color-border-soft);
  border-radius: 12px;
  overflow: hidden;
}

.form-card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1.1rem 1.4rem;
  border-bottom: 1px solid var(--color-border-soft);
  background: #ffffff;
}

.card-title {
  margin: 0;
  font-size: 1rem;
  font-weight: 700;
}

.card-subtitle {
  margin: 0.2rem 0 0;
  font-size: 0.8rem;
  color: var(--color-text-muted);
}

.required-hint {
  font-size: 0.78rem;
  color: var(--color-text-muted);
}

.required-mark {
  color: #dc2626;
  font-weight: 700;
}

.submit-error-banner {
  margin: 1rem 1.4rem 0;
  padding: 0.8rem 1rem;
  border-radius: 8px;
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #991b1b;
  font-size: 0.85rem;
}

.form-grid-layout {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 2rem;
  padding: 1.4rem;
}

.section-title-bar {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  padding-bottom: 0.6rem;
  margin-bottom: 1rem;
  border-bottom: 1px solid #e2e8f0;
}

.section-badge {
  width: 24px;
  height: 24px;
  border-radius: 9999px;
  background: var(--color-primary);
  color: #ffffff;
  font-size: 0.78rem;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.section-heading {
  font-weight: 700;
  font-size: 0.92rem;
}

.form-row-2 {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.9rem;
}

.label-wrapper {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.5rem;
}

.counter-text {
  font-size: 0.74rem;
  color: #64748b;
}

.counter-valid {
  color: var(--color-primary);
  font-weight: 700;
}

.age-badge {
  font-size: 0.74rem;
  background: #eff6ff;
  color: #1d4ed8;
  padding: 0.1rem 0.45rem;
  border-radius: 9999px;
  font-weight: 600;
}

.input-action-group {
  display: flex;
  gap: 0.5rem;
}

.btn-refresh-ihs {
  padding: 0.45rem 0.75rem;
  border-radius: 8px;
  border: 1px solid #cbd5e1;
  background: #f8fafc;
  color: #334155;
  font-size: 0.78rem;
  font-weight: 600;
  white-space: nowrap;
  cursor: pointer;
}

.hint-warning {
  display: block;
  margin-top: 0.35rem;
  font-size: 0.76rem;
  color: #b45309;
}

.retry-link {
  display: block;
  margin-top: 0.25rem;
  background: none;
  border: none;
  padding: 0;
  font-size: 0.76rem;
  color: #dc2626;
  cursor: pointer;
}

.radio-cards-row,
.radio-choice-grid {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}

.radio-item,
.choice-label {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.4rem 0.7rem;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  font-size: 0.8rem;
  cursor: pointer;
  background: #ffffff;
}

.radio-item.active {
  border-color: var(--color-primary);
  background: var(--color-primary-light);
  color: var(--color-primary);
  font-weight: 600;
}

.emergency-contact-card {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 1rem;
  margin-top: 0.5rem;
}

.subcard-title {
  margin: 0;
  font-size: 0.88rem;
  font-weight: 700;
}

.subcard-desc {
  margin: 0.2rem 0 0.85rem;
  font-size: 0.76rem;
  color: #64748b;
}

.form-footer-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1rem 1.4rem;
  border-top: 1px solid var(--color-border-soft);
  background: #f8fafc;
  gap: 1rem;
  flex-wrap: wrap;
}

.footer-left-actions,
.footer-right-actions {
  display: flex;
  align-items: center;
  gap: 0.65rem;
}

.btn-reset-form,
.category-dropdown {
  padding: 0.5rem 0.9rem;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  background: #ffffff;
  font-size: 0.85rem;
}

.error-message {
  display: block;
  margin-top: 0.25rem;
  font-size: 0.76rem;
  color: #dc2626;
}

.rm-highlight-box {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.9rem 1rem;
  border-radius: 10px;
  background: var(--color-primary-light);
  color: var(--color-primary);
  margin-bottom: 1rem;
}

.rm-highlight-box strong {
  font-size: 1.15rem;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.85rem;
}

.summary-grid small {
  display: block;
  color: #64748b;
  font-size: 0.74rem;
}

.font-mono {
  font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
}

@media (max-width: 1024px) {
  .form-grid-layout,
  .form-row-2 {
    grid-template-columns: 1fr;
  }
}
</style>
