<script setup>
import { Printer } from 'lucide-vue-next'
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import {
  formatBillingDate,
  formatRupiah,
  getBillingBadgeClass,
  getBillingPaymentTone,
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
})

const emit = defineEmits(['close', 'print'])

function handlePrint() {
  if (!props.bill) return
  emit('print', props.bill)
}
</script>

<template>
  <BaseModal
    :open="Boolean(isOpen && bill)"
    title="Pratinjau Tagihan Rawat Jalan"
    description="Dokumen pratinjau rincian tagihan sesuai data terverifikasi server."
    size="lg"
    @close="emit('close')"
  >
    <div v-if="bill" class="space-y-4 text-sm">
      <BaseAlert v-if="bill.read_only_mode !== false" tone="info">
        Dokumen ini adalah <strong>Pratinjau Tagihan (Mode Baca Saja)</strong> dan bukan bukti pelunasan resmi.
      </BaseAlert>

      <div class="space-y-4 rounded-xl border border-line bg-surface p-5">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-line pb-3">
          <div>
            <p class="font-mono text-xs text-fg-muted">
              No. Tagihan: {{ bill.invoice_number || bill.visit_number || '—' }}
            </p>
            <h3 class="text-base font-bold text-fg">{{ bill.patient_name }}</h3>
            <p class="text-xs text-fg-muted">No. RM: {{ bill.medical_record_number || '—' }}</p>
          </div>
          <span
            class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
            :class="getBillingBadgeClass(getBillingPaymentTone(bill.status))"
          >
            {{ bill.status }}
          </span>
        </div>

        <div class="grid grid-cols-1 gap-2 text-xs sm:grid-cols-2">
          <div><span class="text-fg-muted">Poliklinik:</span> <strong>{{ bill.polyclinic }}</strong></div>
          <div><span class="text-fg-muted">DPJP:</span> <strong>{{ bill.doctor }}</strong></div>
          <div><span class="text-fg-muted">Penjamin:</span> <strong>{{ bill.guarantor_type }} ({{ bill.guarantor_detail }})</strong></div>
          <div>
            <span class="text-fg-muted">Waktu Layanan:</span>
            <strong class="font-mono">{{ formatBillingDate(bill.service_date) }} {{ bill.service_time || '' }}</strong>
          </div>
        </div>

        <div class="grid grid-cols-2 gap-3 rounded-lg border border-line bg-canvas p-4 sm:grid-cols-4">
          <div>
            <span class="block text-xs text-fg-muted">Subtotal Terverifikasi</span>
            <span class="font-mono font-bold text-fg">{{ formatRupiah(bill.verified_subtotal ?? bill.total_amount) }}</span>
          </div>
          <div>
            <span class="block text-xs text-fg-muted">Diskon Tercatat</span>
            <span class="font-mono font-semibold text-fg">{{ formatRupiah(bill.recorded_discount) }}</span>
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

        <p v-if="bill.unpriced_item_count > 0" class="text-xs text-warning-strong">
          Catatan: Terdapat {{ bill.unpriced_item_count }} item order yang belum memiliki tarif terverifikasi di server.
        </p>
      </div>
    </div>

    <template #footer>
      <BaseButton variant="secondary" @click="emit('close')">Tutup</BaseButton>
      <BaseButton variant="primary" @click="handlePrint">
        <Printer class="size-4" aria-hidden="true" />
        <span>Cetak Pratinjau</span>
      </BaseButton>
    </template>
  </BaseModal>
</template>
