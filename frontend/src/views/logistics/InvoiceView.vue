<script setup>
import { ref } from 'vue';
import { useInvoices } from '@/composables/useInvoices';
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
  <div class="invoice-page flex flex-col gap-6 p-6 lg:p-8 max-w-[1600px] mx-auto w-full">
    <!-- 1. Page Header -->
    <header class="flex flex-wrap items-center justify-between gap-4">
      <div class="flex flex-col gap-1">
        <div class="flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
          <span>Logistik &amp; Farmasi</span>
          <span class="opacity-60">/</span>
          <span class="font-semibold text-primary">Faktur</span>
        </div>
        <h1 class="text-2xl font-bold tracking-tight text-foreground m-0">Daftar Faktur</h1>
        <p class="text-sm text-muted-foreground m-0">
          Kelola data faktur pembelian obat, bahan medis habis pakai, dan penerimaan stok gudang
        </p>
      </div>

      <div class="flex items-center gap-3">
        <button
          type="button"
          class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-border bg-white text-foreground text-sm font-semibold hover:bg-muted/50 transition-colors shadow-xs disabled:opacity-60"
          :disabled="exporting"
          @click="handleExportCsv"
        >
          <svg class="w-4 h-4 text-muted-foreground" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
            <polyline points="7 10 12 15 17 10"></polyline>
            <line x1="12" y1="15" x2="12" y2="3"></line>
          </svg>
          <span>{{ exporting ? 'Mengekspor...' : 'Export CSV' }}</span>
        </button>

        <button
          type="button"
          class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-primary text-primary-foreground text-sm font-semibold hover:bg-primary/90 transition-colors shadow-sm"
          @click="handleOpenAddModal"
        >
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
          </svg>
          <span>+ Tambah Faktur</span>
        </button>
      </div>
    </header>

    <div
      v-if="exportError"
      class="rounded-lg border border-red-200 bg-red-50 px-4 py-2.5 text-sm font-medium text-red-700"
      role="alert"
    >
      {{ exportError }}
    </div>

    <!-- 2. Top Summary Cards Grid -->
    <InvoiceSummaryCards
      :summary="summary"
      :format-rupiah="formatRupiah"
    />

    <!-- 3. Filter Section Card -->
    <InvoiceFilters
      :filters="filters"
      :warehouses="warehouses"
      @apply="handleApplyFilters"
      @reset="resetFilters"
    />

    <!-- 4. Main Data Table Card -->
    <InvoiceTable
      :items="invoices"
      :pagination-info="paginationInfo"
      :sort="sort"
      v-model:searchQuery="searchQuery"
      :has-active-filters="hasActiveFilters"
      :loading="loading"
      :error="error"
      :format-rupiah="formatRupiah"
      :format-date-indo="formatDateIndo"
      :is-overdue="isOverdue"
      :get-due-status-text="getDueStatusText"
      @sort="toggleSort"
      @page-change="setPage"
      @per-page-change="setPerPage"
      @view="handleViewInvoice"
      @add="handleOpenAddModal"
      @retry="fetchAll"
      @reset-filters="resetFilters"
    />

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
