<script setup>
import { ref, onMounted } from 'vue';
import { useStockOpnames } from '@/composables/useStockOpnames';
import AppToast from '@/components/common/AppToast.vue';
import StockOpnameFilters from './components/StockOpnameFilters.vue';
import StockOpnameTable from './components/StockOpnameTable.vue';
import StockOpnameEditModal from './components/StockOpnameEditModal.vue';
import StockOpnameRowDetailModal from './components/StockOpnameRowDetailModal.vue';

const {
  stocks,
  warehouses,
  filters,
  hasActiveFilters,
  paginationInfo,
  loading,
  submitting,
  exporting,
  detailLoading,
  error,
  detailError,
  fetchWarehouses,
  fetchStockOpnames,
  getStockOpnameDetail,
  applyFilters,
  resetFilters,
  setPage,
  setPerPage,
  updateStock,
  exportStocksCsv
} = useStockOpnames();

// Modals State
const isEditModalOpen = ref(false);
const isDetailModalOpen = ref(false);
const selectedStockId = ref(null);
const selectedStockItem = ref(null);
const apiErrors = ref({});
const submitError = ref(null);

// Toast Notification State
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

// Lifecycle: Load initial data
onMounted(async () => {
  await Promise.allSettled([
    fetchWarehouses(),
    fetchStockOpnames()
  ]);
});

// Actions
const loadFreshDetailFor = async (id) => {
  const detail = await getStockOpnameDetail(id);
  if (detail) {
    selectedStockItem.value = detail;
  }
};

const handleOpenDetail = async (item) => {
  selectedStockId.value = item.id;
  selectedStockItem.value = null;
  isDetailModalOpen.value = true;
  await loadFreshDetailFor(item.id);
};

const handleCloseDetail = () => {
  isDetailModalOpen.value = false;
  selectedStockId.value = null;
  selectedStockItem.value = null;
};

const handleOpenEdit = async (item) => {
  selectedStockId.value = item.id;
  selectedStockItem.value = item;
  apiErrors.value = {};
  submitError.value = null;
  isEditModalOpen.value = true;
  const fresh = await getStockOpnameDetail(item.id);
  if (fresh) {
    selectedStockItem.value = fresh;
  }
};

const handleCloseEdit = () => {
  isEditModalOpen.value = false;
  selectedStockId.value = null;
  selectedStockItem.value = null;
  apiErrors.value = {};
  submitError.value = null;
};

const handleSaveEdit = async (payload) => {
  if (!selectedStockItem.value?.id) return;

  apiErrors.value = {};
  submitError.value = null;
  const res = await updateStock(selectedStockItem.value.id, payload);

  if (res.success) {
    handleCloseEdit();
    showToast({
      type: 'success',
      title: 'Berhasil',
      message: 'Stok opname berhasil diperbarui.'
    });
  } else {
    apiErrors.value = res.errors || {};
    submitError.value = res.message || 'Terjadi kesalahan saat memperbarui stok.';
    showToast({
      type: 'error',
      title: 'Gagal Memperbarui',
      message: submitError.value
    });
  }
};

const handleRefresh = async () => {
  await fetchStockOpnames();
  if (!error.value) {
    showToast({
      type: 'success',
      title: 'Data Diperbarui',
      message: 'Saldo stok sediaan berhasil disegarkan dari server.'
    });
  }
};

const handleExport = async () => {
  const res = await exportStocksCsv();
  if (res.success) {
    showToast({
      type: 'success',
      title: 'Ekspor Berhasil',
      message: 'Data stok opname berhasil diekspor ke file CSV.'
    });
  } else {
    showToast({
      type: 'error',
      title: 'Ekspor Gagal',
      message: res.message || 'Gagal mengekspor data stok opname.'
    });
  }
};
</script>

<template>
  <div class="page-container stock-opname-page">
    <!-- Notification Toast -->
    <AppToast
      :show="toast.show"
      :type="toast.type"
      :title="toast.title"
      :message="toast.message"
      @close="closeToast"
    />

    <!-- 1. Header Halaman -->
    <div class="page-header">
      <div class="header-content">
        <div class="breadcrumbs">
          <span>Logistik</span>
          <span class="separator">></span>
          <span class="current">Stok Opname</span>
        </div>
        <div class="title-row">
          <h1 class="page-title">Data Stok Opname</h1>
          <span class="module-badge">
            <span class="bullet-dot">•</span> SIMRS-LOG
          </span>
        </div>
        <p class="page-subtitle">
          Kelola dan sesuaikan stok sediaan pada setiap gudang logistik.
        </p>
      </div>
    </div>

    <!-- 2. Section Filter & Pencarian -->
    <StockOpnameFilters
      :filters="filters"
      :warehouses="warehouses"
      :loading="loading"
      @apply="applyFilters"
      @reset="resetFilters"
    />

    <!-- 3. Tabel Saldo Stok Sediaan -->
    <StockOpnameTable
      :items="stocks"
      :pagination-info="paginationInfo"
      :loading="loading"
      :exporting="exporting"
      :error="error"
      :has-active-filters="hasActiveFilters"
      @view="handleOpenDetail"
      @edit="handleOpenEdit"
      @refresh="handleRefresh"
      @export="handleExport"
      @retry="fetchStockOpnames"
      @page-change="setPage"
      @per-page-change="setPerPage"
      @reset-filter="resetFilters"
    />

    <!-- 4. Modal Detail Stok Sediaan -->
    <StockOpnameRowDetailModal
      :is-open="isDetailModalOpen"
      :item="selectedStockItem"
      :loading="detailLoading"
      :error="detailError"
      @close="handleCloseDetail"
      @retry="selectedStockId && loadFreshDetailFor(selectedStockId)"
    />

    <!-- 5. Modal Edit Stok Opname -->
    <StockOpnameEditModal
      :is-open="isEditModalOpen"
      :item="selectedStockItem"
      :is-submitting="submitting"
      :loading-detail="detailLoading"
      :detail-error="detailError"
      :submit-error="submitError"
      :api-errors="apiErrors"
      @close="handleCloseEdit"
      @retry-detail="selectedStockId && loadFreshDetailFor(selectedStockId)"
      @submit="handleSaveEdit"
    />
  </div>
</template>

<style scoped>
.stock-opname-page {
  padding: 1.5rem 2rem 3rem;
  background-color: #f8fafc;
  min-height: 100vh;
}

.page-header {
  margin-bottom: 1.75rem;
}

.breadcrumbs {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.8125rem;
  color: #64748b;
  margin-bottom: 0.5rem;
}

.breadcrumbs .separator {
  color: #94a3b8;
  font-weight: 600;
}

.breadcrumbs .current {
  color: #0d9488;
  font-weight: 600;
}

.title-row {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  margin-bottom: 0.25rem;
}

.page-title {
  font-size: 1.5rem;
  font-weight: 700;
  color: #0f172a;
  letter-spacing: -0.02em;
  margin: 0;
}

.module-badge {
  display: inline-flex;
  align-items: center;
  gap: 0.375rem;
  padding: 0.2rem 0.625rem;
  font-size: 0.6875rem;
  font-weight: 700;
  color: #0d9488;
  background-color: #f0fdfa;
  border: 1px solid #ccfbf1;
  border-radius: 9999px;
  letter-spacing: 0.04em;
}

.bullet-dot {
  font-size: 0.875rem;
  line-height: 1;
}

.page-subtitle {
  font-size: 0.875rem;
  color: #64748b;
  margin: 0;
}
</style>
