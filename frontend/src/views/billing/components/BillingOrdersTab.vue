<script setup>
import { computed, ref, watch } from 'vue'
import {
  ArrowLeft,
  CheckCircle2,
  ClipboardList,
  CreditCard,
  Percent,
  Plus,
  Printer,
  RefreshCw,
  ShieldCheck,
  Trash2,
  XCircle,
} from 'lucide-vue-next'
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseDataTable from '@/components/ui/BaseDataTable.vue'
import BaseEmptyState from '@/components/ui/BaseEmptyState.vue'
import BasePagination from '@/components/ui/BasePagination.vue'
import BaseSearchInput from '@/components/ui/BaseSearchInput.vue'
import { fieldControlClass } from '@/components/ui/fieldControlClass'
import {
  BILLING_PER_PAGE_OPTIONS,
  computeOrderLineTotal,
  formatDateLong,
  formatRupiah,
  getBillingBadgeClass,
  getPriceStageBadge,
  isOrderItemUnpriced,
  summarizeBillingItems,
} from '@/composables/billing/billing.helpers'

const props = defineProps({
  bill: {
    type: Object,
    required: true,
  },
  orders: {
    type: Array,
    default: () => [],
  },
  serverSummary: {
    type: Object,
    required: true,
  },
  mutating: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits([
  'generate-bill',
  'add-charge',
  'edit-item',
  'cancel-item',
  'edit-discount',
  'confirm-bill',
  'reopen-bill',
  'open-verify',
  'submit-payment',
  'print-invoice',
  'cancel-bill',
  'cancel',
])

const typeFilter = ref('All')
const searchQuery = ref('')
const perPage = ref(10)
const currentPage = ref(1)

const TABLE_COLUMNS = [
  { key: 'order_date', label: 'Tgl Order', class: 'whitespace-nowrap' },
  { key: 'jenis', label: 'Jenis', class: 'whitespace-nowrap' },
  { key: 'name', label: 'Nama Layanan / Item' },
  { key: 'price_stage', label: 'Status Tarif', class: 'whitespace-nowrap' },
  { key: 'qty', label: 'Qty', align: 'center', class: 'whitespace-nowrap' },
  { key: 'price', label: 'Harga Satuan', align: 'right', class: 'whitespace-nowrap' },
  { key: 'discount', label: 'Diskon Item', align: 'right', class: 'whitespace-nowrap' },
  { key: 'total', label: 'Subtotal', align: 'right', class: 'whitespace-nowrap' },
  { key: 'status', label: 'Status', align: 'center', class: 'whitespace-nowrap' },
  { key: 'actions', label: 'Aksi', align: 'center', class: 'whitespace-nowrap' },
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

const canModifyBeforeConfirm = computed(() => {
  const writePerm = props.bill?.permissions?.can_write !== false
  return (
    writePerm &&
    !props.bill?.needs_reconciliation &&
    props.bill?.bill_status === 'open' &&
    (Number(props.bill?.paid_amount) || 0) === 0
  )
})

const hasUnsyncedOrders = computed(() =>
  Number(props.bill?.reconciliation?.unbilled_source_count ?? 0) > 0 ||
  Number(props.bill?.unbilled_priced_count ?? 0) > 0,
)

const canGenerateOrSync = computed(() => {
  const writePerm = props.bill?.permissions?.can_write !== false
  const isCancelled = props.bill?.bill_status === 'cancelled'
  return (
    writePerm &&
    !props.bill?.needs_reconciliation &&
    props.bill?.status !== 'Lunas' &&
    (isCancelled || !props.bill?.billing_id || hasUnsyncedOrders.value)
  )
})
</script>

<template>
  <div class="space-y-5">
    <BaseAlert v-if="bill.bill_status === 'cancelled'" tone="danger">
      <strong>Tagihan Dibatalkan:</strong> {{ bill.cancellation_reason || 'Tagihan dibatalkan kasir.' }}
    </BaseAlert>
    <BaseAlert v-else-if="hasUnsyncedOrders && serverSummary.unpriced_item_count > 0" tone="info">
      Terdapat <strong>{{ props.bill?.reconciliation?.unbilled_source_count ?? serverSummary.unpriced_item_count }} order klinis</strong> (termasuk komponen belum bertarif) yang belum masuk snapshot tagihan. Klik <strong>Sinkronkan Order ke Tagihan</strong> terlebih dahulu agar tarif dapat dikoreksi.
    </BaseAlert>
    <BaseAlert v-else-if="serverSummary.unpriced_item_count > 0" tone="warning">
      Terdapat <strong>{{ serverSummary.unpriced_item_count }} komponen tagihan</strong> yang belum memiliki tarif valid. Silakan atur harga melalui <strong>Koreksi Item</strong> atau kecualikan item sebelum mengonfirmasi tagihan.
    </BaseAlert>
    <BaseAlert v-else-if="bill.unbilled_priced_count > 0" tone="info">
      Terdapat <strong>{{ bill.unbilled_priced_count }} item order bertarif (perkiraan)</strong> yang belum disinkronkan menjadi snapshot rincian tagihan. Klik <strong>Bentuk / Sinkronkan Tagihan</strong> terlebih dahulu.
    </BaseAlert>

    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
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

      <div class="flex flex-wrap items-center gap-2">
        <div class="w-full sm:w-64">
          <BaseSearchInput
            id="billing-orders-search"
            v-model="searchQuery"
            label="Cari item order tagihan"
            placeholder="Cari layanan, jenis, atau tanggal..."
          />
        </div>
        <BaseButton
          size="sm"
          variant="secondary"
          class="btn-add-charge"
          :disabled="!canModifyBeforeConfirm || mutating"
          @click="emit('add-charge')"
        >
          <Plus class="size-4" aria-hidden="true" />
          <span>Tambah Biaya</span>
        </BaseButton>
        <BaseButton
          v-if="bill.billing_id"
          size="sm"
          variant="secondary"
          class="btn-edit-discount"
          :disabled="!canModifyBeforeConfirm || mutating"
          @click="emit('edit-discount')"
        >
          <Percent class="size-4" aria-hidden="true" />
          <span>Diskon Tagihan</span>
        </BaseButton>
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
        <div class="font-medium text-fg">{{ row.name }}</div>
        <div v-if="row.charge_reason" class="mt-0.5 text-xs text-fg-muted">
          Catatan: {{ row.charge_reason }}
        </div>
      </template>

      <template #cell-price_stage="{ row }">
        <span
          class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
          :class="getBillingBadgeClass(getPriceStageBadge(row).tone)"
        >
          {{ getPriceStageBadge(row).label }}
        </span>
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
          :class="getBillingBadgeClass(row.status === 'Lunas' ? 'success' : row.status === 'Dibayar Sebagian' ? 'warning' : 'danger')"
        >
          {{ row.status }}
        </span>
      </template>

      <template #cell-actions="{ row }">
        <div v-if="row.source === 'trx_billing_detail' && row.editable" class="flex items-center justify-center gap-1">
          <BaseButton size="sm" variant="ghost" :disabled="mutating" @click="emit('edit-item', row)">
            Koreksi
          </BaseButton>
          <BaseButton size="icon" variant="ghost-danger" title="Batalkan Item" aria-label="Batalkan Item" :disabled="mutating" @click="emit('cancel-item', row)">
            <Trash2 class="size-3.5" aria-hidden="true" />
          </BaseButton>
        </div>
        <span v-else class="text-xs text-fg-muted">—</span>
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
          <span class="text-fg-muted">Subtotal Kotor Layanan:</span>
          <span class="font-mono text-fg">{{ formatRupiah(bill.gross_subtotal) }}</span>
        </div>
        <div class="flex items-center justify-between">
          <span class="text-fg-muted">Diskon Item (Sudah Mengurangi Subtotal Item):</span>
          <span class="font-mono text-fg">{{ formatRupiah(bill.detail_discount_total) }}</span>
        </div>
        <div class="flex items-center justify-between">
          <span class="text-fg-muted">Subtotal Item Terverifikasi:</span>
          <strong class="font-mono text-fg">{{ formatRupiah(serverSummary.verified_subtotal) }}</strong>
        </div>
        <div class="flex items-center justify-between">
          <span class="text-fg-muted">Diskon Tingkat Tagihan:</span>
          <span class="font-mono text-fg">{{ formatRupiah(bill.bill_discount ?? serverSummary.recorded_discount) }}</span>
        </div>
        <div class="flex items-center justify-between text-xs text-fg-muted">
          <span>Rekonsiliasi Rincian ({{ itemsReconciliation.verifiedCount }}/{{ itemsReconciliation.totalItems }} bertarif):</span>
          <strong :class="totalMatchesServer ? 'text-success-strong' : 'text-warning-strong'">
            {{ formatRupiah(itemsReconciliation.verifiedSubtotal) }}
          </strong>
        </div>
      </div>

      <div class="space-y-2 text-sm">
        <div class="flex items-center justify-between">
          <span class="text-fg-muted">Total Tagihan Bersih:</span>
          <strong class="font-mono text-fg">{{ formatRupiah(bill.net_total) }}</strong>
        </div>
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
      <div class="flex flex-wrap items-center gap-2">
        <BaseButton variant="secondary" class="btn-cancel-order" @click="emit('cancel')">
          <ArrowLeft class="size-4" aria-hidden="true" />
          <span>Kembali</span>
        </BaseButton>
        <BaseButton
          v-if="bill.can_cancel_bill && bill.permissions?.can_cancel !== false"
          variant="danger"
          class="btn-cancel-bill"
          :disabled="mutating"
          @click="emit('cancel-bill')"
        >
          <XCircle class="size-4" aria-hidden="true" />
          <span>Batalkan Tagihan</span>
        </BaseButton>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <BaseButton
          v-if="canGenerateOrSync"
          variant="secondary"
          class="btn-generate-bill"
          :loading="mutating"
          @click="emit('generate-bill')"
        >
          <RefreshCw class="size-4" aria-hidden="true" />
          <span>{{ bill.bill_status === 'cancelled' ? 'Bentuk Ulang Tagihan' : bill.billing_id ? 'Sinkronkan Order ke Tagihan' : 'Bentuk Tagihan' }}</span>
        </BaseButton>

        <BaseButton
          variant="secondary"
          :disabled="bill.needs_reconciliation || bill.bill_status === 'cancelled' || mutating"
          @click="emit('open-verify')"
        >
          <ShieldCheck class="size-4" aria-hidden="true" />
          <span>Verifikasi Penjamin</span>
        </BaseButton>

        <BaseButton
          v-if="bill.can_reopen && bill.permissions?.can_reopen !== false"
          variant="secondary"
          class="btn-reopen-bill"
          :disabled="mutating"
          @click="emit('reopen-bill')"
        >
          <RefreshCw class="size-4" aria-hidden="true" />
          <span>Buka Ulang Konfirmasi</span>
        </BaseButton>

        <BaseButton
          v-if="bill.can_confirm"
          variant="primary"
          class="btn-confirm-bill"
          :loading="mutating"
          @click="emit('confirm-bill')"
        >
          <CheckCircle2 class="size-4" aria-hidden="true" />
          <span>Konfirmasi Tagihan</span>
        </BaseButton>

        <BaseButton
          variant="primary"
          class="btn-submit-order"
          :disabled="!bill.can_pay || mutating"
          :title="!bill.can_pay ? 'Pastikan seluruh komponen sudah dibentuk, bertarif, dan dikonfirmasi' : ''"
          @click="emit('submit-payment')"
        >
          <CreditCard class="size-4" aria-hidden="true" />
          <span>Proses Pembayaran</span>
        </BaseButton>

        <BaseButton
          variant="secondary"
          class="btn-print-order"
          :disabled="!bill.billing_id || bill.bill_status === 'cancelled'"
          @click="emit('print-invoice')"
        >
          <Printer class="size-4" aria-hidden="true" />
          <span>Cetak Invoice</span>
        </BaseButton>
      </div>
    </div>
  </div>
</template>
