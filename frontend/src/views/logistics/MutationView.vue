<script setup>
import { ref, onMounted } from 'vue';
import { useMutations } from '@/composables/useMutations';
import MasterDataPageHeader from '@/components/master-data/shared/MasterDataPageHeader.vue';
import AppToast from '@/components/common/AppToast.vue';
import MutationSummaryCards from './components/MutationSummaryCards.vue';
import MutationFilters from './components/MutationFilters.vue';
import MutationAuditBanner from './components/MutationAuditBanner.vue';
import MutationTable from './components/MutationTable.vue';
import MutationFormModal from './components/MutationFormModal.vue';
import MutationDetailModal from './components/MutationDetailModal.vue';

const {
  warehouses,
  filters,
  paginationInfo,
  loading,
  submitting,
  error,
  detailLoading,
  detailError,
  summary,
  paginatedMutations,
  fetchInitialData,
  fetchMutations,
  setPage,
  setPerPage,
  applyFilters,
  resetFilters,
  addMutation,
  deleteMutation,
  submitMutation,
  approveMutation,
  rejectMutation,
  shipMutation,
  receiveMutation,
  cancelMutation,
  reverseMutation,
  getMutationDetail,
  exportMutationsCsv
} = useMutations();

onMounted(async () => {
  await fetchInitialData();
});

// Modals
const isFormModalOpen = ref(false);
const isDetailModalOpen = ref(false);
const selectedMutation = ref(null);
const selectedMutationId = ref(null);
const formErrors = ref({});
const detailActionError = ref('');

// Toast
const toast = ref({
  show: false,
  type: 'success',
  title: '',
  message: ''
});

const showToast = ({ type = 'success', title, message }) => {
  toast.value = { show: true, type, title, message };
};

const closeToast = () => {
  toast.value.show = false;
};

// Handlers
const openAddModal = () => {
  formErrors.value = {};
  isFormModalOpen.value = true;
};

const handleOpenDetail = async (mutation) => {
  selectedMutationId.value = mutation.id;
  selectedMutation.value = null;
  detailActionError.value = '';
  isDetailModalOpen.value = true;
  try {
    const detail = await getMutationDetail(mutation.id);
    if (detail) {
      selectedMutation.value = detail;
    }
  } catch {
    // Handled via detailError in MutationDetailModal with Coba Lagi
  }
};

const handleRetryDetail = async () => {
  if (!selectedMutationId.value) return;
  detailActionError.value = '';
  try {
    const detail = await getMutationDetail(selectedMutationId.value);
    if (detail) {
      selectedMutation.value = detail;
    }
  } catch {
    // Keep error alert visible with Coba Lagi button
  }
};

const runDetailWorkflow = async (actionFn, title, message, closeOnSuccess = false) => {
  detailActionError.value = '';
  const res = await actionFn();
  if (res.success) {
    if (closeOnSuccess) {
      isDetailModalOpen.value = false;
      selectedMutation.value = null;
      selectedMutationId.value = null;
    } else if (res.data) {
      selectedMutation.value = res.data;
      selectedMutationId.value = res.data.id;
    }
    showToast({ type: 'success', title, message });
  } else {
    detailActionError.value = res.message || 'Gagal memperbarui status mutasi.';
    showToast({
      type: 'error',
      title: 'Gagal',
      message: detailActionError.value
    });
  }
};

const handleSubmitMutation = (mut) => runDetailWorkflow(
  () => submitMutation(mut.id),
  'Pengajuan Dikirim',
  'Mutasi diajukan untuk persetujuan.'
);

const handleApproveMutation = (mut) => runDetailWorkflow(
  () => approveMutation(mut.id),
  'Mutasi Disetujui',
  'Mutasi disetujui dan siap dikirim.'
);

const handleRejectMutation = (reason) => {
  if (!selectedMutation.value) return;
  runDetailWorkflow(
    () => rejectMutation(selectedMutation.value.id, reason),
    'Mutasi Ditolak',
    'Pengajuan mutasi telah ditolak.'
  );
};

const handleShipMutation = (mut) => runDetailWorkflow(
  () => shipMutation(mut.id),
  'Barang Dikirim',
  'Stok gudang asal telah dikurangi dan barang sedang dikirim.'
);

const handleReceiveMutation = (mut) => runDetailWorkflow(
  () => receiveMutation(mut.id),
  'Penerimaan Dikonfirmasi',
  'Stok telah ditambahkan ke gudang tujuan.'
);

const handleCancelMutation = (reason) => {
  if (!selectedMutation.value) return;
  runDetailWorkflow(
    () => cancelMutation(selectedMutation.value.id, reason),
    'Mutasi Dibatalkan',
    'Mutasi telah dibatalkan.'
  );
};

const handleReverseMutation = (reason) => {
  if (!selectedMutation.value) return;
  runDetailWorkflow(
    () => reverseMutation(selectedMutation.value.id, reason),
    'Transaksi Pembalik Dibuat',
    'Stok telah dikembalikan dari gudang tujuan ke gudang asal.'
  );
};

const handleDeleteMutation = (mut) => runDetailWorkflow(
  () => deleteMutation(mut.id),
  'Draf Dihapus',
  'Draf mutasi barang telah dihapus.',
  true
);

const handleApplyFilters = (payload) => {
  if (payload) {
    Object.assign(filters, payload);
  }
  applyFilters();
};

const handleFormSubmit = async (payload) => {
  formErrors.value = {};
  const res = await addMutation(payload);
  if (res.success) {
    isFormModalOpen.value = false;
    showToast({
      type: 'success',
      title: 'Berhasil',
      message: 'Draf mutasi barang berhasil dibuat. Buka detail mutasi untuk mengajukan persetujuan.'
    });
  } else {
    if (res.errors) {
      formErrors.value = res.errors;
    }
    showToast({
      type: 'error',
      title: 'Gagal',
      message: res.message || 'Gagal menyimpan mutasi barang.'
    });
  }
};

const handlePrint = () => {
  window.print();
};

const handleExport = async () => {
  try {
    await exportMutationsCsv();
    showToast({
      type: 'success',
      title: 'Ekspor Berhasil',
      message: 'Data mutasi barang berhasil diekspor ke file CSV.'
    });
  } catch {
    showToast({
      type: 'error',
      title: 'Ekspor Gagal',
      message: 'Gagal mengekspor data mutasi barang.'
    });
  }
};
</script>

<template>
  <div class="page-container mutation-page">
    <!-- Notification Toast -->
    <AppToast
      :show="toast.show"
      :type="toast.type"
      :title="toast.title"
      :message="toast.message"
      @close="closeToast"
    />

    <!-- 1. Header Halaman -->
    <MasterDataPageHeader
      title="Mutasi Barang"
      subtitle="Kelola perpindahan obat dan sediaan antarunit penyimpanan."
      :breadcrumbs="[
        { label: 'Logistik Farmasi', active: false },
        { label: 'Mutasi Barang', active: true }
      ]"
    >
      <template #actions>
        <button type="button" class="btn-primary" @click="openAddModal">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
          </svg>
          Tambah Mutasi
        </button>
      </template>
    </MasterDataPageHeader>

    <!-- Page Content Flow -->
    <div class="page-content">
      <!-- 2. Kartu Ringkasan -->
      <MutationSummaryCards :summary="summary" />

      <!-- 3. Bagian Pencarian & Filter -->
      <MutationFilters
        :filters="filters"
        :warehouses="warehouses"
        :loading="loading"
        @apply="handleApplyFilters"
        @reset="resetFilters"
      />

      <!-- 4. Informasi Audit Trail -->
      <MutationAuditBanner />

      <!-- 5. Tabel Daftar Mutasi -->
      <MutationTable
        :items="paginatedMutations"
        :pagination-info="paginationInfo"
        :loading="loading"
        :error="error"
        @view="handleOpenDetail"
        @page-change="setPage"
        @per-page-change="setPerPage"
        @print="handlePrint"
        @export="handleExport"
        @reset-filter="resetFilters"
        @retry="fetchMutations"
      />
    </div>

    <!-- 6. Modal Tambah Mutasi -->
    <MutationFormModal
      :is-open="isFormModalOpen"
      :warehouses="warehouses"
      :api-errors="formErrors"
      :is-submitting="submitting"
      @close="isFormModalOpen = false"
      @submit="handleFormSubmit"
    />

    <!-- 7. Modal Detail Mutasi -->
    <MutationDetailModal
      :is-open="isDetailModalOpen"
      :mutation="selectedMutation"
      :loading="detailLoading"
      :submitting="submitting"
      :error="detailError"
      :action-error="detailActionError"
      @close="isDetailModalOpen = false; detailActionError = ''"
      @retry="handleRetryDetail"
      @submit="handleSubmitMutation"
      @approve="handleApproveMutation"
      @reject="handleRejectMutation"
      @ship="handleShipMutation"
      @receive="handleReceiveMutation"
      @cancel="handleCancelMutation"
      @reverse="handleReverseMutation"
      @delete="handleDeleteMutation"
    />
  </div>
</template>

<style scoped>
.mutation-page {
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

@media print {
  :deep(.app-header),
  :deep(.app-sidebar),
  :deep(.page-header),
  .mutation-summary-cards,
  .mutation-filters,
  .mutation-audit-banner {
    display: none !important;
  }

  .page-container {
    padding: 0 !important;
    background: transparent !important;
  }
}
</style>
