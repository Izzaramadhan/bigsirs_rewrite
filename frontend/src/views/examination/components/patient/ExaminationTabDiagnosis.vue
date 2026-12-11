<script setup>
import { ref, computed, onMounted, onBeforeUnmount, watch } from 'vue';

const props = defineProps({
  initialDiagnosis: {
    type: String,
    default: ''
  },
  diagnoses: {
    type: Array,
    default: () => []
  },
  icd9List: {
    type: Array,
    default: () => []
  },
  odontograms: {
    type: Array,
    default: () => []
  },
  icd10Catalog: {
    type: Array,
    default: () => []
  },
  icd9Catalog: {
    type: Array,
    default: () => []
  },
  searchingIcd10: {
    type: Boolean,
    default: false
  },
  searchingIcd9: {
    type: Boolean,
    default: false
  },
  saving: {
    type: Boolean,
    default: false
  },
  disabled: {
    type: Boolean,
    default: false
  }
});

const emit = defineEmits([
  'search-icd10',
  'search-icd9',
  'add-diagnosis',
  'update-diagnosis',
  'remove-diagnosis',
  'add-icd9',
  'update-icd9',
  'remove-icd9'
]);

const icd10Query = ref('');
const icd9Query = ref('');
const showIcd10Dropdown = ref(false);
const showIcd9Dropdown = ref(false);
const icd10BoxRef = ref(null);
const icd9BoxRef = ref(null);
let icd10Timer = null;
let icd9Timer = null;

watch(icd10Query, (val) => {
  clearTimeout(icd10Timer);
  icd10Timer = setTimeout(() => {
    emit('search-icd10', val);
  }, 220);
});

watch(icd9Query, (val) => {
  clearTimeout(icd9Timer);
  icd9Timer = setTimeout(() => {
    emit('search-icd9', val);
  }, 220);
});

const filteredIcd10 = computed(() => props.icd10Catalog || []);
const filteredIcd9 = computed(() => props.icd9Catalog || []);

const hasPrimerDiagnosis = computed(() =>
  (props.diagnoses || []).some((dx) => dx.kategori === 'Primer' || dx.type === 'Utama'),
);

const workingDiagnosesSummary = computed(() =>
  (props.diagnoses || [])
    .filter((dx) => dx.jenis_diagnosis !== 'akhir')
    .map((dx) => `${dx.code} - ${dx.name}`)
    .join('; '),
);

const finalDiagnosesSummary = computed(() =>
  (props.diagnoses || [])
    .filter((dx) => dx.jenis_diagnosis === 'akhir')
    .map((dx) => `${dx.code} - ${dx.name}`)
    .join('; '),
);

const pickIcd10 = (item) => {
  if (props.disabled || props.saving) return;
  emit('add-diagnosis', {
    diagnosis_id: item.id,
    code: item.code,
    name: item.name,
    note: '',
    case_type: 'Kasus Baru',
    type: hasPrimerDiagnosis.value ? 'Sekunder' : 'Utama',
    category: 'Diagnosis Kerja',
    group: 'umum',
    odontogram_id: null,
  });
  icd10Query.value = '';
  showIcd10Dropdown.value = false;
};

const pickIcd9 = (item) => {
  if (props.disabled || props.saving) return;
  emit('add-icd9', {
    icd9_id: item.id,
    code: item.code,
    name: item.name,
    group: 'umum',
    odontogram_id: 0,
  });
  icd9Query.value = '';
  showIcd9Dropdown.value = false;
};

const handleSearchIcd10 = () => {
  if (props.disabled) return;
  emit('search-icd10', icd10Query.value);
  if (icd10Query.value.trim() && filteredIcd10.value.length > 0 && showIcd10Dropdown.value) {
    pickIcd10(filteredIcd10.value[0]);
    return;
  }
  showIcd10Dropdown.value = true;
};

const handleSearchIcd9 = () => {
  if (props.disabled) return;
  emit('search-icd9', icd9Query.value);
  if (icd9Query.value.trim() && filteredIcd9.value.length > 0 && showIcd9Dropdown.value) {
    pickIcd9(filteredIcd9.value[0]);
    return;
  }
  showIcd9Dropdown.value = true;
};

const handleOpenIcd10 = () => {
  if (props.disabled) return;
  showIcd10Dropdown.value = true;
  if (filteredIcd10.value.length === 0) {
    emit('search-icd10', icd10Query.value);
  }
};

const handleOpenIcd9 = () => {
  if (props.disabled) return;
  showIcd9Dropdown.value = true;
  if (filteredIcd9.value.length === 0) {
    emit('search-icd9', icd9Query.value);
  }
};

const markDirty = (row) => {
  row.dirty = true;
};

const onDxGroupChange = (dx) => {
  if (dx.group !== 'gigi') {
    dx.odontogram_id = null;
  }
  dx.dirty = true;
};

const onIcd9GroupChange = (proc) => {
  if (proc.group !== 'gigi') {
    proc.odontogram_id = 0;
  }
  proc.dirty = true;
};

const handleDocumentClick = (e) => {
  if (icd10BoxRef.value && !icd10BoxRef.value.contains(e.target)) {
    showIcd10Dropdown.value = false;
  }
  if (icd9BoxRef.value && !icd9BoxRef.value.contains(e.target)) {
    showIcd9Dropdown.value = false;
  }
};

onMounted(() => {
  document.addEventListener('click', handleDocumentClick);
});

onBeforeUnmount(() => {
  clearTimeout(icd10Timer);
  clearTimeout(icd9Timer);
  document.removeEventListener('click', handleDocumentClick);
});
</script>

<template>
  <div class="clinical-workspace-panel dx-page-wrap">
    <!-- Top Section: DIAGNOSIS Card -->
    <div class="dx-panel">
      <div class="dx-panel-header">
        <span class="dx-panel-title">DIAGNOSIS</span>
      </div>

      <div class="dx-panel-body">
        <!-- Initial Diagnosis Banner -->
        <div class="initial-dx-bar">
          <span class="initial-dx-label">Diagnosis Awal:</span>
          <span class="initial-dx-value">{{ initialDiagnosis || '-' }}</span>
        </div>

        <div class="dx-summary-grid">
          <div class="dx-summary-item">
            <span class="dx-summary-label">Ringkasan Diagnosis Kerja (ICD-10)</span>
            <p class="dx-summary-val">{{ workingDiagnosesSummary || 'Belum ada diagnosis kerja tercatat.' }}</p>
          </div>
          <div class="dx-summary-item">
            <span class="dx-summary-label">Ringkasan Diagnosis Akhir (ICD-10)</span>
            <p class="dx-summary-val">{{ finalDiagnosesSummary || 'Belum ada diagnosis akhir tercatat.' }}</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Sub-Panel 1: FORM ICD-10 -->
    <div class="dx-panel dx-icd-card">
      <div class="dx-icd-header">
        <svg class="icd-gear-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <circle cx="12" cy="12" r="3"></circle>
          <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
        </svg>
        <span class="dx-icd-title">FORM ICD-10</span>
      </div>

      <div class="dx-panel-body">
        <!-- Cari ICD Search Input -->
        <div ref="icd10BoxRef" class="icd-search-wrap icd-search-wrap--compact">
          <div class="icd-input-group">
            <input
              id="cari-icd10"
              v-model="icd10Query"
              type="text"
              :disabled="disabled || saving"
              class="cw-input icd-search-input"
              placeholder="Cari kode atau nama ICD-10..."
              autocomplete="off"
              @focus="handleOpenIcd10"
              @input="showIcd10Dropdown = true"
              @keydown.enter.prevent="handleSearchIcd10"
            />
            <button
              type="button"
              :disabled="disabled || saving"
              class="btn-icd-search btn-search-icd10"
              aria-label="Cari ICD-10"
              @click="handleSearchIcd10"
            >
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
            </button>
          </div>

          <div v-if="showIcd10Dropdown" class="icd-suggestion-menu">
            <div v-if="searchingIcd10" class="icd-suggestion-empty">
              Memuat master ICD-10...
            </div>
            <div v-else-if="filteredIcd10.length === 0" class="icd-suggestion-empty">
              Kode ICD-10 tidak ditemukan.
            </div>
            <button
              v-for="item in filteredIcd10"
              v-else
              :key="item.id || item.code"
              type="button"
              class="icd-suggestion-item icd10-suggestion-item"
              @click="pickIcd10(item)"
            >
              <span class="icd-code-badge font-mono">{{ item.code }}</span>
              <span class="icd-name-text">{{ item.name }}</span>
            </button>
          </div>
        </div>

        <!-- ICD-10 Table -->
        <div class="cw-table-wrap icd-table-wrap">
          <table class="cw-table icd10-table">
            <thead>
              <tr>
                <th>ICD</th>
                <th>Nama</th>
                <th>Catatan</th>
                <th>Kasus</th>
                <th>Jenis</th>
                <th>Kategori</th>
                <th>Grup / Gigi</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="diagnoses.length === 0">
                <td colspan="8" class="icd-empty-cell">Data Tidak Ada</td>
              </tr>
              <tr v-for="dx in diagnoses" v-else :key="dx.id">
                <td class="font-mono font-bold">
                  {{ dx.code }}
                  <span v-if="dx.integration_locked" class="dx-lock-pill" title="Sudah terkirim ke IHS/FHIR/INA-CBG">Terkirim</span>
                </td>
                <td>{{ dx.name }}</td>
                <td>
                  <input
                    v-model="dx.note"
                    type="text"
                    :disabled="disabled || saving"
                    class="cw-input table-inline-input"
                    placeholder="Catatan diagnosis..."
                    @input="markDirty(dx)"
                  />
                </td>
                <td>
                  <select v-model="dx.case_type" :disabled="disabled || saving" class="cw-select table-inline-select" @change="markDirty(dx)">
                    <option value="Kasus Baru">Kasus Baru</option>
                    <option value="Kasus Lama">Kasus Lama</option>
                  </select>
                </td>
                <td>
                  <select v-model="dx.type" :disabled="disabled || saving" class="cw-select table-inline-select" @change="markDirty(dx)">
                    <option value="Utama">Utama</option>
                    <option value="Sekunder">Sekunder</option>
                  </select>
                </td>
                <td>
                  <select v-model="dx.category" :disabled="disabled || saving" class="cw-select table-inline-select" @change="markDirty(dx)">
                    <option value="Diagnosis Awal">Diagnosis Awal</option>
                    <option value="Diagnosis Kerja">Diagnosis Kerja</option>
                    <option value="Diagnosis Akhir">Diagnosis Akhir</option>
                  </select>
                </td>
                <td>
                  <div class="dx-group-cell">
                    <select v-model="dx.group" :disabled="disabled || saving" class="cw-select table-inline-select" @change="onDxGroupChange(dx)">
                      <option value="umum">Umum</option>
                      <option value="gigi">Gigi</option>
                      <option value="ranap">Ranap</option>
                    </select>
                    <select
                      v-if="dx.group === 'gigi' && odontograms.length > 0"
                      v-model="dx.odontogram_id"
                      :disabled="disabled || saving"
                      class="cw-select table-inline-select"
                      @change="markDirty(dx)"
                    >
                      <option :value="null">-- Tanpa Gigi --</option>
                      <option v-for="odo in odontograms" :key="odo.id" :value="odo.id">
                        Gigi {{ odo.no_gigi || odo.id }}
                      </option>
                    </select>
                  </div>
                </td>
                <td>
                  <div class="dx-row-actions">
                    <button
                      v-if="dx.dirty && !disabled"
                      type="button"
                      class="cw-btn-primary btn-dx-row-save"
                      :disabled="saving"
                      @click="emit('update-diagnosis', dx)"
                    >
                      Simpan
                    </button>
                    <button
                      type="button"
                      class="cw-btn-danger-icon"
                      :disabled="disabled || saving || dx.integration_locked"
                      :title="dx.integration_locked ? 'Diagnosis sudah tersinkron IHS/INA-CBG' : 'Hapus diagnosis'"
                      @click="emit('remove-diagnosis', dx.id)"
                    >
                      Hapus
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Sub-Panel 2: FORM ICD-9 -->
    <div class="dx-panel dx-icd-card">
      <div class="dx-icd-header">
        <svg class="icd-gear-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <circle cx="12" cy="12" r="3"></circle>
          <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
        </svg>
        <span class="dx-icd-title">FORM ICD-9</span>
      </div>

      <div class="dx-panel-body">
        <!-- Full-Width Cari ICD-9 Search Input -->
        <div ref="icd9BoxRef" class="icd-search-wrap">
          <div class="icd-input-group">
            <input
              id="cari-icd9"
              v-model="icd9Query"
              type="text"
              :disabled="disabled || saving"
              class="cw-input icd-search-input"
              placeholder="Cari kode atau nama prosedur ICD-9..."
              autocomplete="off"
              @focus="handleOpenIcd9"
              @input="showIcd9Dropdown = true"
              @keydown.enter.prevent="handleSearchIcd9"
            />
            <button
              type="button"
              :disabled="disabled || saving"
              class="btn-icd-search btn-search-icd9"
              aria-label="Cari ICD-9"
              @click="handleSearchIcd9"
            >
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
            </button>
          </div>

          <div v-if="showIcd9Dropdown" class="icd-suggestion-menu">
            <div v-if="searchingIcd9" class="icd-suggestion-empty">
              Memuat master ICD-9...
            </div>
            <div v-else-if="filteredIcd9.length === 0" class="icd-suggestion-empty">
              Kode ICD-9 tidak ditemukan.
            </div>
            <button
              v-for="item in filteredIcd9"
              v-else
              :key="item.id || item.code"
              type="button"
              class="icd-suggestion-item icd9-suggestion-item"
              @click="pickIcd9(item)"
            >
              <span class="icd-code-badge font-mono">{{ item.code }}</span>
              <span class="icd-name-text">{{ item.name }}</span>
            </button>
          </div>
        </div>

        <!-- ICD-9 Empty / Table State -->
        <div v-if="icd9List.length === 0" class="icd9-empty-bar">
          Tidak Ada Data.
        </div>

        <div v-else class="cw-table-wrap icd-table-wrap">
          <table class="cw-table icd9-table">
            <thead>
              <tr>
                <th>ICD-9</th>
                <th>Nama Prosedur / Tindakan</th>
                <th>Grup</th>
                <th>Odontogram</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="proc in icd9List" :key="proc.id">
                <td class="font-mono font-bold">{{ proc.code }}</td>
                <td>{{ proc.name }}</td>
                <td>
                  <select v-model="proc.group" :disabled="disabled || saving" class="cw-select table-inline-select" @change="onIcd9GroupChange(proc)">
                    <option value="umum">Umum</option>
                    <option value="gigi">Gigi</option>
                  </select>
                </td>
                <td>
                  <select
                    v-if="proc.group === 'gigi' && odontograms.length > 0"
                    v-model="proc.odontogram_id"
                    :disabled="disabled || saving"
                    class="cw-select table-inline-select"
                    @change="markDirty(proc)"
                  >
                    <option :value="null">-- Tanpa Gigi --</option>
                    <option v-for="odo in odontograms" :key="odo.id" :value="odo.id">
                      Gigi {{ odo.no_gigi || odo.id }}
                    </option>
                  </select>
                  <span v-else class="text-xs text-slate-500">
                    {{ proc.tooth_number ? `Gigi ${proc.tooth_number}` : 'Umum (Non-Odontogram)' }}
                  </span>
                </td>
                <td>
                  <div class="dx-row-actions">
                    <button
                      v-if="proc.dirty && !disabled"
                      type="button"
                      class="cw-btn-primary btn-icd9-row-save"
                      :disabled="saving"
                      @click="emit('update-icd9', proc)"
                    >
                      Simpan
                    </button>
                    <button
                      type="button"
                      class="cw-btn-danger-icon"
                      :disabled="disabled || saving"
                      @click="emit('remove-icd9', proc.id)"
                    >
                      Hapus
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.dx-page-wrap {
  display: flex;
  flex-direction: column;
  gap: 1.1rem;
}

.dx-panel {
  background: #ffffff;
  border: 1px solid var(--color-border-soft);
  border-radius: 10px;
}

.dx-panel-header {
  padding: 0.78rem 1.25rem;
  background: #f8fafc;
  border-bottom: 1px solid var(--color-border-soft);
  border-radius: 10px 10px 0 0;
}

.dx-panel-title {
  font-size: 0.95rem;
  font-weight: 700;
  color: var(--color-text-navy);
  letter-spacing: 0.015em;
}

.dx-panel-body {
  padding: 1.15rem 1.25rem;
}

.initial-dx-bar {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.65rem 0.95rem;
  border: 1px solid var(--color-border-soft);
  border-radius: 8px;
  background: #f8fafc;
  font-size: 0.86rem;
  margin-bottom: 1rem;
}

.initial-dx-label {
  font-weight: 700;
  color: var(--color-text-navy);
}

.initial-dx-value {
  color: var(--color-text-secondary);
}

.dx-narrative-stack {
  display: flex;
  flex-direction: column;
  gap: 0.9rem;
}

/* ICD Card Header */
.dx-icd-header {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.85rem 1.25rem 0;
}

.icd-gear-icon {
  width: 17px;
  height: 17px;
  color: #dc2626;
  flex-shrink: 0;
}

.dx-icd-title {
  font-size: 0.95rem;
  font-weight: 700;
  color: #dc2626;
  letter-spacing: 0.015em;
}

/* Search Box + Suggestion Popover */
.icd-search-wrap {
  position: relative;
  margin-bottom: 0.9rem;
}

.icd-search-wrap--compact {
  max-width: 340px;
}

.icd-input-group {
  display: flex;
  align-items: stretch;
}

.icd-search-input {
  border-top-right-radius: 0 !important;
  border-bottom-right-radius: 0 !important;
}

.btn-icd-search {
  width: 40px;
  height: 40px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: #f8fafc;
  color: var(--color-text-navy);
  border: 1px solid var(--color-border-soft);
  border-left: none;
  border-radius: 0 8px 8px 0;
  cursor: pointer;
  flex-shrink: 0;
  transition: background-color 0.15s ease;
}

.btn-icd-search:hover {
  background: #f1f5f9;
}

.btn-icd-search svg {
  width: 15px;
  height: 15px;
}

.icd-suggestion-menu {
  position: absolute;
  top: calc(100% + 4px);
  left: 0;
  right: 0;
  min-width: 340px;
  max-height: 220px;
  overflow-y: auto;
  background: #ffffff;
  border: 1px solid var(--color-border-soft);
  border-radius: 9px;
  box-shadow: 0 10px 24px rgba(15, 23, 42, 0.12);
  padding: 0.35rem;
  z-index: 35;
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
}

.icd-suggestion-empty {
  padding: 0.65rem 0.75rem;
  font-size: 0.84rem;
  color: var(--color-text-secondary);
}

.icd-suggestion-item {
  width: 100%;
  text-align: left;
  background: transparent;
  border: none;
  border-radius: 7px;
  padding: 0.55rem 0.7rem;
  display: flex;
  align-items: baseline;
  gap: 0.55rem;
  cursor: pointer;
  font-family: inherit;
  transition: background-color 0.12s ease;
}

.icd-suggestion-item:hover {
  background: var(--color-primary-light);
}

.icd-code-badge {
  font-size: 0.8rem;
  font-weight: 700;
  color: var(--color-primary-dark);
  background: var(--color-primary-light);
  padding: 0.08rem 0.45rem;
  border-radius: 4px;
  flex-shrink: 0;
}

.icd-name-text {
  font-size: 0.84rem;
  color: var(--color-text-navy);
}

.icd-empty-cell {
  text-align: center;
  color: var(--color-text-secondary);
  padding: 0.95rem !important;
}

.icd9-empty-bar {
  text-align: center;
  padding: 0.8rem 1rem;
  border-top: 1px solid var(--color-border-soft);
  border-bottom: 1px solid var(--color-border-soft);
  background: #f8fafc;
  color: var(--color-text-secondary);
  font-size: 0.85rem;
}

.table-inline-input,
.table-inline-select {
  height: 34px !important;
  font-size: 0.82rem !important;
  min-width: 120px;
}

.dx-submit-footer {
  display: flex;
  justify-content: center;
  padding-top: 0.2rem;
}

.btn-save-diagnosis {
  min-width: 124px;
}

.btn-save-diagnosis svg {
  width: 15px;
  height: 15px;
  flex-shrink: 0;
}

.font-bold {
  font-weight: 700;
}

.dx-summary-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.75rem;
}

.dx-summary-item {
  border: 1px solid #e2e8f0;
  background: #f8fafc;
  border-radius: 8px;
  padding: 0.65rem 0.85rem;
}

.dx-summary-label {
  display: block;
  font-size: 0.75rem;
  font-weight: 700;
  color: #0f766e;
  margin-bottom: 0.2rem;
}

.dx-summary-val {
  margin: 0;
  font-size: 0.83rem;
  color: #334155;
}

.dx-lock-pill {
  display: inline-block;
  margin-left: 0.35rem;
  padding: 0.08rem 0.42rem;
  border-radius: 999px;
  background: #e0f2fe;
  color: #0369a1;
  font-size: 0.7rem;
  font-weight: 600;
}

.dx-group-cell,
.dx-row-actions {
  display: flex;
  align-items: center;
  gap: 0.35rem;
}

.btn-dx-row-save,
.btn-icd9-row-save {
  height: 32px;
  padding: 0 0.65rem;
  font-size: 0.78rem;
}
</style>

