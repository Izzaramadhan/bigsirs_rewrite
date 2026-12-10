<script setup>
import { Search } from 'lucide-vue-next';
import BaseAlert from '@/components/ui/BaseAlert.vue';
import BaseButton from '@/components/ui/BaseButton.vue';
import BaseDataTable from '@/components/ui/BaseDataTable.vue';
import MasterDataEmptyState from '@/components/master-data/shared/MasterDataEmptyState.vue';
import MasterDataPagination from '@/components/master-data/shared/MasterDataPagination.vue';

defineProps({
  items: { type: Array, required: true },
  pagination: { type: Object, default: null },
  loading: { type: Boolean, default: false },
  saving: { type: Boolean, default: false },
  error: { type: String, default: '' }
});

const search = defineModel('search', { type: String, default: '' });
const emit = defineEmits(['search', 'page-change', 'view', 'edit', 'delete', 'apply', 'show-stock']);

const columns = [
  { key: 'medicine_name', label: 'Sediaan' },
  { key: 'warehouse_name', label: 'Gudang' },
  { key: 'system_quantity', label: 'Saldo Sistem', align: 'right' },
  { key: 'counted_quantity', label: 'Stok Fisik', align: 'right' },
  { key: 'difference', label: 'Selisih', align: 'right' },
  { key: 'status', label: 'Status' },
  { key: 'actions', label: 'Aksi' }
];
</script>

<template>
  <section aria-label="Riwayat opname" class="grid gap-3">
    <form class="flex flex-wrap items-center gap-2" @submit.prevent="emit('search')">
      <input
        v-model="search"
        type="search"
        maxlength="100"
        class="form-input max-w-sm"
        aria-label="Cari riwayat opname"
        placeholder="Cari sediaan, batch, atau gudang..."
      />
      <BaseButton type="submit" variant="secondary">
        <template #icon><Search class="size-4" aria-hidden="true" /></template>
        Cari
      </BaseButton>
    </form>
    <BaseAlert v-if="error" tone="danger">
      {{ error }}
      <template #action>
        <BaseButton size="sm" variant="secondary" @click="emit('search')">Coba Lagi</BaseButton>
      </template>
    </BaseAlert>
    <BaseDataTable v-else :columns="columns" :rows="items" :loading="loading" caption="Riwayat opname">
      <template #empty>
        <MasterDataEmptyState
          :is-search="Boolean(search.trim())"
          title="Belum Ada Catatan Opname"
          message="Pilih batch di Saldo Stok untuk mencatat hasil hitung."
        >
          <template #action>
            <BaseButton variant="secondary" @click="emit('show-stock')">Lihat Saldo Stok</BaseButton>
          </template>
        </MasterDataEmptyState>
      </template>
      <template #cell-medicine_name="{ row }">
        <div class="min-w-32 font-semibold">{{ row.medicine_name || 'Sediaan' }}</div>
        <div class="text-xs text-fg-muted">Batch {{ row.batch_number || '—' }}</div>
      </template>
      <template #cell-difference="{ value }">{{ value > 0 ? '+' : '' }}{{ value }}</template>
      <template #cell-status="{ row }">
        <span
          class="rounded-full px-2 py-1 text-xs font-semibold whitespace-nowrap"
          :class="row.status === 'applied' ? 'bg-primary-subtle text-primary-strong' : 'bg-warning-subtle text-warning-strong'"
        >{{ row.status === 'applied' ? 'Diterapkan' : 'Draf' }}</span>
      </template>
      <template #cell-actions="{ row }">
        <div class="flex items-center gap-1.5">
          <BaseButton size="sm" variant="secondary" :disabled="saving" @click="emit('view', row)">Detail</BaseButton>
          <template v-if="row.status === 'draft'">
            <BaseButton size="sm" variant="secondary" :disabled="saving" @click="emit('edit', row)">Edit</BaseButton>
            <BaseButton size="sm" variant="ghost-danger" :disabled="saving" @click="emit('delete', row)">Hapus</BaseButton>
            <BaseButton
              size="sm"
              :disabled="saving || row.current_quantity !== row.system_quantity"
              @click="emit('apply', row)"
            >Terapkan</BaseButton>
          </template>
        </div>
        <p v-if="row.status === 'draft' && row.current_quantity !== row.system_quantity" class="mt-2 text-xs text-fg-muted">
          {{ row.current_quantity == null ? 'Batch sudah tidak aktif.' : 'Saldo berubah. Hitung ulang melalui Edit.' }}
        </p>
      </template>
    </BaseDataTable>
    <MasterDataPagination
      v-if="pagination && items.length"
      :pagination="pagination"
      :loading="loading"
      :item-count="items.length"
      @page-change="emit('page-change', $event)"
    />
  </section>
</template>
