<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import MasterDataSearchInput from '@/components/master-data/shared/MasterDataSearchInput.vue';
import lookupService from '@/services/lookup.service';

const props = defineProps({
  filters: {
    type: Object,
    required: true
  },
  loading: {
    type: Boolean,
    default: false
  }
});

const emit = defineEmits(['filter', 'reset', 'refresh']);

const localSearch = ref(props.filters.search);
const polyclinics = ref([]);
const doctors = ref([]);
let searchTimeout = null;

const dayOptions = [
  { value: 1, label: 'Senin' },
  { value: 2, label: 'Selasa' },
  { value: 3, label: 'Rabu' },
  { value: 4, label: 'Kamis' },
  { value: 5, label: 'Jumat' },
  { value: 6, label: 'Sabtu' },
  { value: 7, label: 'Minggu' }
];

const hasActiveFilters = computed(() => Boolean(
  props.filters.search || props.filters.polyclinic_id || props.filters.doctor_id || props.filters.day_of_week
));

watch(localSearch, (newVal) => {
  if (searchTimeout) clearTimeout(searchTimeout);
  searchTimeout = setTimeout(() => {
    emit('filter', { key: 'search', value: newVal });
  }, 400);
});

watch(() => props.filters.search, (newVal) => {
  if (localSearch.value !== newVal) {
    localSearch.value = newVal;
  }
});

onMounted(async () => {
  try {
    const [polyRes, docRes] = await Promise.all([
      lookupService.getPolyclinics({ is_active: 1 }),
      lookupService.getDoctors({ per_page: 100, is_active: 1 })
    ]);
    polyclinics.value = Array.isArray(polyRes) ? polyRes : (polyRes?.data ?? []);
    doctors.value = Array.isArray(docRes?.data) ? docRes.data : (Array.isArray(docRes) ? docRes : []);
  } catch {
    polyclinics.value = [];
    doctors.value = [];
  }
});
</script>

<template>
  <div class="filters-container">
    <MasterDataSearchInput 
      v-model="localSearch" 
      placeholder="Cari dokter atau poliklinik..." 
    />
    <div class="filter-controls">
      <select
        class="filter-select"
        aria-label="Filter poliklinik"
        :value="filters.polyclinic_id ?? ''"
        :disabled="loading"
        @change="emit('filter', { key: 'polyclinic_id', value: $event.target.value ? Number($event.target.value) : null })"
      >
        <option value="">Semua Poliklinik</option>
        <option v-for="poly in polyclinics" :key="poly.id" :value="poly.id">
          {{ poly.name }}
        </option>
      </select>

      <select
        class="filter-select"
        aria-label="Filter dokter"
        :value="filters.doctor_id ?? ''"
        :disabled="loading"
        @change="emit('filter', { key: 'doctor_id', value: $event.target.value ? Number($event.target.value) : null })"
      >
        <option value="">Semua Dokter</option>
        <option v-for="doc in doctors" :key="doc.id" :value="doc.id">
          {{ doc.name }}
        </option>
      </select>

      <select
        class="filter-select"
        aria-label="Filter hari praktik"
        :value="filters.day_of_week ?? ''"
        :disabled="loading"
        @change="emit('filter', { key: 'day_of_week', value: $event.target.value ? Number($event.target.value) : null })"
      >
        <option value="">Semua Hari</option>
        <option v-for="day in dayOptions" :key="day.value" :value="day.value">
          {{ day.label }}
        </option>
      </select>

      <button
        v-if="hasActiveFilters"
        type="button"
        class="btn-reset"
        :disabled="loading"
        @click="emit('reset')"
      >
        Atur Ulang Filter
      </button>
      
      <button 
        type="button" 
        class="btn-icon" 
        @click="emit('refresh')" 
        title="Refresh Data"
        :disabled="loading"
        aria-label="Refresh data"
      >
        <svg :class="{ 'spin': loading }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <polyline points="23 4 23 10 17 10"></polyline>
          <polyline points="1 20 1 14 7 14"></polyline>
          <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
        </svg>
      </button>
    </div>
  </div>
</template>

<style scoped>
.filter-controls {
  display: flex;
  flex-wrap: wrap;
  gap: 0.75rem;
  align-items: center;
}

.filter-select {
  padding: 0.5rem 2rem 0.5rem 0.75rem;
  border: 1px solid var(--color-border-soft, #cbd5e1);
  border-radius: 6px;
  font-size: 0.9rem;
  color: var(--color-text-navy, #1e293b);
  background-color: #fff;
  cursor: pointer;
  appearance: none;
  min-width: 150px;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
  background-repeat: no-repeat;
  background-position: right 0.5rem center;
}

.filter-select:focus {
  outline: none;
  border-color: var(--color-primary, #3b82f6);
  box-shadow: 0 0 0 3px var(--color-primary-light, rgba(59,130,246,0.2));
}

.btn-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 36px;
  height: 36px;
  background: #ffffff;
  border: 1px solid var(--color-border-soft, #cbd5e1);
  border-radius: 6px;
  color: var(--color-text-secondary, #64748b);
  cursor: pointer;
  transition: all 0.2s;
}

.btn-icon:hover:not(:disabled) {
  background: var(--color-page-bg, #f8fafc);
  color: var(--color-text-navy, #1e293b);
}

.btn-reset {
  padding: 0.45rem 0.75rem;
  border: 1px solid var(--color-border-soft, #cbd5e1);
  border-radius: 6px;
  background: #ffffff;
  color: var(--color-text-secondary, #64748b);
  font-size: 0.85rem;
  font-weight: 500;
  cursor: pointer;
}

.btn-reset:hover:not(:disabled) {
  background: var(--color-page-bg, #f8fafc);
  color: var(--color-text-navy, #1e293b);
}

.btn-icon svg {
  width: 18px;
  height: 18px;
}

button:disabled, input:disabled, select:disabled {
  opacity: 0.7;
  cursor: not-allowed;
}

.spin {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}
</style>
