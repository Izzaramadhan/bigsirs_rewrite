<script setup>
import { onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import MasterDataPageHeader from '@/components/master-data/shared/MasterDataPageHeader.vue'
import MasterDataDeleteDialog from '@/components/master-data/shared/MasterDataDeleteDialog.vue'
import AppToast from '@/components/common/AppToast.vue'
import AdmissionOldPatientSearchCard from './components/AdmissionOldPatientSearchCard.vue'
import AdmissionPatientListCard from './components/AdmissionPatientListCard.vue'
import AdmissionPrintModal from './components/AdmissionPrintModal.vue'
import AdmissionNewModal from './components/AdmissionNewModal.vue'
import {
  classifyAdmissionApiError,
  extractUnpaidBillingInfo,
  filterRawatJalanPolyclinics,
  interpretDoctorLookupResult,
} from '@/composables/admission/admission.helpers'
import { useAdmissions } from '@/composables/useAdmissions'
import { usePatientSearch } from '@/composables/usePatientSearch'
import lookupService from '@/services/lookup.service'
import patientService from '@/services/registration/patient.service'

const route = useRoute()
const router = useRouter()

const {
  admissionsList,
  loading,
  loadError,
  saving,
  guarantors,
  filters,
  pagination,
  sort,
  fetchGuarantors,
  fetchAdmissions,
  fetchNextQueueNumber,
  createAdmissionRecord,
  cancelAdmissionRecord,
  setGuarantorFilter,
  resetFilters,
  setPage,
  setPerPage,
  setSort,
} = useAdmissions()

const {
  keyword: oldPatientQuery,
  birthDate: oldPatientBirthDate,
  results: oldPatientResults,
  hasSearched: hasSearchedOldPatient,
  validationError: searchValidationError,
  error: searchApiError,
  loading: searchLoading,
  meta: searchMeta,
  search: executePatientSearch,
  reset: resetPatientSearch,
} = usePatientSearch({ perPage: 10 })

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

const masterPolyclinics = ref([])
const masterReferralSources = ref([])
const modalDoctors = ref([])
const modalDoctorState = ref('idle')
const modalDoctorPlaceholder = ref('Pilih Poliklinik terlebih dahulu')
const modalNextQueueNumber = ref('')
const modalFieldErrors = ref({})
const modalServerError = ref('')
let lookupsLoaded = false
let doctorSeq = 0

const activeAdmission = ref(null)
const isPrintOpen = ref(false)
const printDocType = ref('No. Antrean')
const isDeleteOpen = ref(false)
const isNewOpen = ref(false)
const selectedOldPatient = ref(null)

async function ensureModalLookups() {
  if (lookupsLoaded) return
  try {
    const [polyList, refList] = await Promise.all([
      lookupService.getPolyclinics({ is_active: true, per_page: 100 }),
      lookupService.getReferralSources({ is_active: true }),
      guarantors.value.length === 0 ? fetchGuarantors() : Promise.resolve(),
    ])
    masterPolyclinics.value = filterRawatJalanPolyclinics(polyList)
    masterReferralSources.value = Array.isArray(refList) ? refList : []
    lookupsLoaded = true
  } catch (err) {
    showToast({
      type: 'error',
      title: 'Gagal Memuat Referensi',
      message: classifyAdmissionApiError(err, 'Gagal memuat daftar poliklinik atau asal rujukan.'),
    })
  }
}

async function handleClinicChange({ polyclinicId, date }) {
  const seq = ++doctorSeq
  modalNextQueueNumber.value = ''
  if (!polyclinicId) {
    modalDoctors.value = []
    modalDoctorState.value = 'idle'
    modalDoctorPlaceholder.value = 'Pilih Poliklinik terlebih dahulu'
    return
  }

  modalDoctorState.value = 'loading'
  modalDoctorPlaceholder.value = 'Memuat daftar dokter...'
  try {
    const [collection, nextQueue] = await Promise.all([
      lookupService.getDoctorsByPolyclinic(polyclinicId, { date }),
      fetchNextQueueNumber(polyclinicId, date),
    ])
    if (seq !== doctorSeq) return
    const interpreted = interpretDoctorLookupResult(collection)
    modalDoctors.value = interpreted.doctors
    modalDoctorState.value = interpreted.state
    modalDoctorPlaceholder.value = interpreted.placeholder
    modalNextQueueNumber.value = nextQueue || ''
  } catch {
    if (seq !== doctorSeq) return
    modalDoctors.value = []
    modalDoctorState.value = 'error'
    modalDoctorPlaceholder.value = 'Gagal Memuat Dokter'
  }
}

const handleSearchOldPatient = async (targetPage = 1) => {
  const result = await executePatientSearch(targetPage)
  if (result.stale) return
  if (!result.ok) {
    showToast({
      type: 'error',
      title: result.reason === 'validation_error' ? result.title || 'Pencarian Tidak Valid' : 'Pencarian Gagal',
      message: result.message,
    })
    return
  }

  if (searchMeta.total === 0) {
    showToast({
      type: 'info',
      title: 'Pasien Tidak Ditemukan',
      message: 'Tidak ada pasien lama yang cocok. Anda dapat mendaftarkan pasien baru.',
    })
  } else {
    showToast({
      type: 'success',
      title: 'Pasien Ditemukan',
      message: `Ditemukan ${searchMeta.total} data pasien terdaftar.`,
    })
  }
}

const handleResetOldPatientSearch = () => {
  resetPatientSearch()
}

const openAdmissionModalForPatient = async (patient) => {
  if (!patient?.id) return
  modalFieldErrors.value = {}
  modalServerError.value = ''
  modalDoctors.value = []
  modalDoctorState.value = 'idle'
  modalDoctorPlaceholder.value = 'Pilih Poliklinik terlebih dahulu'
  modalNextQueueNumber.value = ''

  let detailedPatient = patient
  try {
    const detailRes = await patientService.show(patient.id)
    if (detailRes?.data) {
      detailedPatient = detailRes.data
    }
  } catch {
    // fallback ke item pencarian bila detail gagal ringan
  }

  const unpaid = extractUnpaidBillingInfo(detailedPatient)
  if (unpaid.blocked) {
    showToast({
      type: 'error',
      title: 'Tagihan Belum Lunas',
      message: unpaid.message,
    })
    return
  }

  selectedOldPatient.value = detailedPatient
  await ensureModalLookups()
  isNewOpen.value = true
}

const handleSelectOldPatient = (patient) => {
  openAdmissionModalForPatient(patient)
}

const handleRegisterNewPatient = () => {
  router.push({ path: '/pendaftaran/baru', query: { from: 'admisi' } })
}

const handleGuarantorChange = (val) => {
  setGuarantorFilter(val)
}

const handleResetGuarantor = () => {
  resetFilters()
}

const handleOpenEdit = (item) => {
  const query = item.visit_id ? { visit_id: item.visit_id } : {}
  router.push({ name: 'registration.admission-edit', params: { id: item.id }, query })
}

const handleOpenPrint = ({ item, documentType }) => {
  activeAdmission.value = item
  printDocType.value = documentType || 'No. Antrean'
  isPrintOpen.value = true
}

const handleConfirmPrint = ({ documentType, admission }) => {
  isPrintOpen.value = false
  showToast({
    type: 'success',
    title: 'Pencetakan Diproses',
    message: `${documentType} (${admission.queue_number || '—'}) untuk ${admission.patient_name} (${admission.medical_record_number}) siap dicetak.`,
  })
}

const handleOpenDelete = (item) => {
  activeAdmission.value = item
  isDeleteOpen.value = true
}

const handleConfirmDelete = async () => {
  if (!activeAdmission.value) return
  const target = activeAdmission.value
  const res = await cancelAdmissionRecord(target.id)
  isDeleteOpen.value = false
  activeAdmission.value = null

  if (!res.ok) {
    showToast({
      type: 'error',
      title: 'Pembatalan Ditolak',
      message: res.error?.message || 'Data admisi gagal dibatalkan.',
    })
    return
  }

  showToast({
    type: 'warning',
    title: 'Data Admisi Dibatalkan',
    message: `Data admisi ${target.patient_name} (${target.medical_record_number}) telah dibatalkan.`,
  })
}

const handleCloseNewModal = () => {
  isNewOpen.value = false
  selectedOldPatient.value = null
}

const handleSubmitNew = async (payload) => {
  modalFieldErrors.value = {}
  modalServerError.value = ''

  const res = await createAdmissionRecord(payload, { refresh: true })
  if (!res.ok) {
    modalFieldErrors.value = res.error?.fieldErrors || {}
    modalServerError.value = res.error?.message || 'Gagal mendaftarkan admisi baru.'
    showToast({
      type: 'error',
      title: res.error?.isValidation ? 'Validasi Admisi Gagal' : 'Gagal Mendaftarkan Admisi',
      message: modalServerError.value,
    })
    return
  }

  isNewOpen.value = false
  selectedOldPatient.value = null
  showToast({
    type: 'success',
    title: 'Admisi Berhasil Didaftarkan',
    message: `Pasien ${res.data.patient_name} terdaftar ke ${res.data.polyclinic} dengan No. Antrean ${res.data.queue_number}.`,
  })
}

async function handleQueryPatientHandoff() {
  const patientId = route.query?.patient_id
  if (!patientId) return

  const numericId = Number(patientId)
  if (!Number.isInteger(numericId) || numericId <= 0) {
    showToast({
      type: 'error',
      title: 'Parameter Tidak Valid',
      message: 'Parameter pasien untuk admisi tidak valid.',
    })
    return
  }

  try {
    const res = await patientService.show(numericId)
    const found = res?.data && typeof res.data === 'object' ? res.data : null
    if (!found?.id) {
      showToast({
        type: 'error',
        title: 'Pasien Tidak Ditemukan',
        message: 'Pasien dari rujukan pendaftaran tidak ditemukan.',
      })
      return
    }
    await openAdmissionModalForPatient(found)
  } catch (err) {
    showToast({
      type: 'error',
      title: 'Pasien Tidak Ditemukan',
      message: classifyAdmissionApiError(err, 'Pasien dari rujukan pendaftaran tidak ditemukan.'),
    })
  }
}

watch(
  () => route.query?.patient_id,
  (val) => {
    if (val) handleQueryPatientHandoff()
  },
)

onMounted(() => {
  fetchGuarantors()
  fetchAdmissions()
  if (route.query?.patient_id) {
    handleQueryPatientHandoff()
  }
})
</script>

<template>
  <div class="page-container admission-page">
    <AppToast
      :show="toast.show"
      :type="toast.type"
      :title="toast.title"
      :message="toast.message"
      @close="closeToast"
    />

    <MasterDataPageHeader
      title="Admisi Pasien"
      subtitle="Pencarian data pasien lama dan pengelolaan daftar kunjungan pasien admisi."
      :breadcrumbs="[
        { label: 'Home', active: false },
        { label: 'Data Admisi Pasien', active: true }
      ]"
      badge="Admisi Pasien"
    />

    <div class="page-content">
      <AdmissionOldPatientSearchCard
        v-model:keyword="oldPatientQuery"
        v-model:birthDate="oldPatientBirthDate"
        :results="oldPatientResults"
        :total-count="searchMeta.total"
        :has-searched="hasSearchedOldPatient"
        :loading="searchLoading"
        :validation-error="searchValidationError"
        :error="searchApiError"
        @search="handleSearchOldPatient(1)"
        @retry="handleSearchOldPatient(searchMeta.page)"
        @reset="handleResetOldPatientSearch"
        @select-patient="handleSelectOldPatient"
        @register-new="handleRegisterNewPatient"
      />

      <AdmissionPatientListCard
        :admissions="admissionsList"
        :total-count="pagination.total"
        :current-page="pagination.currentPage"
        :last-page="pagination.lastPage"
        :per-page="pagination.perPage"
        :from="pagination.from"
        :to="pagination.to"
        :guarantor-filter="filters.guarantor"
        :guarantors="guarantors"
        :sort-key="sort.key"
        :sort-direction="sort.direction"
        :loading="loading"
        :error="loadError"
        @update:guarantorFilter="handleGuarantorChange"
        @update:perPage="setPerPage"
        @page-change="setPage"
        @sort="setSort"
        @edit-admission="handleOpenEdit"
        @delete-admission="handleOpenDelete"
        @print-document="handleOpenPrint"
        @reset-filter="handleResetGuarantor"
        @retry="fetchAdmissions"
      />
    </div>

    <AdmissionPrintModal
      :is-open="isPrintOpen"
      :admission="activeAdmission"
      :document-type="printDocType"
      @close="isPrintOpen = false"
      @confirm-print="handleConfirmPrint"
    />

    <MasterDataDeleteDialog
      :is-open="isDeleteOpen"
      title="Batalkan Data Admisi?"
      :item-name="activeAdmission ? `${activeAdmission.patient_name} (${activeAdmission.medical_record_number})` : ''"
      warning-message="Data kunjungan admisi dan nomor antrean yang dibatalkan akan dikeluarkan dari daftar pasien aktif."
      confirm-text="Ya, Batalkan Admisi"
      :loading="saving"
      @close="isDeleteOpen = false"
      @confirm="handleConfirmDelete"
    />

    <AdmissionNewModal
      :is-open="isNewOpen"
      :polyclinics="masterPolyclinics"
      :doctors="modalDoctors"
      :doctor-state="modalDoctorState"
      :doctor-placeholder="modalDoctorPlaceholder"
      :guarantors="guarantors"
      :referral-sources="masterReferralSources"
      :next-queue-number="modalNextQueueNumber"
      :patient="selectedOldPatient"
      :submitting="saving"
      :field-errors="modalFieldErrors"
      :server-error="modalServerError"
      @close="handleCloseNewModal"
      @clinic-change="handleClinicChange"
      @submit="handleSubmitNew"
    />
  </div>
</template>

<style scoped>
.admission-page {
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
</style>
