<script setup>
import { computed, ref, watch } from 'vue'
import { ArrowLeft, ClipboardList, CreditCard, Printer, ShieldCheck } from 'lucide-vue-next'
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseDataTable from '@/components/ui/BaseDataTable.vue'
import BaseEmptyState from '@/components/ui/BaseEmptyState.vue'
import BasePagination from '@/components/ui/BasePagination.vue'
import BaseSearchInput from '@/components/ui/BaseSearchInput.vue'
import { fieldControlClass } from '@/components/ui/fieldControlClass'
import {
  BILLING_PER_PAGE_OPTIONS,
  BILLING_READ_ONLY_MESSAGE,
  computeOrderLineTotal,
  formatDateLong,
  formatRupiah,
  getBillingBadgeClass,
  isOrderItemUnpriced,
  summarizeBillingItems,
} from '@/composables/billing/billing.helpers'

const props = defineProps({
  orders: {
    type: Array,
    default: () => [],
  },
  serverSummary: {
    type: Object,
    required: true,
  },
  readOnlyMode: {
    type: Boolean,
    default: true,
  },
  paymentEnabled: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['print-order', 'open-verify', 'submit-payment', 'cancel'])

const typeFilter = ref('All')
const searchQuery = ref('')
const perPage = ref(10)
const currentPage = ref(1)

const TABLE_COLUMNS = [
  { key: 'order_date', label: 'Tgl Order', class: 'whitespace-nowrap' },
  { key: 'jenis', label: 'Jenis', class: 'whitespace-nowrap' },
  { key: 'name', label: 'Nama Layanan / Item' },
  { key: 'qty', label: 'Jumlah', align: 'center', class: 'whitespace-nowrap' },
  { key: 'price', label: 'Harga Satuan', align: 'right', class: 'whitespace-nowrap' },
  { key: 'discount', label: 'Diskon', align: 'right', class: 'whitespace-nowrap' },
  { key: 'total', label: 'Subtotal', align: 'right', class: 'whitespace-nowrap' },
  { key: 'status', label: 'Status', align: 'center', class: 'whitespace-nowrap' },
]

const filteredOrders = computed(() => {
  let list = [...props.orders]
  if (typeFilter.value !== 'All') {
    if (typeFilter.value === 'Belum Bayar' || typeFilter.value === 'Lunas') {
      list = list.filter((o) => o.status === typeFilter.value)
    } else if (typeFilter.value === 'OBT') {
      list = list.filter((o) => o.jenis === 'OBT' || o.jenis === 'RCK' || o.jenis === 'RSP')
    } else {
      list = list.filter((o) => o.jenis === typeFilter.value)
    }
  }
  const q = searchQuery.value.trim().toLowerCase()
  if (q) {
    list = list.filter(
      (o) =>
        String(o.name || '').toLowerCase().includes(q) ||
        String(o.jenis || '').toLowerCase().includes(q) ||
        formatDateLong(o.order_date, { emptyText: '-', padDay: true }).toLowerCase().includes(q) ||
        String(o.status || '').toLowerCase().includes(q),
    )
  }
  return list
})

const totalPages = computed(() => Math.max(1, Math.ceil(filteredOrders.value.length / perPage.value)))

watch([typeFilter, searchQuery, perPage], () => {
  currentPage.value = 1
})

watch(totalPages, (maxPage) => {
  if (currentPage.value > maxPage) currentPage.value = maxPage
})

const paginatedOrders = computed(() => {
  const start = (currentPage.value - 1) * perPage.value
  return filteredOrders.value.slice(start, start + perPage.value)
})

const paginationFrom = computed(() =>
  filteredOrders.value.length === 0 ? 0 : (currentPage.value - 1) * perPage.value + 1,
)
const paginationTo = computed(() =>
  Math.min(filteredOrders.value.length, currentPage.value * perPage.value),
)

const itemsReconciliation = computed(() => summarizeBillingItems(props.orders))
const totalMatchesServer = computed(
  () => itemsReconciliation.value.verifiedSubtotal === Number(props.serverSummary.verified_subtotal ?? 0),
)
</script>

<template>
  <div class="space-y-5">
    <BaseAlert v-if="readOnlyMode" tone="info">
      <strong>Mode Baca Saja:</strong> {{ BILLING_READ_ONLY_MESSAGE }}
      <span v-if="serverSummary.unpriced_item_count > 0">
        Terdapat {{ serverSummary.unpriced_item_count }} item order yang belum memiliki tarif di database.
      </span>
    </BaseAlert>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <div class="flex flex-wrap items-center gap-3">
        <label for="billing-orders-perpage" class="flex items-center gap-2 text-xs text-fg-muted">
          <select id="billing-orders-perpage" v-model.number="perPage" aria-label="Order per halaman" :class="[fieldControlClass(), 'w-auto']">
            <option v-for="n in BILLING_PER_PAGE_OPTIONS" :key="n" :value="n">{{ n }}</option>
          </select>
          <span>records</span>
        </label>

        <select id="billing-orders-type-filter" v-model="typeFilter" aria-label="Filter jenis order" :class="[fieldControlClass(), 'w-auto']">
          <option value="All">Semua Jenis &amp; Status</option>
          <option value="TDK">Tindakan (TDK)</option>
          <option value="OBT">Resep / Obat (OBT &amp; RCK)</option>
          <option value="LAB">Laboratorium (LAB)</option>
          <option value="RAD">Radiologi (RAD)</option>
          <option value="ADM">Administrasi (ADM)</option>
          <option value="AMB">Ambulance (AMB)</option>
          <option value="Belum Bayar">Belum Bayar</option>
          <option value="Lunas">Lunas</option>
        </select>
      </div>

      <div class="w-full sm:w-72">
        <BaseSearchInput
          id="billing-orders-search"
          v-model="searchQuery"
          label="Cari item order tagihan"
          placeholder="Cari layanan, jenis, atau tanggal..."
        />
      </div>
    </div>

    <BaseDataTable
      :columns="TABLE_COLUMNS"
      :rows="paginatedOrders"
      caption="Tabel Rincian Item Billing Pasien"
    >
      <template #cell-order_date="{ row }">
        <span class="font-mono text-xs text-fg">
          {{ formatDateLong(row.order_date, { emptyText: '-', padDay: true }) }}
        </span>
      </template>

      <template #cell-jenis="{ row }">
        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="getBillingBadgeClass('neutral')">
          {{ row.jenis }}
        </span>
      </template>

      <template #cell-name="{ row }">
        <span class="font-medium text-fg">{{ row.name }}</span>
      </template>

      <template #cell-price="{ row }">
        <span v-if="isOrderItemUnpriced(row)" class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="getBillingBadgeClass('warning')">
          Tarif Belum Tersedia
        </span>
        <span v-else class="font-mono">{{ formatRupiah(row.price) }}</span>
      </template>

      <template #cell-discount="{ row }">
        <span class="font-mono text-fg-muted">
          {{ row.discount ? formatRupiah(row.discount) : row.discount_percent ? `${row.discount_percent}%` : '—' }}
        </span>
      </template>

      <template #cell-total="{ row }">
        <span v-if="computeOrderLineTotal(row) === null" class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="getBillingBadgeClass('warning')">
          Tarif Belum Tersedia
        </span>
        <span v-else class="font-mono font-semibold text-fg">{{ formatRupiah(computeOrderLineTotal(row)) }}</span>
      </template>

      <template #cell-status="{ row }">
        <span
          class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
          :class="getBillingBadgeClass(row.status === 'Lunas' ? 'success' : 'danger')"
        >
          {{ row.status === 'Lunas' ? 'sudah bayar' : 'belum bayar' }}
        </span>
      </template>

      <template #empty>
        <BaseEmptyState
          :icon="ClipboardList"
          title="Tidak ada item order tagihan"
          description="Tidak ada rincian layanan yang cocok pada filter saat ini."
        />
      </template>
    </BaseDataTable>

    <BasePagination
      v-if="filteredOrders.length > 0"
      :page="currentPage"
      :last-page="totalPages"
      :total="filteredOrders.length"
      :from="paginationFrom"
      :to="paginationTo"
      @change="currentPage = $event"
    />

    <div class="grid grid-cols-1 gap-4 rounded-xl border border-line bg-canvas p-5 md:grid-cols-2">
      <div class="space-y-2 text-sm">
        <div class="flex items-center justify-between">
          <span class="text-fg-muted">Subtotal Terverifikasi (Server):</span>
          <strong class="font-mono text-fg">{{ formatRupiah(serverSummary.verified_subtotal) }}</strong>
        </div>
        <div class="flex items-center justify-between">
          <span class="text-fg-muted">Rekonsiliasi Jumlah Item Bertarif:</span>
          <span class="font-mono text-xs">
            {{ itemsReconciliation.verifiedCount }}/{{ itemsReconciliation.totalItems }} item &bull;
            <strong :class="totalMatchesServer ? 'text-success-strong' : 'text-warning-strong'">
              {{ formatRupiah(itemsReconciliation.verifiedSubtotal) }}
            </strong>
          </span>
        </div>
        <div class="flex items-center justify-between">
          <span class="text-fg-muted">Diskon Tercatat:</span>
          <span class="font-mono text-fg">{{ formatRupiah(serverSummary.recorded_discount) }}</span>
        </div>
      </div>

      <div class="space-y-2 text-sm">
        <div class="flex items-center justify-between">
          <span class="text-fg-muted">Sudah Dibayar:</span>
          <span class="font-mono font-semibold text-success-strong">{{ formatRupiah(serverSummary.paid_amount) }}</span>
        </div>
        <div class="flex items-center justify-between border-t border-line pt-2 text-base font-bold">
          <span class="text-fg">Sisa Tagihan Server:</span>
          <span class="font-mono text-danger-strong">{{ formatRupiah(serverSummary.remaining_balance) }}</span>
        </div>
      </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4">
      <BaseButton variant="secondary" class="btn-cancel-order" @click="emit('cancel')">
        <ArrowLeft class="size-4" aria-hidden="true" />
        <span>Kembali</span>
      </BaseButton>

      <div class="flex flex-wrap items-center gap-2">
        <BaseButton
          variant="secondary"
          :disabled="!paymentEnabled"
          :title="!paymentEnabled ? BILLING_READ_ONLY_MESSAGE : ''"
          @click="emit('open-verify')"
        >
          <ShieldCheck class="size-4" aria-hidden="true" />
          <span>Verifikasi Klaim</span>
        </BaseButton>
        <BaseButton
          variant="primary"
          class="btn-submit-order"
          :disabled="!paymentEnabled"
          :title="!paymentEnabled ? BILLING_READ_ONLY_MESSAGE : ''"
          @click="emit('submit-payment')"
        >
          <CreditCard class="size-4" aria-hidden="true" />
          <span>Proses Pembayaran</span>
        </BaseButton>
        <BaseButton variant="secondary" class="btn-print-order" @click="emit('print-order')">
          <Printer class="size-4" aria-hidden="true" />
          <span>Cetak Pratinjau</span>
        </BaseButton>
      </div>
    </div>
  </div>
</template>
