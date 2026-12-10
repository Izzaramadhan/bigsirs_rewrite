<script setup>
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BasePageHeader from '@/components/ui/BasePageHeader.vue'
import { useToast } from '@/composables/core/useToast'
import { useBilling } from '@/composables/useBilling'
import { BILLING_READ_ONLY_MESSAGE } from '@/composables/billing/billing.helpers'
import BillingDailyListCard from './components/BillingDailyListCard.vue'
import BillingDetailModal from './components/BillingDetailModal.vue'
import BillingPaymentModal from './components/BillingPaymentModal.vue'
import BillingVerifyModal from './components/BillingVerifyModal.vue'
import BillingReceiptModal from './components/BillingReceiptModal.vue'

const router = useRouter()
const toast = useToast()

const {
  items,
  meta,
  filters,
  sort,
  loading,
  loadError,
  polyclinics,
  readOnlyMode,
  paymentEnabled,
  pageVerifiedSubtotal,
  pageRemainingBalance,
  loadPolyclinics,
  fetchBillings,
  applyFilters,
  resetFilters,
  setSort,
  setPage,
  setPerPage,
  processPayment,
  verifyBill,
} = useBilling()

const activeBill = ref(null)
const isDetailModalOpen = ref(false)
const isPaymentModalOpen = ref(false)
const isVerifyModalOpen = ref(false)
const isReceiptModalOpen = ref(false)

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

function handleConfirmReadOnlyBlocked(actionType) {
  const res = actionType === 'verify' ? verifyBill(activeBill.value?.id) : processPayment(activeBill.value?.id)
  isPaymentModalOpen.value = false
  isVerifyModalOpen.value = false
  toast.error(res.message || BILLING_READ_ONLY_MESSAGE)
}
</script>

<template>
  <div class="flex min-w-0 flex-col gap-5">
    <BasePageHeader
      title="Billing Pasien"
      description="Lihat tagihan kunjungan, status layanan, dan sisa tagihan pasien rawat jalan."
      :breadcrumbs="['Pelayanan Klinis', 'Billing Rawat Jalan']"
    />

    <BaseAlert v-if="readOnlyMode" tone="info">
      <strong>Mode Baca Saja.</strong> Pembayaran, perubahan diskon, dan verifikasi klaim belum tersedia.
    </BaseAlert>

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
      @open-payment="() => { isDetailModalOpen = false; isPaymentModalOpen = true }"
      @open-verify="() => { isDetailModalOpen = false; isVerifyModalOpen = true }"
      @open-receipt="() => { isDetailModalOpen = false; isReceiptModalOpen = true }"
    />

    <BillingPaymentModal
      :is-open="isPaymentModalOpen"
      :bill="activeBill"
      :payment-enabled="paymentEnabled"
      @close="isPaymentModalOpen = false"
      @confirm="handleConfirmReadOnlyBlocked('payment')"
    />

    <BillingVerifyModal
      :is-open="isVerifyModalOpen"
      :bill="activeBill"
      :payment-enabled="paymentEnabled"
      @close="isVerifyModalOpen = false"
      @confirm="handleConfirmReadOnlyBlocked('verify')"
    />

    <BillingReceiptModal
      :is-open="isReceiptModalOpen"
      :bill="activeBill"
      @close="isReceiptModalOpen = false"
      @print="() => { isReceiptModalOpen = false; toast.success('Pratinjau tagihan read-only disiapkan.') }"
    />
  </div>
</template>
