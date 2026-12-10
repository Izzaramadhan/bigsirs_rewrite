<script setup>
import { ref } from 'vue';
import { useInvoices } from '@/composables/useInvoices';
import MasterDataPageHeader from '@/components/master-data/shared/MasterDataPageHeader.vue';
import InvoiceSummaryCards from './components/InvoiceSummaryCards.vue';
import InvoiceFilters from './components/InvoiceFilters.vue';
import InvoiceTable from './components/InvoiceTable.vue';
import InvoiceFormModal from './components/InvoiceFormModal.vue';
import InvoiceDetailModal from './components/InvoiceDetailModal.vue';

const {
  invoices,
  warehouses,
  warehousesLoading,
  warehousesError,
  loading,
  submitting,
  exporting,
  error,
  exportError,
  detailLoading,
  detailError,
  filters,
  searchQuery,
  sort,
  paginationInfo,
  summary,
  hasActiveFilters,
  fetchAll,
  fetchWarehouses,
  fetchInvoiceDetail,
  applyFilters,
  resetFilters,
  toggleSort,
  setPage,
  setPerPage,
  addInvoice,
  exportInvoicesCsv,
  formatRupiah,
  formatDateIndo,
  isOverdue,
  getDueStatusText,
} = useInvoices();

const isFormModalOpen = ref(false);
const isDetailModalOpen = ref(false);
const selectedInvoice = ref(null);
const selectedInvoiceId = ref(null);
const submitErrors = ref({});
const submitErrorMessage = ref('');

const handleOpenAddModal = () => {
  submitErrors.value = {};
  submitErrorMessage.value = '';
  isFormModalOpen.value = true;
};

const handleFormSubmit = async ({ payload }) => {
  submitErrors.value = {};
  submitErrorMessage.value = '';

  const res = await addInvoice(payload);
  if (res.success) {
    isFormModalOpen.value = false;
    return;
  }

  submitErrors.value = res.errors || {};
  submitErrorMessage.value = res.message || 'Gagal menyimpan faktur.';
};

const loadDetail = async (id) => {
  selectedInvoiceId.value = id;
  selectedInvoice.value = null;
  const fresh = await fetchInvoiceDetail(id);
  if (fresh && selectedInvoiceId.value === id) {
    selectedInvoice.value = fresh;
  }
};

const handleViewInvoice = async (invoice) => {
  isDetailModalOpen.value = true;
  await loadDetail(invoice.id);
};

const handleRetryDetail = async () => {
  if (selectedInvoiceId.value) {
    await loadDetail(selectedInvoiceId.value);
  }
};

const handleApplyFilters = (nextFilters) => {
  if (nextFilters && typeof nextFilters === 'object') {
    Object.assign(filters, nextFilters);
  }
  applyFilters();
};

const handleExportCsv = async () => {
  await exportInvoicesCsv();
};
</script>

<template>
  <div class="page-container invoice-page">
    <MasterDataPageHeader
      title="Faktur"
      subtitle="Kelola faktur pembelian dan penerimaan stok gudang."
      :breadcrumbs="[
        { label: 'Logistik Farmasi', active: false },
        { label: 'Faktur', active: true }
      ]"
    >
      <template #actions>
        <button type="button" class="btn-primary" @click="handleOpenAddModal">
          <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
          </svg>
          Tambah Faktur
        </button>
      </template>
    </MasterDataPageHeader>

    <div class="page-content">
      <InvoiceSummaryCards
        :summary="summary"
        :format-rupiah="formatRupiah"
      />

      <InvoiceFilters
        :filters="filters"
        :warehouses="warehouses"
        @apply="handleApplyFilters"
        @reset="resetFilters"
      />

      <InvoiceTable
        v-model:search-query="searchQuery"
        :items="invoices"
        :pagination-info="paginationInfo"
        :sort="sort"
        :has-active-filters="hasActiveFilters"
        :loading="loading"
        :error="error"
        :exporting="exporting"
        :export-error="exportError"
        :format-rupiah="formatRupiah"
        :format-date-indo="formatDateIndo"
        :is-overdue="isOverdue"
        :get-due-status-text="getDueStatusText"
        @sort="toggleSort"
        @page-change="setPage"
        @per-page-change="setPerPage"
        @view="handleViewInvoice"
        @add="handleOpenAddModal"
        @export="handleExportCsv"
        @retry="fetchAll"
        @reset-filters="resetFilters"
      />
    </div>

    <!-- 5. Modal Tambah Faktur -->
    <InvoiceFormModal
      :is-open="isFormModalOpen"
      :warehouses="warehouses"
      :warehouses-loading="warehousesLoading"
      :warehouses-error="warehousesError"
      :is-submitting="submitting"
      :server-errors="submitErrors"
      :submit-error-message="submitErrorMessage"
      :format-rupiah="formatRupiah"
      @close="isFormModalOpen = false"
      @retry-warehouses="fetchWarehouses"
      @submit="handleFormSubmit"
    />

    <!-- 6. Modal Detail Faktur -->
    <InvoiceDetailModal
      :is-open="isDetailModalOpen"
      :invoice="selectedInvoice"
      :loading="detailLoading"
      :error="detailError"
      :format-rupiah="formatRupiah"
      :format-date-indo="formatDateIndo"
      :is-overdue="isOverdue"
      :get-due-status-text="getDueStatusText"
      @close="isDetailModalOpen = false"
      @retry="handleRetryDetail"
    />
  </div>
</template>

<style scoped>
.invoice-page {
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
