<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import MasterDataPageHeader from '@/components/master-data/shared/MasterDataPageHeader.vue';
import { useToast } from '@/composables/core/useToast';
import { classifyPatientApiError, isAbortOrCancelError } from '@/composables/registration/patient.helpers';
import { usePatients } from '@/composables/registration/usePatients';
import { usePatientSearch } from '@/composables/usePatientSearch';
import PatientDetailModal from './components/PatientDetailModal.vue';
import RegistrationPatientListCard from './components/RegistrationPatientListCard.vue';
import RegistrationPatientSearchCard from './components/RegistrationPatientSearchCard.vue';
import SatuSehatKycModal from './components/SatuSehatKycModal.vue';

const router = useRouter();
const toast = useToast();

const {
  keyword: patientKeyword,
  birthDate: patientBirthDate,
  results: patientResults,
  hasSearched: hasSearchedPatient,
  validationError: searchValidationError,
  error: searchError,
  loading: isSearchingPatient,
  meta: searchMeta,
  search: executePatientSearch,
  reset: resetPatientSearch
} = usePatientSearch();

const {
  rows: patientListRows,
  loading: patientTableLoading,
  loadError: patientTableError,
  guarantors,
  guarantorsLoading,
  guarantorsError,
  filters: tableFilters,
  sort: patientTableSort,
  meta: tableMeta,
  fetchGuarantors,
  fetchList: loadPatientTable,
  setGuarantorFilter,
  setTableSearch,
  resetFilters: resetListFilter,
  setPerPage,
  setPage,
  toggleSort,
  fetchPatientDetail
} = usePatients();

const isKycModalOpen = ref(false);
const isPatientDetailOpen = ref(false);
const patientInDetail = ref(null);
const isDetailLoading = ref(false);
const detailError = ref('');

let tableSearchTimer = null;
let detailRequestSeq = 0;
let detailController = null;

onBeforeUnmount(() => {
  clearTimeout(tableSearchTimer);
  if (detailController) {
    detailController.abort();
    detailController = null;
  }
});

const handleSearchPatient = async (targetPage = 1) => {
  const result = await executePatientSearch(targetPage);
  if (result.stale) return;

  if (!result.ok) {
    if (result.reason === 'validation_error') {
      toast.error(result.message, result.title || 'Validasi Pencarian');
      return;
    }
    toast.error(result.message, 'Gagal Mencari Data');
    return;
  }

  if (searchMeta.total === 0) {
    toast.success(
      'Tidak ada data pasien yang cocok. Anda dapat mendaftarkan pasien baru.',
      'Data Tidak Ditemukan'
    );
  } else {
    toast.success(`Ditemukan ${searchMeta.total} data pasien terdaftar.`, 'Pencarian Berhasil');
  }
};

const handleNavigateRegisterNew = () => {
  router.push('/pendaftaran/baru');
};

const closePatientDetailModal = () => {
  detailRequestSeq++;
  if (detailController) {
    detailController.abort();
    detailController = null;
  }
  isPatientDetailOpen.value = false;
  isDetailLoading.value = false;
  patientInDetail.value = null;
  detailError.value = '';
};

const handleViewPatientDetail = async (patient) => {
  if (!patient?.id) return;
  const seq = ++detailRequestSeq;
  if (detailController) {
    detailController.abort();
  }
  const controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
  detailController = controller;

  patientInDetail.value = null;
  detailError.value = '';
  isDetailLoading.value = true;
  isPatientDetailOpen.value = true;

  try {
    const detail = await fetchPatientDetail(
      patient.id,
      controller ? { signal: controller.signal } : {},
    );
    if (seq !== detailRequestSeq || !isPatientDetailOpen.value) {
      return;
    }
    patientInDetail.value = detail;
  } catch (err) {
    if (isAbortOrCancelError(err) || seq !== detailRequestSeq || !isPatientDetailOpen.value) {
      return;
    }
    const msg = classifyPatientApiError(err, 'Gagal memuat detail pasien dari server.');
    detailError.value = msg;
    toast.error(msg, 'Detail Pasien');
  } finally {
    if (seq === detailRequestSeq) {
      isDetailLoading.value = false;
      detailController = null;
    }
  }
};

const handleAdmitPatient = (patient) => {
  closePatientDetailModal();
  if (!patient?.id) return;
  router.push({
    path: '/admisi',
    query: { patient_id: patient.id }
  });
};

const handleEditPatient = (patient) => {
  closePatientDetailModal();
  if (!patient?.id) return;
  router.push({
    name: 'registration.edit-patient',
    params: { id: patient.id }
  });
};

const handleTableSearchChange = (value) => {
  tableFilters.search = String(value ?? '');
  clearTimeout(tableSearchTimer);
  tableSearchTimer = setTimeout(() => {
    setTableSearch(value);
  }, 250);
};

onMounted(() => {
  fetchGuarantors();
  loadPatientTable();
});
</script>

<template>
  <div class="page-container registration-home-page">
    <MasterDataPageHeader
      title="Pendaftaran Pasien"
      subtitle="Manajemen Profil Pasien — Pencarian pasien, detail identitas MPI, dan registrasi pasien baru."
      :breadcrumbs="[
        { label: 'Home', active: false },
        { label: 'Data Pasien', active: true }
      ]"
      badge="Manajemen Data Pasien"
    />

    <div class="page-content">
      <RegistrationPatientSearchCard
        v-model:keyword="patientKeyword"
        v-model:birthDate="patientBirthDate"
        :results="patientResults"
        :has-searched="hasSearchedPatient"
        :loading="isSearchingPatient"
        :validation-error="searchValidationError"
        :error="searchError"
        :total-count="searchMeta.total"
        :current-page="searchMeta.page"
        :last-page="searchMeta.lastPage"
        @search="handleSearchPatient(1)"
        @retry="handleSearchPatient(searchMeta.page)"
        @page-change="handleSearchPatient"
        @reset="resetPatientSearch"
        @register-new="handleNavigateRegisterNew"
        @open-kyc="isKycModalOpen = true"
        @view-detail="handleViewPatientDetail"
        @edit-patient="handleEditPatient"
        @admit-patient="handleAdmitPatient"
      />

      <RegistrationPatientListCard
        :patients="patientListRows"
        :total-count="tableMeta.total"
        :current-page="tableMeta.page"
        :last-page="tableMeta.lastPage"
        :per-page="tableMeta.perPage"
        :from="tableMeta.from"
        :to="tableMeta.to"
        :guarantor-filter="tableFilters.guarantorId"
        :guarantors="guarantors"
        :guarantors-loading="guarantorsLoading"
        :guarantors-error="guarantorsError"
        :table-search="tableFilters.search"
        :sort-key="patientTableSort.key"
        :sort-direction="patientTableSort.direction"
        :loading="patientTableLoading"
        :error="patientTableError"
        @update:guarantor-filter="setGuarantorFilter"
        @update:per-page="setPerPage"
        @update:table-search="handleTableSearchChange"
        @page-change="setPage"
        @sort="toggleSort"
        @view-detail="handleViewPatientDetail"
        @edit-patient="handleEditPatient"
        @admit-patient="handleAdmitPatient"
        @reset-filter="resetListFilter"
        @retry="loadPatientTable"
        @retry-guarantors="fetchGuarantors"
      />
    </div>

    <SatuSehatKycModal
      :is-open="isKycModalOpen"
      :initial-nik="patientKeyword"
      @close="isKycModalOpen = false"
    />

    <PatientDetailModal
      :is-open="isPatientDetailOpen"
      :patient="patientInDetail"
      :loading="isDetailLoading"
      :error="detailError"
      @close="closePatientDetailModal"
      @edit="handleEditPatient"
      @select="handleAdmitPatient"
    />
  </div>
</template>

<style scoped>
.registration-home-page {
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
