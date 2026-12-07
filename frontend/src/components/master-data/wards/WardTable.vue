<script setup>
import MasterDataSkeletonRow from '@/components/master-data/shared/MasterDataSkeletonRow.vue'
import MasterDataActionButtons from '@/components/master-data/shared/MasterDataActionButtons.vue'

defineProps({
  items: {
    type: Array,
    required: true,
  },
  pagination: {
    type: Object,
    required: true,
  },
  sort: {
    type: Object,
    default: () => ({ column: 'name', direction: 'asc' }),
  },
  loading: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['edit', 'delete', 'sort'])

const getRowNumber = (index, pagination) => {
  const currentPage = pagination?.current_page || 1
  const perPage = pagination?.per_page || 10
  return (currentPage - 1) * perPage + index + 1
}

const handleSort = (column) => {
  emit('sort', column)
}

const getFloorDisplayName = (item) => {
  if (item.floor_display_name) {
    return item.floor_display_name
  }
  if (item.floor) {
    if (item.floor.building?.name) {
      return `${item.floor.name} - ${item.floor.building.name}`
    }
    return item.floor.name || '-'
  }
  return '-'
}
</script>

<template>
  <div class="table-wrapper">
    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr>
            <th class="col-no text-center">No</th>
            <th class="col-floor">Nama Lantai</th>
            <th class="sortable col-name" @click="handleSort('name')">
              <div class="th-content">
                <span>Nama Bangsal</span>
                <span v-if="sort && sort.column === 'name'" class="sort-icon-box">
                  <svg
                    v-if="sort.direction === 'asc'"
                    class="sort-icon"
                    width="14"
                    height="14"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                  >
                    <polyline points="18 15 12 9 6 15"></polyline>
                  </svg>
                  <svg
                    v-else
                    class="sort-icon"
                    width="14"
                    height="14"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                  >
                    <polyline points="6 9 12 15 18 9"></polyline>
                  </svg>
                </span>
                <span v-else class="sort-icon-box neutral">
                  <svg
                    class="sort-icon neutral"
                    width="14"
                    height="14"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                  >
                    <polyline points="7 15 12 20 17 15"></polyline>
                    <polyline points="7 9 12 4 17 9"></polyline>
                  </svg>
                </span>
              </div>
            </th>
            <th class="col-actions text-center">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <template v-if="loading">
            <MasterDataSkeletonRow :columns="4" :rows="5" />
          </template>

          <template v-else>
            <tr v-for="(item, index) in items" :key="item.id">
              <td class="col-no text-center text-muted">{{ getRowNumber(index, pagination) }}</td>
              <td class="col-floor font-medium text-navy">{{ getFloorDisplayName(item) }}</td>
              <td class="col-name text-default">{{ item.name }}</td>
              <td class="actions-cell text-center">
                <MasterDataActionButtons
                  @edit="emit('edit', item)"
                  @delete="emit('delete', item)"
                />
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
  box-shadow:
    0 4px 6px -1px rgba(0, 0, 0, 0.05),
    0 2px 4px -1px rgba(0, 0, 0, 0.03);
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

.text-default {
  color: var(--color-text-primary, #1e293b);
}

.font-medium {
  font-weight: 500;
}

.col-no {
  width: 60px;
}

.col-floor {
  width: 320px;
}

.col-name {
  width: auto;
}

.col-actions {
  width: 120px;
}

.sortable {
  cursor: pointer;
  user-select: none;
}

.sortable:hover {
  color: var(--color-text-navy);
}

.th-content {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
}

.sort-icon-box {
  display: inline-flex;
  align-items: center;
  color: var(--color-primary);
}

.sort-icon-box.neutral {
  color: var(--color-text-secondary);
  opacity: 0.45;
}
</style>
