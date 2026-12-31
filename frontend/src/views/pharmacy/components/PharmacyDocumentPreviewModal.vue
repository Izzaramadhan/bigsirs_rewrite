<script setup>
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import { formatRupiah } from '@/utils/billingFormatters'

defineProps({
  open: {
    type: Boolean,
    default: false,
  },
  documentTitle: {
    type: String,
    default: '',
  },
  order: {
    type: Object,
    default: null,
  },
  grandTotal: {
    type: Number,
    default: 0,
  },
})

const emit = defineEmits(['close'])
</script>

<template>
  <BaseModal
    :open="open && Boolean(documentTitle)"
    size="md"
    :title="documentTitle"
    :description="order ? `Pratinjau dokumen simulasi untuk order ${order.id}.` : ''"
    @close="emit('close')"
  >
    <div v-if="order" class="space-y-4">
      <BaseAlert tone="info">
        Format dokumen belum tersedia. Pratinjau ini hanya menampilkan ringkasan data sintetis untuk order terpilih dan tidak menerbitkan dokumen resmi maupun nomor transaksi.
      </BaseAlert>

      <dl class="space-y-2 rounded-xl border border-line bg-canvas/50 p-4 text-sm">
        <div class="flex justify-between gap-2">
          <dt class="text-fg-muted">Dokumen</dt>
          <dd class="font-semibold text-fg">{{ documentTitle }}</dd>
        </div>
        <div class="flex justify-between gap-2">
          <dt class="text-fg-muted">ID Order</dt>
          <dd class="font-mono text-xs font-semibold text-fg">{{ order.id }}</dd>
        </div>
        <div class="flex justify-between gap-2">
          <dt class="text-fg-muted">Pasien / No. RM</dt>
          <dd class="text-right font-medium text-fg">
            {{ order.patientName }} ({{ order.medicalRecordNumber || '—' }})
          </dd>
        </div>
        <div class="flex justify-between gap-2">
          <dt class="text-fg-muted">Klinik / Dokter</dt>
          <dd class="text-right text-fg">{{ order.clinic || '—' }} · {{ order.doctor || '—' }}</dd>
        </div>
        <div class="flex justify-between gap-2">
          <dt class="text-fg-muted">Total Estimasi Resep</dt>
          <dd class="font-mono font-semibold text-fg">{{ formatRupiah(grandTotal) }}</dd>
        </div>
      </dl>
    </div>

    <template #footer>
      <BaseButton variant="secondary" class="btn-close-doc-preview" @click="emit('close')">
        Tutup
      </BaseButton>
    </template>
  </BaseModal>
</template>
