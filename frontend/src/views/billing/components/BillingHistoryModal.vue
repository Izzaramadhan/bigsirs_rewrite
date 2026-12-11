<script setup>
import { ref, watch } from 'vue'
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import BaseSearchInput from '@/components/ui/BaseSearchInput.vue'
import { fieldControlClass } from '@/components/ui/fieldControlClass'
import {
  BILLING_PAYMENT_METHODS,
  formatRupiah,
  getBillingBadgeClass,
} from '@/composables/billing/billing.helpers'

const props = defineProps({
  isOpen: {
    type: Boolean,
    default: false,
  },
  fetchHistoryFn: {
    type: Function,
    required: true,
  },
})

const emit = defineEmits(['close', 'open-visit'])

const searchQuery = ref('')
const statusFilter = ref('')
const methodFilter = ref('')
const rows = ref([])
const loading = ref(false)
const error = ref('')

async function loadHistory() {
  loading.value = true
  error.value = ''
  const res = await props.fetchHistoryFn({
    q: searchQuery.value.trim() || undefined,
    status: statusFilter.value || undefined,
    payment_method: methodFilter.value || undefined,
    per_page: 25,
  })
  loading.value = false
  if (!res.success) {
    error.value = res.message || 'Gagal memuat riwayat transaksi.'
    rows.value = []
    return
  }
  rows.value = res.data || []
}

watch(
  () => props.isOpen,
  (open) => {
    if (open) loadHistory()
  },
)
</script>

<template>
  <BaseModal
    :open="isOpen"
    title="Riwayat Transaksi Pembayaran Kasir"
    description="Catatan pembayaran dan pembalikan pembayaran tersimpan pada database SIMRS."
    size="lg"
    @close="emit('close')"
  >
    <div class="space-y-4 text-sm">
      <div class="grid grid-cols-1 gap-2 sm:grid-cols-4">
        <div class="sm:col-span-2">
          <BaseSearchInput
            id="billing-history-search"
            v-model="searchQuery"
            label="Cari riwayat"
            placeholder="No. Kuitansi, No. Invoice, Pasien, No. RM..."
            @keyup.enter="loadHistory"
          />
        </div>
        <select v-model="methodFilter" aria-label="Filter Metode Pembayaran" :class="fieldControlClass()" @change="loadHistory">
          <option value="">Semua Metode</option>
          <option v-for="m in BILLING_PAYMENT_METHODS" :key="m.value" :value="m.value">{{ m.value }}</option>
        </select>
        <select v-model="statusFilter" aria-label="Filter Status Transaksi" :class="fieldControlClass()" @change="loadHistory">
          <option value="">Semua Status</option>
          <option value="posted">Sah (Posted)</option>
          <option value="reversed">Dibalikkan (Reversed)</option>
        </select>
      </div>

      <div class="flex justify-end">
        <BaseButton size="sm" variant="secondary" :loading="loading" @click="loadHistory">
          Terapkan Filter
        </BaseButton>
      </div>

      <BaseAlert v-if="error" tone="danger">{{ error }}</BaseAlert>

      <div v-else-if="loading" class="py-8 text-center text-sm text-fg-muted">
        Memuat riwayat transaksi kasir...
      </div>

      <div v-else-if="rows.length === 0" class="rounded-lg border border-line bg-canvas p-6 text-center text-sm text-fg-muted">
        Belum ada transaksi pembayaran yang cocok dengan filter saat ini.
      </div>

      <div v-else class="max-h-96 overflow-auto rounded-lg border border-line">
        <table class="w-full text-left text-xs">
          <thead class="sticky top-0 bg-canvas text-fg-muted">
            <tr>
              <th class="px-3 py-2">Kuitansi / Invoice</th>
              <th class="px-3 py-2">Waktu</th>
              <th class="px-3 py-2">Pasien</th>
              <th class="px-3 py-2">Metode</th>
              <th class="px-3 py-2 text-right">Nominal</th>
              <th class="px-3 py-2">Status</th>
              <th class="px-3 py-2 text-center">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-line">
            <tr v-for="tx in rows" :key="tx.id">
              <td class="px-3 py-2 font-mono">
                <div class="font-semibold text-fg">{{ tx.receipt_number }}</div>
                <div class="text-fg-muted">{{ tx.invoice_number || '—' }}</div>
              </td>
              <td class="px-3 py-2 font-mono text-fg-muted">{{ tx.payment_date }}</td>
              <td class="px-3 py-2">
                <div class="font-semibold text-fg">{{ tx.patient_name }}</div>
                <div class="text-fg-muted">{{ tx.medical_record_number }} &bull; {{ tx.polyclinic }}</div>
              </td>
              <td class="px-3 py-2">
                <div>{{ tx.payment_method }}</div>
                <div v-if="tx.reference_number" class="font-mono text-fg-muted">{{ tx.reference_number }}</div>
              </td>
              <td class="px-3 py-2 text-right font-mono font-bold text-fg">
                {{ formatRupiah(tx.amount) }}
              </td>
              <td class="px-3 py-2">
                <span
                  class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold"
                  :class="getBillingBadgeClass(tx.status === 'posted' ? 'success' : 'neutral')"
                >
                  {{ tx.status === 'posted' ? 'Sah' : 'Dibalikkan' }}
                </span>
              </td>
              <td class="px-3 py-2 text-center">
                <BaseButton size="sm" variant="ghost" @click="emit('open-visit', tx.visit_id)">
                  Buka
                </BaseButton>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <template #footer>
      <BaseButton variant="secondary" @click="emit('close')">Tutup</BaseButton>
    </template>
  </BaseModal>
</template>
