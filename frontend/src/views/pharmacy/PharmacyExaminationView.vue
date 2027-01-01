<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { onBeforeRouteLeave, useRoute, useRouter } from 'vue-router'
import {
  AlertTriangle,
  ArrowLeft,
  CheckCircle2,
  ChevronDown,
  ChevronUp,
  FileText,
  FlaskConical,
  History,
  Info,
  Package,
  Plus,
  Save,
  ShieldCheck,
  Trash2,
  UserRound,
} from 'lucide-vue-next'
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseConfirmDialog from '@/components/ui/BaseConfirmDialog.vue'
import BaseEmptyState from '@/components/ui/BaseEmptyState.vue'
import BaseField from '@/components/ui/BaseField.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import BasePageHeader from '@/components/ui/BasePageHeader.vue'
import BaseSearchInput from '@/components/ui/BaseSearchInput.vue'
import BaseTextarea from '@/components/ui/BaseTextarea.vue'
import { fieldControlClass } from '@/components/ui/fieldControlClass'
import { useToast } from '@/composables/core/useToast'
import {
  computeItemSubtotal,
  formatIndonesianDateLong,
  formatOrderDateTime,
  getPharmacyBadgeClass,
  getPharmacyStatusTone,
  PHARMACY_DOCUMENT_GROUPS,
  PHARMACY_STATUS,
  resolveCompoundPriceFromIngredients,
  resolveItemSubtotal,
} from '@/composables/pharmacy/pharmacy.helpers'
import { usePharmacyExamination } from '@/composables/usePharmacyExamination'
import { formatRupiah } from '@/utils/billingFormatters'
import PharmacyDocumentPreviewModal from './components/PharmacyDocumentPreviewModal.vue'
import PharmacySearchableSelect from './components/PharmacySearchableSelect.vue'

const props = defineProps({
  mode: {
    type: String,
    default: 'api',
    validator: (value) => ['api', 'mock'].includes(value),
  },
})

const route = useRoute()
const router = useRouter()
const toast = useToast()

const {
  loading,
  notFound,
  loadError,
  lookupsError,
  saving,
  saveError,
  conflictError,
  sourceOrder,
  draft,
  fieldErrors,
  rowErrors,
  isSimulationMode,
  isReadOnly,
  canEditDoctor,
  isDirty,
  warehouses,
  staff,
  signaOptions,
  usageRuleOptions,
  searchQuery,
  searchWarehouseId,
  searchUnit,
  pendingMedicineStockId,
  pendingMedicine,
  catalogLoading,
  filteredCatalogMedicines,
  availableUnitsForSearch,
  selectedItemIds,
  allItemsSelected,
  someItemsSelected,
  groupedItems,
  historyItems,
  historyLoading,
  historyError,
  historyLoaded,
  historyMeta,
  loadHistory,
  racikanForm,
  editingCompoundId,
  selectedCompound,
  racikanSearchQuery,
  racikanWarehouseId,
  racikanCatalogLoading,
  filteredRacikanMedicines,
  racikanComputedPrice,
  grandTotal,
  isTotalCalculable,
  totalActiveCount,
  loadOrder,
  reloadLatestOrder,
  setDoctorById,
  setPharmacistById,
  setAssistantPharmacistById,
  setSearchWarehouse,
  selectSearchMedicine,
  addSelectedMedicine,
  updateItemQuantity,
  removeItem,
  toggleSelectAll,
  toggleSelectItem,
  addRacikanIngredient,
  updateIngredientQuantity,
  removeRacikanIngredient,
  startEditCompound,
  cancelEditCompound,
  submitRacikanForm,
  removeCompound,
  selectCompoundForPreview,
  saveDraft,
  prepareComplete,
  confirmComplete,
} = usePharmacyExamination({ mode: props.mode })

const orderIdParam = computed(() => String(route.params.orderId || '').trim())
const isHistoryOpen = ref(false)
const expandedCompoundIds = ref([])

// Modals state
const deleteItemTarget = ref(null)
const deleteCompoundTarget = ref(null)
const completeConfirmSummary = ref(null)
const leaveConfirmOpen = ref(false)
const pendingRouteTarget = ref(null)
const allowLeaveOnce = ref(false)
const activeDocumentTitle = ref('')

// Dropdown hasil pencarian obat
const isCatalogListVisible = ref(false)
const isRacikanCatalogVisible = ref(false)

watch(
  orderIdParam,
  (nextId) => {
    if (nextId) {
      isHistoryOpen.value = false
      expandedCompoundIds.value = []
      isCatalogListVisible.value = false
      isRacikanCatalogVisible.value = false
      activeDocumentTitle.value = ''
      deleteItemTarget.value = null
      deleteCompoundTarget.value = null
      completeConfirmSummary.value = null
      leaveConfirmOpen.value = false
      pendingRouteTarget.value = null
      loadOrder(nextId)
    }
  },
  { immediate: true },
)

function handleBeforeUnload(event) {
  if (isDirty.value && !isReadOnly.value && !allowLeaveOnce.value) {
    event.preventDefault()
    event.returnValue = ''
  }
}

onMounted(() => {
  window.addEventListener('beforeunload', handleBeforeUnload)
})

onBeforeUnmount(() => {
  window.removeEventListener('beforeunload', handleBeforeUnload)
})

onBeforeRouteLeave((to) => {
  if (allowLeaveOnce.value || isReadOnly.value || !isDirty.value) {
    allowLeaveOnce.value = false
    return true
  }
  pendingRouteTarget.value = to.fullPath
  leaveConfirmOpen.value = true
  return false
})

const doctorOptions = computed(() => {
  const base = staff.value.doctors.map((doc) => ({
    id: doc.id,
    name: doc.name,
    sublabel: doc.specialization,
  }))
  const hasMatch = base.some((d) => String(d.id) === String(draft.doctorId))
  if (draft.doctor && !hasMatch) {
    base.unshift({
      id: draft.doctorId || '__historical_doctor__',
      name: draft.doctor,
      sublabel: isSimulationMode.value ? 'Data historis order' : 'Dokter pengirim order',
    })
  }
  return base
})

const doctorSelectValue = computed(() => {
  if (draft.doctorId) return draft.doctorId
  return draft.doctor ? '__historical_doctor__' : ''
})

const pharmacistOptions = computed(() => {
  const base = staff.value.pharmacists.map((p) => ({
    id: p.id,
    name: p.name,
    sublabel: p.license,
  }))
  const hasMatch = base.some((p) => String(p.id) === String(draft.pharmacistId))
  if (draft.pharmacistName && !hasMatch) {
    base.unshift({
      id: draft.pharmacistId || '__historical_pharmacist__',
      name: draft.pharmacistName,
      sublabel: 'Data historis order',
    })
  }
  return base
})

const pharmacistSelectValue = computed(() => {
  if (draft.pharmacistId) return draft.pharmacistId
  return draft.pharmacistName ? '__historical_pharmacist__' : ''
})

const assistantPharmacistOptions = computed(() => {
  const base = staff.value.assistantPharmacists.map((a) => ({
    id: a.id,
    name: a.name,
    sublabel: a.license,
  }))
  const hasMatch = base.some((a) => String(a.id) === String(draft.assistantPharmacistId))
  if (draft.assistantPharmacistName && !hasMatch) {
    base.unshift({
      id: draft.assistantPharmacistId || '__historical_assistant__',
      name: draft.assistantPharmacistName,
      sublabel: 'Data historis order',
    })
  }
  return base
})

const assistantSelectValue = computed(() => {
  if (draft.assistantPharmacistId) return draft.assistantPharmacistId
  return draft.assistantPharmacistName ? '__historical_assistant__' : ''
})

const formattedTtl = computed(() => {
  if (!sourceOrder.value) return '—'
  const { birthPlace, birthDate } = sourceOrder.value
  if (!birthPlace && !birthDate) return '—'
  const formattedDate = birthDate ? formatIndonesianDateLong(birthDate) : ''
  if (birthPlace && formattedDate && formattedDate !== '—') {
    return `${birthPlace}, ${formattedDate}`
  }
  return birthPlace || formattedDate || '—'
})

const formattedGuarantor = computed(() => {
  if (!sourceOrder.value) return '—'
  const guarantor = String(sourceOrder.value.guarantor || '').trim()
  const memberNumber = String(sourceOrder.value.memberNumber || '').trim()
  if (!guarantor && !memberNumber) return '—'
  if (guarantor && memberNumber) return `${guarantor} (${memberNumber})`
  return guarantor || memberNumber
})

const allergyPanelConfig = computed(() => {
  const status = sourceOrder.value?.allergyStatus || 'unknown'
  const text = String(sourceOrder.value?.allergyText || '').trim()
  if (status === 'recorded' && text) {
    return {
      variant: 'recorded',
      containerClass: 'border-danger/35 bg-danger-subtle text-danger-strong',
      text,
    }
  }
  if (status === 'none') {
    return {
      variant: 'none',
      containerClass: 'border-line bg-canvas text-danger-strong',
      text: 'TIDAK ADA',
    }
  }
  return {
    variant: 'unknown',
    containerClass: 'border-warning/35 bg-warning-subtle text-warning-strong',
    text: 'DATA ALERGI BELUM TERSEDIA',
  }
})

const visibleCatalogResults = computed(() => {
  if (!searchQuery.value.trim() && !isCatalogListVisible.value) return []
  return filteredCatalogMedicines.value.slice(0, 8)
})

const visibleRacikanResults = computed(() => {
  if (!racikanSearchQuery.value.trim() && !isRacikanCatalogVisible.value) return []
  return filteredRacikanMedicines.value.slice(0, 8)
})

function mergedRowSignaOptions(currentSigna) {
  const base = Array.isArray(signaOptions.value) ? signaOptions.value : []
  const value = String(currentSigna || '').trim()
  if (!value || base.includes(value)) return base
  return [value, ...base]
}

function toggleHistoryPanel() {
  if (isHistoryOpen.value) {
    isHistoryOpen.value = false
    return
  }
  isHistoryOpen.value = true
  if (!historyLoaded.value) {
    loadHistory(1)
  }
}

function handlePickCatalogMedicine(medicine) {
  selectSearchMedicine(medicine)
  isCatalogListVisible.value = false
}

function handleAddSingleMedicine() {
  addSelectedMedicine()
  isCatalogListVisible.value = false
}

function handleAddRacikanIngredient(medicine) {
  addRacikanIngredient(medicine)
  isRacikanCatalogVisible.value = false
}

function toggleCompoundDetail(compoundId) {
  selectCompoundForPreview(compoundId)
  if (expandedCompoundIds.value.includes(compoundId)) {
    expandedCompoundIds.value = expandedCompoundIds.value.filter((id) => id !== compoundId)
  } else {
    expandedCompoundIds.value = [...expandedCompoundIds.value, compoundId]
  }
}

function formatReadOnlyCompoundPrice(compound) {
  if (!compound) return 'Rp 0'
  if (
    compound.totalPrice !== undefined &&
    compound.totalPrice !== null &&
    compound.totalPrice !== '' &&
    Number.isFinite(Number(compound.totalPrice))
  ) {
    return formatRupiah(compound.totalPrice)
  }
  const resolved = resolveCompoundPriceFromIngredients(compound.ingredients)
  return resolved !== null ? formatRupiah(resolved) : 'Belum dapat dihitung'
}

function requestDeleteItem(item) {
  if (isReadOnly.value) return
  deleteItemTarget.value = item
}

function confirmDeleteItem() {
  if (deleteItemTarget.value) {
    removeItem(deleteItemTarget.value.id)
    deleteItemTarget.value = null
  }
}

function requestDeleteCompound(cmp) {
  if (isReadOnly.value) return
  deleteCompoundTarget.value = cmp
}

function confirmDeleteCompound() {
  if (deleteCompoundTarget.value) {
    removeCompound(deleteCompoundTarget.value.id)
    deleteCompoundTarget.value = null
  }
}

function handleBackClick() {
  if (isDirty.value && !isReadOnly.value) {
    pendingRouteTarget.value = '/farmasi'
    leaveConfirmOpen.value = true
    return
  }
  router.push({ name: 'clinical.pharmacy' })
}

function confirmLeaveWithoutSave() {
  const target = pendingRouteTarget.value || '/farmasi'
  leaveConfirmOpen.value = false
  pendingRouteTarget.value = null
  allowLeaveOnce.value = true
  router.push(target)
}

function cancelLeaveDialog() {
  leaveConfirmOpen.value = false
  pendingRouteTarget.value = null
}

async function handleSaveDraft() {
  const res = await saveDraft()
  if (res.ok) {
    toast.success(isSimulationMode.value ? 'Draf resep tersimpan di simulasi.' : 'Draf pemeriksaan resep tersimpan.')
    return
  }
  if (res.validationError || res.error) {
    toast.error(res.validationError || res.error)
  }
}

function handleOpenCompleteConfirm() {
  const res = prepareComplete()
  if (!res.ok) {
    if (res.validationError) {
      toast.error(res.validationError)
    }
    return
  }
  completeConfirmSummary.value = res.summary
}

async function handleConfirmComplete() {
  const res = await confirmComplete()
  completeConfirmSummary.value = null
  if (!res.ok) {
    if (res.validationError || res.error) {
      toast.error(res.validationError || res.error)
    }
    return
  }
  allowLeaveOnce.value = true
  toast.success(
    isSimulationMode.value
      ? 'Pemeriksaan resep diselesaikan di simulasi.'
      : 'Pemeriksaan resep berhasil diselesaikan.',
  )
  await router.push({ name: 'clinical.pharmacy' })
}
</script>

<template>
  <div class="flex min-w-0 flex-col gap-5">
    <BasePageHeader
      :title="isReadOnly ? 'Detail Pemeriksaan' : 'Farmasi Pasien (Resep)'"
      :description="
        isReadOnly
          ? 'Rincian pemeriksaan resep pasien rawat jalan dalam mode baca saja.'
          : isSimulationMode
            ? 'Pemeriksaan resep pasien rawat jalan (mode simulasi lokal).'
            : 'Verifikasi dan penyiapan resep pasien rawat jalan oleh unit Farmasi.'
      "
      :breadcrumbs="
        isSimulationMode
          ? isReadOnly
            ? ['Home', 'Data Farmasi Pasien', 'List Resep Pasien']
            : ['Dashboard', 'Farmasi', 'List Resep Pasien']
          : ['Pelayanan Klinis', 'Farmasi Pasien (Resep)', isReadOnly ? 'Detail Pemeriksaan' : 'Lakukan Pemeriksaan']
      "
    >
      <template #actions>
        <div v-if="sourceOrder" class="flex flex-wrap items-center gap-2">
          <span class="rounded-full border border-line bg-canvas px-3 py-1 font-mono text-xs font-semibold text-fg">
            {{ sourceOrder.id }}
          </span>
          <span
            v-if="isReadOnly"
            class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold"
            :class="getPharmacyBadgeClass(getPharmacyStatusTone(sourceOrder.prescriptionStatus))"
          >
            {{ sourceOrder.prescriptionStatus }}
          </span>
          <span
            v-if="isSimulationMode"
            class="rounded-full border border-primary/25 bg-primary-subtle px-3 py-1 text-xs font-medium text-primary-strong"
          >
            Data simulasi
          </span>
          <span
            v-if="isReadOnly"
            class="rounded-full border border-line bg-canvas px-3 py-1 text-xs font-semibold text-fg-muted"
          >
            Mode Baca Saja
          </span>
        </div>
      </template>
    </BasePageHeader>

    <div
      v-if="loading"
      class="rounded-xl border border-line bg-surface p-8 text-center text-sm text-fg-muted shadow-sm"
    >
      Memuat data pemeriksaan resep...
    </div>

    <div v-else-if="notFound || loadError" class="rounded-xl border border-line bg-surface p-8 shadow-sm">
      <BaseEmptyState
        :icon="FileText"
        :title="notFound ? 'Order resep tidak ditemukan' : 'Gagal memuat pemeriksaan resep'"
        :description="
          loadError ||
          `Data order dengan ID '${orderIdParam}' tidak ditemukan.`
        "
      >
        <template #action>
          <div class="flex flex-wrap items-center justify-center gap-2">
            <BaseButton
              v-if="loadError && !notFound"
              variant="secondary"
              class="btn-retry-load-exam"
              @click="loadOrder(orderIdParam)"
            >
              Coba Lagi
            </BaseButton>
            <BaseButton variant="primary" class="btn-back-to-pharmacy" @click="router.push({ name: 'clinical.pharmacy' })">
              <ArrowLeft class="size-4" aria-hidden="true" />
              <span>Kembali ke Farmasi</span>
            </BaseButton>
          </div>
        </template>
      </BaseEmptyState>
    </div>

    <template v-else-if="sourceOrder">
      <BaseAlert v-if="isReadOnly" tone="info">
        <template v-if="sourceOrder.editBlockReason">
          {{ sourceOrder.editBlockReason }}
        </template>
        <template v-else>
          Order resep ini berstatus <strong>{{ PHARMACY_STATUS.SELESAI }}</strong>. Seluruh formulir ditampilkan dalam mode baca-saja dan perubahan dinonaktifkan.
        </template>
      </BaseAlert>

      <BaseAlert v-if="conflictError" tone="warning">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <span>{{ conflictError }}</span>
          <BaseButton size="sm" variant="secondary" class="btn-reload-latest-exam" @click="reloadLatestOrder">
            Muat Ulang Data Terbaru
          </BaseButton>
        </div>
      </BaseAlert>

      <BaseAlert v-if="lookupsError" tone="warning">
        {{ lookupsError }}
      </BaseAlert>

      <BaseAlert v-if="saveError || fieldErrors.form" tone="danger">
        {{ saveError || fieldErrors.form }}
      </BaseAlert>

      <!-- A. Data Pasien -->
      <section aria-labelledby="section-patient-heading" class="rounded-xl border border-line bg-surface p-5 shadow-sm">
        <div class="mb-4 flex items-center gap-2 border-b border-line pb-3">
          <UserRound class="size-4 text-primary" aria-hidden="true" />
          <h2 id="section-patient-heading" class="text-sm font-semibold tracking-wide text-fg uppercase">
            Data Pasien
          </h2>
        </div>

        <dl class="grid grid-cols-1 gap-x-8 gap-y-2.5 text-sm md:grid-cols-2">
          <div class="flex min-w-0 flex-col gap-0.5 sm:flex-row sm:gap-3">
            <dt class="w-36 shrink-0 text-fg-muted">No. RM</dt>
            <dd class="min-w-0 break-words font-mono font-semibold text-fg">{{ sourceOrder.medicalRecordNumber || '—' }}</dd>
          </div>
          <div class="flex min-w-0 flex-col gap-0.5 sm:flex-row sm:gap-3">
            <dt class="w-36 shrink-0 text-fg-muted">Nama</dt>
            <dd class="min-w-0 break-words font-semibold text-fg">
              {{ sourceOrder.patientName || '—' }} ({{ sourceOrder.gender || '—' }})
            </dd>
          </div>
          <div class="flex min-w-0 flex-col gap-0.5 sm:flex-row sm:gap-3">
            <dt class="w-36 shrink-0 text-fg-muted">TTL</dt>
            <dd class="min-w-0 break-words text-fg">{{ formattedTtl }}</dd>
          </div>
          <div class="flex min-w-0 flex-col gap-0.5 sm:flex-row sm:gap-3">
            <dt class="w-36 shrink-0 text-fg-muted">Jaminan</dt>
            <dd class="min-w-0 break-words font-medium text-fg">{{ formattedGuarantor }}</dd>
          </div>
          <div class="flex min-w-0 flex-col gap-0.5 sm:flex-row sm:gap-3 md:col-span-2">
            <dt class="w-36 shrink-0 text-fg-muted">Alamat Lengkap</dt>
            <dd class="min-w-0 break-words text-fg">{{ sourceOrder.address || '—' }}</dd>
          </div>
          <div class="flex min-w-0 flex-col gap-0.5 sm:flex-row sm:gap-3">
            <dt class="w-36 shrink-0 text-fg-muted">No. SEP</dt>
            <dd class="min-w-0 break-all font-mono text-fg">{{ sourceOrder.sepNumber || '—' }}</dd>
          </div>
        </dl>
      </section>

      <!-- B. Peringatan Alergi -->
      <section
        aria-label="Peringatan Alergi"
        data-testid="allergy-panel"
        class="flex items-start gap-3 rounded-xl border px-5 py-3.5 text-sm shadow-sm"
        :class="allergyPanelConfig.containerClass"
      >
        <AlertTriangle
          v-if="allergyPanelConfig.variant === 'recorded'"
          class="mt-0.5 size-5 shrink-0"
          aria-hidden="true"
        />
        <ShieldCheck
          v-else-if="allergyPanelConfig.variant === 'none'"
          class="mt-0.5 size-5 shrink-0 text-success"
          aria-hidden="true"
        />
        <Info v-else class="mt-0.5 size-5 shrink-0" aria-hidden="true" />

        <div class="flex flex-wrap items-baseline gap-2">
          <span class="font-semibold uppercase">ALERGI :</span>
          <span :class="{ 'font-semibold': allergyPanelConfig.variant === 'recorded' }">
            {{ allergyPanelConfig.text }}
          </span>
        </div>
      </section>

      <!-- C. Riwayat -->
      <section aria-label="Riwayat Resep Pasien" class="space-y-3">
        <div>
          <BaseButton
            variant="secondary"
            size="sm"
            class="btn-toggle-history"
            :aria-expanded="isHistoryOpen"
            @click="toggleHistoryPanel"
          >
            <History class="size-4" aria-hidden="true" />
            <span>{{ isHistoryOpen ? 'Sembunyikan Riwayat' : 'Tampilkan Riwayat' }}</span>
            <ChevronUp v-if="isHistoryOpen" class="size-4" aria-hidden="true" />
            <ChevronDown v-else class="size-4" aria-hidden="true" />
          </BaseButton>
        </div>

        <div
          v-if="isHistoryOpen"
          data-testid="patient-history-panel"
          class="rounded-xl border border-line bg-surface p-5 shadow-sm"
        >
          <div class="mb-3 flex items-center justify-between gap-2">
            <h2 class="text-sm font-semibold text-fg">Riwayat Resep Sebelumnya (Baca Saja)</h2>
            <span class="text-xs text-fg-muted">Tidak dihitung ke total order aktif</span>
          </div>

          <div v-if="historyLoading" class="py-4 text-center text-sm text-fg-muted">
            Memuat riwayat resep pasien...
          </div>

          <BaseAlert v-else-if="historyError" tone="danger">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <span>{{ historyError }}</span>
              <BaseButton size="sm" variant="secondary" @click="loadHistory(historyMeta.page)">
                Coba Lagi
              </BaseButton>
            </div>
          </BaseAlert>

          <div
            v-else-if="historyItems.length === 0"
            class="rounded-lg border border-dashed border-line bg-canvas/50 px-4 py-6 text-center text-sm text-fg-muted"
          >
            Pasien belum memiliki riwayat resep sebelumnya.
          </div>

          <div v-else class="space-y-4">
            <article
              v-for="entry in historyItems"
              :key="entry.id"
              class="rounded-lg border border-line bg-canvas/40 p-4"
            >
              <div class="mb-2 flex flex-wrap items-center justify-between gap-2 text-xs text-fg-muted">
                <span class="font-semibold text-fg">{{ formatIndonesianDateLong(entry.date) }}</span>
                <span>{{ entry.clinic || '—' }} · {{ entry.doctor || '—' }}</span>
              </div>
              <ul class="space-y-1.5 text-sm">
                <li
                  v-for="(hItem, idx) in entry.items || []"
                  :key="`${entry.id}-${idx}`"
                  class="flex flex-wrap items-baseline justify-between gap-2 border-t border-line/60 pt-1.5 first:border-t-0 first:pt-0"
                >
                  <span class="font-medium text-fg">{{ hItem.name }}</span>
                  <span class="text-xs text-fg-muted">
                    {{ hItem.qty }} {{ hItem.unit }} · {{ hItem.signa || '—' }}
                    <template v-if="hItem.usageRule"> ({{ hItem.usageRule }})</template>
                  </span>
                </li>
              </ul>
            </article>

            <div
              v-if="historyMeta.lastPage > 1"
              class="flex items-center justify-between border-t border-line pt-3 text-xs text-fg-muted"
            >
              <span>Halaman {{ historyMeta.page }} dari {{ historyMeta.lastPage }} ({{ historyMeta.total }} riwayat)</span>
              <div class="flex gap-2">
                <BaseButton
                  size="sm"
                  variant="secondary"
                  :disabled="historyMeta.page <= 1 || historyLoading"
                  @click="loadHistory(historyMeta.page - 1)"
                >
                  Sebelumnya
                </BaseButton>
                <BaseButton
                  size="sm"
                  variant="secondary"
                  :disabled="historyMeta.page >= historyMeta.lastPage || historyLoading"
                  @click="loadHistory(historyMeta.page + 1)"
                >
                  Berikutnya
                </BaseButton>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- D. Informasi Pemeriksaan -->
      <section aria-labelledby="section-exam-info-heading" class="rounded-xl border border-line bg-surface p-5 shadow-sm">
        <div class="mb-4 flex items-center gap-2 border-b border-line pb-3">
          <Info class="size-4 text-primary" aria-hidden="true" />
          <h2 id="section-exam-info-heading" class="text-sm font-semibold tracking-wide text-fg uppercase">
            Informasi Pemeriksaan
          </h2>
        </div>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
          <!-- Kolom Kiri -->
          <div class="space-y-4">
            <BaseField
              label="Dokter Pengirim"
              for-id="exam-doctor-select"
              required
              :error="fieldErrors.doctorId"
            >
              <PharmacySearchableSelect
                id="exam-doctor-select"
                :model-value="doctorSelectValue"
                :options="doctorOptions"
                label="Dokter Pengirim"
                :placeholder="isReadOnly || !canEditDoctor ? '—' : 'Pilih dokter pengirim...'"
                search-placeholder="Cari nama dokter..."
                :disabled="isReadOnly || !canEditDoctor"
                :invalid="Boolean(fieldErrors.doctorId)"
                wrap-label
                @update:model-value="setDoctorById"
              />
            </BaseField>

            <BaseField label="Asal Unit/Klinik" for-id="exam-clinic-input">
              <BaseInput
                id="exam-clinic-input"
                :model-value="sourceOrder.clinic || '—'"
                readonly
              />
            </BaseField>

            <BaseField label="Waktu Order" for-id="exam-order-time-input">
              <BaseInput
                id="exam-order-time-input"
                :model-value="formatOrderDateTime(sourceOrder.orderDate, sourceOrder.orderTime)"
                readonly
              />
            </BaseField>
          </div>

          <!-- Kolom Kanan -->
          <div class="space-y-4">
            <BaseField
              label="Apoteker"
              for-id="exam-pharmacist-select"
              required
              :error="fieldErrors.pharmacistId"
            >
              <PharmacySearchableSelect
                id="exam-pharmacist-select"
                :model-value="pharmacistSelectValue"
                :options="pharmacistOptions"
                label="Apoteker"
                :placeholder="isReadOnly ? '—' : 'Pilih apoteker...'"
                search-placeholder="Cari nama apoteker..."
                :disabled="isReadOnly"
                :invalid="Boolean(fieldErrors.pharmacistId)"
                wrap-label
                @update:model-value="setPharmacistById"
              />
            </BaseField>

            <BaseField label="Asisten Apoteker" for-id="exam-assistant-select" :error="fieldErrors.assistantPharmacistId">
              <PharmacySearchableSelect
                id="exam-assistant-select"
                :model-value="assistantSelectValue"
                :options="assistantPharmacistOptions"
                label="Asisten Apoteker"
                :placeholder="isReadOnly ? '—' : 'Pilih asisten apoteker (opsional)...'"
                search-placeholder="Cari asisten apoteker..."
                clearable
                :disabled="isReadOnly"
                :invalid="Boolean(fieldErrors.assistantPharmacistId)"
                wrap-label
                @update:model-value="setAssistantPharmacistById"
              />
            </BaseField>
          </div>
        </div>
      </section>

      <!-- E. List Resep Pasien -->
      <section aria-labelledby="section-items-heading" class="rounded-xl border border-line bg-surface p-5 shadow-sm">
        <div class="mb-4 flex items-center gap-2 border-b border-line pb-3">
          <Package class="size-4 text-primary" aria-hidden="true" />
          <h2 id="section-items-heading" class="text-sm font-semibold tracking-wide text-fg uppercase">
            List Resep Pasien
          </h2>
        </div>

        <!-- Bar Pencarian Obat Satuan -->
        <div v-if="!isReadOnly" class="mb-4 space-y-3">
          <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
            <div class="relative md:col-span-6">
              <label for="single-med-search" class="sr-only">Cari Obat</label>
              <BaseSearchInput
                id="single-med-search"
                v-model="searchQuery"
                class="max-w-none"
                placeholder="Cari Obat (kode atau nama obat)..."
                @focus="isCatalogListVisible = true"
                @update:model-value="isCatalogListVisible = true"
              />
              <div
                v-if="visibleCatalogResults.length > 0"
                role="listbox"
                aria-label="Hasil pencarian obat satuan"
                class="absolute top-full left-0 z-30 mt-1 max-h-60 w-full overflow-y-auto rounded-lg border border-line-strong bg-surface p-1 shadow-lg"
              >
                <button
                  v-for="med in visibleCatalogResults"
                  :key="med.id"
                  type="button"
                  role="option"
                  :aria-selected="med.id === pendingMedicineStockId"
                  class="flex w-full cursor-pointer items-center justify-between gap-3 rounded-md px-3 py-2 text-left text-sm transition-colors hover:bg-canvas"
                  :class="{ 'bg-primary-subtle text-primary-strong': med.id === pendingMedicineStockId }"
                  @click="handlePickCatalogMedicine(med)"
                >
                  <div class="min-w-0">
                    <div class="truncate font-medium text-fg">
                      {{ med.name }}
                      <span class="font-mono text-xs text-fg-muted">({{ med.code }})</span>
                    </div>
                    <div class="text-xs text-fg-muted">
                      {{ med.warehouseName }} · {{ isSimulationMode ? 'Stok simulasi' : 'Stok' }}: {{ med.stock }} {{ med.unit }}
                    </div>
                  </div>
                  <span class="shrink-0 font-mono text-xs font-semibold text-fg">
                    {{ formatRupiah(med.price) }}
                  </span>
                </button>
              </div>
            </div>

            <div class="md:col-span-3">
              <label for="single-med-warehouse" class="sr-only">Gudang</label>
              <select
                id="single-med-warehouse"
                aria-label="Gudang obat satuan"
                :value="searchWarehouseId"
                :class="fieldControlClass()"
                @change="setSearchWarehouse($event.target.value)"
              >
                <option v-for="wh in warehouses" :key="wh.id" :value="wh.id">
                  {{ wh.name }}
                </option>
              </select>
            </div>

            <div class="md:col-span-3">
              <label for="single-med-unit" class="sr-only">Satuan</label>
              <select
                id="single-med-unit"
                v-model="searchUnit"
                aria-label="Satuan obat"
                :class="fieldControlClass()"
              >
                <option value="">Satuan</option>
                <option v-for="unit in availableUnitsForSearch" :key="unit" :value="unit">
                  {{ unit }}
                </option>
              </select>
            </div>
          </div>

          <!-- Ringkasan Obat Terpilih + Tombol Tambah Eksplisit -->
          <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-line bg-canvas/50 px-3.5 py-2.5">
            <div v-if="pendingMedicine" class="text-xs text-fg">
              <span class="font-semibold">{{ pendingMedicine.name }}</span>
              <span class="text-fg-muted">
                · {{ pendingMedicine.warehouseName }} · Stok: {{ pendingMedicine.stock }} {{ pendingMedicine.unit }} ·
                {{ formatRupiah(pendingMedicine.price) }}
              </span>
            </div>
            <div v-else class="text-xs text-fg-muted">
              {{
                catalogLoading
                  ? 'Memuat daftar stok obat...'
                  : 'Pilih obat dari hasil pencarian, lalu klik tombol Tambah untuk memasukkan ke resep.'
              }}
            </div>

            <BaseButton
              variant="primary"
              size="sm"
              class="btn-add-single-medicine"
              @click="handleAddSingleMedicine"
            >
              <Plus class="size-4" aria-hidden="true" />
              <span>Tambah</span>
            </BaseButton>
          </div>

          <BaseAlert v-if="fieldErrors.items" tone="warning">
            {{ fieldErrors.items }}
          </BaseAlert>
        </div>

        <!-- Tabel 9 Kolom List Resep Pasien -->
        <div class="overflow-x-auto rounded-lg border border-line">
          <table class="w-full min-w-[920px] border-collapse text-left text-sm">
            <caption class="sr-only">Daftar obat satuan pada resep order {{ sourceOrder.id }}</caption>
            <thead class="border-b border-line bg-canvas/80 text-xs font-semibold tracking-wide text-fg-muted uppercase">
              <tr>
                <th scope="col" class="w-10 px-3 py-3 text-center">
                  <input
                    type="checkbox"
                    aria-label="Pilih semua item resep"
                    class="size-4 cursor-pointer rounded border-line-strong accent-primary"
                    :checked="allItemsSelected"
                    :indeterminate.prop="someItemsSelected"
                    @change="toggleSelectAll"
                  />
                </th>
                <th scope="col" class="min-w-44 px-3 py-3">Nama</th>
                <th scope="col" class="min-w-44 px-3 py-3">Signa</th>
                <th scope="col" class="w-24 px-3 py-3">Jumlah</th>
                <th scope="col" class="w-28 px-3 py-3">Harga @</th>
                <th scope="col" class="w-32 px-3 py-3">Sub Total</th>
                <th scope="col" class="min-w-36 px-3 py-3">Aturan Pakai</th>
                <th scope="col" class="min-w-40 px-3 py-3">Catatan</th>
                <th scope="col" class="w-16 px-3 py-3 text-center">Aksi</th>
              </tr>
            </thead>
            <tbody v-if="groupedItems.length === 0">
              <tr>
                <td colspan="9" class="px-4 py-8 text-center text-sm text-fg-muted">
                  Belum ada item obat satuan pada order ini. Gunakan pencarian di atas untuk menambahkan obat.
                </td>
              </tr>
            </tbody>
            <tbody v-else class="divide-y divide-line">
              <template v-for="group in groupedItems" :key="group.date">
                <tr class="bg-canvas/70">
                  <td colspan="9" class="px-3 py-2 text-xs font-semibold text-fg">
                    {{ group.label }} (Total Harga: {{ group.total !== null ? formatRupiah(group.total) : 'Belum dapat dihitung' }})
                  </td>
                </tr>
                <tr
                  v-for="item in group.items"
                  :key="item.id"
                  class="align-top transition-colors hover:bg-canvas/40"
                >
                  <td class="px-3 py-3 text-center">
                    <input
                      type="checkbox"
                      :aria-label="`Pilih ${item.medicineName}`"
                      class="mt-1 size-4 cursor-pointer rounded border-line-strong accent-primary"
                      :checked="selectedItemIds.includes(item.id)"
                      @change="toggleSelectItem(item.id)"
                    />
                  </td>
                  <td class="px-3 py-2.5">
                    <div class="font-medium text-fg">{{ item.medicineName }}</div>
                    <div class="mt-0.5 text-xs text-fg-muted">
                      <template v-if="item.strength">{{ item.strength }} · </template>
                      {{ item.unit }} · {{ item.warehouseName || 'Gudang Utama' }}
                      <template v-if="!isSimulationMode && item.doctorQty > 0">
                        · Permintaan dokter: {{ item.doctorQty }}
                      </template>
                    </div>
                    <p
                      v-if="rowErrors.items[String(item.id)]"
                      role="alert"
                      class="mt-1 text-xs font-medium text-danger-strong"
                    >
                      {{ rowErrors.items[String(item.id)] }}
                    </p>
                    <div class="mt-1 flex flex-wrap gap-1">
                      <span
                        v-if="item.isBpjs"
                        class="inline-flex items-center rounded border border-success/30 bg-success-subtle px-1.5 py-0.5 text-[11px] font-semibold text-success-strong"
                      >
                        BPJS
                      </span>
                      <span
                        v-if="item.isCancelled"
                        class="inline-flex items-center rounded border border-danger/30 bg-danger-subtle px-1.5 py-0.5 text-[11px] font-semibold text-danger-strong"
                      >
                        Cancel
                      </span>
                      <span
                        v-if="!isReadOnly && Number(item.qty) === 0"
                        class="inline-flex items-center rounded border border-warning/35 bg-warning-subtle px-1.5 py-0.5 text-[11px] font-semibold text-warning-strong"
                      >
                        Perlu ditinjau
                      </span>
                    </div>
                  </td>
                  <td class="px-3 py-2.5">
                    <PharmacySearchableSelect
                      v-model="item.signa"
                      :options="mergedRowSignaOptions(item.signa)"
                      :label="`Signa ${item.medicineName}`"
                      placeholder="-- pilih --"
                      search-placeholder="Cari signa..."
                      :disabled="isReadOnly"
                      wrap-label
                    />
                  </td>
                  <td class="px-3 py-2.5">
                    <span v-if="isReadOnly" class="block pt-1 font-medium text-fg tabular-nums">
                      {{ item.qty }}
                    </span>
                    <input
                      v-else
                      type="number"
                      min="0"
                      step="1"
                      :aria-label="`Jumlah ${item.medicineName}`"
                      :value="item.qty"
                      :class="fieldControlClass({ extra: 'w-20 px-2.5 text-right tabular-nums' })"
                      @input="updateItemQuantity(item.id, $event.target.value)"
                    />
                  </td>
                  <td class="px-3 py-3 font-mono text-xs whitespace-nowrap text-fg tabular-nums">
                    {{
                      item.price !== null && item.price !== undefined
                        ? formatRupiah(item.price)
                        : '—'
                    }}
                  </td>
                  <td class="px-3 py-3 font-mono text-xs font-semibold whitespace-nowrap text-fg tabular-nums">
                    {{
                      resolveItemSubtotal(item) !== null
                        ? formatRupiah(resolveItemSubtotal(item))
                        : '—'
                    }}
                  </td>
                  <td class="px-3 py-2.5">
                    <span v-if="isReadOnly" class="block pt-1 text-xs text-fg">
                      {{ item.usageRule || '—' }}
                    </span>
                    <select
                      v-else
                      v-model="item.usageRule"
                      :aria-label="`Aturan pakai ${item.medicineName}`"
                      :class="fieldControlClass()"
                    >
                      <option v-for="rule in usageRuleOptions" :key="rule" :value="rule">
                        {{ rule }}
                      </option>
                    </select>
                  </td>
                  <td class="px-3 py-2.5">
                    <p v-if="isReadOnly" class="pt-1 whitespace-pre-line break-words text-xs text-fg">
                      {{ item.notes || '—' }}
                    </p>
                    <BaseTextarea
                      v-else
                      v-model="item.notes"
                      :aria-label="`Catatan ${item.medicineName}`"
                      :rows="1"
                      placeholder="Catatan"
                    />
                  </td>
                  <td class="px-3 py-2.5 text-center">
                    <span v-if="isReadOnly || item.canDelete === false" class="text-xs text-fg-muted">—</span>
                    <BaseButton
                      v-else
                      variant="ghost-danger"
                      size="icon"
                      class="btn-delete-item"
                      :aria-label="`Hapus ${item.medicineName}`"
                      @click="requestDeleteItem(item)"
                    >
                      <Trash2 class="size-4" aria-hidden="true" />
                    </BaseButton>
                  </td>
                </tr>
              </template>
            </tbody>
          </table>
        </div>

        <div v-if="isReadOnly" class="mt-4 flex flex-wrap items-center gap-3">
          <BaseButton
            variant="primary"
            size="sm"
            class="btn-add-item-disabled"
            disabled
            aria-describedby="detail-add-disabled-reason"
            title="Resep sudah selesai"
          >
            <Plus class="size-4" aria-hidden="true" />
            <span>Tambah</span>
          </BaseButton>
          <span id="detail-add-disabled-reason" class="text-xs text-fg-muted">
            Resep sudah selesai — penambahan item dinonaktifkan.
          </span>
        </div>
      </section>

      <!-- F. Form Racikan -->
      <section aria-labelledby="section-racikan-heading" class="rounded-xl border border-line bg-surface p-5 shadow-sm">
        <div class="mb-4 flex items-center justify-between gap-2 border-b border-line pb-3">
          <div class="flex items-center gap-2">
            <FlaskConical class="size-4 text-primary" aria-hidden="true" />
            <h2 id="section-racikan-heading" class="text-sm font-semibold tracking-wide text-fg uppercase">
              Form Racikan
            </h2>
          </div>
          <span
            v-if="editingCompoundId"
            class="rounded-full border border-warning/35 bg-warning-subtle px-2.5 py-0.5 text-xs font-semibold text-warning-strong"
          >
            Sedang Mengedit Racikan
          </span>
        </div>

        <BaseAlert v-if="fieldErrors.racikan" tone="warning" class="mb-4">
          {{ fieldErrors.racikan }}
        </BaseAlert>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
          <!-- Kiri: Metadata Racikan -->
          <div v-if="isReadOnly" class="space-y-3.5 lg:col-span-5">
            <BaseField label="Nama Racikan" for-id="racikan-name-readonly">
              <BaseInput
                id="racikan-name-readonly"
                :model-value="selectedCompound?.name || '—'"
                placeholder="Nama Racikan"
                disabled
              />
            </BaseField>

            <BaseField label="Signa" for-id="racikan-signa-readonly">
              <PharmacySearchableSelect
                id="racikan-signa-readonly"
                :model-value="selectedCompound?.signa || ''"
                :options="mergedRowSignaOptions(selectedCompound?.signa)"
                label="Signa Racikan"
                placeholder="—"
                disabled
                wrap-label
              />
            </BaseField>

            <BaseField label="Jumlah" for-id="racikan-qty-readonly">
              <BaseInput
                id="racikan-qty-readonly"
                :model-value="selectedCompound ? String(selectedCompound.qty) : '—'"
                disabled
              />
            </BaseField>

            <BaseField
              label="Harga"
              for-id="racikan-price-readonly"
              hint="Estimasi harga (jumlah seluruh subtotal bahan racikan)."
            >
              <BaseInput
                id="racikan-price-readonly"
                :model-value="formatReadOnlyCompoundPrice(selectedCompound)"
                readonly
              />
            </BaseField>

            <BaseField label="Aturan Pakai" for-id="racikan-usage-readonly">
              <BaseInput
                id="racikan-usage-readonly"
                :model-value="selectedCompound?.usageRule || '—'"
                disabled
              />
            </BaseField>

            <BaseField label="Catatan" for-id="racikan-notes-readonly">
              <BaseTextarea
                id="racikan-notes-readonly"
                :model-value="selectedCompound?.notes || '—'"
                :rows="2"
                disabled
              />
            </BaseField>
          </div>

          <div v-else class="space-y-3.5 lg:col-span-5">
            <BaseField label="Nama" for-id="racikan-name-input">
              <BaseInput
                id="racikan-name-input"
                v-model="racikanForm.name"
                placeholder="Nama Racikan"
              />
            </BaseField>

            <BaseField label="Signa" for-id="racikan-signa-select">
              <PharmacySearchableSelect
                id="racikan-signa-select"
                v-model="racikanForm.signa"
                :options="mergedRowSignaOptions(racikanForm.signa)"
                label="Signa Racikan"
                placeholder="-- pilih --"
                search-placeholder="Cari signa..."
                wrap-label
              />
            </BaseField>

            <BaseField label="Jumlah" for-id="racikan-qty-input">
              <BaseInput
                id="racikan-qty-input"
                v-model.number="racikanForm.qty"
                type="number"
                min="1"
                placeholder="Jumlah"
              />
            </BaseField>

            <BaseField
              label="Harga"
              for-id="racikan-price-readonly"
              hint="Estimasi harga (jumlah seluruh subtotal bahan racikan)."
            >
              <BaseInput
                id="racikan-price-readonly"
                :model-value="formatRupiah(racikanComputedPrice)"
                readonly
              />
            </BaseField>

            <BaseField label="Aturan Pakai" for-id="racikan-usage-select">
              <select
                id="racikan-usage-select"
                v-model="racikanForm.usageRule"
                :class="fieldControlClass()"
              >
                <option v-for="rule in usageRuleOptions" :key="rule" :value="rule">
                  {{ rule }}
                </option>
              </select>
            </BaseField>

            <BaseField label="Catatan" for-id="racikan-notes-input">
              <BaseTextarea
                id="racikan-notes-input"
                v-model="racikanForm.notes"
                :rows="2"
                placeholder="Catatan racikan"
              />
            </BaseField>

            <div class="flex flex-wrap gap-2 pt-1">
              <BaseButton
                variant="primary"
                size="sm"
                class="btn-submit-racikan"
                @click="submitRacikanForm"
              >
                <Plus v-if="!editingCompoundId" class="size-4" aria-hidden="true" />
                <span>{{ editingCompoundId ? 'Simpan Perubahan' : 'Tambah Racikan' }}</span>
              </BaseButton>
              <BaseButton
                v-if="editingCompoundId"
                variant="secondary"
                size="sm"
                class="btn-cancel-edit-racikan"
                @click="cancelEditCompound"
              >
                Batal Edit
              </BaseButton>
            </div>
          </div>

          <!-- Kanan: Pencarian Bahan & Tabel Komposisi -->
          <div class="space-y-3 lg:col-span-7">
            <div v-if="isReadOnly" class="grid grid-cols-1 gap-3 sm:grid-cols-12">
              <div class="sm:col-span-8">
                <label for="racikan-med-search-disabled" class="sr-only">Cari Obat</label>
                <BaseSearchInput
                  id="racikan-med-search-disabled"
                  :model-value="''"
                  class="max-w-none"
                  placeholder="Cari Obat"
                  disabled
                />
              </div>
              <div class="sm:col-span-4">
                <label for="racikan-med-warehouse-disabled" class="sr-only">Gudang Bahan Racikan</label>
                <select
                  id="racikan-med-warehouse-disabled"
                  aria-label="Gudang bahan racikan"
                  :value="selectedCompound?.warehouseName || warehouses[0]?.name || 'Gudang Utama'"
                  disabled
                  :class="fieldControlClass()"
                >
                  <option :value="selectedCompound?.warehouseName || warehouses[0]?.name || 'Gudang Utama'">
                    {{ selectedCompound?.warehouseName || warehouses[0]?.name || 'Gudang Utama' }}
                  </option>
                </select>
              </div>
            </div>

            <div v-else class="grid grid-cols-1 gap-3 sm:grid-cols-12">
              <div class="relative sm:col-span-8">
                <label for="racikan-med-search" class="sr-only">Cari Obat Bahan Racikan</label>
                <BaseSearchInput
                  id="racikan-med-search"
                  v-model="racikanSearchQuery"
                  class="max-w-none"
                  placeholder="Cari Obat bahan racikan..."
                  @focus="isRacikanCatalogVisible = true"
                  @update:model-value="isRacikanCatalogVisible = true"
                />
                <div
                  v-if="isRacikanCatalogVisible && racikanCatalogLoading && visibleRacikanResults.length === 0"
                  class="absolute top-full left-0 z-30 mt-1 w-full rounded-lg border border-line-strong bg-surface px-3 py-2 text-xs text-fg-muted shadow-lg"
                >
                  Memuat daftar stok bahan racikan...
                </div>
                <div
                  v-else-if="visibleRacikanResults.length > 0"
                  role="listbox"
                  aria-label="Hasil pencarian bahan racikan"
                  class="absolute top-full left-0 z-30 mt-1 max-h-56 w-full overflow-y-auto rounded-lg border border-line-strong bg-surface p-1 shadow-lg"
                >
                  <button
                    v-for="med in visibleRacikanResults"
                    :key="med.id"
                    type="button"
                    role="option"
                    :aria-selected="false"
                    class="flex w-full cursor-pointer items-center justify-between gap-2 rounded-md px-3 py-2 text-left text-sm transition-colors hover:bg-canvas"
                    @click="handleAddRacikanIngredient(med)"
                  >
                    <div class="min-w-0">
                      <div class="truncate font-medium text-fg">{{ med.name }}</div>
                      <div class="text-xs text-fg-muted">
                        {{ med.warehouseName }} · Stok: {{ med.stock }} {{ med.unit }}
                      </div>
                    </div>
                    <span class="shrink-0 font-mono text-xs font-semibold text-primary">
                      + {{ formatRupiah(med.price) }}
                    </span>
                  </button>
                </div>
              </div>

              <div class="sm:col-span-4">
                <label for="racikan-med-warehouse" class="sr-only">Gudang Bahan Racikan</label>
                <select
                  id="racikan-med-warehouse"
                  v-model="racikanWarehouseId"
                  aria-label="Gudang bahan racikan"
                  :class="fieldControlClass()"
                >
                  <option v-for="wh in warehouses" :key="wh.id" :value="wh.id">
                    {{ wh.name }}
                  </option>
                </select>
              </div>
            </div>

            <div class="overflow-x-auto rounded-lg border border-line">
              <table class="w-full min-w-[480px] border-collapse text-left text-sm">
                <caption class="sr-only">Tabel komposisi bahan racikan</caption>
                <thead class="border-b border-line bg-canvas/80 text-xs font-semibold text-fg-muted uppercase">
                  <tr>
                    <th scope="col" class="px-3 py-2.5">Obat</th>
                    <th scope="col" class="w-24 px-3 py-2.5">Jumlah</th>
                    <th scope="col" class="w-32 px-3 py-2.5">Sub Total</th>
                    <th scope="col" class="w-16 px-3 py-2.5 text-center">{{ isReadOnly ? 'Aksi' : '#' }}</th>
                  </tr>
                </thead>
                <tbody v-if="isReadOnly">
                  <tr v-if="!selectedCompound || !selectedCompound.ingredients?.length">
                    <td colspan="4" class="px-4 py-6 text-center text-xs text-fg-muted">
                      Tidak ada racikan pada resep ini.
                    </td>
                  </tr>
                  <tr
                    v-for="ing in selectedCompound?.ingredients || []"
                    v-else
                    :key="ing.id"
                    class="border-b border-line last:border-b-0"
                  >
                    <td class="px-3 py-2.5">
                      <div class="font-medium text-fg">{{ ing.name }}</div>
                      <div class="text-xs text-fg-muted">
                        {{ ing.warehouseName || selectedCompound.warehouseName || 'Gudang Utama' }}
                        <template v-if="ing.price !== null && ing.price !== undefined">
                          · {{ formatRupiah(ing.price) }}/{{ ing.unit }}
                        </template>
                      </div>
                    </td>
                    <td class="px-3 py-2.5 text-xs font-medium text-fg tabular-nums">
                      {{ ing.qty }} {{ ing.unit }}
                    </td>
                    <td class="px-3 py-2.5 font-mono text-xs font-semibold whitespace-nowrap text-fg tabular-nums">
                      {{
                        resolveItemSubtotal(ing) !== null
                          ? formatRupiah(resolveItemSubtotal(ing))
                          : '—'
                      }}
                    </td>
                    <td class="px-3 py-2.5 text-center text-xs text-fg-muted">—</td>
                  </tr>
                </tbody>
                <tbody v-else-if="racikanForm.ingredients.length === 0">
                  <tr>
                    <td colspan="4" class="px-4 py-6 text-center text-xs text-fg-muted">
                      Belum ada bahan obat pada komposisi racikan.
                    </td>
                  </tr>
                </tbody>
                <tbody v-else class="divide-y divide-line">
                  <tr v-for="ing in racikanForm.ingredients" :key="ing.id">
                    <td class="px-3 py-2.5">
                      <div class="font-medium text-fg">{{ ing.name }}</div>
                      <div class="text-xs text-fg-muted">
                        {{ ing.warehouseName }} · {{ formatRupiah(ing.price) }}/{{ ing.unit }}
                      </div>
                      <p
                        v-if="rowErrors.ingredients[String(ing.id)]"
                        role="alert"
                        class="mt-1 text-xs font-medium text-danger-strong"
                      >
                        {{ rowErrors.ingredients[String(ing.id)] }}
                      </p>
                    </td>
                    <td class="px-3 py-2">
                      <input
                        type="number"
                        min="0"
                        step="1"
                        :aria-label="`Jumlah bahan ${ing.name}`"
                        :value="ing.qty"
                        :class="fieldControlClass({ extra: 'w-20 px-2.5 text-right tabular-nums' })"
                        @input="updateIngredientQuantity(ing.id, $event.target.value)"
                      />
                    </td>
                    <td class="px-3 py-2.5 font-mono text-xs font-semibold whitespace-nowrap text-fg tabular-nums">
                      {{ formatRupiah(computeItemSubtotal(ing.qty, ing.price)) }}
                    </td>
                    <td class="px-3 py-2 text-center">
                      <BaseButton
                        variant="ghost-danger"
                        size="icon"
                        :aria-label="`Hapus bahan ${ing.name}`"
                        @click="removeRacikanIngredient(ing.id)"
                      >
                        <Trash2 class="size-4" aria-hidden="true" />
                      </BaseButton>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Daftar Racikan Tersimpan di Draf -->
        <div class="mt-6 border-t border-line pt-4">
          <h3 class="mb-3 text-xs font-semibold tracking-wide text-fg-muted uppercase">
            Daftar Racikan dalam Resep ({{ draft.compounds.length }})
          </h3>

          <div
            v-if="draft.compounds.length === 0"
            class="rounded-lg border border-dashed border-line bg-canvas/40 px-4 py-4 text-center text-xs text-fg-muted"
          >
            {{ isReadOnly ? 'Tidak ada racikan pada resep ini.' : 'Belum ada racikan ditambahkan ke resep ini.' }}
          </div>

          <div v-else class="space-y-2.5">
            <div
              v-for="cmp in draft.compounds"
              :key="cmp.id"
              data-testid="saved-compound-card"
              class="rounded-lg border p-3.5 transition-colors"
              :class="
                isReadOnly && selectedCompound?.id === cmp.id
                  ? 'border-primary/40 bg-primary-subtle/40'
                  : 'border-line bg-canvas/40'
              "
            >
              <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                  <div class="font-semibold text-fg">{{ cmp.name }}</div>
                  <div class="mt-0.5 text-xs text-fg-muted">
                    Signa: {{ cmp.signa || '—' }} · Jumlah: {{ cmp.qty }} · {{ cmp.usageRule }}
                    <template v-if="cmp.notes"> · {{ cmp.notes }}</template>
                  </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                  <span class="font-mono text-sm font-semibold text-fg">
                    {{ formatReadOnlyCompoundPrice(cmp) }}
                  </span>
                  <BaseButton
                    variant="secondary"
                    size="sm"
                    class="btn-toggle-compound-detail"
                    @click="toggleCompoundDetail(cmp.id)"
                  >
                    <span>{{ expandedCompoundIds.includes(cmp.id) ? 'Tutup Komposisi' : 'Lihat Komposisi' }}</span>
                  </BaseButton>
                  <BaseButton
                    v-if="!isReadOnly"
                    variant="secondary"
                    size="sm"
                    class="btn-edit-compound"
                    @click="startEditCompound(cmp)"
                  >
                    Edit
                  </BaseButton>
                  <BaseButton
                    v-if="!isReadOnly && cmp.canDelete !== false"
                    variant="ghost-danger"
                    size="icon"
                    class="btn-delete-compound"
                    :aria-label="`Hapus racikan ${cmp.name}`"
                    @click="requestDeleteCompound(cmp)"
                  >
                    <Trash2 class="size-4" aria-hidden="true" />
                  </BaseButton>
                </div>
              </div>

              <p
                v-if="rowErrors.compounds[String(cmp.id)]"
                role="alert"
                class="mt-2 text-xs font-medium text-danger-strong"
              >
                {{ rowErrors.compounds[String(cmp.id)] }}
              </p>

              <div
                v-if="expandedCompoundIds.includes(cmp.id)"
                class="mt-3 border-t border-line/70 pt-2.5 text-xs"
              >
                <div class="mb-1 font-semibold text-fg-muted">Komposisi Bahan:</div>
                <ul class="space-y-1">
                  <li
                    v-for="ing in cmp.ingredients"
                    :key="ing.id"
                    class="flex justify-between gap-2 text-fg"
                  >
                    <span>{{ ing.name }} ({{ ing.qty }} {{ ing.unit }})</span>
                    <span class="font-mono">
                      {{ resolveItemSubtotal(ing) !== null ? formatRupiah(resolveItemSubtotal(ing)) : '—' }}
                    </span>
                  </li>
                </ul>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- G. Ringkasan -->
      <section aria-labelledby="section-summary-heading" class="grid grid-cols-1 gap-4 lg:grid-cols-12">
        <div class="rounded-xl border border-primary/20 bg-primary-subtle p-4 text-xs leading-relaxed text-primary-strong lg:col-span-6">
          <template v-if="isReadOnly">
            <p class="font-semibold">*) Pemeriksaan Farmasi sudah selesai.</p>
            <p class="mt-1">
              Data resep ditampilkan dalam mode baca saja sesuai riwayat pemeriksaan tersimpan. Gunakan tombol di bawah untuk pratinjau dokumen atau kembali ke daftar Farmasi.
            </p>
          </template>
          <template v-else>
            <p class="font-semibold">*) Pastikan sebelum menyimpan data.</p>
            <p class="mt-1">
              {{
                isSimulationMode
                  ? 'Periksa kesesuaian nama obat, signa, jumlah, komposisi racikan, serta apoteker penanggung jawab. Simpan hanya memperbarui draf simulasi lokal; Selesai menandai pemeriksaan selesai di simulasi tanpa mengubah stok atau tagihan.'
                  : 'Periksa kesesuaian nama obat, signa, jumlah, komposisi racikan, serta apoteker penanggung jawab. Klik Simpan untuk menyimpan draf pemeriksaan, atau Selesai untuk menyelesaikan pemeriksaan resep.'
              }}
            </p>
          </template>
        </div>

        <div class="rounded-xl border border-line bg-surface p-4 shadow-sm lg:col-span-6">
          <h2 id="section-summary-heading" class="mb-3 text-xs font-semibold tracking-wide text-fg-muted uppercase">
            Ringkasan
          </h2>
          <dl class="space-y-2.5 text-sm">
            <div class="flex items-center justify-between gap-3">
              <dt class="font-semibold text-fg">Jumlah Total</dt>
              <dd data-testid="grand-total" class="font-mono text-lg font-bold text-fg tabular-nums">
                {{ isTotalCalculable ? formatRupiah(grandTotal) : 'Belum dapat dihitung' }}
              </dd>
            </div>
            <div v-if="!isTotalCalculable" class="text-xs text-warning-strong">
              Total belum dapat dihitung karena sebagian data harga tersimpan tidak tersedia.
            </div>
            <div class="flex items-center justify-between gap-3">
              <dt class="font-semibold text-fg">Status</dt>
              <dd class="flex items-center gap-2">
                <span
                  data-testid="summary-status-badge"
                  class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold uppercase"
                  :class="getPharmacyBadgeClass(getPharmacyStatusTone(sourceOrder.prescriptionStatus))"
                >
                  {{ sourceOrder.prescriptionStatus }}
                </span>
                <span class="text-xs text-fg-muted">
                  ({{ totalActiveCount }} item)
                </span>
              </dd>
            </div>
          </dl>
        </div>
      </section>

      <!-- H. Tombol Bagian Bawah -->
      <section aria-label="Tindakan Dokumen dan Penyimpanan" class="space-y-3 rounded-xl border border-line bg-surface p-4 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div class="flex flex-wrap items-center gap-2">
            <BaseButton variant="secondary" size="sm" class="btn-exam-back" @click="handleBackClick">
              <ArrowLeft class="size-4" aria-hidden="true" />
              <span>Kembali</span>
            </BaseButton>
            <BaseButton
              v-for="docName in PHARMACY_DOCUMENT_GROUPS.left"
              :key="docName"
              variant="secondary"
              size="sm"
              @click="activeDocumentTitle = docName"
            >
              <FileText class="size-3.5" aria-hidden="true" />
              <span>{{ docName }}</span>
            </BaseButton>
          </div>

          <div class="flex flex-wrap items-center gap-2">
            <BaseButton
              v-for="docName in PHARMACY_DOCUMENT_GROUPS.right"
              :key="docName"
              variant="secondary"
              size="sm"
              @click="activeDocumentTitle = docName"
            >
              <FileText class="size-3.5" aria-hidden="true" />
              <span>{{ docName }}</span>
            </BaseButton>
          </div>
        </div>

        <div v-if="!isReadOnly" class="flex flex-wrap items-center justify-end gap-2.5 border-t border-line pt-3">
          <BaseButton
            variant="secondary"
            class="btn-save-draft"
            :disabled="saving"
            :loading="saving"
            @click="handleSaveDraft"
          >
            <Save class="size-4" aria-hidden="true" />
            <span>Simpan</span>
          </BaseButton>

          <BaseButton
            variant="primary"
            class="btn-complete-exam"
            :disabled="saving"
            :loading="saving"
            @click="handleOpenCompleteConfirm"
          >
            <CheckCircle2 class="size-4" aria-hidden="true" />
            <span>Selesai</span>
          </BaseButton>
        </div>
      </section>
    </template>

    <!-- Konfirmasi Hapus Item Satuan -->
    <BaseConfirmDialog
      :open="Boolean(deleteItemTarget)"
      title="Hapus Item Obat"
      :message="
        deleteItemTarget
          ? `Hapus obat '${deleteItemTarget.medicineName}' dari draf resep ini?`
          : ''
      "
      confirm-text="Hapus Item"
      tone="danger"
      @close="deleteItemTarget = null"
      @confirm="confirmDeleteItem"
    />

    <!-- Konfirmasi Hapus Racikan -->
    <BaseConfirmDialog
      :open="Boolean(deleteCompoundTarget)"
      title="Hapus Racikan"
      :message="
        deleteCompoundTarget
          ? `Hapus racikan '${deleteCompoundTarget.name}' beserta seluruh komposisinya dari draf resep ini?`
          : ''
      "
      confirm-text="Hapus Racikan"
      tone="danger"
      @close="deleteCompoundTarget = null"
      @confirm="confirmDeleteCompound"
    />

    <!-- Konfirmasi Selesaikan Pemeriksaan -->
    <BaseConfirmDialog
      :open="Boolean(completeConfirmSummary)"
      title="Selesaikan Pemeriksaan Resep"
      :message="
        completeConfirmSummary
          ? isSimulationMode
            ? `Tandai pemeriksaan order ${completeConfirmSummary.orderId} (${completeConfirmSummary.itemCount} item, total ${formatRupiah(completeConfirmSummary.grandTotal)}) sebagai Selesai? Status penyerahan obat dan Billing tidak berubah.`
            : `Selesaikan pemeriksaan order ${completeConfirmSummary.orderId} (${completeConfirmSummary.itemCount} item, total ${formatRupiah(completeConfirmSummary.grandTotal)})? Setelah selesai, resep hanya dapat dibuka dalam mode baca saja dan status penyerahan obat tetap terpisah.`
          : ''
      "
      confirm-text="Ya, Selesaikan"
      tone="primary"
      :loading="saving"
      @close="completeConfirmSummary = null"
      @confirm="handleConfirmComplete"
    />

    <!-- Konfirmasi Keluar dengan Perubahan Belum Disimpan -->
    <BaseConfirmDialog
      :open="leaveConfirmOpen"
      title="Perubahan Belum Disimpan"
      message="Terdapat perubahan pada draf pemeriksaan resep yang belum disimpan. Keluar dari halaman tanpa menyimpan?"
      confirm-text="Keluar Tanpa Simpan"
      tone="danger"
      @close="cancelLeaveDialog"
      @confirm="confirmLeaveWithoutSave"
    />

    <!-- Pratinjau Dokumen Sintetis -->
    <PharmacyDocumentPreviewModal
      :open="Boolean(activeDocumentTitle)"
      :document-title="activeDocumentTitle"
      :order="sourceOrder"
      :grand-total="grandTotal"
      @close="activeDocumentTitle = ''"
    />
  </div>
</template>
