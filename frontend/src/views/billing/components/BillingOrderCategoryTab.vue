<script setup>
import { computed } from 'vue'
import { ClipboardList } from 'lucide-vue-next'
import BaseDataTable from '@/components/ui/BaseDataTable.vue'
import BaseEmptyState from '@/components/ui/BaseEmptyState.vue'
import {
  computeOrderLineTotal,
  formatRupiah,
  getBillingBadgeClass,
  getPriceStageBadge,
  summarizeBillingItems,
  verifiedBillingPriceOrNull,
} from '@/composables/billing/billing.helpers'

const props = defineProps({
  title: {
    type: String,
    required: true,
  },
  jenisMatch: {
    type: Array,
    required: true,
  },
  orders: {
    type: Array,
    default: () => [],
  },
})

const categoryOrders = computed(() =>
  props.orders.filter((item) => props.jenisMatch.includes(item.jenis)),
)

const summary = computed(() => summarizeBillingItems(categoryOrders.value))

const columns = [
  { key: 'no', label: 'No', align: 'center', class: 'w-12' },
  { key: 'jenis', label: 'Jenis' },
  { key: 'name', label: 'Nama Layanan / Order' },
  { key: 'price_stage', label: 'Status Tarif' },
  { key: 'qty', label: 'Jumlah', align: 'center', class: 'font-mono' },
  { key: 'price', label: 'Harga Satuan', align: 'right', class: 'font-mono' },
  { key: 'subtotal', label: 'Subtotal', align: 'right', class: 'font-mono' },
  { key: 'status', label: 'Status', align: 'center' },
]
</script>

<template>
  <div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-3">
      <div class="flex items-center gap-2">
        <h3 class="text-base font-bold text-fg">{{ title }}</h3>
        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="getBillingBadgeClass('primary')">
          {{ categoryOrders.length }} Item
        </span>
        <span v-if="summary.unpricedCount > 0" class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="getBillingBadgeClass('warning')">
          {{ summary.unpricedCount }} Belum Bertarif
        </span>
      </div>
      <div class="text-sm text-fg-muted">
        Total {{ title }}:
        <strong class="font-mono text-fg">{{ formatRupiah(summary.verifiedSubtotal) }}</strong>
      </div>
    </div>

    <BaseDataTable
      :columns="columns"
      :rows="categoryOrders"
      :caption="`Daftar item ${title}`"
    >
      <template #empty>
        <BaseEmptyState
          :icon="ClipboardList"
          :title="`Belum ada item ${title.toLowerCase()}`"
          description="Belum ada transaksi tercatat pada kategori ini untuk kunjungan pasien."
        />
      </template>
      <template #cell-no="{ index }">
        <span class="font-mono text-xs text-fg-muted">{{ index + 1 }}</span>
      </template>
      <template #cell-jenis="{ row }">
        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="getBillingBadgeClass('neutral')">
          {{ row.jenis }}
        </span>
      </template>
      <template #cell-name="{ row }">
        <span class="font-medium text-fg">{{ row.name }}</span>
      </template>
      <template #cell-price_stage="{ row }">
        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="getBillingBadgeClass(getPriceStageBadge(row).tone)">
          {{ getPriceStageBadge(row).label }}
        </span>
      </template>
      <template #cell-price="{ row }">
        <span
          v-if="verifiedBillingPriceOrNull(row.price) === null || row.pricing_status === 'unpriced'"
          class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
          :class="getBillingBadgeClass('warning')"
        >
          Tarif Belum Tersedia
        </span>
        <span v-else>{{ formatRupiah(row.price) }}</span>
      </template>
      <template #cell-subtotal="{ row }">
        <span
          v-if="computeOrderLineTotal(row) === null"
          class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
          :class="getBillingBadgeClass('warning')"
        >
          Tarif Belum Tersedia
        </span>
        <span v-else class="font-semibold text-fg">{{ formatRupiah(computeOrderLineTotal(row)) }}</span>
      </template>
      <template #cell-status="{ row }">
        <span
          class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
          :class="getBillingBadgeClass(row.status === 'Lunas' ? 'success' : 'danger')"
        >
          {{ row.status }}
        </span>
      </template>
    </BaseDataTable>
  </div>
</template>
