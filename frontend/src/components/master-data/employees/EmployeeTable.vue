<script setup>
import MasterDataActionButtons from '@/components/master-data/shared/MasterDataActionButtons.vue';
import MasterDataSkeletonRow from '@/components/master-data/shared/MasterDataSkeletonRow.vue';

const props = defineProps({
  items: {
    type: Array,
    required: true
  },
  pagination: {
    type: Object,
    required: true
  },
  sort: {
    type: Object,
    required: true
  },
  loading: {
    type: Boolean,
    default: false
  },
  statusLoadingId: {
    type: [Number, String],
    default: null
  }
});

const emit = defineEmits(['sort', 'edit', 'delete', 'toggle-status']);

const getRowNumber = (index, pagination) => {
  return (pagination.current_page - 1) * pagination.per_page + index + 1;
};

const handleSort = (column) => {
  emit('sort', {
    column,
    direction: props.sort.column === column && props.sort.direction === 'asc' ? 'desc' : 'asc'
  });
};
</script>

<template>
  <div class="table-wrapper">
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr>
            <th class="col-no">No</th>
            <th class="sortable" @click="handleSort('code')">
              <div class="th-content">
                NIP / ID
                <span class="sort-icon" v-if="sort.column === 'code'">
                  <svg v-if="sort.direction === 'asc'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15"></polyline></svg>
                  <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                </span>
              </div>
            </th>
            <th class="sortable col-name" style="width: 35%;" @click="handleSort('name')">
              <div class="th-content">
                Nama Pegawai
                <span class="sort-icon" v-if="sort.column === 'name'">
                  <svg v-if="sort.direction === 'asc'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15"></polyline></svg>
                  <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                </span>
              </div>
            </th>
            <th style="width: 20%">Jabatan</th>
            <th class="col-actions text-center">Aksi</th>
          </tr>
        </thead>

        <tbody>
          <template v-if="loading">
            <MasterDataSkeletonRow :columns="5" :rows="5" />
          </template>

          <template v-else>
            <tr v-for="(item, index) in items" :key="item.id">
              <td class="col-no text-muted">{{ getRowNumber(index, pagination) }}</td>
              <td class="code-text">{{ item.code || '-' }}</td>
              <td class="col-name font-medium text-navy">{{ item.name || item.person?.name || '-' }}</td>
              <td>{{ item.position?.name || item.profession || '-' }}</td>
              <td class="actions-cell">
                <div class="action-group">
                  <button
                    type="button"
                    class="status-pill"
                    :class="item.is_active !== false ? 'status-pill--active' : 'status-pill--inactive'"
                    :disabled="statusLoadingId === item.id"
                    :title="item.is_active !== false ? 'Nonaktifkan pegawai' : 'Aktifkan pegawai'"
                    @click="emit('toggle-status', item)"
                  >
                    {{ statusLoadingId === item.id ? 'Memproses...' : (item.is_active !== false ? 'Aktif' : 'Nonaktif') }}
                  </button>
                  <MasterDataActionButtons 
                    :is-active="item.is_active !== false"
                    :show-toggle="false"
                    @edit="emit('edit', item)"
                    @delete="emit('delete', item)"
                  />
                </div>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>
  </div>
</template>

<style scoped>
.action-group {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
}

.status-pill {
  padding: 0.25rem 0.65rem;
  border-radius: 9999px;
  font-size: 0.75rem;
  font-weight: 600;
  border: 1px solid transparent;
  cursor: pointer;
}

.status-pill--active {
  background: #dcfce7;
  color: #166534;
  border-color: #bbf7d0;
}

.status-pill--inactive {
  background: #f1f5f9;
  color: #475569;
  border-color: #cbd5e1;
}

.status-pill:disabled {
  opacity: 0.6;
  cursor: wait;
}

@media (max-width: 1200px) {
  .hide-md { display: none; }
}

@media (max-width: 768px) {
  .hide-sm { display: none; }
  .data-table { min-width: 800px; }
}
</style>
