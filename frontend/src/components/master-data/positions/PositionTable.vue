<script setup>
import MasterDataSkeletonRow from '@/components/master-data/shared/MasterDataSkeletonRow.vue';
import MasterDataActionButtons from '@/components/master-data/shared/MasterDataActionButtons.vue';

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
    default: () => ({ column: 'name', direction: 'asc' })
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
            <th class="col-no text-center">No</th>
            <th class="sortable" @click="handleSort('code')">
              Kode
              <span class="sort-icon" v-if="sort.column === 'code'">
                {{ sort.direction === 'asc' ? '↑' : '↓' }}
              </span>
            </th>
            <th class="col-name sortable" @click="handleSort('name')">
              Nama Jabatan
              <span class="sort-icon" v-if="sort.column === 'name'">
                {{ sort.direction === 'asc' ? '↑' : '↓' }}
              </span>
            </th>
            <th>Deskripsi</th>
            <th class="col-actions text-center">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <template v-if="loading">
            <MasterDataSkeletonRow :columns="5" :rows="5" />
          </template>

          <template v-else>
            <tr v-for="(item, index) in items" :key="item.id">
              <td class="col-no text-center text-muted">{{ getRowNumber(index, pagination) }}</td>
              <td class="code-text">{{ item.code || '-' }}</td>
              <td class="col-name font-medium text-navy">{{ item.name }}</td>
              <td class="text-muted">{{ item.description || '-' }}</td>
              <td class="actions-cell text-center">
                <div class="action-group">
                  <button
                    type="button"
                    class="status-pill"
                    :class="item.is_active !== false ? 'status-pill--active' : 'status-pill--inactive'"
                    :disabled="statusLoadingId === item.id"
                    :title="item.is_active !== false ? 'Nonaktifkan jabatan' : 'Aktifkan jabatan'"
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
.table-wrapper {
  background: #ffffff;
  border-radius: 12px;
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
  overflow: hidden;
}

.table-container {
  overflow-x: auto;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
  white-space: nowrap;
}

.data-table th,
.data-table td {
  padding: 1rem 1.25rem;
  border-bottom: 1px solid var(--color-border-soft);
}

.data-table th {
  background-color: var(--color-page-bg);
  color: var(--color-text-secondary);
  font-weight: 600;
  font-size: 0.85rem;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  text-align: left;
}

.data-table th.sortable {
  cursor: pointer;
  user-select: none;
}

.data-table tbody tr {
  transition: background-color 0.2s;
}

.data-table tbody tr:hover {
  background-color: var(--color-page-bg);
}

.text-center {
  text-align: center;
}

.text-muted {
  color: var(--color-text-secondary);
}

.text-navy {
  color: var(--color-text-navy);
}

.font-medium {
  font-weight: 500;
}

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
</style>
