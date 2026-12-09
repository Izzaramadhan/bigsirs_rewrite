<script setup>
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { usePosSales } from '@/composables/usePosSales';
import AppToast from '@/components/common/AppToast.vue';
import PosSaleTable from './components/PosSaleTable.vue';

const router = useRouter();

const {
  sales,
  loading,
  exporting,
  errorMessage,
  filters,
  paginationInfo,
  fetchSales,
  setPage,
  setPerPage,
  exportSalesCsv
} = usePosSales();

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

onMounted(async () => {
  await fetchSales();
});

const handleViewDetail = (sale) => {
  if (router) {
    router.push({ name: 'logistics.pos.detail', params: { id: sale.id } });
  }
};

const handleSearch = (query) => {
  filters.search = query;
  setPage(1);
  fetchSales({ search: query });
};

const handleResetFilter = () => {
  filters.search = '';
  setPage(1);
  fetchSales({ search: '' });
};

const handleExport = async () => {
  const res = await exportSalesCsv();
  if (!res.success) {
    showToast({
      type: 'error',
      title: 'Gagal Ekspor',
      message: res.message || 'Gagal mengekspor data penjualan bebas.'
    });
  }
};
</script>

<template>
  <div class="page-container pos-sales-page">
    <!-- Notification Toast -->
    <AppToast
      :show="toast.show"
      :type="toast.type"
      :title="toast.title"
      :message="toast.message"
      @close="closeToast"
    />

    <!-- Header Halaman Standar BigSIRS -->
    <div class="page-header">
      <div class="header-content">
        <div class="breadcrumbs">
          <span>Logistik</span>
          <span class="separator">/</span>
          <span class="current">Penjualan Bebas</span>
        </div>
        <div class="title-row">
          <h1 class="page-title">Penjualan Bebas</h1>
          <span class="module-badge">
            <span class="bullet-dot">•</span> SIMRS-LOG
          </span>
          <span class="read-only-pill">Mode Baca Saja</span>
        </div>
        <p class="page-subtitle">
          Daftar transaksi penjualan sediaan secara langsung kepada pembeli.
        </p>
      </div>
    </div>

    <div class="read-only-notice" role="status">
      <strong>Mode Baca Saja:</strong> Daftar, detail, ringkasan, dan ekspor CSV aktif. Nominal masih bersifat estimasi mengikuti harga stok/master terkini; tambah, edit, pembayaran, dan cetak nota resmi belum tersedia sebelum snapshot harga historis ditetapkan.
    </div>

    <!-- Page Content Flow -->
    <div class="page-content">
      <PosSaleTable
        :items="sales"
        :pagination-info="paginationInfo"
        :loading="loading"
        :exporting="exporting"
        :error="errorMessage"
        :search="filters.search"
        @view="handleViewDetail"
        @search="handleSearch"
        @export="handleExport"
        @retry="fetchSales"
        @reset-filter="handleResetFilter"
        @page-change="setPage"
        @per-page-change="setPerPage"
      />
    </div>
  </div>
</template>

<style scoped>
.page-container {
  padding: 1.5rem 2rem 2.5rem 2rem;
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  flex-wrap: wrap;
  gap: 1.25rem;
}

.breadcrumbs {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.8125rem;
  color: #64748b;
  margin-bottom: 0.35rem;
}

.breadcrumbs .separator {
  color: #94a3b8;
  font-weight: 500;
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

.read-only-pill {
  display: inline-flex;
  align-items: center;
  padding: 0.2rem 0.65rem;
  font-size: 0.72rem;
  font-weight: 600;
  color: #92400e;
  background-color: #fef3c7;
  border: 1px solid #fde68a;
  border-radius: 9999px;
}

.read-only-notice {
  padding: 0.75rem 1rem;
  background-color: #fffbeb;
  border: 1px solid #fde68a;
  border-radius: 8px;
  color: #92400e;
  font-size: 0.84rem;
}
</style>
