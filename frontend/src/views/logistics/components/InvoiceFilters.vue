<script setup>
import { ref, reactive, computed, watch } from 'vue';
import { invoicesService } from '@/services/logistics/invoices.service';

const props = defineProps({
  filters: {
    type: Object,
    required: true
  },
  suppliers: {
    type: Array,
    default: () => []
  },
  warehouses: {
    type: Array,
    default: () => []
  }
});

const emit = defineEmits(['apply', 'reset']);

const localFilters = reactive({
  supplierId: '',
  warehouseId: '',
  status: '',
  invoiceDateStart: '',
  invoiceDateEnd: '',
  dueDateStart: '',
  dueDateEnd: '',
});

watch(
  () => props.filters,
  (val) => {
    if (!val) return;
    localFilters.supplierId = val.supplierId || '';
    localFilters.warehouseId = val.warehouseId || '';
    localFilters.status = val.status || '';
    localFilters.invoiceDateStart = val.invoiceDateStart || '';
    localFilters.invoiceDateEnd = val.invoiceDateEnd || '';
    localFilters.dueDateStart = val.dueDateStart || '';
    localFilters.dueDateEnd = val.dueDateEnd || '';
  },
  { deep: true, immediate: true }
);

const supplierQuery = ref('');
const supplierOptions = ref([]);
const supplierDropdownOpen = ref(false);
const supplierLoading = ref(false);
const supplierLoadingMore = ref(false);
const supplierError = ref('');
const supplierPage = ref(1);
const supplierLastPage = ref(1);
const selectedSupplierName = ref('');
let supplierTimer = null;
let latestSupplierReq = 0;

const displayedSuppliers = computed(() => {
  if (supplierOptions.value.length > 0 || supplierLoading.value || supplierError.value) {
    return supplierOptions.value;
  }
  const q = supplierQuery.value.trim().toLowerCase();
  return q
    ? props.suppliers.filter((s) => (s.name || '').toLowerCase().includes(q))
    : props.suppliers;
});

watch(
  () => localFilters.supplierId,
  (val) => {
    if (!val) {
      selectedSupplierName.value = '';
      supplierQuery.value = '';
      return;
    }
    const found = displayedSuppliers.value.find((s) => String(s.id) === String(val));
    if (found) {
      selectedSupplierName.value = found.name;
      supplierQuery.value = found.name;
    }
  }
);

const loadSuppliers = async (page = 1, append = false) => {
  const reqId = ++latestSupplierReq;
  if (append) {
    supplierLoadingMore.value = true;
  } else {
    supplierLoading.value = true;
  }
  supplierError.value = '';

  try {
    const res = await invoicesService.getSuppliersLookup({
      search: supplierQuery.value.trim() || undefined,
      page,
      per_page: 15,
    });
    if (reqId !== latestSupplierReq) return;

    const list = Array.isArray(res?.data) ? res.data : [];
    const meta = res?.meta || {};
    supplierOptions.value = append ? [...supplierOptions.value, ...list] : list;
    supplierPage.value = Number(meta.current_page ?? page);
    supplierLastPage.value = Number(meta.last_page ?? 1);
  } catch {
    if (reqId !== latestSupplierReq) return;
    if (!props.suppliers.length) {
      supplierError.value = 'Gagal memuat supplier.';
    }
  } finally {
    if (reqId === latestSupplierReq) {
      supplierLoading.value = false;
      supplierLoadingMore.value = false;
    }
  }
};

const handleSupplierFocus = () => {
  supplierDropdownOpen.value = true;
  if (supplierOptions.value.length === 0) {
    loadSuppliers(1, false);
  }
};

const handleSupplierInput = () => {
  if (localFilters.supplierId && supplierQuery.value !== selectedSupplierName.value) {
    localFilters.supplierId = '';
    selectedSupplierName.value = '';
  }
  supplierDropdownOpen.value = true;
  if (supplierTimer) clearTimeout(supplierTimer);
  supplierTimer = setTimeout(() => {
    loadSuppliers(1, false);
  }, 250);
};

const selectSupplier = (sup) => {
  localFilters.supplierId = String(sup.id);
  selectedSupplierName.value = sup.name;
  supplierQuery.value = sup.name;
  supplierDropdownOpen.value = false;
};

const clearSupplier = () => {
  localFilters.supplierId = '';
  selectedSupplierName.value = '';
  supplierQuery.value = '';
  supplierDropdownOpen.value = false;
};

const handleApply = () => {
  emit('apply', { ...localFilters });
};

const handleReset = () => {
  clearSupplier();
  localFilters.warehouseId = '';
  localFilters.status = '';
  localFilters.invoiceDateStart = '';
  localFilters.invoiceDateEnd = '';
  localFilters.dueDateStart = '';
  localFilters.dueDateEnd = '';
  emit('reset');
};
</script>

<template>
  <div class="filter-card card">
    <div class="filter-card-header">
      <div class="title-with-icon">
        <div class="filter-icon-box">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
          </svg>
        </div>
        <h3 class="filter-card-title">Filter Data Faktur</h3>
      </div>
    </div>

    <div class="filter-grid">
      <!-- 1. Supplier (Lookup Terpaginasi) -->
      <div class="form-group supplier-filter-group">
        <label class="form-label" for="filter-supplier-search">Supplier</label>
        <div class="supplier-lookup-wrapper">
          <input
            id="filter-supplier-search"
            v-model="supplierQuery"
            type="text"
            class="form-input"
            placeholder="Semua Supplier"
            autocomplete="off"
            @focus="handleSupplierFocus"
            @input="handleSupplierInput"
          />
          <button
            v-if="localFilters.supplierId || supplierQuery"
            type="button"
            class="btn-clear-filter-sup"
            aria-label="Hapus Filter Supplier"
            @click="clearSupplier"
          >
            &times;
          </button>

          <div v-if="supplierDropdownOpen" class="filter-dropdown-menu">
            <div v-if="supplierLoading" class="filter-dropdown-status">Memuat supplier...</div>
            <div v-else-if="supplierError" class="filter-dropdown-status text-danger">
              {{ supplierError }}
              <button type="button" class="btn-retry-inline" @click="loadSuppliers(1, false)">Coba Lagi</button>
            </div>
            <template v-else>
              <button
                v-for="sup in displayedSuppliers"
                :key="sup.id"
                type="button"
                class="filter-dropdown-item"
                @mousedown.prevent="selectSupplier(sup)"
              >
                {{ sup.name }}
              </button>
              <div v-if="displayedSuppliers.length === 0" class="filter-dropdown-status">
                Supplier tidak ditemukan.
              </div>
              <button
                v-if="supplierPage < supplierLastPage"
                type="button"
                class="filter-load-more"
                :disabled="supplierLoadingMore"
                @mousedown.prevent="loadSuppliers(supplierPage + 1, true)"
              >
                {{ supplierLoadingMore ? 'Memuat...' : 'Muat lebih banyak' }}
              </button>
            </template>
            <button
              type="button"
              class="filter-dropdown-close"
              @mousedown.prevent="supplierDropdownOpen = false"
            >
              Tutup
            </button>
          </div>
        </div>
      </div>

      <!-- 2. Gudang -->
      <div class="form-group">
        <label class="form-label" for="filter-warehouse">Gudang</label>
        <select
          id="filter-warehouse"
          v-model="localFilters.warehouseId"
          class="form-select"
        >
          <option value="">Semua Gudang</option>
          <option v-for="wh in warehouses" :key="wh.id" :value="wh.id">
            {{ wh.name }}
          </option>
        </select>
      </div>

      <!-- 3. Status -->
      <div class="form-group">
        <label class="form-label" for="filter-status">Status</label>
        <select
          id="filter-status"
          v-model="localFilters.status"
          class="form-select"
        >
          <option value="">Semua Status</option>
          <option value="Belum Lunas">Belum Lunas</option>
          <option value="Lunas">Lunas</option>
        </select>
      </div>

      <!-- 4. Tanggal Faktur (Range) -->
      <div class="form-group">
        <label class="form-label">Tanggal Faktur</label>
        <div class="date-range-inputs">
          <input
            v-model="localFilters.invoiceDateStart"
            type="date"
            class="form-input date-input"
            aria-label="Tanggal Faktur Mulai"
          />
          <span class="date-sep">-</span>
          <input
            v-model="localFilters.invoiceDateEnd"
            type="date"
            class="form-input date-input"
            aria-label="Tanggal Faktur Akhir"
          />
        </div>
      </div>

      <!-- 5. Jatuh Tempo (Range) -->
      <div class="form-group">
        <label class="form-label">Jatuh Tempo</label>
        <div class="date-range-inputs">
          <input
            v-model="localFilters.dueDateStart"
            type="date"
            class="form-input date-input"
            aria-label="Jatuh Tempo Mulai"
          />
          <span class="date-sep">-</span>
          <input
            v-model="localFilters.dueDateEnd"
            type="date"
            class="form-input date-input"
            aria-label="Jatuh Tempo Akhir"
          />
        </div>
      </div>
    </div>

    <!-- Action Bar Bottom Right -->
    <div class="filter-actions-bar">
      <button
        type="button"
        class="btn-outline btn-with-icon"
        @click="handleReset"
      >
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path>
          <path d="M3 3v5h5"></path>
        </svg>
        <span>Reset</span>
      </button>

      <button
        type="button"
        class="btn-primary btn-with-icon"
        @click="handleApply"
      >
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="11" cy="11" r="8"></circle>
          <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
        </svg>
        <span>Terapkan Filter</span>
      </button>
    </div>
  </div>
</template>

<style scoped>
.filter-card {
  padding: 1.25rem 1.5rem;
  background: var(--color-card-bg, #ffffff);
  border: 1px solid var(--color-border-soft, #e2e8f0);
  border-radius: 12px;
}

.filter-card-header {
  margin-bottom: 1.25rem;
}

.title-with-icon {
  display: flex;
  align-items: center;
  gap: 0.6rem;
}

.filter-icon-box {
  width: 28px;
  height: 28px;
  border-radius: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--color-primary, #087f78);
  background: var(--color-primary-light, #dff7f4);
}

.filter-icon-box svg {
  width: 16px;
  height: 16px;
}

.filter-card-title {
  font-size: 1rem;
  font-weight: 700;
  color: var(--color-text-navy, #17243d);
  margin: 0;
}

.filter-grid {
  display: grid;
  grid-template-columns: repeat(5, 1fr);
  gap: 1rem;
  align-items: flex-start;
}

.form-group {
  margin-bottom: 0;
  display: flex;
  flex-direction: column;
}

.form-label {
  font-size: 0.78rem;
  font-weight: 600;
  color: var(--color-text-navy, #17243d);
  margin-bottom: 0.4rem;
}

.supplier-lookup-wrapper {
  position: relative;
}

.btn-clear-filter-sup {
  position: absolute;
  right: 0.45rem;
  top: 50%;
  transform: translateY(-50%);
  border: none;
  background: transparent;
  color: #64748b;
  font-size: 1.05rem;
  cursor: pointer;
  padding: 0 0.25rem;
}

.filter-dropdown-menu {
  position: absolute;
  top: calc(100% + 4px);
  left: 0;
  right: 0;
  max-height: 240px;
  overflow-y: auto;
  background: #ffffff;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  box-shadow: 0 10px 25px rgba(15, 23, 42, 0.12);
  z-index: 40;
}

.filter-dropdown-item {
  width: 100%;
  text-align: left;
  padding: 0.5rem 0.75rem;
  border: none;
  background: #ffffff;
  font-size: 0.82rem;
  color: #0f172a;
  cursor: pointer;
  border-bottom: 1px solid #f1f5f9;
}

.filter-dropdown-item:hover {
  background: #f0fdfa;
}

.filter-dropdown-status {
  padding: 0.65rem 0.75rem;
  font-size: 0.8rem;
  color: #64748b;
}

.filter-load-more,
.filter-dropdown-close {
  width: 100%;
  padding: 0.45rem 0.75rem;
  border: none;
  border-top: 1px solid #e2e8f0;
  background: #f8fafc;
  font-size: 0.78rem;
  font-weight: 600;
  color: #087f78;
  cursor: pointer;
}

.btn-retry-inline {
  margin-left: 0.4rem;
  border: none;
  background: transparent;
  color: #087f78;
  text-decoration: underline;
  cursor: pointer;
  font-size: 0.78rem;
}

.date-range-inputs {
  display: flex;
  align-items: center;
  gap: 0.35rem;
}

.date-input {
  flex: 1;
  padding: 0.5rem 0.5rem;
  font-size: 0.8rem;
  min-width: 0;
}

.date-sep {
  color: var(--color-text-secondary, #64748b);
  font-weight: 600;
}

.filter-actions-bar {
  display: flex;
  justify-content: flex-end;
  align-items: center;
  gap: 0.75rem;
  margin-top: 1.25rem;
  padding-top: 1rem;
  border-top: 1px solid var(--color-border-soft, #e8edf3);
}

.btn-with-icon {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.55rem 1.15rem;
  border-radius: 8px;
  font-size: 0.85rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-with-icon svg {
  width: 16px;
  height: 16px;
}

@media (max-width: 1200px) {
  .filter-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 640px) {
  .filter-grid {
    grid-template-columns: 1fr;
  }
}
</style>
