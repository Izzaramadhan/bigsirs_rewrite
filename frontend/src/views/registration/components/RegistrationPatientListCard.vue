<script setup>
import { computed } from 'vue';
import { maskNik } from '@/utils/patientFormatters';

const props = defineProps({
  patients: {
    type: Array,
    required: true
  },
  totalCount: {
    type: Number,
    required: true
  },
  currentPage: {
    type: Number,
    default: 1
  },
  lastPage: {
    type: Number,
    default: 1
  },
  perPage: {
    type: Number,
    default: 10
  },
  from: {
    type: Number,
    default: 0
  },
  to: {
    type: Number,
    default: 0
  },
  guarantorFilter: {
    type: String,
    default: ''
  },
  guarantors: {
    type: Array,
    default: () => []
  },
  guarantorsLoading: {
    type: Boolean,
    default: false
  },
  guarantorsError: {
    type: String,
    default: ''
  },
  tableSearch: {
    type: String,
    default: ''
  },
  sortKey: {
    type: String,
    default: 'registered_at'
  },
  sortDirection: {
    type: String,
    default: 'desc'
  },
  loading: {
    type: Boolean,
    default: false
  },
  error: {
    type: String,
    default: ''
  }
});

const emit = defineEmits([
  'update:guarantorFilter',
  'update:perPage',
  'update:tableSearch',
  'page-change',
  'sort',
  'view-detail',
  'edit-patient',
  'admit-patient',
  'reset-filter',
  'retry',
  'retry-guarantors'
]);

const perPageOptions = [10, 25, 50];

const shortMonthNames = [
  'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
  'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
];

const formatDateShort = (isoDate) => {
  if (!isoDate) return '—';
  const parts = String(isoDate).slice(0, 10).split('-');
  if (parts.length !== 3) return isoDate;
  const monthIdx = Number(parts[1]) - 1;
  const day = Number(parts[2]);
  return `${String(day).padStart(2, '0')} ${shortMonthNames[monthIdx] || parts[1]} ${parts[0]}`;
};

const formatBirthDateDMY = (isoDate) => {
  if (!isoDate) return '—';
  const parts = String(isoDate).slice(0, 10).split('-');
  if (parts.length !== 3) return isoDate;
  return `${parts[2]}-${parts[1]}-${parts[0]}`;
};

const getInsuranceBadgeClass = (guarantor) => {
  const type = String(guarantor?.type || '').toUpperCase();
  const label = String(guarantor?.name || '').toUpperCase();
  if (type === 'UMUM' || label.includes('UMUM')) return 'badge-umum';
  if (type === 'BPJS' || label.includes('BPJS') || label.includes('JKN')) return 'badge-bpjs';
  return 'badge-swasta';
};

const pageNumbers = computed(() => {
  const current = props.currentPage;
  const last = props.lastPage;
  const delta = 1;
  const left = current - delta;
  const right = current + delta;
  const range = [];
  const rangeWithDots = [];
  let l;

  for (let i = 1; i <= last; i++) {
    if (i === 1 || i === last || (i >= left && i <= right)) {
      range.push(i);
    }
  }

  for (const i of range) {
    if (l) {
      if (i - l === 2) {
        rangeWithDots.push(l + 1);
      } else if (i - l !== 1) {
        rangeWithDots.push('...');
      }
    }
    rangeWithDots.push(i);
    l = i;
  }

  return rangeWithDots;
});
</script>

<template>
  <div class="card registration-list-card">
    <div class="card-header-bar">
      <div class="header-left">
        <div class="header-icon-box" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="8" y1="6" x2="21" y2="6"></line>
            <line x1="8" y1="12" x2="21" y2="12"></line>
            <line x1="8" y1="18" x2="21" y2="18"></line>
            <line x1="3" y1="6" x2="3.01" y2="6"></line>
            <line x1="3" y1="12" x2="3.01" y2="12"></line>
            <line x1="3" y1="18" x2="3.01" y2="18"></line>
          </svg>
        </div>
        <div>
          <div class="title-badge-row">
            <h2 class="card-title">DAFTAR PASIEN TERDAFTAR</h2>
            <span class="count-badge">{{ totalCount }} Data</span>
          </div>
          <p class="card-subtitle">Direktori identitas pasien aktif dari database SIMRS (terpisah dari admisi kunjungan)</p>
        </div>
      </div>

      <div class="header-right">
        <div class="guarantor-select-wrapper">
          <select
            id="reg-guarantor-filter"
            :value="guarantorFilter"
            class="guarantor-filter-select"
            aria-label="Filter Jenis Asuransi"
            :disabled="guarantorsLoading"
            @change="emit('update:guarantorFilter', $event.target.value)"
          >
            <option value="">
              {{ guarantorsLoading ? 'Memuat jaminan...' : 'Semua Jenis Asuransi' }}
            </option>
            <option v-for="g in guarantors" :key="g.id" :value="String(g.id)">
              {{ g.name }}
            </option>
          </select>
          <button
            v-if="guarantorsError"
            type="button"
            class="btn-retry-inline"
            @click="emit('retry-guarantors')"
          >
            Muat ulang jaminan
          </button>
        </div>
      </div>
    </div>

    <div class="table-controls-bar">
      <div class="records-control">
        <div class="records-select-wrapper">
          <select
            id="reg-records-perpage"
            :value="perPage"
            class="records-select"
            aria-label="Jumlah data per halaman"
            :disabled="loading"
            @change="emit('update:perPage', Number($event.target.value))"
          >
            <option v-for="opt in perPageOptions" :key="opt" :value="opt">{{ opt }}</option>
          </select>
        </div>
        <span class="records-label">records</span>
      </div>

      <div class="table-search-box">
        <label for="reg-table-search" class="table-search-label">Search:</label>
        <div class="table-search-input-wrap">
          <input
            id="reg-table-search"
            :value="tableSearch"
            type="text"
            class="form-input table-search-input"
            placeholder="Cari nama, NIK, No. RM..."
            autocomplete="off"
            @input="emit('update:tableSearch', $event.target.value)"
          />
          <button
            v-if="tableSearch"
            type="button"
            class="btn-clear-table-search"
            @click="emit('update:tableSearch', '')"
            title="Hapus pencarian tabel"
            aria-label="Hapus pencarian tabel"
          >
            &times;
          </button>
        </div>
      </div>
    </div>

    <div v-if="error" class="table-error-state" role="alert">
      <p>{{ error }}</p>
      <button type="button" class="btn-retry" @click="emit('retry')">Coba Lagi</button>
    </div>

    <div v-else class="table-container">
      <table class="data-table" aria-label="Tabel Daftar Pasien Terdaftar">
        <thead>
          <tr>
            <th class="col-no text-center">No.</th>
            <th
              class="sortable"
              :class="{ 'sorted': sortKey === 'medical_record_number' }"
              @click="emit('sort', 'medical_record_number')"
            >
              No. RM
            </th>
            <th>NIK</th>
            <th
              class="sortable"
              :class="{ 'sorted': sortKey === 'name' }"
              @click="emit('sort', 'name')"
            >
              Nama Pasien
            </th>
            <th>Tgl Lahir</th>
            <th>No. HP</th>
            <th>Alamat</th>
            <th>Jenis Asuransi</th>
            <th
              class="sortable"
              :class="{ 'sorted': sortKey === 'registered_at' }"
              @click="emit('sort', 'registered_at')"
            >
              Tgl Daftar
            </th>
            <th class="col-actions text-center">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <template v-if="loading">
            <tr v-for="n in 5" :key="'skeleton-' + n" class="skeleton-row">
              <td v-for="c in 10" :key="c"><div class="skeleton-bone"></div></td>
            </tr>
          </template>

          <tr v-else-if="patients.length === 0">
            <td colspan="10" class="empty-cell">
              <div class="empty-state">
                <strong>Belum ada data pasien yang sesuai</strong>
                <p>Ubah kata kunci pencarian/filter atau daftarkan pasien baru.</p>
                <button
                  v-if="guarantorFilter || tableSearch"
                  type="button"
                  class="btn-cancel"
                  @click="emit('reset-filter')"
                >
                  Reset Filter
                </button>
              </div>
            </td>
          </tr>

          <tr v-for="(patient, idx) in patients" v-else :key="patient.id">
            <td class="text-center font-mono">{{ (currentPage - 1) * perPage + idx + 1 }}</td>
            <td>
              <span class="rm-badge font-mono">{{ patient.medical_record_number }}</span>
            </td>
            <td class="font-mono text-secondary">{{ maskNik(patient.nik) }}</td>
            <td class="font-semibold">{{ patient.name || '—' }}</td>
            <td>{{ formatBirthDateDMY(patient.birth_date) }}</td>
            <td class="font-mono">{{ patient.phone || '—' }}</td>
            <td class="address-cell" :title="patient.address">{{ patient.address || '—' }}</td>
            <td>
              <span class="insurance-badge" :class="getInsuranceBadgeClass(patient.guarantor)">
                {{ patient.guarantor?.name || '—' }}
              </span>
            </td>
            <td>{{ formatDateShort(patient.registered_at) }}</td>
            <td class="text-center">
              <div class="row-actions">
                <button
                  type="button"
                  class="btn-detail-sm"
                  title="Lihat Detail Pasien"
                  aria-label="Lihat Detail Pasien"
                  @click="emit('view-detail', patient)"
                >
                  Detail
                </button>
                <button
                  type="button"
                  class="btn-edit-sm"
                  title="Edit Data Pasien"
                  aria-label="Edit Data Pasien"
                  @click="emit('edit-patient', patient)"
                >
                  Edit
                </button>
                <button
                  type="button"
                  class="btn-admit-sm"
                  @click="emit('admit-patient', patient)"
                >
                  Admisi
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-if="totalCount > 0 && !error" class="pagination-bar">
      <div class="pagination-info">
        Menampilkan {{ from }} - {{ to }} dari {{ totalCount }} pasien
      </div>
      <div class="pagination-buttons">
        <button
          type="button"
          class="page-btn"
          :disabled="currentPage <= 1 || loading"
          @click="emit('page-change', currentPage - 1)"
        >
          Prev
        </button>
        <template v-for="(p, idx) in pageNumbers" :key="idx">
          <span v-if="p === '...'" class="page-dots">...</span>
          <button
            v-else
            type="button"
            class="page-btn"
            :class="{ 'active': p === currentPage }"
            :disabled="loading"
            @click="emit('page-change', p)"
          >
            {{ p }}
          </button>
        </template>
        <button
          type="button"
          class="page-btn"
          :disabled="currentPage >= lastPage || loading"
          @click="emit('page-change', currentPage + 1)"
        >
          Next
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.registration-list-card {
  background: var(--color-card-bg);
  border: 1px solid var(--color-border-soft);
  border-radius: 12px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.02);
  overflow: hidden;
}

.card-header-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1.05rem 1.4rem;
  border-bottom: 1px solid var(--color-border-soft);
  background: #ffffff;
  gap: 1rem;
  flex-wrap: wrap;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 0.85rem;
}

.header-icon-box {
  width: 36px;
  height: 36px;
  border-radius: 9px;
  background: var(--color-primary-light);
  color: var(--color-primary);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.header-icon-box svg {
  width: 18px;
  height: 18px;
}

.title-badge-row {
  display: flex;
  align-items: center;
  gap: 0.6rem;
}

.card-title {
  margin: 0;
  font-size: 0.95rem;
  font-weight: 700;
  color: #0f172a;
}

.count-badge {
  background: #f1f5f9;
  color: #475569;
  font-size: 0.72rem;
  font-weight: 600;
  padding: 0.15rem 0.55rem;
  border-radius: 9999px;
}

.card-subtitle {
  margin: 0.15rem 0 0;
  font-size: 0.78rem;
  color: var(--color-text-muted);
}

.guarantor-select-wrapper {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.guarantor-filter-select {
  padding: 0.45rem 0.75rem;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  font-size: 0.82rem;
  background: #ffffff;
  color: #1e293b;
}

.btn-retry-inline {
  background: none;
  border: none;
  color: var(--color-primary);
  font-size: 0.78rem;
  cursor: pointer;
  text-decoration: underline;
}

.table-controls-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.85rem 1.4rem;
  border-bottom: 1px solid #f1f5f9;
  gap: 1rem;
  flex-wrap: wrap;
}

.records-control {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  font-size: 0.82rem;
  color: #64748b;
}

.records-select {
  padding: 0.35rem 0.6rem;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  font-size: 0.82rem;
  background: #ffffff;
}

.table-search-box {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.table-search-label {
  font-size: 0.82rem;
  color: #475569;
}

.table-search-input-wrap {
  position: relative;
}

.table-search-input {
  padding: 0.4rem 1.8rem 0.4rem 0.7rem;
  font-size: 0.82rem;
  width: 240px;
}

.btn-clear-table-search {
  position: absolute;
  right: 0.45rem;
  top: 50%;
  transform: translateY(-50%);
  border: none;
  background: none;
  color: #64748b;
  cursor: pointer;
  font-size: 1rem;
}

.table-container {
  overflow-x: auto;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.82rem;
}

.data-table th {
  background: #f8fafc;
  color: #475569;
  font-weight: 600;
  text-align: left;
  padding: 0.7rem 0.9rem;
  border-bottom: 1px solid #e2e8f0;
  white-space: nowrap;
}

.data-table th.sortable {
  cursor: pointer;
  user-select: none;
}

.data-table th.sorted {
  color: var(--color-primary);
}

.data-table td {
  padding: 0.7rem 0.9rem;
  border-bottom: 1px solid #f1f5f9;
  color: #1e293b;
  vertical-align: middle;
}

.address-cell {
  max-width: 220px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.rm-badge {
  display: inline-block;
  padding: 0.15rem 0.45rem;
  border-radius: 4px;
  background: var(--color-primary-light);
  color: var(--color-primary);
  font-weight: 700;
  font-size: 0.78rem;
}

.insurance-badge {
  display: inline-block;
  padding: 0.2rem 0.55rem;
  border-radius: 9999px;
  font-size: 0.74rem;
  font-weight: 600;
  white-space: nowrap;
}

.badge-umum {
  background: #f1f5f9;
  color: #475569;
}

.badge-bpjs {
  background: #dbeafe;
  color: #1d4ed8;
}

.badge-swasta {
  background: #dcfce7;
  color: #166534;
}

.row-actions {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
}

.btn-detail-sm,
.btn-edit-sm,
.btn-admit-sm {
  padding: 0.3rem 0.65rem;
  border-radius: 6px;
  font-size: 0.76rem;
  font-weight: 600;
  cursor: pointer;
  border: 1px solid transparent;
}

.btn-detail-sm {
  background: #f8fafc;
  border-color: #cbd5e1;
  color: #334155;
}

.btn-edit-sm {
  background: #fff7ed;
  border-color: #fdba74;
  color: #9a3412;
}

.btn-admit-sm {
  background: var(--color-primary);
  color: #ffffff;
}

.skeleton-bone {
  height: 14px;
  background: #e2e8f0;
  border-radius: 4px;
}

.table-error-state,
.empty-state {
  padding: 2rem;
  text-align: center;
  color: #64748b;
}

.table-error-state {
  color: #b91c1c;
}

.btn-retry {
  margin-top: 0.75rem;
  padding: 0.45rem 1rem;
  border-radius: 6px;
  border: 1px solid #dc2626;
  background: #ffffff;
  color: #dc2626;
  cursor: pointer;
}

.pagination-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.85rem 1.4rem;
  border-top: 1px solid #f1f5f9;
  font-size: 0.8rem;
  color: #64748b;
  flex-wrap: wrap;
  gap: 0.75rem;
}

.pagination-buttons {
  display: flex;
  gap: 0.3rem;
}

.page-btn {
  padding: 0.32rem 0.65rem;
  border-radius: 6px;
  border: 1px solid #cbd5e1;
  background: #ffffff;
  color: #334155;
  cursor: pointer;
}

.page-btn.active {
  background: var(--color-primary);
  border-color: var(--color-primary);
  color: #ffffff;
}

.page-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.font-mono {
  font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
}

.font-semibold {
  font-weight: 600;
}

.text-center {
  text-align: center;
}

.text-secondary {
  color: #475569;
}
</style>
