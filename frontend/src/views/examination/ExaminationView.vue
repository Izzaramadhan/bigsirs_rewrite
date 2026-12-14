<script setup>
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import MasterDataPageHeader from '@/components/master-data/shared/MasterDataPageHeader.vue'
import AppToast from '@/components/common/AppToast.vue'
import ExaminationDailyListCard from './components/ExaminationDailyListCard.vue'
import { useExaminations } from '@/composables/useExaminations'

const router = useRouter()

const {
  searchQuery,
  filters,
  pagination,
  sort,
  loading,
  loadError,
  updatingId,
  paginatedExaminations,
  paginationInfo,
  polyclinicOptions,
  loadPolyclinicOptions,
  fetchExaminations,
  applyFilters,
  resetFilters,
  setSort,
  setPage,
  setPerPage,
  startExamination,
  callPatientQueue,
} = useExaminations()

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

onMounted(() => {
  loadPolyclinicOptions()
  fetchExaminations()
})

const handleApplySearch = async () => {
  const res = await applyFilters()
  if (res?.ok) {
    showToast({
      type: 'success',
      title: 'Data Kunjungan Ditampilkan',
      message: `Ditemukan ${paginationInfo.value.total} kunjungan pasien sesuai kriteria filter.`,
    })
  } else if (res?.error) {
    showToast({
      type: 'error',
      title: 'Gagal Memuat Data',
      message: res.error,
    })
  }
}

const handleResetFilter = async () => {
  const res = await resetFilters()
  if (res?.ok) {
    showToast({
      type: 'info',
      title: 'Filter Direset',
      message: 'Kriteria pencarian, periode tanggal admisi, dan poliklinik telah dikembalikan ke kondisi awal.',
    })
  }
}

const handleStartRme = async (patient) => {
  if (!patient) return
  const visitId = patient.visit_id || patient.id
  if (patient.status === 'Menunggu') {
    const res = await startExamination(visitId)
    if (!res?.ok) {
      if (!res?.inFlight) {
        showToast({
          type: 'error',
          title: 'Gagal Memulai Pemeriksaan',
          message: res?.error || 'Status kunjungan tidak dapat diperbarui.',
        })
      }
      return
    }
  }
  router.push({
    name: 'clinical.examination-patient',
    params: { id: visitId },
  })
}

const handleCallPatient = async (patient) => {
  if (!patient) return
  const visitId = patient.visit_id || patient.id
  const res = await callPatientQueue(visitId)
  if (!res?.ok) {
    if (!res?.inFlight) {
      showToast({
        type: 'error',
        title: 'Gagal Memanggil Antrean',
        message: res?.error || 'Status panggilan antrean gagal disimpan ke server.',
      })
    }
    return
  }
  showToast({
    type: 'info',
    title: 'Antrean Pasien Dipanggil',
    message: `Nomor antrean ${patient.queue_number || '—'} (${patient.patient_name}) ditandai Dipanggil ke ${patient.polyclinic}.`,
  })
}
</script>

<template>
  <div class="page-container examination-page">
    <!-- Toast Notification System -->
    <AppToast
      :show="toast.show"
      :type="toast.type"
      :title="toast.title"
      :message="toast.message"
      @close="closeToast"
    />

    <!-- Header Section -->
    <MasterDataPageHeader
      title="Pemeriksaan Pasien"
      subtitle="Daftar kunjungan pasien hari ini beserta filter periode tanggal admisi, klinik, dan aksi pemeriksaan klinis."
      :breadcrumbs="[
        { label: 'Home', active: false },
        { label: 'Pemeriksaan Pasien', active: true }
      ]"
    >
      <template #badge>
        <span class="header-visit-count-badge" title="Total kunjungan pasien sesuai filter">
          {{ paginationInfo.total }}
        </span>
      </template>
    </MasterDataPageHeader>

    <!-- Main Page Content -->
    <div class="page-content">
      <ExaminationDailyListCard
        v-model:searchQuery="searchQuery"
        :examinations="paginatedExaminations"
        :total-count="paginationInfo.total"
        :current-page="pagination.currentPage"
        :last-page="paginationInfo.last_page"
        :per-page="pagination.perPage"
        :from="paginationInfo.from"
        :to="paginationInfo.to"
        :filters="filters"
        :polyclinics="polyclinicOptions"
        :sort-key="sort.key"
        :sort-direction="sort.direction"
        :loading="loading"
        :load-error="loadError"
        :updating-id="updatingId"
        @update:perPage="setPerPage"
        @page-change="setPage"
        @sort="setSort"
        @search="handleApplySearch"
        @reset="handleResetFilter"
        @retry="fetchExaminations"
        @start-rme="handleStartRme"
        @call-patient="handleCallPatient"
      />
    </div>
  </div>
</template>

<style scoped>
.examination-page {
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

.header-visit-count-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 28px;
  height: 28px;
  padding: 0 0.55rem;
  border-radius: 9999px;
  background: #e11d48;
  color: #ffffff;
  font-size: 0.8rem;
  font-weight: 700;
  box-shadow: 0 2px 6px rgba(225, 29, 72, 0.25);
}
</style>
