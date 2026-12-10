<script setup>
import { computed, ref, watch } from 'vue'
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseField from '@/components/ui/BaseField.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import { fieldControlClass } from '@/components/ui/fieldControlClass'
import {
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
    default: false,
  },
})

const emit = defineEmits(['close', 'confirm'])

const selectedMethod = ref('Tunai')
const paymentAmount = ref(0)

watch(
  () => props.bill,
  (nextBill) => {
    paymentAmount.value = Number(nextBill?.remaining_balance ?? 0)
  },
  { immediate: true },
)

const isAmountValid = computed(
  () =>
    Boolean(props.bill) &&
    Number(paymentAmount.value) > 0 &&
    Number(paymentAmount.value) <= Number(props.bill.remaining_balance ?? 0),
)

function handleConfirm() {
  if (!props.paymentEnabled || !isAmountValid.value || !props.bill) return
  emit('confirm', {
    billId: props.bill.id,
    amount: Number(paymentAmount.value),
    method: selectedMethod.value,
  })
}
</script>

<template>
  <BaseModal
    :open="Boolean(isOpen && bill)"
    title="Pembayaran Tagihan Rawat Jalan"
    :description="bill ? `${bill.patient_name} • ${bill.invoice_number || bill.visit_number || ''}` : ''"
    size="md"
    @close="emit('close')"
  >
    <div v-if="bill" class="space-y-4 text-sm">
      <BaseAlert v-if="!paymentEnabled" tone="warning">
        <strong>Mode Baca Saja:</strong> {{ BILLING_READ_ONLY_MESSAGE }}
      </BaseAlert>

      <div class="grid grid-cols-2 gap-3 rounded-lg border border-line bg-canvas p-4">
        <div>
          <span class="block text-xs text-fg-muted">Total Terverifikasi</span>
          <span class="font-mono font-bold text-fg">{{ formatRupiah(bill.verified_subtotal ?? bill.total_amount) }}</span>
        </div>
        <div>
          <span class="block text-xs text-fg-muted">Sisa Tagihan Server</span>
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
          :disabled="!paymentEnabled"
          :class="fieldControlClass()"
        >
          <option value="Tunai">Tunai</option>
          <option value="QRIS">QRIS</option>
          <option value="EDC">Debit / EDC</option>
          <option value="Transfer">Transfer Bank</option>
        </select>
      </div>

      <BaseField id="pay-amount" v-slot="field" label="Nominal Pembayaran (Rp)">
        <BaseInput
          v-bind="field"
          v-model.number="paymentAmount"
          type="number"
          min="1"
          :disabled="!paymentEnabled"
        />
      </BaseField>
    </div>

    <template #footer>
      <BaseButton variant="secondary" @click="emit('close')">Tutup</BaseButton>
      <BaseButton
        variant="primary"
        :disabled="!paymentEnabled || !isAmountValid"
        @click="handleConfirm"
      >
        Simpan Pembayaran
      </BaseButton>
    </template>
  </BaseModal>
</template>
