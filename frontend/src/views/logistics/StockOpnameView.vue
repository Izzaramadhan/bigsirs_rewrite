<script setup>
import { ref, onMounted } from 'vue';
import { useStockOpnameCounts } from '@/composables/useStockOpnameCounts';
import { useStockOpnames } from '@/composables/useStockOpnames';
import stockOpnamesService from '@/services/logistics/stockOpnames.service';
import AppToast from '@/components/common/AppToast.vue';
import BaseButton from '@/components/ui/BaseButton.vue';
import BaseConfirmDialog from '@/components/ui/BaseConfirmDialog.vue';
import MasterDataPageHeader from '@/components/master-data/shared/MasterDataPageHeader.vue';
import StockOpnameCountHistory from './components/StockOpnameCountHistory.vue';
import StockOpnameCountModal from './components/StockOpnameCountModal.vue';
import StockOpnameFilters from './components/StockOpnameFilters.vue';
import StockOpnameTable from './components/StockOpnameTable.vue';
import StockOpnameRowDetailModal from './components/StockOpnameRowDetailModal.vue';

const {
  stocks,
  warehouses,
  filters,
  hasActiveFilters,
  paginationInfo,
  loading,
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
  exportStocksCsv
} = useStockOpnames();

const {
  counts, pagination: countsPagination, loading: countsLoading, error: countsError,
  search: countsSearch, saving, fetchCounts, mutate
} = useStockOpnameCounts();

const showHistory = ref(false);
const countModal = ref(null);
const confirmation = ref(null);
const formKey = ref(0);

// Modals State
const isDetailModalOpen = ref(false);
const selectedStockId = ref(null);
const selectedStockItem = ref(null);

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

function openHistory() {
  showHistory.value = true;
  return fetchCounts();
}

async function openCountModal(mode, id) {
  countModal.value = { mode, id, record: null, loading: true, error: '', errors: {}, reload: false };
  const modal = countModal.value;
  formKey.value++;
  try {
    const record = mode === 'create'
      ? await stockOpnamesService.getStockOpname(id)
      : await stockOpnamesService.getCount(id);
    if (modal !== countModal.value) return;
    modal.record = record;
    if (mode === 'edit' && record.status !== 'draft') modal.mode = 'detail';
    formKey.value++;
  } catch (err) {
    modal.error = err.response?.data?.message || 'Gagal memuat detail opname.';
    modal.reload = true;
  } finally {
    modal.loading = false;
  }
}

async function saveCount(payload) {
  const modal = countModal.value;
  const isNew = modal.mode === 'create';
  const result = await mutate(() => isNew
    ? stockOpnamesService.createCount({ ...payload, stock_id: modal.id })
    : stockOpnamesService.updateCount(modal.id, { ...payload, version: modal.record.version }));
  if (!result.success) {
    modal.error = result.message;
    modal.errors = result.errors;
    modal.reload = result.conflict;
    return;
  }

  countModal.value = null;
  showToast({ title: 'Draf Tersimpan', message: 'Periksa hasil hitung di Riwayat Opname sebelum menerapkannya.' });
  if (isNew) {
    countsSearch.value = '';
    await openHistory();
  } else {
    await fetchCounts(countsPagination.value?.current_page);
  }
}

async function confirmCountAction() {
  const { type, row } = confirmation.value;
  const apply = type === 'apply';
  const result = await mutate(() => apply
    ? stockOpnamesService.applyCount(row.id, row.version)
    : stockOpnamesService.deleteCount(row.id));
  confirmation.value = null;

  if (result.success) {
    showToast(apply
      ? { title: 'Opname Diterapkan', message: 'Saldo batch telah diperbarui sesuai hasil hitung.' }
      : { title: 'Draf Dihapus', message: 'Catatan draf dihapus dari daftar.' });
    if (apply) await fetchStockOpnames();
  } else {
    showToast({ type: 'error', title: 'Opname Gagal Diproses', message: result.message });
  }
  await fetchCounts(countsPagination.value?.current_page);
}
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

    <MasterDataPageHeader
      title="Stok Opname"
      subtitle="Catat hasil hitung fisik dan sesuaikan saldo sediaan per batch di gudang."
      :breadcrumbs="[
        { label: 'Logistik Farmasi', active: false },
        { label: 'Stok Opname', active: true }
      ]"
    />

    <nav aria-label="Tampilan stok opname" class="flex flex-wrap gap-2">
      <BaseButton :variant="showHistory ? 'secondary' : 'primary'" :aria-pressed="!showHistory" @click="showHistory = false">
        Saldo Stok
      </BaseButton>
      <BaseButton :variant="showHistory ? 'primary' : 'secondary'" :aria-pressed="showHistory" @click="openHistory">
        Riwayat Opname
      </BaseButton>
    </nav>

    <StockOpnameCountHistory
      v-if="showHistory"
      v-model:search="countsSearch"
      :items="counts"
      :pagination="countsPagination"
      :loading="countsLoading"
      :error="countsError"
      :saving="saving"
      @search="fetchCounts()"
      @page-change="fetchCounts"
      @view="openCountModal('detail', $event.id)"
      @edit="openCountModal('edit', $event.id)"
      @delete="confirmation = { type: 'delete', row: $event }"
      @apply="confirmation = { type: 'apply', row: $event }"
      @show-stock="showHistory = false"
    />
    <div v-else class="page-content">
      <StockOpnameFilters
        :filters="filters"
        :warehouses="warehouses"
        :loading="loading"
        @apply="applyFilters"
        @reset="resetFilters"
      />
      <StockOpnameTable
        :items="stocks"
        :pagination-info="paginationInfo"
        :loading="loading"
        :exporting="exporting"
        :error="error"
        :has-active-filters="hasActiveFilters"
        @view="handleOpenDetail"
        @count="openCountModal('create', $event.id)"
        @refresh="handleRefresh"
        @export="handleExport"
        @retry="fetchStockOpnames"
        @page-change="setPage"
        @per-page-change="setPerPage"
        @reset-filter="resetFilters"
      />
    </div>

    <!-- 4. Modal Detail Stok Sediaan -->
    <StockOpnameRowDetailModal
      :is-open="isDetailModalOpen"
      :item="selectedStockItem"
      :loading="detailLoading"
      :error="detailError"
      @close="handleCloseDetail"
      @retry="selectedStockId && loadFreshDetailFor(selectedStockId)"
    />
    <StockOpnameCountModal
      v-if="countModal"
      :key="formKey"
      :mode="countModal.mode"
      :record="countModal.record"
      :loading="countModal.loading"
      :error="countModal.error"
      :errors="countModal.errors"
      :reload="countModal.reload"
      :saving="saving"
      @close="countModal = null"
      @reload="openCountModal(countModal.mode, countModal.id)"
      @save="saveCount"
    />
    <BaseConfirmDialog
      v-if="confirmation"
      :open="true"
      :title="confirmation.type === 'apply' ? 'Terapkan Opname?' : 'Hapus Draf Opname?'"
      :message="confirmation.type === 'apply'
        ? 'Saldo batch akan berubah dari ' + confirmation.row.system_quantity + ' menjadi ' + confirmation.row.counted_quantity + '.'
        : 'Draf untuk batch ' + (confirmation.row.batch_number || 'ini') + ' akan dihapus dari daftar.'"
      :confirm-text="confirmation.type === 'apply' ? 'Terapkan Opname' : 'Hapus Draf'"
      :tone="confirmation.type === 'apply' ? 'primary' : 'danger'"
      :loading="saving"
      @close="confirmation = null"
      @confirm="confirmCountAction"
    />
  </div>
</template>
