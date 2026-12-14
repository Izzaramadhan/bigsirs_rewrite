<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  AlertCircle,
  ArrowLeft,
  History,
  Printer,
  RefreshCw,
  RotateCcw,
  UserRound,
  Volume2,
} from 'lucide-vue-next'
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseEmptyState from '@/components/ui/BaseEmptyState.vue'
import BasePageHeader from '@/components/ui/BasePageHeader.vue'
import { useToast } from '@/composables/core/useToast'
import { useBilling } from '@/composables/useBilling'
import {
  BILLING_ORDER_TABS,
  formatRupiah,
  getBillingBadgeClass,
  getBillingPaymentTone,
  getClaimStatusLabel,
} from '@/composables/billing/billing.helpers'
import BillingChargeModal from './components/BillingChargeModal.vue'
import BillingOrderCategoryTab from './components/BillingOrderCategoryTab.vue'
import BillingOrdersTab from './components/BillingOrdersTab.vue'
import BillingPaymentModal from './components/BillingPaymentModal.vue'
import BillingReasonModal from './components/BillingReasonModal.vue'
import BillingReceiptModal from './components/BillingReceiptModal.vue'
import BillingVerifyModal from './components/BillingVerifyModal.vue'

const route = useRoute()
const router = useRouter()
const toast = useToast()

const {
  mutating,
  fetchBillingDetail,
  fetchInvoiceDocument,
  fetchReceiptDocument,
  reconcileLegacy,
  generateBill,
  addCharge,
  updateItem,
  cancelItem,
  updateBillDiscount,
  confirmBill,
  reopenBill,
  verifyClaim,
  processPayment,
  reversePayment,
  cancelBill,
} = useBilling()

const activeTab = ref('orders')
const activeBill = ref(null)
const orderList = ref([])
const isLoading = ref(false)
const loadError = ref('')
const loadStatus = ref(null)
let latestLoadSeq = 0

// Modal states
const isPaymentModalOpen = ref(false)
const isVerifyModalOpen = ref(false)
const isChargeModalOpen = ref(false)
const editingOrderItem = ref(null)
const isReasonModalOpen = ref(false)
const reasonModalState = ref({ mode: 'discount', title: '', description: '', targetId: null, minLen: 3 })
const isReceiptModalOpen = ref(false)
const receiptDocument = ref(null)
const receiptLoading = ref(false)
const receiptError = ref('')

// Inline legacy reconciliation state
const reconcileReason = ref('')
const selectedRestoreLinkIds = ref([])

const activeCategoryTabConfig = computed(() =>
  BILLING_ORDER_TABS.find((t) => t.key === activeTab.value && Array.isArray(t.jenisMatch)) || null,
)

const serverSummary = computed(() => ({
  verified_subtotal: activeBill.value?.verified_subtotal ?? activeBill.value?.total_amount ?? 0,
  recorded_discount: activeBill.value?.bill_discount ?? activeBill.value?.recorded_discount ?? 0,
  paid_amount: activeBill.value?.paid_amount ?? 0,
  remaining_balance: activeBill.value?.remaining_balance ?? 0,
  unpriced_item_count: activeBill.value?.unpriced_item_count ?? 0,
}))

function applyUpdatedBill(billData) {
  if (!billData) return
  activeBill.value = { ...billData }
  orderList.value = Array.isArray(billData.items) ? billData.items.map((item) => ({ ...item })) : []
  selectedRestoreLinkIds.value = Array.isArray(billData.ambiguous_cancellation_items)
    ? billData.ambiguous_cancellation_items.map((item) => item.link_id)
    : []
}

async function loadBillData() {
  const visitId = route?.params?.id
  const seq = ++latestLoadSeq
  loadError.value = ''
  loadStatus.value = null

  if (!visitId) {
    activeBill.value = null
    orderList.value = []
    loadStatus.value = 404
    loadError.value = 'Identifier kunjungan (visit_id) tidak tersedia.'
    return
  }

  isLoading.value = true
  const res = await fetchBillingDetail(visitId)
  if (seq !== latestLoadSeq) return
  isLoading.value = false

  if (!res.success || !res.data) {
    activeBill.value = null
    orderList.value = []
    loadStatus.value = res.status ?? null
    loadError.value = res.message || 'Data tagihan kunjungan tidak ditemukan.'
    return
  }

  applyUpdatedBill(res.data)
}

onMounted(loadBillData)
watch(() => route?.params?.id, loadBillData)

const visitIdParam = computed(() => activeBill.value?.visit_id ?? activeBill.value?.id)

async function handleGenerateBill() {
  if (!visitIdParam.value) return
  const res = await generateBill(visitIdParam.value)
  if (!res.success) {
    toast.error(res.message)
    return
  }
  applyUpdatedBill(res.data)
  toast.success(res.message)
}

function handleOpenAddCharge() {
  editingOrderItem.value = null
  isChargeModalOpen.value = true
}

function handleOpenEditItem(row) {
  editingOrderItem.value = row
  isChargeModalOpen.value = true
}

async function handleSaveChargeModal({ mode, detailId, payload }) {
  if (!visitIdParam.value) return
  const res = mode === 'edit'
    ? await updateItem(visitIdParam.value, detailId, payload)
    : await addCharge(visitIdParam.value, payload)

  if (!res.success) {
    toast.error(res.message)
    return
  }
  isChargeModalOpen.value = false
  applyUpdatedBill(res.data)
  toast.success(res.message)
}

function handleOpenCancelItem(row) {
  reasonModalState.value = {
    mode: 'cancel_item',
    title: 'Batalkan Komponen Tagihan',
    description: `${row.name} (${formatRupiah(row.subtotal ?? 0)})`,
    targetId: row.billing_detail_id,
    minLen: 3,
  }
  isReasonModalOpen.value = true
}

function handleOpenEditDiscount() {
  reasonModalState.value = {
    mode: 'discount',
    title: 'Atur Diskon Tingkat Tagihan',
    description: `Diskon ini terpisah dari diskon masing-masing item (${formatRupiah(serverSummary.value.verified_subtotal)}).`,
    targetId: null,
    minLen: 3,
  }
  isReasonModalOpen.value = true
}

function handleOpenReversePayment(payment) {
  reasonModalState.value = {
    mode: 'reverse_payment',
    title: 'Pembalikan Transaksi Pembayaran',
    description: `No. Kuitansi ${payment.receipt_number} • ${formatRupiah(payment.amount)}`,
    targetId: payment.id,
    minLen: 5,
  }
  isReasonModalOpen.value = true
}

function handleOpenCancelBill() {
  reasonModalState.value = {
    mode: 'cancel_bill',
    title: 'Batalkan Tagihan Kunjungan',
    description: `Invoice ${activeBill.value?.invoice_number || activeBill.value?.visit_number || ''}`,
    targetId: null,
    minLen: 5,
  }
  isReasonModalOpen.value = true
}

function handleOpenReopenBill() {
  reasonModalState.value = {
    mode: 'reopen_bill',
    title: 'Buka Ulang Konfirmasi Tagihan',
    description: `Invoice ${activeBill.value?.invoice_number || activeBill.value?.visit_number || ''}`,
    targetId: null,
    minLen: 5,
  }
  isReasonModalOpen.value = true
}

async function handleConfirmReasonModal({ mode, reason, discount }) {
  if (!visitIdParam.value) return
  let res
  if (mode === 'cancel_item') {
    res = await cancelItem(visitIdParam.value, reasonModalState.value.targetId, reason)
  } else if (mode === 'discount') {
    res = await updateBillDiscount(visitIdParam.value, { discount, reason })
  } else if (mode === 'reverse_payment') {
    res = await reversePayment(visitIdParam.value, reasonModalState.value.targetId, { reason })
  } else if (mode === 'reopen_bill') {
    res = await reopenBill(visitIdParam.value, reason)
  } else if (mode === 'cancel_bill') {
    res = await cancelBill(visitIdParam.value, reason)
  }

  if (!res?.success) {
    toast.error(res?.message || 'Gagal memproses perubahan tagihan.')
    return
  }

  isReasonModalOpen.value = false
  applyUpdatedBill(res.data)
  toast.success(res.message)
}

async function handleConfirmBill() {
  if (!visitIdParam.value) return
  const res = await confirmBill(visitIdParam.value)
  if (!res.success) {
    toast.error(res.message)
    return
  }
  applyUpdatedBill(res.data)
  toast.success(res.message)
}

async function handleConfirmVerify(payload) {
  const res = await verifyClaim(payload.visitId, {
    claimStatus: payload.claimStatus,
    notes: payload.notes,
  })
  if (!res.success) {
    toast.error(res.message)
    return
  }
  isVerifyModalOpen.value = false
  applyUpdatedBill(res.data)
  toast.success(res.message)
}

async function handleConfirmPayment(payload) {
  const res = await processPayment(payload.visitId, {
    payment_method: payload.payment_method,
    amount: payload.amount,
    tendered_amount: payload.tendered_amount,
    reference_number: payload.reference_number,
    notes: payload.notes,
  })
  if (!res.success) {
    toast.error(res.message)
    return
  }
  isPaymentModalOpen.value = false
  applyUpdatedBill(res.data)
  toast.success(res.message)
  if (res.meta?.payment_id) {
    await handleOpenReceipt(res.meta.payment_id)
  }
}

async function handleOpenInvoice() {
  if (!visitIdParam.value) return
  isReceiptModalOpen.value = true
  receiptLoading.value = true
  receiptError.value = ''
  receiptDocument.value = null
  const res = await fetchInvoiceDocument(visitIdParam.value)
  receiptLoading.value = false
  if (!res.success) {
    receiptError.value = res.message
    return
  }
  receiptDocument.value = res.data
}

async function handleOpenReceipt(paymentId) {
  if (!visitIdParam.value) return
  isReceiptModalOpen.value = true
  receiptLoading.value = true
  receiptError.value = ''
  receiptDocument.value = null
  const res = await fetchReceiptDocument(visitIdParam.value, paymentId)
  receiptLoading.value = false
  if (!res.success) {
    receiptError.value = res.message
    return
  }
  receiptDocument.value = res.data
}

async function handleReconcileLegacyHeader(billingId) {
  if (!visitIdParam.value) return
  const reason = reconcileReason.value.trim() || `Tautkan header lama #${billingId} ke kunjungan ${activeBill.value?.visit_number}`
  const res = await reconcileLegacy(visitIdParam.value, { billingId, reason })
  if (!res.success) {
    toast.error(res.message)
    return
  }
  reconcileReason.value = ''
  applyUpdatedBill(res.data)
  toast.success(res.message)
}

async function handleReconcileLegacyCancellation(resolution) {
  if (!visitIdParam.value) return
  const defaultReason = resolution === 'keep_excluded'
    ? `Pertahankan pengecualian komponen pembatalan lama pada kunjungan ${activeBill.value?.visit_number}`
    : `Pulihkan komponen tagihan lama pada kunjungan ${activeBill.value?.visit_number}`
  const reason = reconcileReason.value.trim() || defaultReason
  const res = await reconcileLegacy(visitIdParam.value, {
    resolution,
    restoreLinkIds: resolution === 'restore' ? selectedRestoreLinkIds.value : [],
    reason,
  })
  if (!res.success) {
    toast.error(res.message)
    return
  }
  reconcileReason.value = ''
  applyUpdatedBill(res.data)
  toast.success(res.message)
}

function handleCallPatient() {
  if (!activeBill.value) return
  toast.success(
    `Antrean ${activeBill.value.queue_number || activeBill.value.visit_number} (${activeBill.value.patient_name}) dipanggil ke loket Billing.`,
  )
}
</script>

<template>
  <div class="flex min-w-0 flex-col gap-5">
    <BasePageHeader
      title="Billing &amp; Kasir Rawat Jalan"
      description="Pembentukan tagihan, koreksi, konfirmasi komponen, pembayaran, kuitansi, dan riwayat audit per kunjungan."
      :breadcrumbs="['Pelayanan Klinis', 'Billing Rawat Jalan', activeBill?.visit_number || 'Detail']"
    >
      <template #actions>
        <BaseButton variant="secondary" @click="router.push({ name: 'clinical.billing' })">
          <ArrowLeft class="size-4" aria-hidden="true" />
          <span>Kembali ke Billing</span>
        </BaseButton>
      </template>
    </BasePageHeader>

    <div v-if="isLoading && !activeBill" class="rounded-xl border border-line bg-surface p-8 text-center text-sm text-fg-muted">
      Memuat rincian tagihan kunjungan dari backend...
    </div>

    <div v-else-if="loadError" class="rounded-xl border border-line bg-surface">
      <BaseEmptyState
        tone="danger"
        :icon="AlertCircle"
        :title="loadStatus === 404 ? 'Tagihan Kunjungan Tidak Ditemukan' : 'Gagal Memuat Rincian Tagihan'"
        :description="loadError"
      >
        <template #action>
          <div class="flex flex-wrap items-center justify-center gap-2">
            <BaseButton variant="secondary" @click="router.push({ name: 'clinical.billing' })">
              Kembali ke Billing
            </BaseButton>
            <BaseButton variant="primary" @click="loadBillData">Muat Ulang</BaseButton>
          </div>
        </template>
      </BaseEmptyState>
    </div>

    <template v-else-if="activeBill">
      <BaseAlert v-if="activeBill.needs_reconciliation" tone="warning">
        <div class="space-y-3">
          <div>
            <strong>Membutuhkan Rekonsiliasi Tagihan Lama:</strong> {{ activeBill.reconciliation_reason }}
          </div>
          <div v-if="activeBill.ambiguous_cancellation_items?.length" class="space-y-2 rounded-lg border border-warning/30 bg-surface p-3">
            <p class="text-xs font-semibold text-fg">Pilih komponen pembatalan lama yang akan dipulihkan atau tetap dikecualikan:</p>
            <label
              v-for="cand in activeBill.ambiguous_cancellation_items"
              :key="cand.link_id"
              class="flex items-center justify-between gap-3 text-xs text-fg"
            >
              <span class="flex items-center gap-2">
                <input
                  v-model="selectedRestoreLinkIds"
                  type="checkbox"
                  :value="cand.link_id"
                  class="rounded border-line"
                />
                <span>{{ cand.name }}</span>
                <span v-if="cand.code" class="font-mono text-fg-muted">({{ cand.code }})</span>
              </span>
              <span class="font-mono font-semibold">{{ formatRupiah(cand.subtotal ?? 0) }}</span>
            </label>
          </div>
          <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
            <input
              v-model="reconcileReason"
              type="text"
              placeholder="Catatan alasan rekonsiliasi tagihan lama..."
              class="flex-1 rounded-lg border border-line bg-surface px-3 py-1.5 text-xs text-fg"
            />
            <div class="flex flex-wrap gap-2">
              <BaseButton
                v-for="amb in activeBill.ambiguous_billings"
                :key="amb.id"
                size="sm"
                variant="primary"
                :loading="mutating"
                @click="handleReconcileLegacyHeader(amb.id)"
              >
                Tautkan Header #{{ amb.id }} ({{ amb.no_invoice || 'Tanpa Invoice' }}) ke Visit Ini
              </BaseButton>
              <template v-if="activeBill.ambiguous_cancellation_items?.length">
                <BaseButton
                  size="sm"
                  variant="primary"
                  class="btn-reconcile-restore"
                  :disabled="selectedRestoreLinkIds.length === 0 || mutating"
                  :loading="mutating"
                  @click="handleReconcileLegacyCancellation('restore')"
                >
                  Pulihkan Item Terpilih
                </BaseButton>
                <BaseButton
                  size="sm"
                  variant="secondary"
                  class="btn-reconcile-keep-excluded"
                  :disabled="mutating"
                  :loading="mutating"
                  @click="handleReconcileLegacyCancellation('keep_excluded')"
                >
                  Tetap Kecualikan Semua
                </BaseButton>
              </template>
            </div>
          </div>
        </div>
      </BaseAlert>

      <section class="overflow-hidden rounded-xl border border-line bg-surface">
        <div class="flex flex-col gap-4 border-b border-line p-5 lg:flex-row lg:items-center lg:justify-between">
          <div class="flex items-start gap-4">
            <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-primary-subtle text-primary-strong" aria-hidden="true">
              <UserRound class="size-6" />
            </div>
            <div class="space-y-1">
              <div class="flex flex-wrap items-center gap-2">
                <h2 class="patient-hero-name text-lg font-bold text-fg">{{ activeBill.patient_name }}</h2>
                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="getBillingBadgeClass('neutral')">
                  {{ activeBill.medical_record_number }}
                </span>
                <span
                  class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
                  :class="getBillingBadgeClass(getBillingPaymentTone(activeBill.status))"
                >
                  {{ activeBill.status }}
                </span>
                <span
                  class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
                  :class="getBillingBadgeClass(activeBill.bill_status === 'confirmed' ? 'success' : activeBill.bill_status === 'cancelled' ? 'danger' : 'neutral')"
                >
                  {{ activeBill.bill_status === 'confirmed' ? 'Komponen Terkonfirmasi' : activeBill.bill_status === 'cancelled' ? 'Dibatalkan' : 'Belum Dikonfirmasi' }}
                </span>
              </div>
              <p class="text-xs text-fg-muted">
                {{ activeBill.polyclinic }} &bull; Antrean {{ activeBill.queue_number }} &bull;
                {{ activeBill.guarantor_type }} ({{ getClaimStatusLabel(activeBill.guarantor_claim_status) }})
              </p>
              <p class="text-xs text-fg-muted">
                DPJP: {{ activeBill.doctor }} &bull;
                <span v-if="activeBill.invoice_number">Invoice <strong class="font-mono text-fg">{{ activeBill.invoice_number }}</strong> &bull; </span>
                Total Bersih: <strong class="font-mono text-fg">{{ formatRupiah(activeBill.net_total) }}</strong>
              </p>
            </div>
          </div>

          <div class="flex flex-wrap items-center gap-2">
            <BaseButton variant="secondary" size="sm" :loading="isLoading" @click="loadBillData">
              <RefreshCw class="size-4" aria-hidden="true" />
              <span>Muat Ulang</span>
            </BaseButton>
            <BaseButton variant="secondary" size="sm" class="btn-call-patient" @click="handleCallPatient">
              <Volume2 class="size-4" aria-hidden="true" />
              <span>Panggil</span>
            </BaseButton>
          </div>
        </div>

        <nav role="tablist" aria-label="Menu Billing Order" class="flex flex-wrap gap-1 border-b border-line bg-canvas px-4 pt-3">
          <button
            v-for="tab in BILLING_ORDER_TABS"
            :key="tab.key"
            type="button"
            role="tab"
            :aria-selected="activeTab === tab.key"
            class="billing-tab-btn -mb-px cursor-pointer rounded-t-lg border border-b-0 px-4 py-2.5 text-xs font-bold whitespace-nowrap transition-colors"
            :class="
              activeTab === tab.key
                ? 'is-active border-line bg-surface text-primary-strong shadow-[inset_0_2px_0_var(--color-primary)]'
                : 'border-transparent bg-transparent text-fg-muted hover:bg-surface/60 hover:text-fg'
            "
            @click="activeTab = tab.key"
          >
            {{ tab.label }}
          </button>
        </nav>

        <div class="p-5">
          <BillingOrdersTab
            v-if="activeTab === 'orders'"
            :bill="activeBill"
            :orders="orderList"
            :server-summary="serverSummary"
            :mutating="mutating"
            @generate-bill="handleGenerateBill"
            @add-charge="handleOpenAddCharge"
            @edit-item="handleOpenEditItem"
            @cancel-item="handleOpenCancelItem"
            @edit-discount="handleOpenEditDiscount"
            @confirm-bill="handleConfirmBill"
            @reopen-bill="handleOpenReopenBill"
            @open-verify="isVerifyModalOpen = true"
            @submit-payment="isPaymentModalOpen = true"
            @print-invoice="handleOpenInvoice"
            @cancel-bill="handleOpenCancelBill"
            @cancel="router.push({ name: 'clinical.billing' })"
          />

          <BillingOrderCategoryTab
            v-else-if="activeCategoryTabConfig"
            :key="activeCategoryTabConfig.key"
            :title="activeCategoryTabConfig.label"
            :jenis-match="activeCategoryTabConfig.jenisMatch"
            :orders="orderList"
          />
        </div>
      </section>

      <!-- Riwayat Pembayaran & Cetak / Pembalikan Kuitansi -->
      <section v-if="activeBill.payments && activeBill.payments.length > 0" class="rounded-xl border border-line bg-surface p-5">
        <div class="mb-3 flex items-center justify-between">
          <h3 class="text-sm font-bold text-fg">Riwayat Pembayaran &amp; Kuitansi Kunjungan</h3>
          <span class="text-xs text-fg-muted">{{ activeBill.payments.length }} transaksi</span>
        </div>
        <div class="overflow-x-auto rounded-lg border border-line">
          <table class="w-full text-left text-xs">
            <thead class="bg-canvas text-fg-muted">
              <tr>
                <th class="px-3 py-2">No. Kuitansi</th>
                <th class="px-3 py-2">Waktu</th>
                <th class="px-3 py-2">Metode &amp; Ref</th>
                <th class="px-3 py-2 text-right">Nominal</th>
                <th class="px-3 py-2 text-right">Kembalian</th>
                <th class="px-3 py-2">Kasir</th>
                <th class="px-3 py-2">Status</th>
                <th class="px-3 py-2 text-center">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-line">
              <tr v-for="p in activeBill.payments" :key="p.id">
                <td class="px-3 py-2 font-mono font-semibold text-fg">{{ p.receipt_number }}</td>
                <td class="px-3 py-2 font-mono text-fg-muted">{{ p.payment_date }}</td>
                <td class="px-3 py-2">
                  <span>{{ p.payment_method }}</span>
                  <span v-if="p.reference_number" class="ml-1 font-mono text-fg-muted">({{ p.reference_number }})</span>
                </td>
                <td class="px-3 py-2 text-right font-mono font-bold text-fg">{{ formatRupiah(p.amount) }}</td>
                <td class="px-3 py-2 text-right font-mono text-fg-muted">{{ formatRupiah(p.change_amount) }}</td>
                <td class="px-3 py-2">{{ p.cashier_name }}</td>
                <td class="px-3 py-2">
                  <span
                    class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold"
                    :class="getBillingBadgeClass(p.is_opening_balance ? 'info' : (p.status === 'posted' ? 'success' : 'neutral'))"
                  >
                    {{ p.is_opening_balance ? 'Saldo Awal Historis' : (p.status === 'posted' ? 'Sah' : 'Dibalikkan') }}
                  </span>
                  <div v-if="p.reversal_reason" class="mt-0.5 text-[11px] text-fg-muted">
                    {{ p.reversal_reason }}
                  </div>
                </td>
                <td class="px-3 py-2 text-center">
                  <div v-if="p.status === 'posted' && !p.is_opening_balance" class="flex items-center justify-center gap-1">
                    <BaseButton size="sm" variant="secondary" @click="handleOpenReceipt(p.id)">
                      <Printer class="size-3.5" aria-hidden="true" />
                      <span>Kuitansi</span>
                    </BaseButton>
                    <BaseButton
                      v-if="p.can_reverse ?? (activeBill.permissions?.can_reverse !== false)"
                      size="sm"
                      variant="ghost-danger"
                      :disabled="mutating"
                      @click="handleOpenReversePayment(p)"
                    >
                      <RotateCcw class="size-3.5" aria-hidden="true" />
                      <span>Balikkan</span>
                    </BaseButton>
                  </div>
                  <span v-else-if="p.is_opening_balance" class="text-fg-muted">Saldo awal historis</span>
                  <span v-else class="text-fg-muted">Tidak aktif</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Komponen Dibatalkan & Jejak Audit -->
      <section v-if="(activeBill.audit_logs && activeBill.audit_logs.length > 0) || (activeBill.cancelled_items && activeBill.cancelled_items.length > 0)" class="rounded-xl border border-line bg-surface p-5">
        <div class="mb-3 flex items-center gap-2">
          <History class="size-4 text-fg-muted" aria-hidden="true" />
          <h3 class="text-sm font-bold text-fg">Riwayat Perubahan, Pembatalan &amp; Audit Log</h3>
        </div>
        <div class="space-y-2 text-xs">
          <div
            v-for="log in activeBill.audit_logs"
            :key="log.id"
            class="flex flex-col gap-1 rounded-lg border border-line bg-canvas px-3 py-2 sm:flex-row sm:items-center sm:justify-between"
          >
            <div>
              <span class="font-semibold text-fg">[{{ log.action }}]</span>
              <span class="ml-1 text-fg">{{ log.reason || 'Perubahan data billing' }}</span>
              <div class="text-[11px] text-fg-muted">Oleh: {{ log.actor_name || 'Kasir' }}</div>
            </div>
            <span class="font-mono text-[11px] text-fg-muted">{{ log.created_at }}</span>
          </div>
        </div>
      </section>
    </template>

    <BillingPaymentModal
      :is-open="isPaymentModalOpen"
      :bill="activeBill"
      :payment-enabled="Boolean(activeBill?.payment_enabled)"
      :submitting="mutating"
      @close="isPaymentModalOpen = false"
      @confirm="handleConfirmPayment"
    />

    <BillingVerifyModal
      :is-open="isVerifyModalOpen"
      :bill="activeBill"
      :payment-enabled="Boolean(activeBill?.payment_enabled)"
      :submitting="mutating"
      @close="isVerifyModalOpen = false"
      @confirm="handleConfirmVerify"
    />

    <BillingChargeModal
      :is-open="isChargeModalOpen"
      :editing-item="editingOrderItem"
      :submitting="mutating"
      @close="isChargeModalOpen = false"
      @save="handleSaveChargeModal"
    />

    <BillingReasonModal
      :is-open="isReasonModalOpen"
      :mode="reasonModalState.mode"
      :title="reasonModalState.title"
      :description="reasonModalState.description"
      :initial-discount="Number(activeBill?.bill_discount ?? 0)"
      :max-discount="Number(activeBill?.verified_subtotal ?? 0)"
      :min-reason-length="reasonModalState.minLen"
      :submitting="mutating"
      @close="isReasonModalOpen = false"
      @confirm="handleConfirmReasonModal"
    />

    <BillingReceiptModal
      :is-open="isReceiptModalOpen"
      :document-data="receiptDocument"
      :bill="activeBill"
      :loading="receiptLoading"
      :error="receiptError"
      @close="isReceiptModalOpen = false"
    />
  </div>
</template>
