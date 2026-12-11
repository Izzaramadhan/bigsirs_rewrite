<script setup>
import { computed, ref, watch } from 'vue'
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseField from '@/components/ui/BaseField.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import { formatRupiah } from '@/composables/billing/billing.helpers'

const props = defineProps({
  isOpen: {
    type: Boolean,
    default: false,
  },
  mode: {
    type: String,
    default: 'discount', // 'discount' | 'cancel_item' | 'reverse_payment' | 'cancel_bill'
  },
  title: {
    type: String,
    default: '',
  },
  description: {
    type: String,
    default: '',
  },
  initialDiscount: {
    type: Number,
    default: 0,
  },
  maxDiscount: {
    type: Number,
    default: 0,
  },
  minReasonLength: {
    type: Number,
    default: 3,
  },
  submitting: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['close', 'confirm'])

const reason = ref('')
const discountValue = ref(0)

watch(
  () => [props.isOpen, props.initialDiscount],
  ([open]) => {
    if (!open) return
    reason.value = ''
    discountValue.value = Number(props.initialDiscount ?? 0)
  },
  { immediate: true },
)

const isDiscountMode = computed(() => props.mode === 'discount')
const isDangerMode = computed(() => props.mode !== 'discount')

const validationError = computed(() => {
  if (isDiscountMode.value) {
    const val = Number(discountValue.value)
    if (!Number.isInteger(val) || val < 0) return 'Nominal diskon harus >= Rp 0.'
    if (val > props.maxDiscount) return `Diskon tagihan melebihi batas subtotal item (${formatRupiah(props.maxDiscount)}).`
  }
  if (reason.value.trim().length < props.minReasonLength) {
    return `Alasan wajib diisi minimal ${props.minReasonLength} karakter.`
  }
  return ''
})

function handleSubmit() {
  if (props.submitting || validationError.value) return
  emit('confirm', {
    mode: props.mode,
    reason: reason.value.trim(),
    discount: isDiscountMode.value ? Math.round(Number(discountValue.value)) : undefined,
  })
}
</script>

<template>
  <BaseModal
    :open="isOpen"
    :title="title"
    :description="description"
    size="sm"
    :persistent="submitting"
    @close="emit('close')"
  >
    <div class="space-y-4 text-sm">
      <BaseAlert v-if="mode === 'reverse_payment'" tone="warning">
        Pembalikan pembayaran akan menghitung ulang sisa tagihan kunjungan dan tetap mempertahankan riwayat transaksi sebelumnya.
      </BaseAlert>
      <BaseAlert v-else-if="mode === 'cancel_bill'" tone="warning">
        Pembatalan hanya dapat dilakukan untuk tagihan yang belum dibayar dan wajib menyertakan alasan resmi.
      </BaseAlert>

      <BaseField
        v-if="isDiscountMode"
        id="bill-discount-input"
        v-slot="field"
        :label="`Diskon Tingkat Tagihan (Maks. ${formatRupiah(maxDiscount)})`"
      >
        <BaseInput
          v-bind="field"
          v-model.number="discountValue"
          type="number"
          min="0"
          :max="maxDiscount"
          :disabled="submitting"
        />
      </BaseField>

      <BaseField id="billing-action-reason" v-slot="field" label="Alasan Perubahan / Pembatalan (Wajib)">
        <textarea
          v-bind="field"
          v-model="reason"
          rows="3"
          :disabled="submitting"
          placeholder="Tuliskan alasan yang jelas untuk tercatat pada audit log..."
          class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-sm text-fg focus:border-primary focus:outline-none"
        />
      </BaseField>

      <p v-if="validationError" class="text-xs text-danger-strong">{{ validationError }}</p>
    </div>

    <template #footer>
      <BaseButton variant="secondary" :disabled="submitting" @click="emit('close')">Batal</BaseButton>
      <BaseButton
        :variant="isDangerMode ? 'danger' : 'primary'"
        :loading="submitting"
        :disabled="Boolean(validationError)"
        @click="handleSubmit"
      >
        Simpan
      </BaseButton>
    </template>
  </BaseModal>
</template>
