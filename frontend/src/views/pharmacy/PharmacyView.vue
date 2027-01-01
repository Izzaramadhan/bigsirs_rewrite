<script setup>
import { nextTick, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import BasePageHeader from '@/components/ui/BasePageHeader.vue'
import { useToast } from '@/composables/core/useToast'
import { findPharmacyOrderById } from '@/composables/pharmacy/pharmacy.store'
import { usePharmacy } from '@/composables/usePharmacy'
import PharmacyActionPreviewModal from './components/PharmacyActionPreviewModal.vue'
import PharmacyDispenseModal from './components/PharmacyDispenseModal.vue'
import PharmacyListCard from './components/PharmacyListCard.vue'

const props = defineProps({
  mode: {
    type: String,
    default: 'api',
    validator: (value) => ['api', 'mock'].includes(value),
  },
})

const router = useRouter()
const toast = useToast()

const {
  loading,
  error,
  dateRangeError,
  draftFilters,
  sort,
  clinicOptions,
  isSimulationMode,
  isTodayPeriodApplied,
  panelTitle,
  hasSearchCriteria,
  paginatedOrders,
  meta,
  loadPolyclinics,
  loadOrders,
  updateDraftFilter,
  applyFilters,
  resetFilters,
  setSort,
  setPage,
  setPerPage,
  retry,
} = usePharmacy({ mode: props.mode })

const ACTION_LABELS = {
  examine: 'Lakukan Pemeriksaan',
  detail: 'Detail Pemeriksaan',
  call_queue: 'Panggil Antrian Pasien',
  dispense: 'Penyerahan Obat',
  cancel_complete: 'Batal Selesai Farmasi',
}

const selectedOrder = ref(null)
const previewActionType = ref('')
const previewActionLabel = ref('')
const isPreviewModalOpen = ref(false)
const isDispenseModalOpen = ref(false)
const lastTriggerElement = ref(null)
const listCardRef = ref(null)

onMounted(() => {
  if (!isSimulationMode.value) {
    loadPolyclinics()
  }
  loadOrders()
})

function handleUpdateFilter({ key, value }) {
  updateDraftFilter(key, value)
}

function handleSelectAction({ actionType, order, triggerEl }) {
  const isApiOrder = order?.source === 'api' || !isSimulationMode.value
  if (isApiOrder) {
    selectedOrder.value = order
    lastTriggerElement.value = triggerEl || document.activeElement || null
    isDispenseModalOpen.value = false
    previewActionType.value = 'unlinked'
    previewActionLabel.value = ACTION_LABELS[actionType] || ''
    isPreviewModalOpen.value = true
    return
  }

  if (actionType === 'examine' || actionType === 'detail') {
    router.push({
      name: 'clinical.pharmacy-examination',
      params: { orderId: String(order.id) },
    })
    return
  }

  const latestOrder = findPharmacyOrderById(order.id) || order
  selectedOrder.value = latestOrder
  lastTriggerElement.value = triggerEl || document.activeElement || null

  if (actionType === 'dispense') {
    isPreviewModalOpen.value = false
    previewActionType.value = ''
    previewActionLabel.value = ''
    isDispenseModalOpen.value = true
    return
  }

  isDispenseModalOpen.value = false
  previewActionType.value = actionType
  previewActionLabel.value = ACTION_LABELS[actionType] || ''
  isPreviewModalOpen.value = true
}

function restoreTriggerFocus() {
  const trigger = lastTriggerElement.value
  lastTriggerElement.value = null
  nextTick(() => {
    if (trigger && trigger.isConnected && typeof trigger.focus === 'function') {
      trigger.focus()
      return
    }
    listCardRef.value?.focusListArea?.()
  })
}

function closePreviewModal() {
  isPreviewModalOpen.value = false
  previewActionType.value = ''
  previewActionLabel.value = ''
  restoreTriggerFocus()
}

function closeDispenseModal() {
  isDispenseModalOpen.value = false
  restoreTriggerFocus()
}

function handleDispenseSaved() {
  isDispenseModalOpen.value = false
  toast.success('Penyerahan obat tersimpan di simulasi.')
  restoreTriggerFocus()
}

function handleRefreshDispensedOrder(latestOrder) {
  selectedOrder.value = latestOrder
}
</script>

<template>
  <div class="flex min-w-0 flex-col gap-5">
    <BasePageHeader
      title="Farmasi Pasien (Resep)"
      :description="
        isSimulationMode
          ? 'Antrean resep pasien rawat jalan tahap awal (pratinjau berbasis data simulasi).'
          : 'Antrean resep pasien rawat jalan untuk verifikasi, penyiapan, dan penyerahan obat farmasi.'
      "
      :breadcrumbs="['Pelayanan Klinis', 'Farmasi Pasien (Resep)']"
    />

    <PharmacyListCard
      ref="listCardRef"
      :panel-title="panelTitle"
      :orders="paginatedOrders"
      :meta="meta"
      :filters="draftFilters"
      :clinics="clinicOptions"
      :date-range-error="dateRangeError"
      :has-search-criteria="hasSearchCriteria"
      :is-today-period="isTodayPeriodApplied"
      :show-simulation-badge="isSimulationMode"
      :sort-key="sort.key"
      :sort-direction="sort.direction"
      :loading="loading"
      :error="error"
      @update-filter="handleUpdateFilter"
      @update:per-page="setPerPage"
      @page-change="setPage"
      @sort="setSort"
      @search="applyFilters"
      @reset="resetFilters"
      @retry="retry"
      @select-action="handleSelectAction"
    />

    <PharmacyActionPreviewModal
      :open="isPreviewModalOpen"
      :action-type="previewActionType"
      :action-label="previewActionLabel"
      :order="selectedOrder"
      @close="closePreviewModal"
    />

    <PharmacyDispenseModal
      :open="isDispenseModalOpen"
      :order="selectedOrder"
      @close="closeDispenseModal"
      @saved="handleDispenseSaved"
      @refresh-order="handleRefreshDispensedOrder"
    />
  </div>
</template>
