<script setup>
import InvoiceStatusBadge from './InvoiceStatusBadge.vue';
import MasterDataPagination from '@/components/master-data/shared/MasterDataPagination.vue';
import MasterDataEmptyState from '@/components/master-data/shared/MasterDataEmptyState.vue';

const props = defineProps({
  items: {
    type: Array,
    required: true
  },
  paginationInfo: {
    type: Object,
    required: true
  },
  sort: {
    type: Object,
    required: true
  },
  searchQuery: {
    type: String,
    default: ''
  },
  hasActiveFilters: {
    type: Boolean,
    default: false
  },
  loading: {
    type: Boolean,
    default: false
  },
  error: {
    type: String,
    default: ''
  },
  exporting: {
    type: Boolean,
    default: false
  },
  exportError: {
    type: String,
    default: ''
  },
  formatRupiah: {
    type: Function,
    required: true
  },
  formatDateIndo: {
    type: Function,
    required: true
  },
  isOverdue: {
    type: Function,
    required: true
  },
  getDueStatusText: {
    type: Function,
    required: true
  }
});

const emit = defineEmits([
  'update:searchQuery',
  'sort',
  'page-change',
  'per-page-change',
  'view',
  'add',
  'export',
  'retry',
  'reset-filters'
]);

const getRowNumber = (index) => {
  const page = props.paginationInfo?.current_page || 1;
  const perPage = props.paginationInfo?.per_page || 10;
  return (page - 1) * perPage + index + 1;
};

const getSortIcon = (col) => {
  if (props.sort.column !== col) return 'neutral';
  return props.sort.direction === 'asc' ? 'asc' : 'desc';
};
</script>

<template>
  <div class="invoice-table-card card">
    <!-- Top Controls Bar -->
    <div class="table-toolbar">
      <div class="toolbar-left">
        <div class="per-page-control">
          <select
            :value="paginationInfo.per_page"
            class="form-select per-page-select"
            aria-label="Baris per halaman"
            @change="emit('per-page-change', Number($event.target.value))"
          >
            <option :value="10">10</option>
            <option :value="25">25</option>
            <option :value="50">50</option>
            <option :value="100">100</option>
          </select>
          <span class="toolbar-label">baris per halaman</span>
        </div>

        <span v-if="!loading && !error" class="toolbar-info">
          Menampilkan {{ items.length }} dari {{ paginationInfo.total }} faktur
        </span>
      </div>

      <div class="toolbar-right">
        <button
          type="button"
          class="btn-outline btn-export"
          :disabled="exporting"
          @click="emit('export')"
        >
          <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3" />
          </svg>
          {{ exporting ? 'Mengekspor...' : 'Ekspor CSV' }}
        </button>
        <div class="search-input-wrapper">
          <svg aria-hidden="true" class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="11" cy="11" r="8"></circle>
            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
          </svg>
          <input
            type="search"
            class="form-input search-input"
            :value="searchQuery"
            aria-label="Cari faktur"
            placeholder="Cari nomor faktur, supplier, atau obat..."
            @input="emit('update:searchQuery', $event.target.value)"
          />
        </div>
      </div>
    </div>

    <div v-if="exportError" class="table-error-banner" role="alert">
      {{ exportError }}
    </div>

    <!-- Error Banner -->
    <div v-if="error" class="table-error-banner" role="alert">
      <span>{{ error }}</span>
      <button type="button" class="btn-retry-table" @click="emit('retry')">
        Coba Lagi
      </button>
    </div>

    <!-- Main Table Wrapper -->
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th class="col-no text-center">No</th>
            <th class="sortable-th" @click="emit('sort', 'invoiceDate')">
              <div class="th-inner">
                <span>Tanggal Faktur</span>
                <span class="sort-indicator" :class="getSortIcon('invoiceDate')">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path d="M7 15l5 5 5-5"></path>
                    <path d="M7 9l5-5 5 5"></path>
                  </svg>
                </span>
              </div>
            </th>
            <th class="sortable-th" @click="emit('sort', 'invoiceNumber')">
              <div class="th-inner">
                <span>Nomor Faktur</span>
                <span class="sort-indicator" :class="getSortIcon('invoiceNumber')">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path d="M7 15l5 5 5-5"></path>
                    <path d="M7 9l5-5 5 5"></path>
                  </svg>
                </span>
              </div>
            </th>
            <th>Supplier</th>
            <th class="sortable-th" @click="emit('sort', 'totalAmount')">
              <div class="th-inner">
                <span>Total (IDR)</span>
                <span class="sort-indicator" :class="getSortIcon('totalAmount')">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path d="M7 15l5 5 5-5"></path>
                    <path d="M7 9l5-5 5 5"></path>
                  </svg>
                </span>
              </div>
            </th>
            <th class="sortable-th" @click="emit('sort', 'status')">
              <div class="th-inner">
                <span>Status</span>
                <span class="sort-indicator" :class="getSortIcon('status')">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path d="M7 15l5 5 5-5"></path>
                    <path d="M7 9l5-5 5 5"></path>
                  </svg>
                </span>
              </div>
            </th>
            <th class="sortable-th" @click="emit('sort', 'dueDate')">
              <div class="th-inner">
                <span>Jatuh Tempo</span>
                <span class="sort-indicator" :class="getSortIcon('dueDate')">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path d="M7 15l5 5 5-5"></path>
                    <path d="M7 9l5-5 5 5"></path>
                  </svg>
                </span>
              </div>
            </th>
            <th class="col-actions text-center">Aksi</th>
          </tr>
        </thead>

        <tbody>
          <tr v-for="(invoice, index) in items" :key="invoice.id">
            <td class="col-no text-center text-muted font-medium">
              {{ getRowNumber(index) }}
            </td>

            <td class="col-date font-medium text-navy">
              {{ formatDateIndo(invoice.invoiceDate) }}
            </td>

            <td class="col-invoice-num">
              <div class="invoice-num-highlight">{{ invoice.invoiceNumber }}</div>
              <div class="invoice-ref-text">Gudang: {{ invoice.warehouseName || '-' }}</div>
            </td>

            <td class="col-supplier">
              <div class="supplier-main-name">{{ invoice.supplierName }}</div>
              <div v-if="invoice.supplierPhone" class="supplier-subtext">
                Telp: {{ invoice.supplierPhone }}
              </div>
            </td>

            <td class="col-total font-bold text-navy">
              {{ formatRupiah(invoice.totalAmount) }}
            </td>

            <td class="col-status">
              <InvoiceStatusBadge
                :status="invoice.status"
                :is-overdue="isOverdue(invoice.dueDate, invoice.status)"
              />
            </td>

            <td class="col-due-date">
              <template v-if="invoice.status === 'Lunas'">
                <div class="due-date-main text-muted">-</div>
              </template>
              <template v-else-if="invoice.dueDate">
                <div
                  class="due-date-main"
                  :class="{ 'text-danger-due': isOverdue(invoice.dueDate, invoice.status) }"
                >
                  {{ formatDateIndo(invoice.dueDate) }}
                </div>
                <div
                  v-if="getDueStatusText(invoice)"
                  class="due-date-relative"
                  :class="{
                    'due-overdue': isOverdue(invoice.dueDate, invoice.status),
                    'due-pending': !isOverdue(invoice.dueDate, invoice.status)
                  }"
                >
                  {{ getDueStatusText(invoice) }}
                </div>
              </template>
              <template v-else>
                <div class="due-date-main text-muted">-</div>
              </template>
            </td>

            <td class="col-actions text-center">
              <div class="action-buttons">
                <button
                  type="button"
                  class="btn-action view"
                  title="Lihat Detail Faktur"
                  aria-label="Lihat Detail"
                  @click="emit('view', invoice)"
                >
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                  </svg>
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-if="loading && !items.length" class="loading-spinner-box" role="status">
      <span class="loader" aria-hidden="true"></span>
      <span>Memuat data faktur...</span>
    </div>
    <div v-else-if="!error && !items.length" class="empty-state-wrapper">
      <MasterDataEmptyState
        :is-search="hasActiveFilters || Boolean(searchQuery.trim())"
        title="Belum Ada Data Faktur"
        message="Tambahkan faktur pembelian pertama untuk memulai."
        search-message="Coba ubah kata kunci atau atur ulang filter."
      >
        <template #action>
          <button
            v-if="hasActiveFilters || searchQuery.trim()"
            type="button"
            class="btn-outline"
            @click="emit('reset-filters')"
          >
            Reset Filter
          </button>
          <button v-else type="button" class="btn-primary" @click="emit('add')">
            Tambah Faktur
          </button>
        </template>
      </MasterDataEmptyState>
    </div>

    <!-- Bottom Pagination -->
    <div class="table-pagination-wrapper">
      <MasterDataPagination
        :pagination="paginationInfo"
        :loading="loading"
        :item-count="items.length"
        @page-change="emit('page-change', $event)"
      />
    </div>
  </div>
</template>

<style scoped>
.invoice-table-card {
  background: var(--color-card-bg, #ffffff);
  border: 1px solid var(--color-border-soft, #e2e8f0);
  border-radius: 12px;
  overflow: hidden;
}

.table-toolbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1rem 1.25rem;
  border-bottom: 1px solid var(--color-border-soft, #e8edf3);
  flex-wrap: wrap;
  gap: 1rem;
}

.toolbar-left {
  display: flex;
  align-items: center;
  gap: 1.25rem;
  flex-wrap: wrap;
}

.per-page-control {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.per-page-select {
  width: auto;
  height: 34px;
  padding: 0.35rem 1.75rem 0.35rem 0.65rem;
  font-size: 0.82rem;
}

.toolbar-label,
.toolbar-info {
  font-size: 0.82rem;
  color: var(--color-text-secondary, #64748b);
}

.toolbar-right {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.75rem;
  min-width: 0;
  max-width: 100%;
}

.btn-export {
  height: 36px;
  padding: 0.45rem 0.85rem;
  font-size: 0.82rem;
}

.btn-export svg {
  width: 15px;
  height: 15px;
}

.search-input-wrapper {
  position: relative;
  width: 18rem;
  max-width: 100%;
}

.search-icon {
  position: absolute;
  left: 0.75rem;
  top: 50%;
  transform: translateY(-50%);
  width: 16px;
  height: 16px;
  color: #94a3b8;
}

.search-input {
  width: 100%;
  height: 36px;
  padding-left: 2.25rem;
  font-size: 0.85rem;
}

.table-error-banner {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  padding: 0.75rem 1.25rem;
  background: #fef2f2;
  border-bottom: 1px solid #fecaca;
  color: #b91c1c;
  font-size: 0.85rem;
  font-weight: 600;
}

.btn-retry-table {
  padding: 0.35rem 0.75rem;
  border-radius: 6px;
  border: 1px solid #dc2626;
  background: #ffffff;
  color: #dc2626;
  font-size: 0.8rem;
  font-weight: 600;
  cursor: pointer;
}

.table-responsive {
  overflow-x: auto;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.85rem;
}

.data-table th {
  background: #f8fafc;
  padding: 0.85rem 1rem;
  text-align: left;
  font-size: 0.75rem;
  font-weight: 700;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 0.03em;
  border-bottom: 1px solid #e2e8f0;
  white-space: nowrap;
}

.data-table td {
  padding: 0.95rem 1rem;
  border-bottom: 1px solid var(--color-border-soft, #e8edf3);
  vertical-align: middle;
}

.data-table tbody tr:last-child td {
  border-bottom: none;
}

.data-table tbody tr:hover {
  background: #f9fbfa;
}

.sortable-th {
  cursor: pointer;
  user-select: none;
}

.th-inner {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
}

.sort-indicator {
  display: inline-flex;
  width: 14px;
  height: 14px;
  color: #cbd5e1;
}

.sort-indicator.asc,
.sort-indicator.desc {
  color: #087f78;
}

.invoice-num-highlight {
  font-weight: 700;
  color: #0f172a;
}

.invoice-ref-text {
  font-size: 0.75rem;
  color: #64748b;
}

.supplier-main-name {
  font-weight: 600;
  color: #0f172a;
}

.supplier-subtext {
  font-size: 0.75rem;
  color: #64748b;
}

.text-danger-due {
  color: #dc2626;
  font-weight: 600;
}

.due-date-relative {
  font-size: 0.74rem;
}

.due-overdue {
  color: #dc2626;
}

.due-pending {
  color: #64748b;
}

.action-buttons {
  display: inline-flex;
  justify-content: center;
  gap: 0.4rem;
}

.btn-action {
  width: 32px;
  height: 32px;
  border-radius: 6px;
  border: 1px solid #e2e8f0;
  background: #ffffff;
  color: #475569;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}

.btn-action svg {
  width: 15px;
  height: 15px;
}

.btn-action.view:hover {
  border-color: #087f78;
  color: #087f78;
  background: #f0fdfa;
}

.loading-spinner-box {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.75rem;
  padding: 2.5rem;
  color: #64748b;
}

.empty-state-wrapper {
  padding: 1.25rem;
}

.table-pagination-wrapper {
  padding: 0.75rem 1.25rem;
  border-top: 1px solid #e2e8f0;
}

@media (max-width: 640px) {
  .toolbar-right,
  .search-input-wrapper {
    width: 100%;
  }
}
</style>
