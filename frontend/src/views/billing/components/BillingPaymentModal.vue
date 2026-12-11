<script setup>
import { computed, ref, watch } from 'vue'
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseField from '@/components/ui/BaseField.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import { fieldControlClass } from '@/components/ui/fieldControlClass'
import {
  BILLING_PAYMENT_METHODS,
  BILLING_READ_ONLY_MESSAGE,
  formatRupiah,
} from '@/composables/billing/billing.helpers'

const props = defineProps({
  isOpen: {
    type: Boolean,
    default: false,
  },
  bill: {
    type: Object,
    default: null,
  },
  paymentEnabled: {
    type: Boolean,
    default: true,
  },
  submitting: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['close', 'confirm'])

const selectedMethod = ref('Tunai')
const paymentAmount = ref(0)
const tenderedAmount = ref(0)
const referenceNumber = ref('')
const notes = ref('')

watch(
  () => [props.isOpen, props.bill],
  ([open, nextBill]) => {
    if (!open || !nextBill) return
    const remaining = Math.max(0, Number(nextBill.remaining_balance ?? 0))
    selectedMethod.value = 'Tunai'
    paymentAmount.value = remaining
    tenderedAmount.value = remaining
    referenceNumber.value = ''
    notes.value = ''
  },
  { immediate: true },
)

watch(paymentAmount, (nextVal) => {
  if (selectedMethod.value !== 'Tunai') {
    tenderedAmount.value = Number(nextVal) || 0
  } else if (Number(tenderedAmount.value) < Number(nextVal)) {
    tenderedAmount.value = Number(nextVal) || 0
  }
})

watch(selectedMethod, (method) => {
  if (method !== 'Tunai') {
    tenderedAmount.value = Number(paymentAmount.value) || 0
  }
})

const remainingBalance = computed(() => Math.max(0, Number(props.bill?.remaining_balance ?? 0)))

const effectiveTendered = computed(() =>
  selectedMethod.value === 'Tunai'
    ? Math.max(0, Number(tenderedAmount.value) || 0)
    : Math.max(0, Number(paymentAmount.value) || 0),
)

const changeAmount = computed(() => {
  if (selectedMethod.value !== 'Tunai') return 0
  const amt = Number(paymentAmount.value) || 0
  return Math.max(0, effectiveTendered.value - amt)
})

const isConfirmed = computed(() => props.bill?.bill_status === 'confirmed')

const validationError = computed(() => {
  if (!props.bill) return 'Data tagihan tidak tersedia.'
  if (props.bill.needs_reconciliation) {
    return 'Tagihan ini memiliki header lama ambigu tanpa id_visit. Selesaikan rekonsiliasi kunjungan terlebih dahulu.'
  }
  if (!isConfirmed.value) {
    return 'Pembayaran hanya dapat diproses setelah seluruh komponen biaya dikonfirmasi pada halaman rincian.'
  }
  if ((Number(props.bill.unpriced_item_count) || 0) > 0) {
    return 'Masih terdapat komponen yang belum memiliki tarif valid.'
  }
  const amt = Number(paymentAmount.value)
  if (!Number.isInteger(amt) || amt <= 0) {
    return 'Nominal pembayaran harus berupa bilangan bulat lebih dari Rp 0.'
  }
  if (amt > remainingBalance.value) {
    return `Nominal pembayaran melebihi sisa tagihan (${formatRupiah(remainingBalance.value)}).`
  }
  if (selectedMethod.value === 'Tunai' && effectiveTendered.value < amt) {
    return 'Nominal uang diterima tunai tidak boleh lebih kecil dari nominal pembayaran.'
  }
  return ''
})

const canSubmit = computed(
  () => props.paymentEnabled && !props.submitting && validationError.value === '',
)

function handleConfirm() {
  if (!canSubmit.value || !props.bill) return
  emit('confirm', {
    visitId: props.bill.visit_id ?? props.bill.id,
    payment_method: selectedMethod.value,
    amount: Math.round(Number(paymentAmount.value)),
    tendered_amount: Math.round(effectiveTendered.value),
    reference_number: referenceNumber.value.trim() || null,
    notes: notes.value.trim() || null,
  })
}
</script>

<template>
  <BaseModal
    :open="Boolean(isOpen && bill)"
    title="Proses Pembayaran Kasir"
    :description="bill ? `${bill.patient_name} • ${bill.invoice_number || bill.visit_number || ''}` : ''"
    size="md"
    :persistent="submitting"
    @close="emit('close')"
  >
    <div v-if="bill" class="space-y-4 text-sm">
      <BaseAlert v-if="!paymentEnabled" tone="warning">
        {{ BILLING_READ_ONLY_MESSAGE }}
      </BaseAlert>

      <BaseAlert v-else-if="validationError" tone="warning">
        {{ validationError }}
      </BaseAlert>

      <div class="grid grid-cols-2 gap-3 rounded-lg border border-line bg-canvas p-4 sm:grid-cols-3">
        <div>
          <span class="block text-xs text-fg-muted">Total Bersih</span>
          <span class="font-mono font-bold text-fg">{{ formatRupiah(bill.net_total ?? bill.verified_subtotal) }}</span>
        </div>
        <div>
          <span class="block text-xs text-fg-muted">Sudah Dibayar</span>
          <span class="font-mono font-semibold text-success-strong">{{ formatRupiah(bill.paid_amount) }}</span>
        </div>
        <div>
          <span class="block text-xs text-fg-muted">Sisa Tagihan</span>
          <span class="font-mono font-bold text-danger-strong">{{ formatRupiah(bill.remaining_balance) }}</span>
        </div>
      </div>

      <div>
        <label for="payment-modal-method" class="mb-1.5 block text-xs font-semibold text-fg">
          Metode Pembayaran
        </label>
        <select
          id="payment-modal-method"
          v-model="selectedMethod"
          :disabled="!paymentEnabled || submitting"
          :class="fieldControlClass()"
        >
          <option v-for="m in BILLING_PAYMENT_METHODS" :key="m.value" :value="m.value">
            {{ m.label }}
          </option>
        </select>
      </div>

      <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <BaseField id="pay-amount" v-slot="field" label="Nominal Dibayarkan ke Tagihan (Rp)">
          <BaseInput
            v-bind="field"
            v-model.number="paymentAmount"
            type="number"
            min="1"
            :max="remainingBalance"
            :disabled="!paymentEnabled || submitting || !isConfirmed"
          />
        </BaseField>

        <BaseField
          v-if="selectedMethod === 'Tunai'"
          id="pay-tendered"
          v-slot="field"
          label="Uang Diterima Tunai (Rp)"
        >
          <BaseInput
            v-bind="field"
            v-model.number="tenderedAmount"
            type="number"
            min="1"
            :disabled="!paymentEnabled || submitting || !isConfirmed"
          />
        </BaseField>

        <BaseField
          v-else
          id="pay-ref"
          v-slot="field"
          label="Nomor Referensi Transaksi"
        >
          <BaseInput
            v-bind="field"
            v-model="referenceNumber"
            type="text"
            placeholder="No. approval / QRIS / mutasi"
            :disabled="!paymentEnabled || submitting || !isConfirmed"
          />
        </BaseField>
      </div>

      <div v-if="selectedMethod === 'Tunai'" class="flex items-center justify-between rounded-lg border border-line bg-canvas px-4 py-2.5 text-xs">
        <span class="text-fg-muted">Kembalian (Kembali):</span>
        <strong class="font-mono text-sm text-success-strong">{{ formatRupiah(changeAmount) }}</strong>
      </div>

      <BaseField id="pay-notes" v-slot="field" label="Catatan Kasir (Opsional)">
        <BaseInput
          v-bind="field"
          v-model="notes"
          type="text"
          placeholder="Keterangan pembayaran..."
          :disabled="!paymentEnabled || submitting"
        />
      </BaseField>
    </div>

    <template #footer>
      <BaseButton variant="secondary" :disabled="submitting" @click="emit('close')">Tutup</BaseButton>
      <BaseButton
        variant="primary"
        :loading="submitting"
        :disabled="!canSubmit"
        @click="handleConfirm"
      >
        Simpan Pembayaran
      </BaseButton>
    </template>
  </BaseModal>
</template>
