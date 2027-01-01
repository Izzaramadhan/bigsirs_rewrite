<script setup>
import { computed, ref, watch } from 'vue'
import { PackageCheck, RefreshCw, Save, X } from 'lucide-vue-next'
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import {
  DISPENSING_STATUS,
  getPharmacyBadgeClass,
  getPharmacyStatusTone,
  PHARMACY_STATUS,
  resolveMatchedDispensingStaffId,
} from '@/composables/pharmacy/pharmacy.helpers'
import { savePharmacyOrderDispensing } from '@/composables/pharmacy/pharmacy.store'
import { mockPharmacyStaff } from '@/mocks/pharmacy'
import { useAuthStore } from '@/stores/auth'
import PharmacySearchableSelect from './PharmacySearchableSelect.vue'

const props = defineProps({
  open: {
    type: Boolean,
    default: false,
  },
  mode: {
    type: String,
    default: 'mock',
    validator: (value) => ['api', 'mock'].includes(value),
  },
  order: {
    type: Object,
    default: null,
  },
  staffList: {
    type: Array,
    default: null,
  },
  loading: {
    type: Boolean,
    default: false,
  },
  loadError: {
    type: String,
    default: '',
  },
  saveHandler: {
    type: Function,
    default: null,
  },
})

const emit = defineEmits(['close', 'saved', 'refresh-order', 'retry-load', 'check-latest'])

const selectedStaffId = ref('')
const validationError = ref('')
const saveError = ref('')
const saving = ref(false)
const canCheckLatestAfterNetworkError = ref(false)
const attemptIdempotencyKey = ref('')
const staffSelectRef = ref(null)

function generateAttemptIdempotencyKey() {
  if (typeof globalThis.crypto?.randomUUID === 'function') {
    return `dispense-${globalThis.crypto.randomUUID()}`
  }
  return `dispense-${Date.now()}-${Math.random().toString(36).slice(2, 10)}`
}

function readLoggedInUser() {
  try {
    return useAuthStore().user
  } catch {
    return null
  }
}

const isApiMode = computed(() => props.mode === 'api' || props.order?.source === 'api')

const resolvedStaffList = computed(() => {
  if (Array.isArray(props.staffList)) {
    return props.staffList
  }
  return isApiMode.value ? [] : mockPharmacyStaff.dispensingStaff
})

const staffOptions = computed(() =>
  resolvedStaffList.value.map((staff) => ({
    id: String(staff.id),
    name: String(staff.name),
    sublabel: staff.role || '',
  })),
)

const isAlreadyDispensed = computed(
  () => props.order?.dispensingStatus === DISPENSING_STATUS.SUDAH_DISERAHKAN,
)

const isEligibleByOrder = computed(() => {
  if (isApiMode.value) {
    return props.order?.canDispense === true
  }
  return props.order?.prescriptionStatus === PHARMACY_STATUS.SELESAI
})

const eligibilityBlockMessage = computed(() => {
  if (isApiMode.value) {
    return (
      props.order?.blockedReason ||
      `Penyerahan obat hanya dapat disimpan apabila status resep sudah ${PHARMACY_STATUS.SELESAI}.`
    )
  }
  return ''
})

const hasStaffCatalog = computed(() => staffOptions.value.length > 0)

const canSubmit = computed(
  () =>
    Boolean(props.order) &&
    !props.loading &&
    !props.loadError &&
    !isAlreadyDispensed.value &&
    isEligibleByOrder.value &&
    hasStaffCatalog.value &&
    !saving.value,
)

function resetLocalState() {
  validationError.value = ''
  saveError.value = ''
  saving.value = false
  canCheckLatestAfterNetworkError.value = false
  attemptIdempotencyKey.value = generateAttemptIdempotencyKey()
  if (props.open && props.order && !props.loading && !isAlreadyDispensed.value) {
    selectedStaffId.value = resolveMatchedDispensingStaffId(readLoggedInUser(), resolvedStaffList.value)
  } else {
    selectedStaffId.value = ''
  }
}

watch(
  [() => props.open, () => props.order?.id, () => props.order?.dispensingStatus],
  ([isOpen]) => {
    if (isOpen) {
      resetLocalState()
    } else {
      selectedStaffId.value = ''
      validationError.value = ''
      saveError.value = ''
      saving.value = false
      canCheckLatestAfterNetworkError.value = false
      attemptIdempotencyKey.value = ''
    }
  },
  { immediate: true },
)

watch(
  [() => props.loading, () => resolvedStaffList.value],
  ([isLoading, list]) => {
    if (
      props.open &&
      !isLoading &&
      props.order &&
      !isAlreadyDispensed.value &&
      !selectedStaffId.value &&
      list.length > 0
    ) {
      selectedStaffId.value = resolveMatchedDispensingStaffId(readLoggedInUser(), list)
    }
  },
)

function handleSelectStaff(nextId) {
  if (String(nextId) !== String(selectedStaffId.value)) {
    // Ganti kunci idempotensi jika petugas berubah agar server menolak payload berbeda secara bersih.
    attemptIdempotencyKey.value = generateAttemptIdempotencyKey()
    canCheckLatestAfterNetworkError.value = false
  }
  selectedStaffId.value = nextId
  if (nextId) {
    validationError.value = ''
  }
  saveError.value = ''
}

function handleRequestClose() {
  if (saving.value) return
  emit('close')
}

async function handleSubmit() {
  if (
    saving.value ||
    props.loading ||
    props.loadError ||
    !props.order ||
    isAlreadyDispensed.value
  ) {
    return
  }

  if (!isEligibleByOrder.value) {
    saveError.value =
      eligibilityBlockMessage.value ||
      `Penyerahan obat hanya dapat disimpan apabila status resep sudah ${PHARMACY_STATUS.SELESAI}.`
    return
  }

  if (!hasStaffCatalog.value) {
    saveError.value = 'Belum ada petugas penyerahan obat yang tersedia.'
    return
  }

  const chosenId = String(selectedStaffId.value || '').trim()
  const isValidOption = staffOptions.value.some((opt) => opt.id === chosenId)
  if (!chosenId || !isValidOption) {
    validationError.value = 'Petugas wajib dipilih.'
    staffSelectRef.value?.focusTrigger?.()
    return
  }

  if (isApiMode.value && typeof props.saveHandler !== 'function') {
    saveError.value = 'Layanan penyimpanan penyerahan obat ke server belum tersedia.'
    return
  }

  if (!attemptIdempotencyKey.value) {
    attemptIdempotencyKey.value = generateAttemptIdempotencyKey()
  }

  saving.value = true
  saveError.value = ''
  validationError.value = ''
  canCheckLatestAfterNetworkError.value = false

  try {
    const executor =
      typeof props.saveHandler === 'function'
        ? props.saveHandler
        : (orderId, staffId) =>
            savePharmacyOrderDispensing(orderId, staffId, {
              dispensingStaffList: resolvedStaffList.value,
            })

    const res = await Promise.resolve(
      executor(props.order.id, chosenId, {
        idempotencyKey: attemptIdempotencyKey.value,
        expectedVersion: props.order?.version ?? null,
      }),
    )

    if (res?.ok) {
      emit('saved', res.order)
      return
    }

    if ((res?.alreadyDispensed || res?.conflict) && res?.latestOrder) {
      saveError.value =
        res.error || 'Penyerahan obat untuk order ini sudah tercatat dan bersifat baca saja.'
      emit('refresh-order', res.latestOrder)
      return
    }

    if (res?.fieldError) {
      validationError.value = res.fieldError
      staffSelectRef.value?.focusTrigger?.()
      return
    }

    if (res?.isNetworkError) {
      canCheckLatestAfterNetworkError.value = true
    }

    saveError.value =
      res?.error ||
      (isApiMode.value
        ? 'Gagal menyimpan penyerahan obat ke server. Silakan coba lagi.'
        : 'Gagal menyimpan penyerahan obat di simulasi. Silakan coba lagi.')
  } catch (err) {
    saveError.value =
      err?.message ||
      (isApiMode.value
        ? 'Gagal menyimpan penyerahan obat ke server. Silakan coba lagi.'
        : 'Gagal menyimpan penyerahan obat di simulasi. Silakan coba lagi.')
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <BaseModal
    :open="open && Boolean(order)"
    size="lg"
    title="Penyerahan Obat"
    :persistent="saving"
    :trap-focus="true"
    @close="handleRequestClose"
  >
    <template #title>
      <span class="inline-flex items-center gap-2.5">
        <PackageCheck class="size-5 text-primary" aria-hidden="true" />
        <span>Penyerahan Obat</span>
      </span>
    </template>

    <div v-if="order" class="space-y-4">
      <!-- Identifikasi Order Ringkas -->
      <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-line bg-canvas/60 px-3.5 py-2.5 text-xs">
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
          <span class="font-mono font-semibold text-fg">{{ order.id }}</span>
          <span class="text-fg-muted">·</span>
          <span class="font-semibold text-fg">{{ order.patientName || '—' }}</span>
          <span v-if="order.medicalRecordNumber" class="text-fg-muted">
            ({{ order.medicalRecordNumber }})
          </span>
          <span
            class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold"
            :class="getPharmacyBadgeClass(getPharmacyStatusTone(order.prescriptionStatus))"
          >
            {{ order.prescriptionStatus }}
          </span>
          <span class="text-fg-muted">· {{ order.dispensingStatus || DISPENSING_STATUS.BELUM_DISERAHKAN }}</span>
        </div>
        <span
          v-if="!isApiMode"
          class="rounded-full border border-primary/25 bg-primary-subtle px-2.5 py-0.5 text-[11px] font-medium text-primary-strong"
        >
          Data simulasi
        </span>
      </div>

      <div v-if="loading" class="rounded-lg border border-line bg-canvas/40 px-4 py-6 text-center text-sm text-fg-muted">
        Memuat status penyerahan obat terbaru...
      </div>

      <BaseAlert v-else-if="loadError" tone="danger">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <span>{{ loadError }}</span>
          <BaseButton size="sm" variant="secondary" class="btn-retry-load-dispense" @click="emit('retry-load')">
            <RefreshCw class="size-3.5" aria-hidden="true" />
            <span>Coba Lagi</span>
          </BaseButton>
        </div>
      </BaseAlert>

      <template v-else>
        <BaseAlert v-if="saveError" tone="danger">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <span>{{ saveError }}</span>
            <BaseButton
              v-if="isApiMode && canCheckLatestAfterNetworkError"
              size="sm"
              variant="secondary"
              class="btn-check-latest-dispense"
              @click="emit('check-latest')"
            >
              <RefreshCw class="size-3.5" aria-hidden="true" />
              <span>Periksa Status Terbaru</span>
            </BaseButton>
          </div>
        </BaseAlert>

        <!-- Mode B: Sudah diserahkan (Baca Saja) -->
        <template v-if="isAlreadyDispensed">
          <BaseAlert tone="info">
            Penyerahan obat untuk order ini sudah tercatat dan ditampilkan dalam mode baca saja.
          </BaseAlert>

          <dl class="space-y-2.5 rounded-lg border border-line bg-canvas/40 p-4 text-sm">
            <div class="grid grid-cols-1 gap-1 sm:grid-cols-12 sm:items-center">
              <dt class="font-medium text-fg-muted sm:col-span-4">Status Penyerahan</dt>
              <dd class="font-semibold text-success-strong sm:col-span-8">
                {{ order.dispensingStatus }}
              </dd>
            </div>
            <div class="grid grid-cols-1 gap-1 sm:grid-cols-12 sm:items-center">
              <dt class="font-medium text-fg-muted sm:col-span-4">Petugas</dt>
              <dd class="font-medium text-fg sm:col-span-8">
                {{ order.dispensingStaffName || '—' }}
              </dd>
            </div>
            <div class="grid grid-cols-1 gap-1 sm:grid-cols-12 sm:items-center">
              <dt class="font-medium text-fg-muted sm:col-span-4">Waktu Penyerahan</dt>
              <dd class="font-mono text-xs text-fg sm:col-span-8">
                {{ order.dispensedAt || '—' }}
              </dd>
            </div>
          </dl>
        </template>

        <!-- Mode A: Belum diserahkan -->
        <template v-else>
          <BaseAlert v-if="!isEligibleByOrder" tone="warning">
            <template v-if="isApiMode">
              {{ eligibilityBlockMessage }}
            </template>
            <template v-else>
              Resep masih berstatus <strong>{{ order.prescriptionStatus }}</strong>. Pada tahap simulasi awal, tombol Simpan hanya diaktifkan untuk resep berstatus <strong>{{ PHARMACY_STATUS.SELESAI }}</strong> (asumsi sementara sambil menunggu konfirmasi kebijakan perusahaan).
            </template>
          </BaseAlert>

          <BaseAlert v-else-if="!hasStaffCatalog" tone="warning">
            Belum ada petugas penyerahan obat yang tersedia.
          </BaseAlert>

          <div class="py-2">
            <div class="grid grid-cols-1 gap-2 sm:grid-cols-12 sm:items-center sm:gap-4">
              <label
                for="dispense-staff-select"
                class="text-sm font-medium text-fg sm:col-span-3"
              >
                Petugas <span class="text-danger" aria-hidden="true">*</span>
              </label>

              <div class="sm:col-span-9">
                <PharmacySearchableSelect
                  id="dispense-staff-select"
                  ref="staffSelectRef"
                  :model-value="selectedStaffId"
                  :options="staffOptions"
                  label="Petugas"
                  placeholder="Pilih petugas"
                  search-placeholder="Cari nama petugas..."
                  empty-text="Petugas tidak ditemukan."
                  :disabled="saving || !hasStaffCatalog || !isEligibleByOrder"
                  :invalid="Boolean(validationError)"
                  portal
                  wrap-label
                  @update:model-value="handleSelectStaff"
                />
                <p
                  v-if="validationError"
                  id="dispense-staff-error"
                  role="alert"
                  class="mt-1.5 text-xs font-medium text-danger"
                >
                  {{ validationError }}
                </p>
              </div>
            </div>
          </div>
        </template>
      </template>
    </div>

    <template #footer>
      <div class="flex w-full items-center justify-center gap-3">
        <template v-if="isAlreadyDispensed || loadError">
          <BaseButton
            variant="secondary"
            class="btn-close-dispense-modal"
            @click="handleRequestClose"
          >
            <X class="size-4" aria-hidden="true" />
            <span>Tutup</span>
          </BaseButton>
        </template>
        <template v-else>
          <BaseButton
            variant="primary"
            class="btn-save-dispense"
            :disabled="!canSubmit"
            :loading="saving"
            @click="handleSubmit"
          >
            <Save class="size-4" aria-hidden="true" />
            <span>{{ saving ? 'Menyimpan...' : 'Simpan' }}</span>
          </BaseButton>
          <BaseButton
            variant="secondary"
            class="btn-cancel-dispense"
            :disabled="saving"
            @click="handleRequestClose"
          >
            <X class="size-4" aria-hidden="true" />
            <span>Batal</span>
          </BaseButton>
        </template>
      </div>
    </template>
  </BaseModal>
</template>
