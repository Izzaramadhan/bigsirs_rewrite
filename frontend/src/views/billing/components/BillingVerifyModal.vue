<script setup>
import { ShieldCheck } from 'lucide-vue-next'
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import {
  BILLING_READ_ONLY_MESSAGE,
  formatRupiah,
  getBillingBadgeClass,
} from '@/composables/billing/billing.helpers'

defineProps({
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
</script>

<template>
  <BaseModal
    :open="Boolean(isOpen && bill)"
    title="Verifikasi Klaim &amp; Berkas Penjamin"
    :description="bill ? `${bill.invoice_number || '—'} • ${bill.visit_number || ''}` : ''"
    size="md"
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
            <span class="block text-fg-muted">Total Terverifikasi</span>
            <span class="font-mono font-bold text-fg">{{ formatRupiah(bill.verified_subtotal ?? bill.total_amount) }}</span>
          </div>
        </div>
      </div>

      <BaseAlert v-if="!paymentEnabled" tone="warning">
        <strong>Mode Baca Saja:</strong> {{ BILLING_READ_ONLY_MESSAGE }} Verifikasi klaim penjamin tidak dapat dikirim sebelum endpoint backend tersedia.
      </BaseAlert>
    </div>

    <template #footer>
      <BaseButton variant="secondary" @click="emit('close')">Tutup</BaseButton>
      <BaseButton
        variant="primary"
        :disabled="!paymentEnabled"
        @click="emit('confirm', bill.id)"
      >
        <ShieldCheck class="size-4" aria-hidden="true" />
        <span>Konfirmasi Verifikasi Klaim</span>
      </BaseButton>
    </template>
  </BaseModal>
</template>
