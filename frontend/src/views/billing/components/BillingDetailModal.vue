<script setup>
import { CreditCard, FileText, Printer, ShieldCheck } from 'lucide-vue-next'
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseDataTable from '@/components/ui/BaseDataTable.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import {
  computeOrderLineTotal,
  formatRupiah,
  getBillingBadgeClass,
  getBillingPaymentTone,
  getClaimStatusLabel,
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
    default: true,
  },
})

const emit = defineEmits(['close', 'open-order', 'open-payment', 'open-verify', 'open-receipt'])

const itemColumns = [
  { key: 'jenis', label: 'Jenis', class: 'font-mono' },
  { key: 'name', label: 'Uraian Item' },
  { key: 'qty', label: 'Qty', align: 'right', class: 'font-mono' },
  { key: 'subtotal', label: 'Subtotal', align: 'right', class: 'font-mono' },
]
</script>

<template>
  <BaseModal
    :open="Boolean(isOpen && bill)"
    title="Rincian Tagihan Kunjungan"
    :description="bill ? `${bill.invoice_number || '—'} • ${bill.visit_number || ''}` : ''"
    size="lg"
    @close="emit('close')"
  >
    <div v-if="bill" class="space-y-5 text-sm">
      <div class="grid grid-cols-1 gap-3 rounded-lg border border-line bg-canvas p-4 sm:grid-cols-2">
        <div>
          <span class="block text-xs text-fg-muted">Pasien</span>
          <span class="font-semibold text-fg">{{ bill.patient_name }} ({{ bill.medical_record_number }})</span>
        </div>
        <div>
          <span class="block text-xs text-fg-muted">Poliklinik &amp; DPJP</span>
          <span class="text-fg">{{ bill.polyclinic }} &bull; {{ bill.doctor }}</span>
        </div>
        <div>
          <span class="block text-xs text-fg-muted">Penjamin &amp; Verifikasi</span>
          <span class="font-medium text-fg">{{ bill.guarantor_type }} &bull; {{ getClaimStatusLabel(bill.guarantor_claim_status) }}</span>
        </div>
        <div>
          <span class="block text-xs text-fg-muted">Status Tagihan</span>
          <span
            class="mt-1 inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
            :class="getBillingBadgeClass(getBillingPaymentTone(bill.status))"
          >
            {{ bill.status }}
          </span>
        </div>
      </div>

      <BaseAlert v-if="bill.needs_reconciliation" tone="warning">
        {{ bill.reconciliation_reason || 'Tagihan memerlukan rekonsiliasi header lama sebelum dapat diproses.' }}
      </BaseAlert>

      <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="rounded-lg border border-line p-3">
          <span class="block text-xs text-fg-muted">Subtotal Item</span>
          <span class="font-mono font-bold text-fg">{{ formatRupiah(bill.verified_subtotal ?? bill.total_amount) }}</span>
        </div>
        <div class="rounded-lg border border-line p-3">
          <span class="block text-xs text-fg-muted">Diskon Tagihan</span>
          <span class="font-mono font-semibold text-fg">{{ formatRupiah(bill.bill_discount ?? bill.recorded_discount) }}</span>
        </div>
        <div class="rounded-lg border border-line p-3">
          <span class="block text-xs text-fg-muted">Sudah Dibayar</span>
          <span class="font-mono font-semibold text-success-strong">{{ formatRupiah(bill.paid_amount) }}</span>
        </div>
        <div class="rounded-lg border border-line p-3">
          <span class="block text-xs text-fg-muted">Sisa Tagihan</span>
          <span class="font-mono font-bold text-danger-strong">{{ formatRupiah(bill.remaining_balance) }}</span>
        </div>
      </div>

      <BaseDataTable
        v-if="Array.isArray(bill.items) && bill.items.length > 0"
        :columns="itemColumns"
        :rows="bill.items"
        caption="Rincian item tagihan kunjungan"
      >
        <template #cell-subtotal="{ row }">
          <span v-if="computeOrderLineTotal(row) === null" class="text-xs text-warning-strong">Belum Bertarif</span>
          <span v-else class="font-mono">{{ formatRupiah(computeOrderLineTotal(row)) }}</span>
        </template>
      </BaseDataTable>
    </div>

    <template #footer>
      <BaseButton variant="secondary" @click="emit('close')">Tutup</BaseButton>
      <BaseButton variant="secondary" @click="emit('open-order', bill)">
        <FileText class="size-4" aria-hidden="true" />
        <span>Buka Kasir</span>
      </BaseButton>
      <BaseButton
        v-if="bill?.billing_id"
        variant="secondary"
        @click="emit('open-receipt')"
      >
        <Printer class="size-4" aria-hidden="true" />
        <span>Invoice</span>
      </BaseButton>
      <BaseButton
        variant="secondary"
        :disabled="!paymentEnabled || Boolean(bill?.needs_reconciliation)"
        @click="emit('open-verify')"
      >
        <ShieldCheck class="size-4" aria-hidden="true" />
        <span>Verifikasi Penjamin</span>
      </BaseButton>
      <BaseButton
        variant="primary"
        :disabled="!paymentEnabled || !bill?.can_pay"
        :title="!bill?.can_pay ? 'Bentuk dan konfirmasi tagihan terlebih dahulu di halaman Kasir' : ''"
        @click="emit('open-payment')"
      >
        <CreditCard class="size-4" aria-hidden="true" />
        <span>Bayar Tagihan</span>
      </BaseButton>
    </template>
  </BaseModal>
</template>
