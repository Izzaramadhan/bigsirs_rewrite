<script setup>
import { ref, reactive, computed, onMounted, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useGoodsIssues } from '@/composables/useGoodsIssues';
import AppToast from '@/components/common/AppToast.vue';
import BaseAlert from '@/components/ui/BaseAlert.vue';
import BaseButton from '@/components/ui/BaseButton.vue';
import BaseConfirmDialog from '@/components/ui/BaseConfirmDialog.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import GoodsIssueFormModal from './components/GoodsIssueFormModal.vue';
import GoodsIssueStatusBadge from './components/GoodsIssueStatusBadge.vue';
import GoodsIssueStockSelect from './components/GoodsIssueStockSelect.vue';

const route = useRoute();
const router = useRouter();

const {
  warehouses,
  officers,
  formOptionsError,
  fetchFormOptions,
  getGoodsIssue,
  updateIssue,
  deleteIssue,
  finalizeIssue,
  cancelIssue,
  addItem,
  updateItem,
  deleteItem,
  formatDateIndo,
  formatRupiah
} = useGoodsIssues({ initialize: false });

const issue = ref(null);
const isReadOnly = computed(() => issue.value?.status !== 'draft');
const loading = ref(true);
const loadError = ref(null);
const submitting = ref(false);
const isFormCollapsed = ref(false);
const isHeaderFormOpen = ref(false);
const headerError = ref('');
const headerErrors = ref({});
const confirmation = ref('');
const cancelReason = ref('');
const cancelError = ref('');
const MAX_QUANTITY = 16777216;

// Form Detail state
const formDetail = reactive({
  warehouseId: '',
  warehouseName: '',
  stockId: '',
  quantity: 1
});

const selectedMedicine = ref(null);
const formErrors = ref({});

// Table controls
const recordsPerPage = ref(10);
const tableSearch = ref('');
const currentPage = ref(1);

// Edit Item Modal state
const isEditItemModalOpen = ref(false);
const itemToEdit = ref(null);
const editQuantity = ref(1);
const editErrors = ref('');

// Delete Item Dialog state
const isDeleteItemDialogOpen = ref(false);
const itemToDelete = ref(null);

// Toast state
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

// Normalized warehouses from API lookup (no hardcoded fallback)
const normalizedWarehouses = computed(() => {
  if (!warehouses.value || warehouses.value.length === 0) {
    return [];
  }
  return warehouses.value
    .filter((w) => typeof w === 'object' && w !== null && w.id)
    .map((w) => ({
      id: w.id,
      name: w.name || w.nama || w.warehouseName || w.warehouse_name || `Gudang ${w.id}`
    }));
});

// Load Issue Detail
const loadIssueDetail = async () => {
  const id = route.params.id;
  loading.value = true;
  loadError.value = null;
  const res = await getGoodsIssue(id);
  if (id !== route.params.id) return;
  if (res.success) {
    issue.value = res.data;
  } else {
    issue.value = null;
    loadError.value = res.message || 'Dokumen pengeluaran barang tidak ditemukan.';
    showToast({
      type: 'error',
      title: 'Gagal Memuat Data',
      message: loadError.value
    });
  }
  loading.value = false;
};

async function loadFormOptions() {
  await fetchFormOptions();
  if (normalizedWarehouses.value.length > 0) {
    const match = normalizedWarehouses.value.find((w) => String(w.id) === String(formDetail.warehouseId));
    if (match) {
      formDetail.warehouseName = match.name;
    } else {
      formDetail.warehouseId = normalizedWarehouses.value[0].id;
      formDetail.warehouseName = normalizedWarehouses.value[0].name;
    }
  }
}

onMounted(loadIssueDetail);
watch(() => route.params.id, () => {
  resetDetailForm();
  isHeaderFormOpen.value = false;
  confirmation.value = '';
  loadIssueDetail();
});
watch(isReadOnly, (readOnly) => {
  if (!readOnly) loadFormOptions();
});

// Watch warehouse selection in form
watch(
  () => formDetail.warehouseId,
  (newId) => {
    const match = normalizedWarehouses.value.find((w) => String(w.id) === String(newId));
    if (match) {
      formDetail.warehouseName = match.name;
    }
    // When warehouse changes, clear previous medicine selection
    selectedMedicine.value = null;
    formDetail.stockId = '';
    formDetail.quantity = 1;
  }
);

// Stock Selected Handler
const handleStockSelected = (stockItem) => {
  selectedMedicine.value = stockItem;
  formDetail.stockId = stockItem.stock_id || stockItem.id;
  formDetail.quantity = 1;
  formErrors.value = {};
};

// Stock Cleared Handler
const handleStockCleared = () => {
  selectedMedicine.value = null;
  formDetail.stockId = '';
  formDetail.quantity = 1;
};

// Max available stock
const maxAvailableStock = computed(() => {
  if (!selectedMedicine.value) return 0;
  return Math.min(MAX_QUANTITY, Number(selectedMedicine.value.available_stock ?? selectedMedicine.value.availableStock ?? 0));
});

// Quantity exceeds validation
const isQuantityExceeded = computed(() => {
  if (!selectedMedicine.value) return false;
  return Number(formDetail.quantity) > maxAvailableStock.value;
});

// Preview Subtotal in form
const previewSubtotal = computed(() => {
  if (!selectedMedicine.value) return 0;
  const price = Number(
    selectedMedicine.value.selling_price ??
    selectedMedicine.value.price ??
    selectedMedicine.value.unitPrice ??
    0
  );
  return price * (Number(formDetail.quantity) || 0);
});

// Is Form Valid
const isFormValid = computed(() => {
  return (
    formDetail.warehouseId &&
    formDetail.stockId &&
    Number.isInteger(formDetail.quantity) && formDetail.quantity > 0 &&
    !isQuantityExceeded.value
  );
});

// Reset Detail Form
const resetDetailForm = () => {
  selectedMedicine.value = null;
  formDetail.stockId = '';
  formDetail.quantity = 1;
  formErrors.value = {};
};

// Add Detail Item
const handleAddItem = async () => {
  if (submitting.value || isReadOnly.value) return;
  formErrors.value = {};
  if (!formDetail.warehouseId) {
    formErrors.value.warehouseId = 'Gudang wajib dipilih.';
    return;
  }
  if (!formDetail.stockId) {
    formErrors.value.medicineId = 'Nama sediaan obat wajib dipilih.';
    return;
  }
  if (!Number.isInteger(formDetail.quantity) || formDetail.quantity < 1) {
    formErrors.value.quantity = 'Jumlah sediaan harus berupa bilangan bulat minimal 1.';
    return;
  }
  if (isQuantityExceeded.value) {
    formErrors.value.quantity = `Jumlah melebihi stok yang tersedia (Maks. ${maxAvailableStock.value}).`;
    return;
  }

  submitting.value = true;

  const payload = {
    warehouse_id: Number(formDetail.warehouseId),
    warehouse_stock_id: Number(formDetail.stockId),
    quantity: formDetail.quantity
  };

  const res = await addItem(issue.value.id, payload);
  if (res.success) {
    showToast({
      type: 'success',
      title: 'Sediaan Ditambahkan',
      message: 'Detail sediaan berhasil ditambahkan ke dokumen pengeluaran.'
    });
    resetDetailForm();
    await loadIssueDetail();
  } else {
    formErrors.value.warehouseId = res.errors?.warehouse_id?.[0];
    formErrors.value.medicineId = res.errors?.warehouse_stock_id?.[0];
    formErrors.value.quantity = res.errors?.quantity?.[0];
    showToast({
      type: 'error',
      title: 'Gagal Menyimpan',
      message: res.message || 'Terjadi kesalahan saat menambahkan detail sediaan.'
    });
  }
  submitting.value = false;
};

// Open Edit Modal
const openEditItemModal = (item) => {
  itemToEdit.value = item;
  editQuantity.value = Number(item.quantity) || 1;
  editErrors.value = '';
  isEditItemModalOpen.value = true;
};

// Save Edit Item
const handleSaveEditItem = async () => {
  if (submitting.value || isReadOnly.value) return;
  if (!Number.isInteger(editQuantity.value) || editQuantity.value < 1 || editQuantity.value > MAX_QUANTITY) {
    editErrors.value = 'Masukkan jumlah dalam bilangan bulat antara 1 dan 16.777.216.';
    return;
  }

  submitting.value = true;
  const res = await updateItem(issue.value.id, itemToEdit.value.id, {
    quantity: Number(editQuantity.value)
  });

  if (res.success) {
    isEditItemModalOpen.value = false;
    showToast({
      type: 'success',
      title: 'Perubahan Disimpan',
      message: 'Jumlah sediaan berhasil diperbarui.'
    });
    await loadIssueDetail();
  } else {
    editErrors.value = res.errors?.quantity?.[0] || res.errors?.warehouse_stock_id?.[0]
      || res.message || 'Gagal memperbarui jumlah sediaan.';
  }
  submitting.value = false;
};

// Open Delete Dialog
const openDeleteItemDialog = (item) => {
  itemToDelete.value = item;
  isDeleteItemDialogOpen.value = true;
};

// Confirm Delete Item
const handleConfirmDeleteItem = async () => {
  if (!itemToDelete.value || submitting.value || isReadOnly.value) return;

  submitting.value = true;
  const res = await deleteItem(issue.value.id, itemToDelete.value.id);

  if (res.success) {
    isDeleteItemDialogOpen.value = false;
    showToast({
      type: 'success',
      title: 'Item Dihapus',
      message: 'Sediaan dihapus dari draf pengeluaran.'
    });
    itemToDelete.value = null;
    await loadIssueDetail();
  } else {
    showToast({
      type: 'error',
      title: 'Gagal Menghapus',
      message: res.message || 'Terjadi kesalahan saat menghapus sediaan.'
    });
  }
  submitting.value = false;
};

// Filtered and paginated detail items
const filteredDetailItems = computed(() => {
  if (!issue.value?.items) return [];
  const q = tableSearch.value.trim().toLowerCase();
  if (!q) return issue.value.items;
  return issue.value.items.filter((it) => {
    const name = (it.medicineName || it.medicine_name || it.name || '').toLowerCase();
    const wh = (it.warehouseName || it.warehouse_name || '').toLowerCase();
    return name.includes(q) || wh.includes(q);
  });
});

const paginatedDetailItems = computed(() => {
  const start = (currentPage.value - 1) * recordsPerPage.value;
  return filteredDetailItems.value.slice(start, start + recordsPerPage.value);
});

const totalDetailPages = computed(() => {
  return Math.ceil(filteredDetailItems.value.length / recordsPerPage.value) || 1;
});
watch(totalDetailPages, (pages) => { currentPage.value = Math.min(currentPage.value, pages); });

function openHeaderForm() {
  headerError.value = '';
  headerErrors.value = {};
  isHeaderFormOpen.value = true;
}

async function saveHeader(payload) {
  if (submitting.value || isReadOnly.value) return;
  submitting.value = true;
  const result = await updateIssue(issue.value.id, payload);
  if (result.success) {
    issue.value = result.data;
    resetDetailForm();
    isHeaderFormOpen.value = false;
    showToast({ title: 'Draf Diperbarui', message: 'Informasi pengeluaran berhasil disimpan.' });
  } else {
    headerError.value = result.message;
    headerErrors.value = result.errors;
  }
  submitting.value = false;
}

function openCancel() {
  cancelReason.value = '';
  cancelError.value = '';
  confirmation.value = 'cancel';
}

async function confirmDocument() {
  if (submitting.value || !confirmation.value) return;
  const action = confirmation.value;
  const id = issue.value.id;
  if (action === 'cancel' && !cancelReason.value.trim()) {
    cancelError.value = 'Alasan pembatalan wajib diisi.';
    return;
  }
  submitting.value = true;
  const result = action === 'delete' ? await deleteIssue(id)
    : action === 'finalize' ? await finalizeIssue(id) : await cancelIssue(id, cancelReason.value.trim());
  submitting.value = false;
  if (!result.success) {
    if (action === 'cancel') cancelError.value = result.message;
    else {
      confirmation.value = '';
      showToast({ type: 'error', title: 'Gagal Memproses Pengeluaran', message: result.message });
    }
    return;
  }
  confirmation.value = '';
  if (action === 'delete') {
    goBack();
    return;
  }
  issue.value = result.data;
  showToast(action === 'finalize'
    ? { title: 'Pengeluaran Difinalisasi', message: 'Saldo setiap batch telah dikurangi.' }
    : { title: 'Pengeluaran Dibatalkan', message: 'Jumlah sediaan telah dikembalikan ke stok asal.' });
}

const isPriceEstimated = computed(() => issue.value?.price_is_estimated !== false);
const canPrint = computed(() => issue.value?.status === 'completed' && !isPriceEstimated.value);

// Total calculation
const calculatedTotal = computed(() => {
  if (!issue.value?.items || issue.value.items.length === 0) return 0;
  return issue.value.items.reduce((sum, item) => sum + (Number(item.subtotal) || 0), 0);
});

const goBack = () => {
  router.push('/logistics/goods-issues');
};

const handlePrintBukti = () => {
  if (!canPrint.value) {
    showToast({
      type: 'error',
      title: 'Cetak Bukti Dinonaktifkan',
      message: issue.value?.status !== 'completed'
        ? 'Bukti resmi hanya dapat dicetak setelah pengeluaran difinalisasi.'
        : 'Cetak bukti resmi tidak tersedia karena nominal masih bersifat estimasi dari harga stok/master terkini.'
    });
    return;
  }
  showToast({
    type: 'info',
    title: 'Cetak Bukti Pengeluaran',
    message: 'Mempersiapkan cetak bukti pengeluaran barang...'
  });
  window.print();
};
</script>

<template>
  <div class="page-container goods-issue-detail-page">
    <!-- Toast Notification -->
    <AppToast
      :show="toast.show"
      :type="toast.type"
      :title="toast.title"
      :message="toast.message"
      @close="closeToast"
    />

    <!-- Header Halaman Standar BigSIRS -->
    <div class="page-header no-print">
      <div class="header-content">
        <div class="breadcrumbs">
          <router-link to="/logistics/goods-issues" class="crumb-link">Logistik</router-link>
          <span class="separator">/</span>
          <router-link to="/logistics/goods-issues" class="crumb-link">Pengeluaran Barang</router-link>
          <span class="separator">/</span>
          <span class="current">Detail Pengeluaran</span>
        </div>
        <div class="title-row">
          <h1 class="page-title">Data Detail Pengeluaran</h1>
          <span class="module-badge">
            <span class="bullet-dot">•</span> SIMRS-LOG
          </span>
          <GoodsIssueStatusBadge v-if="issue" :value="issue.status_label || 'Historis'" />
        </div>
        <p class="page-subtitle">
          Informasi header dan pengelolaan daftar sediaan pengeluaran barang.
        </p>
      </div>

      <div class="header-actions">
        <button type="button" class="btn-outline btn-back" @click="goBack">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="19" y1="12" x2="5" y2="12"></line>
            <polyline points="12 19 5 12 12 5"></polyline>
          </svg>
          Kembali ke Daftar
        </button>
        <template v-if="!loading && issue && !isReadOnly">
          <BaseButton variant="secondary" :disabled="submitting" @click="openHeaderForm">Edit Draf</BaseButton>
          <BaseButton variant="ghost-danger" :disabled="submitting" @click="confirmation = 'delete'">Hapus Draf</BaseButton>
          <BaseButton
            :disabled="submitting || !issue.items?.length"
            @click="confirmation = 'finalize'"
          >Finalisasi</BaseButton>
        </template>
        <BaseButton v-else-if="!loading && issue?.status === 'completed'" variant="danger" :disabled="submitting" @click="openCancel">
          Batalkan Pengeluaran
        </BaseButton>
      </div>
    </div>

    <!-- Loading Skeleton -->
    <div v-if="loading" class="detail-loading-box no-print">
      <div class="skeleton-card"></div>
      <div class="skeleton-card"></div>
    </div>

    <div v-else-if="loadError" class="detail-error-card card no-print" role="alert">
      <p>{{ loadError }}</p>
      <button type="button" class="btn-outline" @click="loadIssueDetail">
        Coba Lagi
      </button>
    </div>

    <div v-else-if="issue" class="page-content">
      <BaseAlert v-if="!isReadOnly" class="no-print">
        Saldo batch akan dikurangi setelah finalisasi. Tambahkan sedikitnya satu sediaan untuk melanjutkan.
      </BaseAlert>
      <BaseAlert v-if="issue.status === 'cancelled'" tone="warning" class="no-print">
        Pengeluaran dibatalkan. Alasan: {{ issue.cancel_reason }}
      </BaseAlert>
      <BaseAlert v-if="isPriceEstimated" tone="warning" class="no-print">
        Nominal mengikuti harga stok atau master terkini dan ditampilkan sebagai estimasi.
      </BaseAlert>

      <!-- 1. Card INFO (Header Data) -->
      <div class="card info-card no-print">
        <div class="card-header">
          <h3 class="card-title">
            <span class="header-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="3" width="7" height="7"></rect>
                <rect x="14" y="3" width="7" height="7"></rect>
                <rect x="14" y="14" width="7" height="7"></rect>
                <rect x="3" y="14" width="7" height="7"></rect>
              </svg>
            </span>
            INFO
          </h3>
        </div>
        <div class="card-body">
          <div class="info-grid">
            <div class="info-item">
              <span class="info-label">Tanggal</span>
              <span class="info-separator">:</span>
              <span class="info-value font-semibold text-navy">
                {{ issue.formattedDate || formatDateIndo(issue.tanggal || issue.issue_date || issue.date) }}
              </span>
            </div>
            <div class="info-item">
              <span class="info-label">Petugas</span>
              <span class="info-separator">:</span>
              <span class="info-value font-semibold text-navy">
                {{ issue.officer_name || issue.officerName || '-' }}
              </span>
            </div>
            <div class="info-item">
              <span class="info-label">Penerima</span>
              <span class="info-separator">:</span>
              <span class="info-value font-semibold text-navy">
                {{ issue.recipient_name || issue.recipientName || '-' }}
              </span>
            </div>
            <div class="info-item">
              <span class="info-label">Keperluan</span>
              <span class="info-separator">:</span>
              <span class="info-value font-semibold text-navy">
                {{ issue.keperluan || issue.notes || (issue.purpose !== 'Kebutuhan Internal' ? issue.purpose : '-') || '-' }}
              </span>
            </div>
          </div>
        </div>
      </div>

      <!-- 2. Form sediaan draf -->
      <div v-if="!isReadOnly" class="card form-card no-print">
        <div class="card-header form-card-header">
          <div class="card-header-left">
            <span class="header-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
              </svg>
            </span>
            <h3 class="card-title">FORM DETAIL</h3>
          </div>
          <button
            type="button"
            class="btn-collapse"
            :aria-expanded="!isFormCollapsed"
            :title="isFormCollapsed ? 'Buka Form Detail' : 'Tutup Form Detail'"
            @click="isFormCollapsed = !isFormCollapsed"
          >
            <svg
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              class="collapse-icon"
              :class="{ 'rotate-180': isFormCollapsed }"
            >
              <polyline points="6 9 12 15 18 9"></polyline>
            </svg>
          </button>
        </div>
        <div v-show="!isFormCollapsed" class="card-body">
          <form @submit.prevent="handleAddItem">
            <BaseAlert v-if="formOptionsError && !normalizedWarehouses.length" tone="danger" class="mb-3">
              {{ formOptionsError }}
              <template #action>
                <BaseButton size="sm" variant="secondary" @click="loadFormOptions">Coba Lagi</BaseButton>
              </template>
            </BaseAlert>
            <div class="form-grid">
              <!-- Nama Sediaan (Searchable Select) -->
              <div class="form-col form-col-wide">
                <label for="detail-input-medicine" class="field-label">
                  Nama Sediaan <span class="text-danger">*</span>
                </label>
                <GoodsIssueStockSelect
                  id="detail-input-medicine"
                  v-model="formDetail.stockId"
                  :warehouse-id="formDetail.warehouseId"
                  :warehouse-name="formDetail.warehouseName"
                  :issue-date="issue?.tanggal || issue?.issue_date || issue?.date"
                  :error="formErrors.medicineId"
                  @select="handleStockSelected"
                  @clear="handleStockCleared"
                />
                <span v-if="formErrors.medicineId" class="error-msg">{{ formErrors.medicineId }}</span>
              </div>

              <!-- Gudang -->
              <div class="form-col">
                <label for="detail-input-warehouse" class="field-label">
                  Gudang <span class="text-danger">*</span>
                </label>
                <select
                  id="detail-input-warehouse"
                  v-model="formDetail.warehouseId"
                  class="field-select"
                  :class="{ 'is-invalid': formErrors.warehouseId }"
                  required
                >
                  <option value="" disabled>Pilih gudang</option>
                  <option
                    v-for="wh in normalizedWarehouses"
                    :key="wh.id"
                    :value="wh.id"
                  >
                    {{ wh.name }}
                  </option>
                </select>
                <span v-if="formErrors.warehouseId" class="error-msg">{{ formErrors.warehouseId }}</span>
              </div>

              <!-- Jumlah -->
              <div class="form-col form-col-sm">
                <label for="detail-input-qty" class="field-label">
                  Jumlah <span class="text-danger">*</span>
                </label>
                <input
                  id="detail-input-qty"
                  v-model.number="formDetail.quantity"
                  type="number"
                  min="1"
                  :max="selectedMedicine ? maxAvailableStock : undefined"
                  class="field-input"
                  :class="{ 'is-invalid': formErrors.quantity || isQuantityExceeded }"
                  :disabled="!selectedMedicine"
                  placeholder="Jumlah"
                  required
                />
                <div v-if="selectedMedicine" class="qty-info-caption">
                  <span v-if="isQuantityExceeded" class="error-msg font-medium">
                    Jumlah melebihi stok (Maks. {{ maxAvailableStock }} {{ selectedMedicine.unit_name || selectedMedicine.unit }}).
                  </span>
                  <span v-else class="text-muted text-xs">
                    Stok tersedia: <strong>{{ maxAvailableStock }} {{ selectedMedicine.unit_name || selectedMedicine.unit }}</strong>
                  </span>
                </div>
                <span v-if="formErrors.quantity" class="error-msg">{{ formErrors.quantity }}</span>
              </div>
            </div>

            <!-- Readonly info badges -->
            <div v-if="selectedMedicine" class="stock-info-bar">
              <span class="info-badge">
                <strong>Satuan:</strong> {{ selectedMedicine.unit_name || selectedMedicine.unit }}
              </span>
              <span v-if="selectedMedicine.batch_number" class="info-badge">
                <strong>No. Batch:</strong> {{ selectedMedicine.batch_number }}
              </span>
              <span v-if="selectedMedicine.expiry_date || selectedMedicine.expired_date" class="info-badge">
                <strong>Tgl. Kadaluarsa:</strong> {{ selectedMedicine.expiry_date || selectedMedicine.expired_date }}
              </span>
              <span class="info-badge">
                <strong>Harga Jual:</strong> {{ formatRupiah(selectedMedicine.selling_price ?? selectedMedicine.price ?? selectedMedicine.unitPrice) }}
              </span>
              <span class="info-badge">
                <strong>Stok Tersedia:</strong> {{ selectedMedicine.available_stock ?? selectedMedicine.availableStock }} {{ selectedMedicine.unit_name || selectedMedicine.unit }}
              </span>
              <span class="info-badge info-badge-primary">
                <strong>Sub Total:</strong> {{ formatRupiah(previewSubtotal) }}
              </span>
            </div>

            <!-- Form Action Buttons -->
            <div class="form-actions-divider"></div>
            <div class="form-actions-row">
              <button
                type="submit"
                class="btn-save-blue"
                :disabled="!isFormValid || submitting"
              >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                  <polyline points="17 21 17 13 7 13 7 21"></polyline>
                  <polyline points="7 3 7 8 15 8"></polyline>
                </svg>
                <span>{{ submitting ? 'Menyimpan...' : 'Simpan' }}</span>
              </button>

              <button
                type="button"
                class="btn-reset-white"
                :disabled="submitting"
                @click="resetDetailForm"
              >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <line x1="18" y1="6" x2="6" y2="18"></line>
                  <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
                <span>Reset</span>
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- 3. Card DETAIL LIST DATA -->
      <div class="card table-card no-print">
        <div class="card-header">
          <h3 class="card-title">
            <span class="header-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="8" y1="6" x2="21" y2="6"></line>
                <line x1="8" y1="12" x2="21" y2="12"></line>
                <line x1="8" y1="18" x2="21" y2="18"></line>
                <line x1="3" y1="6" x2="3.01" y2="6"></line>
                <line x1="3" y1="12" x2="3.01" y2="12"></line>
                <line x1="3" y1="18" x2="3.01" y2="18"></line>
              </svg>
            </span>
            DETAIL LIST DATA
          </h3>
        </div>

        <!-- Table Toolbar (records & search) -->
        <div class="detail-table-toolbar no-print">
          <div class="toolbar-left">
            <label for="detail-records-select" class="per-page-label">
              <select
                id="detail-records-select"
                v-model.number="recordsPerPage"
                class="records-select"
              >
                <option :value="10">10</option>
                <option :value="25">25</option>
                <option :value="50">50</option>
                <option :value="100">100</option>
              </select>
              <span class="records-text">records</span>
            </label>
          </div>

          <div class="toolbar-right">
            <div class="search-input-wrapper">
              <label for="detail-search-input" class="search-label">Search:</label>
              <input
                id="detail-search-input"
                v-model="tableSearch"
                type="text"
                class="search-input"
                placeholder="Cari sediaan..."
              />
            </div>
          </div>
        </div>

        <div class="table-responsive">
          <table class="detail-table">
            <thead>
              <tr>
                <th class="col-no text-center">No.</th>
                <th class="col-med">Nama Sediaan</th>
                <th class="col-price text-right">{{ isPriceEstimated ? 'Harga Jual (Estimasi)' : 'Harga Jual' }}</th>
                <th class="col-qty text-center">Jumlah</th>
                <th class="col-subtotal text-right">{{ isPriceEstimated ? 'Sub Total (Estimasi)' : 'Sub Total' }}</th>
                <th class="col-wh">Gudang</th>
                <th v-if="!isReadOnly" class="col-actions text-center no-print">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="paginatedDetailItems.length === 0">
                <td :colspan="isReadOnly ? 6 : 7" class="empty-detail-cell text-muted text-center">
                  Belum ada detail sediaan yang ditambahkan pada dokumen pengeluaran ini.
                </td>
              </tr>
              <tr
                v-for="(item, idx) in paginatedDetailItems"
                :key="item.id || idx"
                class="detail-row"
              >
                <!-- 1. No -->
                <td class="col-no text-center text-muted font-medium">
                  {{ (currentPage - 1) * recordsPerPage + idx + 1 }}
                </td>

                <!-- 2. Nama Sediaan + Satuan underneath -->
                <td class="col-med">
                  <div class="med-name font-semibold text-navy">
                    {{ item.medicineName || item.medicine_name || item.name }}
                  </div>
                  <div class="med-unit text-muted">
                    {{ item.unit || 'Unit' }}
                  </div>
                </td>

                <!-- 3. Harga Jual -->
                <td class="col-price text-right font-medium text-navy">
                  {{ item.formattedPrice || formatRupiah(item.unitPrice || item.price || item.unit_price) }}
                </td>

                <!-- 4. Jumlah -->
                <td class="col-qty text-center font-bold text-navy">
                  {{ Number(item.quantity) }}
                </td>

                <!-- 5. Sub Total -->
                <td class="col-subtotal text-right font-bold text-navy">
                  {{ item.formattedSubtotal || formatRupiah(item.subtotal) }}
                </td>

                <!-- 6. Gudang -->
                <td class="col-wh text-navy">
                  {{ item.warehouseName || item.warehouse_name || 'Gudang Utama Farmasi' }}
                </td>

                <!-- 7. Aksi (Edit, Hapus) -->
                <td v-if="!isReadOnly" class="col-actions text-center no-print">
                  <div class="action-buttons-group">
                    <button
                      type="button"
                      class="btn-action-icon btn-edit"
                      title="Edit Jumlah"
                      @click="openEditItemModal(item)"
                    >
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                      </svg>
                    </button>
                    <button
                      type="button"
                      class="btn-action-icon btn-delete"
                      title="Hapus Sediaan"
                      @click="openDeleteItemDialog(item)"
                    >
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="3 6 5 6 21 6"></polyline>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                      </svg>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Total Summary Bar -->
        <div class="total-summary-bar">
          <div class="total-label-group">
            <span class="total-label font-bold text-navy">{{ isPriceEstimated ? 'Estimasi Total :' : 'Total :' }}</span>
            <span v-if="isPriceEstimated" class="estimated-price-note">
              Mengikuti harga stok/master terkini (harga historis transaksi tidak tersimpan di SIMRS)
            </span>
          </div>
          <span class="total-amount font-bold text-navy">
            {{ formatRupiah(calculatedTotal) }}
          </span>
        </div>

        <!-- Table Pagination Info -->
        <div class="detail-pagination-bar no-print">
          <div class="pagination-info text-muted">
            Showing {{ filteredDetailItems.length > 0 ? (currentPage - 1) * recordsPerPage + 1 : 0 }} to
            {{ Math.min(currentPage * recordsPerPage, filteredDetailItems.length) }} of
            {{ filteredDetailItems.length }} entries
          </div>
          <div v-if="totalDetailPages > 1" class="page-buttons">
            <button
              type="button"
              class="page-btn"
              :disabled="currentPage === 1"
              @click="currentPage--"
            >
              &lt;
            </button>
            <button
              v-for="p in totalDetailPages"
              :key="p"
              type="button"
              class="page-btn"
              :class="{ active: p === currentPage }"
              @click="currentPage = p"
            >
              {{ p }}
            </button>
            <button
              type="button"
              class="page-btn"
              :disabled="currentPage === totalDetailPages"
              @click="currentPage++"
            >
              &gt;
            </button>
          </div>
        </div>

        <!-- Card Footer with Tutup and Print Bukti -->
        <div class="card-footer-split no-print">
          <button type="button" class="btn-cancel-footer" @click="goBack">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <line x1="18" y1="6" x2="6" y2="18"></line>
              <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
            Tutup
          </button>

          <button
            type="button"
            class="btn-print-nota"
            :disabled="!canPrint"
            :title="canPrint ? 'Print Bukti Pengeluaran' : 'Print bukti tersedia setelah pengeluaran selesai dengan harga tercatat.'"
            @click="handlePrintBukti"
          >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <polyline points="6 9 6 2 18 2 18 9"></polyline>
              <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
              <rect x="6" y="14" width="12" height="8"></rect>
            </svg>
            {{ isPriceEstimated ? 'Print Bukti Pengeluaran Nonaktif (Estimasi)' : 'Print Bukti Pengeluaran' }}
          </button>
        </div>
      </div>

      <!-- Print Bukti (hanya dirender jika memenuhi canPrint dan selalu merender seluruh item) -->
      <section v-if="issue && canPrint" class="print-only-bukti" aria-label="Bukti Pengeluaran Barang">
        <div class="print-bukti-header">
          <h2>BUKTI PENGELUARAN BARANG</h2>
          <p v-if="issue.issue_number">No. Dokumen: {{ issue.issue_number }}</p>
        </div>
        <div class="print-bukti-meta">
          <div><strong>Tanggal:</strong> {{ issue.formattedDate || formatDateIndo(issue.tanggal || issue.issue_date || issue.date) }}</div>
          <div><strong>Petugas:</strong> {{ issue.officer_name || issue.officerName || '-' }}</div>
          <div><strong>Penerima:</strong> {{ issue.recipient_name || issue.recipientName || '-' }}</div>
          <div><strong>Keperluan:</strong> {{ issue.keperluan || issue.notes || (issue.purpose !== 'Kebutuhan Internal' ? issue.purpose : '-') || '-' }}</div>
        </div>
        <table class="print-bukti-table">
          <thead>
            <tr>
              <th>No.</th>
              <th>Nama Sediaan</th>
              <th class="text-right">Harga Jual</th>
              <th class="text-center">Jumlah</th>
              <th class="text-right">Sub Total</th>
              <th>Gudang</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(item, idx) in (issue.items || [])" :key="item.id || idx">
              <td>{{ idx + 1 }}</td>
              <td>{{ item.medicineName || item.medicine_name || item.name }} ({{ item.unit || 'Unit' }})</td>
              <td class="text-right">{{ formatRupiah(item.unit_price ?? item.unitPrice ?? item.price) }}</td>
              <td class="text-center">{{ Number(item.quantity) }}</td>
              <td class="text-right">{{ formatRupiah(item.subtotal) }}</td>
              <td>{{ item.warehouse_name || item.warehouseName || '-' }}</td>
            </tr>
          </tbody>
        </table>
        <div class="print-bukti-total">
          <strong>Total Pengeluaran:</strong> {{ formatRupiah(calculatedTotal) }}
        </div>
        <div class="print-bukti-signatures">
          <div>
            <p>Petugas Logistik</p>
            <br /><br />
            <p>({{ issue.officer_name || issue.officerName || '....................' }})</p>
          </div>
          <div>
            <p>Penerima</p>
            <br /><br />
            <p>({{ issue.recipient_name || issue.recipientName || '....................' }})</p>
          </div>
        </div>
      </section>
      <p v-else-if="issue" class="print-only-blocked">
        Bukti pengeluaran resmi hanya tersedia untuk dokumen selesai dengan harga tercatat.
      </p>
    </div>

    <GoodsIssueFormModal
      v-if="isHeaderFormOpen && issue"
      :is-open="isHeaderFormOpen"
      :issue-to-edit="issue"
      :officers="officers"
      :is-submitting="submitting"
      :api-error="headerError"
      :api-errors="headerErrors"
      @close="isHeaderFormOpen = false"
      @submit="saveHeader"
    />
    <BaseConfirmDialog
      v-if="confirmation === 'finalize' || confirmation === 'delete'"
      :open="true"
      :title="confirmation === 'finalize' ? 'Finalisasi Pengeluaran?' : 'Hapus Draf Pengeluaran?'"
      :message="confirmation === 'finalize'
        ? 'Saldo gudang akan dikurangi sesuai jumlah pada setiap batch.'
        : 'Dokumen dan seluruh sediaan dalam draf akan dihapus dari daftar.'"
      :confirm-text="confirmation === 'finalize' ? 'Finalisasi Pengeluaran' : 'Hapus Draf'"
      :tone="confirmation === 'finalize' ? 'primary' : 'danger'"
      :loading="submitting"
      @close="confirmation = ''"
      @confirm="confirmDocument"
    />
    <BaseModal
      v-if="confirmation === 'cancel'"
      :open="true"
      title="Batalkan Pengeluaran"
      description="Jumlah yang dikeluarkan akan dikembalikan ke setiap batch asal."
      :persistent="submitting"
      @close="confirmation = ''"
    >
      <form id="goods-issue-cancel-form" class="grid gap-2" @submit.prevent="confirmDocument">
        <label class="form-label" for="goods-issue-cancel-reason">Alasan pembatalan</label>
        <textarea id="goods-issue-cancel-reason" v-model.trim="cancelReason" class="form-input" rows="3" maxlength="255" required />
        <BaseAlert v-if="cancelError" tone="danger">{{ cancelError }}</BaseAlert>
      </form>
      <template #footer>
        <BaseButton variant="secondary" :disabled="submitting" @click="confirmation = ''">Kembali</BaseButton>
        <BaseButton type="submit" form="goods-issue-cancel-form" variant="danger" :loading="submitting">Konfirmasi Pembatalan</BaseButton>
      </template>
    </BaseModal>

    <!-- Modal Edit Quantity Item -->
    <Teleport to="body">
      <div v-if="isEditItemModalOpen && itemToEdit" class="modal-overlay" @click.self="isEditItemModalOpen = false">
        <div class="modal-content modal-sm">
          <div class="modal-header">
            <h3 class="modal-title font-bold text-navy">Edit Jumlah Sediaan</h3>
            <button type="button" class="btn-close" @click="isEditItemModalOpen = false">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
              </svg>
            </button>
          </div>
          <div class="modal-body">
            <div class="form-group mb-2">
              <label class="form-label text-muted">Nama Sediaan</label>
              <div class="font-semibold text-navy">{{ itemToEdit.medicineName || itemToEdit.medicine_name || itemToEdit.name }}</div>
            </div>
            <div class="form-group mb-2">
              <label class="form-label text-muted">Harga Jual</label>
              <div class="font-semibold text-navy">{{ formatRupiah(itemToEdit.unitPrice || itemToEdit.price || itemToEdit.unit_price) }}</div>
            </div>
            <div class="form-group">
              <label for="edit-item-quantity" class="form-label">Jumlah <span class="text-danger">*</span></label>
              <input
                id="edit-item-quantity"
                v-model.number="editQuantity"
                type="number"
                min="1"
                class="form-control"
                required
              />
              <span v-if="editErrors" class="invalid-feedback block">{{ editErrors }}</span>
            </div>
            <div class="preview-box mt-2">
              <span class="text-muted">Sub Total Baru: </span>
              <strong class="text-navy">{{ formatRupiah(editQuantity * (itemToEdit.unitPrice || itemToEdit.price || itemToEdit.unit_price || 0)) }}</strong>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn-cancel" @click="isEditItemModalOpen = false">Batal</button>
            <button type="button" class="btn-primary" :disabled="submitting" @click="handleSaveEditItem">
              <span>{{ submitting ? 'Menyimpan...' : 'Simpan Perubahan' }}</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- Dialog Konfirmasi Hapus Item -->
    <Teleport to="body">
      <div v-if="isDeleteItemDialogOpen && itemToDelete" class="modal-overlay" @click.self="isDeleteItemDialogOpen = false">
        <div class="modal-content modal-sm">
          <div class="modal-header">
            <div class="delete-icon-box">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="3 6 5 6 21 6"></polyline>
                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
              </svg>
            </div>
            <div>
              <h3 class="modal-title font-bold text-navy">Hapus Detail Sediaan</h3>
              <p class="modal-subtitle text-xs text-muted">Stok sediaan akan dikembalikan ke gudang.</p>
            </div>
          </div>
          <div class="modal-body">
            <p class="text-sm text-navy">
              Apakah Anda yakin ingin menghapus <strong>{{ itemToDelete.medicineName || itemToDelete.medicine_name || itemToDelete.name }}</strong>
              sejumlah <strong>{{ itemToDelete.quantity }} {{ itemToDelete.unit || 'Unit' }}</strong> dari dokumen pengeluaran ini?
            </p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn-cancel" :disabled="submitting" @click="isDeleteItemDialogOpen = false">
              Batal
            </button>
            <button type="button" class="btn-danger-confirm" :disabled="submitting" @click="handleConfirmDeleteItem">
              <span>{{ submitting ? 'Menghapus...' : 'Ya, Hapus' }}</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<style scoped>
.page-container {
  padding: 1.5rem 2rem 2.5rem 2rem;
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

/* Page Header */
.page-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  flex-wrap: wrap;
  gap: 1.25rem;
  border-bottom: 1px solid var(--color-border-soft, #e2e8f0);
  padding-bottom: 1.25rem;
}

.breadcrumbs {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.825rem;
  color: var(--color-text-muted, #64748b);
  margin-bottom: 0.4rem;
}

.crumb-link {
  color: var(--color-text-muted, #64748b);
  text-decoration: none;
  transition: color 0.15s ease;
}

.crumb-link:hover {
  color: var(--color-primary, #008779);
}

.breadcrumbs .separator {
  color: #cbd5e1;
}

.breadcrumbs .current {
  color: var(--color-primary, #008779);
  font-weight: 600;
}

.title-row {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  margin-bottom: 0.35rem;
}

.page-title {
  font-size: 1.55rem;
  font-weight: 700;
  color: var(--color-text-navy, #17243d);
  margin: 0;
  letter-spacing: -0.02em;
}

.module-badge {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  background-color: var(--color-primary-light, #e0f2f1);
  color: var(--color-primary, #008779);
  padding: 0.2rem 0.6rem;
  border-radius: 9999px;
  font-size: 0.75rem;
  font-weight: 700;
  letter-spacing: 0.04em;
}

.bullet-dot {
  font-size: 0.9rem;
  line-height: 1;
}

.page-subtitle {
  color: var(--color-text-muted, #64748b);
  font-size: 0.875rem;
  margin: 0;
  line-height: 1.45;
}

.header-actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.75rem;
}

.btn-outline {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  background-color: #ffffff;
  color: #475569;
  border: 1px solid #cbd5e1;
  padding: 0.55rem 1rem;
  border-radius: 8px;
  font-size: 0.85rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s ease;
}

.btn-outline:hover {
  background-color: #f8fafc;
  border-color: #94a3b8;
  color: #1e293b;
}

.btn-outline svg {
  width: 16px;
  height: 16px;
}

/* Page Content */
.page-content {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

/* Card Styling */
.card {
  background: #ffffff;
  border-radius: 8px;
  border: 1px solid #e2e8f0;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
  overflow: hidden;
}

.card.form-card {
  overflow: visible;
}

.card-header {
  padding: 0.85rem 1.25rem;
  background: #f8fafc;
  border-bottom: 1px solid #edf2f7;
}

.form-card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.card-header-left {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.card-title {
  margin: 0;
  font-size: 0.875rem;
  font-weight: 700;
  letter-spacing: 0.05em;
  color: #334155;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.btn-collapse {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 28px;
  height: 28px;
  border: 1px solid #cbd5e1;
  background-color: #ffffff;
  color: #64748b;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.2s ease;
  padding: 0;
}

.btn-collapse:hover {
  background-color: #f1f5f9;
  color: #1e293b;
  border-color: #94a3b8;
}

.collapse-icon {
  width: 16px;
  height: 16px;
  transition: transform 0.2s ease;
}

.collapse-icon.rotate-180 {
  transform: rotate(180deg);
}

.header-icon {
  display: inline-flex;
  align-items: center;
  color: #0d9488;
}

.header-icon svg {
  width: 16px;
  height: 16px;
}

.card-body {
  padding: 1.25rem 1.5rem;
}

/* Info Grid */
.info-grid {
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
}

.info-item {
  display: flex;
  align-items: center;
  font-size: 0.875rem;
}

.info-label {
  width: 140px;
  color: #334155;
  font-weight: 500;
}

.info-separator {
  width: 20px;
  color: #64748b;
}

.info-value {
  color: #0f172a;
}

/* Form Grid */
.form-grid {
  display: grid;
  grid-template-columns: 2fr 1fr 1fr;
  gap: 1.25rem;
  align-items: flex-start;
}

@media (max-width: 900px) {
  .form-grid {
    grid-template-columns: 1fr;
    gap: 1rem;
  }
}

.form-col {
  display: flex;
  flex-direction: column;
}

.field-label {
  display: block;
  font-size: 0.825rem;
  font-weight: 600;
  color: #334155;
  margin-bottom: 0.4rem;
  min-height: 1.25rem;
  line-height: 1.25rem;
}

.field-select,
.field-input {
  width: 100%;
  padding: 0.6rem 0.85rem;
  font-size: 0.875rem;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  background-color: #ffffff;
  color: #1e293b;
  min-height: 42px;
  height: 42px;
  box-sizing: border-box;
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.field-select:focus,
.field-input:focus {
  outline: none;
  border-color: #008779;
  box-shadow: 0 0 0 3px rgba(0, 135, 121, 0.15);
}

.is-invalid {
  border-color: #ef4444 !important;
}

.error-msg {
  font-size: 0.75rem;
  color: #ef4444;
  margin-top: 0.25rem;
  display: block;
}

.qty-info-caption {
  margin-top: 0.25rem;
}

/* Badges Bar */
.stock-info-bar {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
  margin-top: 1.25rem;
  padding: 0.75rem 1rem;
  background: #f8fafc;
  border-radius: 8px;
  border: 1px dashed #cbd5e1;
}

.info-badge {
  font-size: 0.8rem;
  color: #334155;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  padding: 0.25rem 0.6rem;
  border-radius: 6px;
}

.info-badge-primary {
  background: #e0f2f1;
  border-color: #80cbc4;
  color: #008779;
}

/* Form Action Buttons */
.form-actions-divider {
  height: 1px;
  background-color: #edf2f7;
  margin: 1.75rem 0 1.25rem 0;
}

.form-actions-row {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.75rem;
}

.btn-save-blue {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.45rem;
  background-color: #3b82f6;
  color: #ffffff;
  min-height: 40px;
  height: 40px;
  padding: 0 1.5rem;
  border-radius: 6px;
  font-size: 0.875rem;
  font-weight: 600;
  border: 1px solid transparent;
  cursor: pointer;
  box-sizing: border-box;
  transition: all 0.15s ease;
}

.btn-save-blue:hover:not(:disabled) {
  background-color: #2563eb;
}

.btn-save-blue:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.btn-save-blue svg {
  width: 15px;
  height: 15px;
}

.btn-reset-white {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.45rem;
  background-color: #ffffff;
  color: #475569;
  border: 1px solid #cbd5e1;
  min-height: 40px;
  height: 40px;
  padding: 0 1.5rem;
  border-radius: 6px;
  font-size: 0.875rem;
  font-weight: 500;
  cursor: pointer;
  box-sizing: border-box;
  transition: all 0.15s ease;
}

.btn-reset-white:hover:not(:disabled) {
  background-color: #f1f5f9;
  color: #1e293b;
}

.btn-reset-white svg {
  width: 15px;
  height: 15px;
}

/* Detail Table Toolbar */
.detail-table-toolbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.85rem 1.25rem;
  border-bottom: 1px solid #f1f5f9;
  flex-wrap: wrap;
  gap: 0.75rem;
}

.per-page-label {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.85rem;
  color: #475569;
}

.records-select {
  padding: 0.3rem 0.6rem;
  font-size: 0.85rem;
  color: #1e293b;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  background-color: #fff;
  cursor: pointer;
}

.records-text {
  font-weight: 500;
}

.search-input-wrapper {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
}

.search-label {
  font-size: 0.85rem;
  font-weight: 500;
  color: #475569;
}

.search-input {
  padding: 0.35rem 0.75rem;
  font-size: 0.85rem;
  color: #1e293b;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  width: 180px;
}

.search-input:focus {
  outline: none;
  border-color: #008779;
}

/* Detail Table */
.detail-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.875rem;
}

.detail-table thead th {
  background-color: #f8fafc;
  color: #475569;
  font-size: 0.75rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  padding: 0.85rem 1.25rem;
  border-bottom: 1px solid #e2e8f0;
}

.detail-table tbody td {
  padding: 0.9rem 1.25rem;
  border-bottom: 1px solid #f1f5f9;
  color: #334155;
  vertical-align: middle;
}

.detail-row:hover td {
  background-color: #f8fbfb;
}

.med-name {
  font-size: 0.875rem;
  color: #0f172a;
}

.med-unit {
  font-size: 0.75rem;
  color: #64748b;
  margin-top: 0.15rem;
}

.text-right {
  text-align: right;
}

.text-center {
  text-align: center;
}

.empty-detail-cell {
  padding: 2.5rem 1rem !important;
}

/* Total Summary Bar */
.total-summary-bar {
  display: flex;
  justify-content: flex-end;
  align-items: center;
  gap: 0.75rem;
  padding: 1rem 1.5rem;
  background-color: #ffffff;
  border-top: 1px solid #f1f5f9;
  font-size: 1.15rem;
}

.total-label {
  color: #0f172a;
}

.total-amount {
  color: #0f172a;
}

/* Detail Pagination Bar */
.detail-pagination-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.85rem 1.25rem;
  border-top: 1px solid #f1f5f9;
  font-size: 0.85rem;
  flex-wrap: wrap;
  gap: 0.75rem;
}

.page-buttons {
  display: inline-flex;
  gap: 0.25rem;
}

.page-btn {
  padding: 0.25rem 0.65rem;
  font-size: 0.85rem;
  border: 1px solid #cbd5e1;
  background: #ffffff;
  border-radius: 4px;
  cursor: pointer;
}

.page-btn.active {
  background-color: #0284c7;
  color: #ffffff;
  border-color: #0284c7;
}

/* Card Footer with Split Buttons */
.card-footer-split {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1rem 1.25rem;
  border-top: 1px solid #f1f5f9;
  background: #f8fafc;
}

.btn-cancel-footer {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.5rem 1.15rem;
  font-size: 0.875rem;
  font-weight: 500;
  border-radius: 6px;
  background: #ffffff;
  border: 1px solid #cbd5e1;
  color: #475569;
  cursor: pointer;
  transition: all 0.15s ease;
}

.btn-cancel-footer:hover {
  background: #f1f5f9;
  color: #1e293b;
}

.btn-cancel-footer svg {
  width: 15px;
  height: 15px;
}

.btn-print-nota {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.55rem 1.35rem;
  font-size: 0.875rem;
  font-weight: 600;
  border-radius: 6px;
  background-color: #06b6d4;
  color: #ffffff;
  border: 1px solid transparent;
  cursor: pointer;
  transition: all 0.15s ease;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
}

.btn-print-nota:hover:not(:disabled) {
  background-color: #0891b2;
}

.btn-print-nota:disabled {
  background-color: #cbd5e1;
  color: #475569;
  cursor: not-allowed;
  box-shadow: none;
}

.total-label-group {
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
}

.estimated-price-note {
  font-size: 0.75rem;
  font-weight: 500;
  color: #b45309;
}

.btn-print-nota svg {
  width: 16px;
  height: 16px;
}

/* Action Buttons */
.action-buttons-group {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
}

.btn-action-icon {
  width: 30px;
  height: 30px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 6px;
  border: 1px solid #e2e8f0;
  background: #ffffff;
  color: #64748b;
  cursor: pointer;
  transition: all 0.15s ease;
}

.btn-action-icon svg {
  width: 15px;
  height: 15px;
}

.btn-action-icon.btn-edit:hover {
  background-color: #f0fdf4;
  border-color: #86efac;
  color: #16a34a;
}

.btn-action-icon.btn-delete:hover {
  background-color: #fef2f2;
  border-color: #fca5a5;
  color: #dc2626;
}

/* Modal and Dialogs */
.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.5);
  backdrop-filter: blur(2px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 9999;
  padding: 1.25rem;
}

.modal-content {
  background: #ffffff;
  border-radius: 12px;
  width: 100%;
  max-width: 480px;
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
  overflow: hidden;
}

.modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 1.15rem 1.5rem;
  border-bottom: 1px solid #f1f5f9;
  background: #f8fafc;
}

.modal-title {
  margin: 0;
  font-size: 1.1rem;
}

.btn-close {
  background: transparent;
  border: none;
  color: #94a3b8;
  cursor: pointer;
  padding: 0.35rem;
  display: flex;
}

.btn-close:hover {
  color: #1e293b;
}

.btn-close svg {
  width: 18px;
  height: 18px;
}

.modal-body {
  padding: 1.5rem;
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.modal-footer {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 0.75rem;
  padding: 1rem 1.5rem;
  border-top: 1px solid #f1f5f9;
  background: #f8fafc;
}

.btn-cancel {
  padding: 0.55rem 1.15rem;
  font-size: 0.875rem;
  font-weight: 500;
  border-radius: 6px;
  background: #ffffff;
  border: 1px solid #cbd5e1;
  color: #475569;
  cursor: pointer;
}

.btn-cancel:hover {
  background: #f1f5f9;
}

.btn-primary {
  padding: 0.55rem 1.25rem;
  font-size: 0.875rem;
  font-weight: 600;
  border-radius: 6px;
  background-color: #008779;
  color: #ffffff;
  border: none;
  cursor: pointer;
}

.btn-primary:hover:not(:disabled) {
  background-color: #007366;
}

.btn-danger-confirm {
  padding: 0.55rem 1.25rem;
  font-size: 0.875rem;
  font-weight: 600;
  border-radius: 6px;
  background-color: #ef4444;
  color: #ffffff;
  border: none;
  cursor: pointer;
}

.btn-danger-confirm:hover:not(:disabled) {
  background-color: #dc2626;
}

.delete-icon-box {
  width: 36px;
  height: 36px;
  border-radius: 8px;
  background-color: #fee2e2;
  color: #dc2626;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-right: 0.75rem;
}

.delete-icon-box svg {
  width: 20px;
  height: 20px;
}

.text-navy {
  color: #0f172a;
}

.text-muted {
  color: #64748b;
}

.font-medium {
  font-weight: 500;
}

.font-semibold {
  font-weight: 600;
}

.font-bold {
  font-weight: 700;
}

.text-danger {
  color: #ef4444;
}

/* Skeletons */
.detail-loading-box {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.skeleton-card {
  height: 200px;
  border-radius: 8px;
  background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
  background-size: 200% 100%;
  animation: shimmer 1.5s infinite;
}

@keyframes shimmer {
  0% { background-position: 200% 0; }
  100% { background-position: -200% 0; }
}

/* Print styling */
.print-only-bukti,
.print-only-blocked {
  display: none;
}

@media print {
  .no-print {
    display: none !important;
  }

  .print-only-bukti,
  .print-only-blocked {
    display: block !important;
    color: #000;
    font-size: 12px;
  }

  .print-bukti-header {
    text-align: center;
    margin-bottom: 12px;
    border-bottom: 2px solid #000;
    padding-bottom: 8px;
  }

  .print-bukti-meta {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 6px 12px;
    margin-bottom: 12px;
  }

  .print-bukti-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 12px;
  }

  .print-bukti-table th,
  .print-bukti-table td {
    border: 1px solid #000;
    padding: 4px 6px;
  }

  .print-bukti-total {
    text-align: right;
    border-top: 2px solid #000;
    padding-top: 8px;
    margin-bottom: 24px;
  }

  .print-bukti-signatures {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    text-align: center;
    gap: 2rem;
  }

  .page-container {
    padding: 0 !important;
  }

  .card {
    border: none !important;
    box-shadow: none !important;
  }

  .card-header {
    background: transparent !important;
    border-bottom: 2px solid #000 !important;
  }

  .detail-table thead th {
    border-bottom: 2px solid #000 !important;
    color: #000 !important;
  }

  .detail-table tbody td {
    border-bottom: 1px solid #ddd !important;
    color: #000 !important;
  }

  .total-summary-bar {
    font-size: 1.25rem !important;
    border-top: 2px solid #000 !important;
  }
}
</style>
