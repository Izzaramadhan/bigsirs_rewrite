<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { AlertCircle, ArrowLeft, RefreshCw, UserRound, Volume2 } from 'lucide-vue-next'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseEmptyState from '@/components/ui/BaseEmptyState.vue'
import BasePageHeader from '@/components/ui/BasePageHeader.vue'
import { useToast } from '@/composables/core/useToast'
import { useBilling } from '@/composables/useBilling'
import {
  BILLING_ORDER_TABS,
  BILLING_READ_ONLY_MESSAGE,
  formatRupiah,
  getBillingBadgeClass,
  getBillingPaymentTone,
} from '@/composables/billing/billing.helpers'
import BillingOrdersTab from './components/BillingOrdersTab.vue'
import BillingOrderCategoryTab from './components/BillingOrderCategoryTab.vue'
import BillingReceiptModal from './components/BillingReceiptModal.vue'
import BillingVerifyModal from './components/BillingVerifyModal.vue'

const route = useRoute()
const router = useRouter()
const toast = useToast()

const { fetchBillingDetail, verifyBill, processPayment } = useBilling()

const activeTab = ref('orders')
const activeBill = ref(null)
const orderList = ref([])
const isLoading = ref(false)
const loadError = ref('')
const loadStatus = ref(null)
const isReceiptModalOpen = ref(false)
const isVerifyModalOpen = ref(false)
let latestLoadSeq = 0

const activeCategoryTabConfig = computed(() =>
  BILLING_ORDER_TABS.find((t) => t.key === activeTab.value && Array.isArray(t.jenisMatch)) || null,
)

const serverSummary = computed(() => ({
  verified_subtotal: activeBill.value?.verified_subtotal ?? activeBill.value?.total_amount ?? 0,
  recorded_discount: activeBill.value?.recorded_discount ?? 0,
  paid_amount: activeBill.value?.paid_amount ?? 0,
  remaining_balance: activeBill.value?.remaining_balance ?? 0,
  unpriced_item_count: activeBill.value?.unpriced_item_count ?? 0,
}))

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

  activeBill.value = { ...res.data }
  orderList.value = Array.isArray(res.data.items) ? res.data.items.map((item) => ({ ...item })) : []
}

onMounted(loadBillData)
watch(() => route?.params?.id, loadBillData)

function handleReadOnlyAction(type) {
  const res = type === 'verify' ? verifyBill(activeBill.value?.id) : processPayment(activeBill.value?.id)
  isVerifyModalOpen.value = false
  toast.error(res.message || BILLING_READ_ONLY_MESSAGE)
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
      title="Billing Order"
      description="Rincian tagihan terverifikasi per kunjungan pasien (mode baca saja)."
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
              </div>
              <p class="text-xs text-fg-muted">
                {{ activeBill.polyclinic }} &bull; Antrean {{ activeBill.queue_number }} &bull;
                {{ activeBill.guarantor_type }} ({{ activeBill.guarantor_detail }})
              </p>
              <p class="text-xs text-fg-muted">
                DPJP: {{ activeBill.doctor }} &bull; Subtotal Terverifikasi Server:
                <strong class="font-mono text-fg">{{ formatRupiah(serverSummary.verified_subtotal) }}</strong>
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
            :orders="orderList"
            :server-summary="serverSummary"
            :read-only-mode="activeBill.read_only_mode"
            :payment-enabled="activeBill.payment_enabled"
            @print-order="isReceiptModalOpen = true"
            @open-verify="isVerifyModalOpen = true"
            @submit-payment="handleReadOnlyAction('payment')"
            @cancel="router.push({ name: 'clinical.billing' })"
          />

          <BillingOrderCategoryTab
            v-else-if="activeCategoryTabConfig"
            :key="activeCategoryTabConfig.key"
            :title="activeCategoryTabConfig.label"
            :jenis-match="activeCategoryTabConfig.jenisMatch"
            :orders="orderList"
            :read-only-mode="activeBill.read_only_mode"
          />
        </div>
      </section>
    </template>

    <BillingReceiptModal
      :is-open="isReceiptModalOpen"
      :bill="activeBill"
      @close="isReceiptModalOpen = false"
      @print="() => { isReceiptModalOpen = false; toast.success('Pratinjau tagihan read-only disiapkan untuk cetak.') }"
    />

    <BillingVerifyModal
      :is-open="isVerifyModalOpen"
      :bill="activeBill"
      :payment-enabled="Boolean(activeBill?.payment_enabled)"
      @close="isVerifyModalOpen = false"
      @confirm="handleReadOnlyAction('verify')"
    />
  </div>
</template>
