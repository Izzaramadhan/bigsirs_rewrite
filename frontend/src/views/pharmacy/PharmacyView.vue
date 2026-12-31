<script setup>
import { nextTick, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import BasePageHeader from '@/components/ui/BasePageHeader.vue'
import { usePharmacy } from '@/composables/usePharmacy'
import PharmacyActionPreviewModal from './components/PharmacyActionPreviewModal.vue'
import PharmacyListCard from './components/PharmacyListCard.vue'
import PharmacyOrderDetailModal from './components/PharmacyOrderDetailModal.vue'

const router = useRouter()

const {
  loading,
  error,
  dateRangeError,
  draftFilters,
  sort,
  clinicOptions,
  isTodayPeriodApplied,
  panelTitle,
  hasSearchCriteria,
  paginatedOrders,
  meta,
  loadOrders,
  updateDraftFilter,
  applyFilters,
  resetFilters,
  setSort,
  setPage,
  setPerPage,
  retry,
} = usePharmacy()

const selectedOrder = ref(null)
const isDetailModalOpen = ref(false)
const previewActionType = ref('')
const isPreviewModalOpen = ref(false)
const lastTriggerElement = ref(null)

onMounted(() => {
  loadOrders()
})

function handleUpdateFilter({ key, value }) {
  updateDraftFilter(key, value)
}

function handleSelectAction({ actionType, order, triggerEl }) {
  if (actionType === 'examine') {
    router.push({
      name: 'clinical.pharmacy-examination',
      params: { orderId: String(order.id) },
    })
    return
  }

  selectedOrder.value = order
  lastTriggerElement.value = triggerEl || document.activeElement || null

  if (actionType === 'detail') {
    isPreviewModalOpen.value = false
    isDetailModalOpen.value = true
    return
  }

  isDetailModalOpen.value = false
  previewActionType.value = actionType
  isPreviewModalOpen.value = true
}

function restoreTriggerFocus() {
  const trigger = lastTriggerElement.value
  lastTriggerElement.value = null
  nextTick(() => {
    trigger?.focus?.()
  })
}

function closeDetailModal() {
  isDetailModalOpen.value = false
  restoreTriggerFocus()
}

function closePreviewModal() {
  isPreviewModalOpen.value = false
  previewActionType.value = ''
  restoreTriggerFocus()
}
</script>

<template>
  <div class="flex min-w-0 flex-col gap-5">
    <BasePageHeader
      title="Farmasi Pasien (Resep)"
      description="Antrean resep pasien rawat jalan tahap awal (pratinjau berbasis data simulasi)."
      :breadcrumbs="['Pelayanan Klinis', 'Farmasi Pasien (Resep)']"
    />

    <PharmacyListCard
      :panel-title="panelTitle"
      :orders="paginatedOrders"
      :meta="meta"
      :filters="draftFilters"
      :clinics="clinicOptions"
      :date-range-error="dateRangeError"
      :has-search-criteria="hasSearchCriteria"
      :is-today-period="isTodayPeriodApplied"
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

    <PharmacyOrderDetailModal
      :open="isDetailModalOpen"
      :order="selectedOrder"
      @close="closeDetailModal"
    />

    <PharmacyActionPreviewModal
      :open="isPreviewModalOpen"
      :action-type="previewActionType"
      :order="selectedOrder"
      @close="closePreviewModal"
    />
  </div>
</template>
