<script setup>
import { computed } from 'vue'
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
  documentData: {
    type: Object,
    default: null,
  },
  bill: {
    type: Object,
    default: null,
  },
  loading: {
    type: Boolean,
    default: false,
  },
  error: {
    type: String,
    default: '',
  },
})

const emit = defineEmits(['close', 'print'])

const activeDoc = computed(() => props.documentData || props.bill)
const isOfficialReceipt = computed(() => props.documentData?.document_type === 'receipt')
const isOfficialInvoice = computed(() => props.documentData?.document_type === 'invoice')
const isPersistedDocument = computed(() => isOfficialReceipt.value || isOfficialInvoice.value)

function handlePrint() {
  if (!activeDoc.value || !isPersistedDocument.value) return
  if (typeof window !== 'undefined' && typeof window.print === 'function') {
    window.print()
  }
  emit('print', activeDoc.value)
}
</script>

<template>
  <BaseModal
    :open="Boolean(isOpen && (activeDoc || loading || error))"
    :title="isOfficialReceipt ? 'Kuitansi Pembayaran Resmi' : isOfficialInvoice ? 'Invoice Tagihan Rawat Jalan' : 'Pratinjau Tagihan'"
    :description="isOfficialReceipt ? `No. Kuitansi: ${documentData?.receipt_number || '—'}` : `No. Tagihan: ${activeDoc?.invoice_number || activeDoc?.visit_number || '—'}`"
    size="lg"
    @close="emit('close')"
  >
    <div v-if="loading" class="p-6 text-center text-sm text-fg-muted">
      Memuat dokumen tersimpan dari server...
    </div>

    <div v-else-if="error" class="space-y-3">
      <BaseAlert tone="danger">{{ error }}</BaseAlert>
    </div>

    <div v-else-if="activeDoc" class="space-y-4 text-sm">
      <BaseAlert v-if="!isPersistedDocument" tone="info">
        Pratinjau sementara. Bentuk tagihan untuk menerbitkan <strong>Invoice</strong> atau selesaikan pembayaran untuk menerbitkan <strong>Kuitansi Resmi</strong>.
      </BaseAlert>

      <div class="space-y-4 rounded-xl border border-line bg-surface p-5">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-line pb-3">
          <div>
            <p class="font-mono text-xs text-fg-muted">
              <template v-if="isOfficialReceipt">
                Kuitansi: <strong>{{ documentData.receipt_number }}</strong> &bull; Ref Bayar: {{ documentData.payment_number }} &bull;
              </template>
              Invoice: {{ activeDoc.invoice_number || activeDoc.visit_number || '—' }}
            </p>
            <h3 class="text-base font-bold text-fg">{{ activeDoc.patient_name }}</h3>
            <p class="text-xs text-fg-muted">No. RM: {{ activeDoc.medical_record_number || '—' }}</p>
          </div>
          <span
            class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
            :class="getBillingBadgeClass(getBillingPaymentTone(activeDoc.status))"
          >
            {{ activeDoc.status }}
          </span>
        </div>

        <div class="grid grid-cols-1 gap-2 text-xs sm:grid-cols-2">
          <div><span class="text-fg-muted">Poliklinik:</span> <strong>{{ activeDoc.polyclinic }}</strong></div>
          <div><span class="text-fg-muted">DPJP:</span> <strong>{{ activeDoc.doctor }}</strong></div>
          <div><span class="text-fg-muted">Penjamin:</span> <strong>{{ activeDoc.guarantor || activeDoc.guarantor_type }}</strong></div>
          <div v-if="isOfficialReceipt">
            <span class="text-fg-muted">Waktu Pembayaran:</span>
            <strong class="font-mono">{{ documentData.payment_date }}</strong>
          </div>
          <div v-else>
            <span class="text-fg-muted">Tanggal Layanan:</span>
            <strong class="font-mono">{{ formatBillingDate(activeDoc.service_date) }} {{ activeDoc.service_time || '' }}</strong>
          </div>
          <div v-if="isOfficialReceipt">
            <span class="text-fg-muted">Kasir:</span>
            <strong>{{ documentData.cashier_name }}</strong>
          </div>
          <div v-if="isOfficialReceipt">
            <span class="text-fg-muted">Metode Pembayaran:</span>
            <strong>{{ documentData.payment_method }}<span v-if="documentData.reference_number"> ({{ documentData.reference_number }})</span></strong>
          </div>
        </div>

        <div v-if="isOfficialReceipt" class="grid grid-cols-2 gap-3 rounded-lg border border-line bg-canvas p-4 sm:grid-cols-4">
          <div>
            <span class="block text-xs text-fg-muted">Tagihan Saat Bayar</span>
            <span class="font-mono font-semibold text-fg">{{ formatRupiah(documentData.bill_total_snapshot) }}</span>
          </div>
          <div>
            <span class="block text-xs text-fg-muted">Nominal Pembayaran</span>
            <span class="font-mono font-bold text-success-strong">{{ formatRupiah(documentData.amount) }}</span>
          </div>
          <div>
            <span class="block text-xs text-fg-muted">Uang Diterima / Kembali</span>
            <span class="font-mono text-fg">{{ formatRupiah(documentData.tendered_amount) }} / {{ formatRupiah(documentData.change_amount) }}</span>
          </div>
          <div>
            <span class="block text-xs text-fg-muted">Sisa Setelah Bayar</span>
            <span class="font-mono font-bold text-danger-strong">{{ formatRupiah(documentData.remaining_after) }}</span>
          </div>
        </div>

        <div v-else class="grid grid-cols-2 gap-3 rounded-lg border border-line bg-canvas p-4 sm:grid-cols-4">
          <div>
            <span class="block text-xs text-fg-muted">Subtotal Item</span>
            <span class="font-mono font-bold text-fg">{{ formatRupiah(activeDoc.verified_subtotal ?? activeDoc.total_amount) }}</span>
          </div>
          <div>
            <span class="block text-xs text-fg-muted">Diskon Tagihan</span>
            <span class="font-mono font-semibold text-fg">{{ formatRupiah(activeDoc.bill_discount ?? activeDoc.recorded_discount) }}</span>
          </div>
          <div>
            <span class="block text-xs text-fg-muted">Sudah Dibayar</span>
            <span class="font-mono font-semibold text-success-strong">{{ formatRupiah(activeDoc.paid_amount) }}</span>
          </div>
          <div>
            <span class="block text-xs text-fg-muted">Sisa Tagihan</span>
            <span class="font-mono font-bold text-danger-strong">{{ formatRupiah(activeDoc.remaining_balance) }}</span>
          </div>
        </div>

        <div v-if="Array.isArray(activeDoc.items) && activeDoc.items.length > 0" class="overflow-x-auto rounded-lg border border-line">
          <table class="w-full text-left text-xs">
            <thead class="bg-canvas text-fg-muted">
              <tr>
                <th class="px-3 py-2">Jenis</th>
                <th class="px-3 py-2">Uraian Layanan</th>
                <th class="px-3 py-2 text-right">Qty</th>
                <th class="px-3 py-2 text-right">Subtotal</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-line">
              <tr v-for="item in activeDoc.items" :key="item.id">
                <td class="px-3 py-2 font-mono">{{ item.jenis }}</td>
                <td class="px-3 py-2">{{ item.name }}</td>
                <td class="px-3 py-2 text-right font-mono">{{ item.qty }}</td>
                <td class="px-3 py-2 text-right font-mono font-semibold">{{ formatRupiah(item.subtotal) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <template #footer>
      <BaseButton variant="secondary" @click="emit('close')">Tutup</BaseButton>
      <BaseButton
        variant="primary"
        :disabled="!isPersistedDocument || loading || Boolean(error)"
        @click="handlePrint"
      >
        <Printer class="size-4" aria-hidden="true" />
        <span>{{ isOfficialReceipt ? 'Cetak Kuitansi Resmi' : 'Cetak Invoice' }}</span>
      </BaseButton>
    </template>
  </BaseModal>
</template>
