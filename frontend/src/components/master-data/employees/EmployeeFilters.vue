<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import MasterDataSearchInput from '@/components/master-data/shared/MasterDataSearchInput.vue';
import employeeService from '@/services/employee.service';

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
const positions = ref([]);
const loadingPositions = ref(false);
let searchTimeout = null;

const hasActiveFilters = computed(() => Boolean(
  props.filters.search
  || props.filters.position_id
  || (props.filters.is_active !== '' && props.filters.is_active !== null && props.filters.is_active !== undefined)
));

const loadPositions = async () => {
  loadingPositions.value = true;
  try {
    const res = await employeeService.getPositions({ is_active: 1 });
    positions.value = Array.isArray(res?.data) ? res.data : (Array.isArray(res) ? res : []);
  } catch {
    positions.value = [];
  } finally {
    loadingPositions.value = false;
  }
};

watch(localSearch, (newVal) => {
  if (searchTimeout) clearTimeout(searchTimeout);
  searchTimeout = setTimeout(() => {
    if (newVal !== props.filters.search) {
      emit('filter', { key: 'search', value: newVal });
    }
  }, 400);
});

watch(() => props.filters.search, (newVal) => {
  if (localSearch.value !== newVal) {
    localSearch.value = newVal;
  }
});

onMounted(() => {
  loadPositions();
});
</script>

<template>
  <div class="filters-container">
    <MasterDataSearchInput 
      v-model="localSearch" 
      placeholder="Cari NIP / Nama..." 
    />
    <div class="filter-controls">
      <select
        class="filter-select"
        aria-label="Filter jabatan"
        :value="filters.position_id ?? ''"
        :disabled="loading || loadingPositions"
        @change="emit('filter', { key: 'position_id', value: $event.target.value ? Number($event.target.value) : '' })"
      >
        <option value="">Semua Jabatan</option>
        <option v-for="pos in positions" :key="pos.id" :value="pos.id">
          {{ pos.name }}
        </option>
      </select>

      <select
        class="filter-select"
        aria-label="Filter status"
        :value="filters.is_active === true ? 'true' : (filters.is_active === false ? 'false' : (filters.is_active ?? ''))"
        :disabled="loading"
        @change="emit('filter', { key: 'is_active', value: $event.target.value })"
      >
        <option value="">Semua Status</option>
        <option value="true">Aktif</option>
        <option value="false">Nonaktif</option>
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
.filter-select {
  height: 36px;
  padding: 0 0.75rem;
  background: #ffffff;
  border: 1px solid var(--color-border-soft, #cbd5e1);
  border-radius: 6px;
  color: var(--color-text-navy, #1e293b);
  font-size: 0.875rem;
}

.btn-reset {
  height: 36px;
  padding: 0 0.75rem;
  background: #ffffff;
  border: 1px solid var(--color-border-soft, #cbd5e1);
  border-radius: 6px;
  color: var(--color-text-secondary, #64748b);
  font-size: 0.8125rem;
  font-weight: 500;
  cursor: pointer;
}

.btn-reset:hover:not(:disabled) {
  background: var(--color-page-bg, #f8fafc);
  color: var(--color-text-navy, #1e293b);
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

.btn-icon svg {
  width: 18px;
  height: 18px;
}

button:disabled,
select:disabled {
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
