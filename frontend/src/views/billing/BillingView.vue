<script setup>
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { Download, History } from 'lucide-vue-next'
import BaseButton from '@/components/ui/BaseButton.vue'
import BasePageHeader from '@/components/ui/BasePageHeader.vue'
import { useToast } from '@/composables/core/useToast'
import { useBilling } from '@/composables/useBilling'
import BillingDailyListCard from './components/BillingDailyListCard.vue'
import BillingDetailModal from './components/BillingDetailModal.vue'
import BillingHistoryModal from './components/BillingHistoryModal.vue'
import BillingPaymentModal from './components/BillingPaymentModal.vue'
import BillingReceiptModal from './components/BillingReceiptModal.vue'
import BillingVerifyModal from './components/BillingVerifyModal.vue'

const router = useRouter()
const toast = useToast()

const {
  items,
  meta,
  filters,
  sort,
  loading,
  mutating,
  loadError,
  polyclinics,
  paymentEnabled,
  pageVerifiedSubtotal,
  pageRemainingBalance,
  loadPolyclinics,
  fetchBillings,
  fetchHistory,
  fetchInvoiceDocument,
  exportCsv,
  applyFilters,
  resetFilters,
  setSort,
  setPage,
  setPerPage,
  processPayment,
  verifyClaim,
} = useBilling()

const activeBill = ref(null)
const isDetailModalOpen = ref(false)
const isPaymentModalOpen = ref(false)
const isVerifyModalOpen = ref(false)
const isReceiptModalOpen = ref(false)
const isHistoryModalOpen = ref(false)
const receiptDoc = ref(null)
const receiptLoading = ref(false)
const receiptError = ref('')

onMounted(() => {
  loadPolyclinics()
  fetchBillings()
})

function handleUpdateFilter({ key, value }) {
  filters[key] = value
}

async function handleSearch() {
  const res = await applyFilters()
  if (res?.ok === false && !res?.aborted) {
    toast.error(loadError.value || 'Gagal memuat data billing pasien.')
  }
}

async function handleReset() {
  const res = await resetFilters()
  if (res?.ok === false && !res?.aborted) {
    toast.error(loadError.value || 'Gagal memuat ulang daftar billing.')
  } else if (res?.ok) {
    toast.success('Filter daftar billing direset.')
  }
}

async function handleExportCsv() {
  const res = await exportCsv()
  if (!res.success) {
    toast.error(res.message || 'Gagal mengekspor data billing ke CSV.')
  } else {
    toast.success('Berkas CSV daftar billing berhasil diunduh.')
  }
}

function handleOpenBill(bill) {
  const visitId = bill?.visit_id || bill?.id
  if (!visitId) {
    toast.error('Identifier kunjungan (visit_id) tagihan tidak ditemukan.')
    return
  }
  router.push({ name: 'clinical.billing-order', params: { id: visitId } })
}

function handlePreviewBill(bill) {
  activeBill.value = bill
  isDetailModalOpen.value = true
}

function handleCallPatient(bill) {
  toast.success(`Memanggil antrean ${bill.queue_number || bill.visit_number} (${bill.patient_name}) ke loket Billing.`)
}

async function handleOpenInvoiceModal() {
  if (!activeBill.value) return
  isDetailModalOpen.value = false
  isReceiptModalOpen.value = true
  receiptLoading.value = true
  receiptError.value = ''
  receiptDoc.value = null
  const res = await fetchInvoiceDocument(activeBill.value.visit_id || activeBill.value.id)
  receiptLoading.value = false
  if (!res.success) {
    receiptError.value = res.message
    return
  }
  receiptDoc.value = res.data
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
  toast.success(res.message)
  await fetchBillings()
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
  toast.success(res.message)
  await fetchBillings()
}
</script>

<template>
  <div class="flex min-w-0 flex-col gap-5">
    <BasePageHeader
      title="Billing Pasien"
      description="Kelola pembentukan tagihan, koreksi, konfirmasi komponen, pembayaran, dan riwayat kasir rawat jalan."
      :breadcrumbs="['Pelayanan Klinis', 'Billing Rawat Jalan']"
    >
      <template #actions>
        <BaseButton variant="secondary" @click="isHistoryModalOpen = true">
          <History class="size-4" aria-hidden="true" />
          <span>Riwayat Pembayaran</span>
        </BaseButton>
        <BaseButton variant="secondary" @click="handleExportCsv">
          <Download class="size-4" aria-hidden="true" />
          <span>Ekspor CSV</span>
        </BaseButton>
      </template>
    </BasePageHeader>

    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-line bg-canvas px-4 py-2.5 text-xs text-fg-muted">
      <span>
        Integrasi host eksternal (<strong>Bridging BPJS E-Klaim</strong>, <strong>Settlement Mesin EDC/QRIS</strong>, dan <strong>Closing/Serah Terima Shift</strong>) belum diaktifkan pada tahap ini.
      </span>
    </div>

    <BillingDailyListCard
      :records="items"
      :meta="meta"
      :search="filters.search"
      :filters="filters"
      :polyclinics="polyclinics"
      :sort-key="sort.key"
      :sort-direction="sort.direction"
      :page-verified-subtotal="pageVerifiedSubtotal"
      :page-remaining-balance="pageRemainingBalance"
      :loading="loading"
      :error="loadError"
      @update:search="filters.search = $event"
      @update-filter="handleUpdateFilter"
      @update:per-page="setPerPage"
      @page-change="setPage"
      @sort="setSort"
      @search="handleSearch"
      @reset="handleReset"
      @retry="fetchBillings"
      @open-bill="handleOpenBill"
      @preview-bill="handlePreviewBill"
      @call-patient="handleCallPatient"
    />

    <BillingDetailModal
      :is-open="isDetailModalOpen"
      :bill="activeBill"
      :payment-enabled="paymentEnabled"
      @close="isDetailModalOpen = false"
      @open-order="(b) => { isDetailModalOpen = false; handleOpenBill(b) }"
      @open-payment="() => { isDetailModalOpen = false; isPaymentModalOpen = true }"
      @open-verify="() => { isDetailModalOpen = false; isVerifyModalOpen = true }"
      @open-receipt="handleOpenInvoiceModal"
    />

    <BillingPaymentModal
      :is-open="isPaymentModalOpen"
      :bill="activeBill"
      :payment-enabled="paymentEnabled"
      :submitting="mutating"
      @close="isPaymentModalOpen = false"
      @confirm="handleConfirmPayment"
    />

    <BillingVerifyModal
      :is-open="isVerifyModalOpen"
      :bill="activeBill"
      :payment-enabled="paymentEnabled"
      :submitting="mutating"
      @close="isVerifyModalOpen = false"
      @confirm="handleConfirmVerify"
    />

    <BillingReceiptModal
      :is-open="isReceiptModalOpen"
      :document-data="receiptDoc"
      :bill="activeBill"
      :loading="receiptLoading"
      :error="receiptError"
      @close="isReceiptModalOpen = false"
    />

    <BillingHistoryModal
      :is-open="isHistoryModalOpen"
      :fetch-history-fn="fetchHistory"
      @close="isHistoryModalOpen = false"
      @open-visit="(vid) => { isHistoryModalOpen = false; router.push({ name: 'clinical.billing-order', params: { id: vid } }) }"
    />
  </div>
</template>
