<script setup>
import { ref, watch } from 'vue'
import { ShieldCheck } from 'lucide-vue-next'
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseField from '@/components/ui/BaseField.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import { fieldControlClass } from '@/components/ui/fieldControlClass'
import {
  BILLING_CLAIM_STATUS_OPTIONS,
  formatRupiah,
  getBillingBadgeClass,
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

const claimStatus = ref('verified')
const claimNotes = ref('')

watch(
  () => [props.isOpen, props.bill],
  ([open, nextBill]) => {
    if (!open || !nextBill) return
    claimStatus.value = nextBill.guarantor_claim_status && nextBill.guarantor_claim_status !== 'not_required'
      ? nextBill.guarantor_claim_status
      : 'verified'
    claimNotes.value = nextBill.guarantor_notes || ''
  },
  { immediate: true },
)

function handleConfirm() {
  if (!props.paymentEnabled || !props.bill || props.submitting) return
  if (claimStatus.value === 'rejected' && !claimNotes.value.trim()) return
  emit('confirm', {
    visitId: props.bill.visit_id ?? props.bill.id,
    claimStatus: claimStatus.value,
    notes: claimNotes.value.trim(),
  })
}
</script>

<template>
  <BaseModal
    :open="Boolean(isOpen && bill)"
    title="Verifikasi Klaim &amp; Berkas Penjamin"
    :description="bill ? `${bill.invoice_number || '—'} • ${bill.visit_number || ''}` : ''"
    size="md"
    :persistent="submitting"
    @close="emit('close')"
  >
    <div v-if="bill" class="space-y-4 text-sm">
      <div class="space-y-2 rounded-lg border border-line bg-canvas p-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <span class="font-semibold text-fg">{{ bill.patient_name }}</span>
          <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="getBillingBadgeClass('neutral')">
            {{ bill.medical_record_number }}
          </span>
        </div>
        <p class="text-xs text-fg-muted">{{ bill.polyclinic }} &bull; {{ bill.doctor }}</p>
        <div class="grid grid-cols-2 gap-2 pt-2 text-xs">
          <div>
            <span class="block text-fg-muted">Penjamin</span>
            <span class="font-semibold text-fg">{{ bill.guarantor_type }} ({{ bill.guarantor_detail }})</span>
          </div>
          <div>
            <span class="block text-fg-muted">Total Tagihan Bersih</span>
            <span class="font-mono font-bold text-fg">{{ formatRupiah(bill.net_total ?? bill.verified_subtotal) }}</span>
          </div>
        </div>
      </div>

      <BaseAlert tone="info">
        Verifikasi klaim penjamin ini dicatat pada loket Billing secara lokal dan <strong>terpisah dari bridging BPJS VClaim / E-Klaim online</strong> (belum terhubung ke host eksternal).
      </BaseAlert>

      <div>
        <label for="verify-claim-status" class="mb-1.5 block text-xs font-semibold text-fg">
          Status Verifikasi Penjamin
        </label>
        <select
          id="verify-claim-status"
          v-model="claimStatus"
          :disabled="submitting"
          :class="fieldControlClass()"
        >
          <option v-for="opt in BILLING_CLAIM_STATUS_OPTIONS" :key="opt.value" :value="opt.value">
            {{ opt.label }}
          </option>
        </select>
      </div>

      <BaseField
        id="verify-claim-notes"
        v-slot="field"
        :label="claimStatus === 'rejected' ? 'Alasan Penolakan Klaim (Wajib)' : 'Catatan Verifikasi / No. SEP Lokal'"
      >
        <BaseInput
          v-bind="field"
          v-model="claimNotes"
          type="text"
          placeholder="Catatan pemeriksaan berkas penjamin..."
          :disabled="submitting"
        />
      </BaseField>
    </div>

    <template #footer>
      <BaseButton variant="secondary" :disabled="submitting" @click="emit('close')">Tutup</BaseButton>
      <BaseButton
        variant="primary"
        :loading="submitting"
        :disabled="!paymentEnabled || (claimStatus === 'rejected' && !claimNotes.trim())"
        @click="handleConfirm"
      >
        <ShieldCheck class="size-4" aria-hidden="true" />
        <span>Simpan Verifikasi Penjamin</span>
      </BaseButton>
    </template>
  </BaseModal>
</template>
