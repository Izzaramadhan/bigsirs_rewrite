<script setup>
import { nextTick, onMounted, onScopeDispose, ref } from 'vue'
import { useRouter } from 'vue-router'
import BasePageHeader from '@/components/ui/BasePageHeader.vue'
import { useToast } from '@/composables/core/useToast'
import { isAbortOrCancelError } from '@/composables/registration/patient.helpers'
import {
  classifyPharmacyDispensingError,
  normalizeDispensingStaffOptions,
  normalizePharmacyDispensingDetail,
} from '@/composables/pharmacy/pharmacy.helpers'
import { findPharmacyOrderById } from '@/composables/pharmacy/pharmacy.store'
import { usePharmacy } from '@/composables/usePharmacy'
import { pharmacyService } from '@/services/pharmacy/pharmacy.service'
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
  patchOrderDispensingFromServer,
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
const dispenseStaffList = ref([])
const dispenseLoading = ref(false)
const dispenseLoadError = ref('')
const previewActionType = ref('')
const previewActionLabel = ref('')
const isPreviewModalOpen = ref(false)
const isDispenseModalOpen = ref(false)
const lastTriggerElement = ref(null)
const listCardRef = ref(null)

let dispenseRequestSeq = 0
let dispenseAbortController = null

onScopeDispose(() => {
  if (dispenseAbortController) {
    dispenseAbortController.abort()
    dispenseAbortController = null
  }
})

onMounted(() => {
  if (!isSimulationMode.value) {
    loadPolyclinics()
  }
  loadOrders()
})

function handleUpdateFilter({ key, value }) {
  updateDraftFilter(key, value)
}

async function fetchDispensingContext(order) {
  if (!order) return

  if (dispenseAbortController) {
    dispenseAbortController.abort()
  }
  const controller = new AbortController()
  dispenseAbortController = controller
  const seq = ++dispenseRequestSeq

  dispenseLoading.value = true
  dispenseLoadError.value = ''

  try {
    const [detailRes, staffRes] = await Promise.all([
      pharmacyService.getDispensing(order.id, { signal: controller.signal }),
      pharmacyService.getDispensingStaff({ per_page: 100 }, { signal: controller.signal }),
    ])

    if (seq !== dispenseRequestSeq || !isDispenseModalOpen.value) {
      return
    }

    selectedOrder.value = normalizePharmacyDispensingDetail(detailRes, order)
    dispenseStaffList.value = normalizeDispensingStaffOptions(staffRes)
    dispenseLoadError.value = ''
  } catch (err) {
    if (isAbortOrCancelError(err) || seq !== dispenseRequestSeq) {
      return
    }
    dispenseStaffList.value = []
    dispenseLoadError.value = classifyPharmacyDispensingError(err, order).message
  } finally {
    if (seq === dispenseRequestSeq) {
      dispenseLoading.value = false
    }
    if (dispenseAbortController === controller) {
      dispenseAbortController = null
    }
  }
}

async function saveDispenseViaApi(orderId, staffId, meta = {}) {
  try {
    const res = await pharmacyService.dispenseOrder(orderId, {
      staff_id: Number(staffId),
      idempotency_key: meta.idempotencyKey || null,
      expected_version: meta.expectedVersion ?? selectedOrder.value?.version ?? null,
    })

    return {
      ok: true,
      order: normalizePharmacyDispensingDetail(res, selectedOrder.value),
    }
  } catch (err) {
    const classified = classifyPharmacyDispensingError(err, selectedOrder.value)

    if (classified.isConflict) {
      let latestOrder = classified.latestOrder
      if (!latestOrder) {
        try {
          const freshRes = await pharmacyService.getDispensing(orderId)
          latestOrder = normalizePharmacyDispensingDetail(freshRes, selectedOrder.value)
        } catch {
          latestOrder = null
        }
      }

      if (latestOrder) {
        patchOrderDispensingFromServer(latestOrder)
      }

      return {
        ok: false,
        conflict: true,
        alreadyDispensed: latestOrder?.dispensingStatus === 'Sudah diserahkan' || classified.alreadyDispensed,
        latestOrder,
        error: classified.message,
      }
    }

    return {
      ok: false,
      isNetworkError: classified.isNetworkError,
      fieldError: classified.fieldError,
      error: classified.message,
    }
  }
}

function handleSelectAction({ actionType, order, triggerEl }) {
  if (actionType === 'examine' || actionType === 'detail') {
    router.push({
      name: 'clinical.pharmacy-examination',
      params: { orderId: String(order.id) },
    })
    return
  }

  const isApiOrder = order?.source === 'api' || !isSimulationMode.value

  if (actionType === 'dispense') {
    lastTriggerElement.value = triggerEl || document.activeElement || null
    isPreviewModalOpen.value = false
    previewActionType.value = ''
    previewActionLabel.value = ''

    if (isApiOrder) {
      selectedOrder.value = { ...order }
      dispenseStaffList.value = []
      isDispenseModalOpen.value = true
      fetchDispensingContext(order)
      return
    }

    const latestOrder = findPharmacyOrderById(order.id) || order
    selectedOrder.value = latestOrder
    dispenseLoading.value = false
    dispenseLoadError.value = ''
    isDispenseModalOpen.value = true
    return
  }

  if (isApiOrder) {
    selectedOrder.value = order
    lastTriggerElement.value = triggerEl || document.activeElement || null
    isDispenseModalOpen.value = false
    previewActionType.value = 'unlinked'
    previewActionLabel.value = ACTION_LABELS[actionType] || ''
    isPreviewModalOpen.value = true
    return
  }

  const latestOrder = findPharmacyOrderById(order.id) || order
  selectedOrder.value = latestOrder
  lastTriggerElement.value = triggerEl || document.activeElement || null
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
  dispenseRequestSeq++
  if (dispenseAbortController) {
    dispenseAbortController.abort()
    dispenseAbortController = null
  }
  dispenseLoading.value = false
  dispenseLoadError.value = ''
  isDispenseModalOpen.value = false
  restoreTriggerFocus()
}

async function handleDispenseSaved(savedOrder) {
  const isApiOrder = savedOrder?.source === 'api' || !isSimulationMode.value
  isDispenseModalOpen.value = false

  if (isApiOrder) {
    patchOrderDispensingFromServer(savedOrder)
    toast.success('Penyerahan obat berhasil dicatat.')
    const listResult = await loadOrders({ preserveRowsOnError: true })
    if (listResult && listResult.ok === false && !listResult.cancelled) {
      toast.error(
        'Penyerahan obat berhasil dicatat, namun daftar gagal diperbarui. Silakan muat ulang antrean.',
        'Peringatan Muat Ulang',
      )
    }
    restoreTriggerFocus()
    return
  }

  toast.success('Penyerahan obat tersimpan di simulasi.')
  restoreTriggerFocus()
}

function handleRefreshDispensedOrder(latestOrder) {
  selectedOrder.value = latestOrder
}

function handleRetryOrCheckLatestDispense() {
  if (selectedOrder.value) {
    fetchDispensingContext(selectedOrder.value)
  }
}
</script>

<template>
  <div class="flex min-w-0 flex-col gap-4">
    <BasePageHeader
      title="Farmasi Pasien (Resep)"
      description="Kelola dan pantau antrean resep pasien dari seluruh poliklinik."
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
      :mode="isSimulationMode ? 'mock' : 'api'"
      :order="selectedOrder"
      :staff-list="isSimulationMode ? undefined : dispenseStaffList"
      :loading="dispenseLoading"
      :load-error="dispenseLoadError"
      :save-handler="isSimulationMode ? undefined : saveDispenseViaApi"
      @close="closeDispenseModal"
      @saved="handleDispenseSaved"
      @refresh-order="handleRefreshDispensedOrder"
      @retry-load="handleRetryOrCheckLatestDispense"
      @check-latest="handleRetryOrCheckLatestDispense"
    />
  </div>
</template>
