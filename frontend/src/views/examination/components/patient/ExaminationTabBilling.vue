<script setup>
import { ref, computed } from 'vue'

const props = defineProps({
  patient: {
    type: Object,
    required: true,
  },
  billingSummary: {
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

const emit = defineEmits(['refresh-billing'])

const isDateGroupOpen = ref(true)

const formatCurrency = (val) => {
  if (val === null || val === undefined) return 'Belum terpetakan'
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
  }).format(Number(val) || 0)
}

const jenisLabel = (jenis) => {
  const code = String(jenis || '').toUpperCase()
  if (code === 'TDK') return 'Tindakan Medis'
  if (code === 'OBT') return 'Farmasi / Obat'
  if (code === 'RCK') return 'Obat Racikan'
  if (code === 'LAB') return 'Laboratorium'
  if (code === 'RAD') return 'Radiologi'
  return code || 'Layanan'
}

const sourceLabel = (src) => {
  if (src === 'trx_billing_detail') return 'Sudah Masuk Billing'
  return 'Order Klinis (Belum Masuk Billing)'
}

const lineItems = computed(() =>
  Array.isArray(props.billingSummary?.items) ? props.billingSummary.items : [],
)

const displayVisitDate = computed(
  () => props.billingSummary?.service_date || props.patient.admission_date || '-',
)
</script>

<template>
  <div class="clinical-workspace-panel bill-page-wrap">
    <div class="bill-panel">
      <div class="bill-panel-header">
        <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
          <span class="bill-panel-title">TAGIHAN KUNJUNGAN (BACA-SAJA)</span>
          <span v-if="billingSummary" class="cw-pill cw-pill--primary">
            Status: {{ billingSummary.status || patient.billing_status }}
          </span>
          <span class="cw-pill">Penjamin: {{ billingSummary?.guarantor_type || patient.guarantor_type || 'UMUM' }}</span>
        </div>
        <button type="button" class="cw-btn-secondary btn-refresh-billing" :disabled="loading" @click="emit('refresh-billing')">
          {{ loading ? 'Memuat...' : 'Muat Ulang Tagihan' }}
        </button>
      </div>

      <div class="bill-panel-body">
        <p class="bill-readonly-notice">
          Ringkasan tagihan ini direkonsiliasi langsung di server (<code>trx_billing_detail</code> dan layanan/order klinis yang belum masuk kasir) tanpa menghitung ganda. Pembayaran &amp; diskon hanya dilakukan melalui modul Kasir / Billing.
        </p>

        <div v-if="loading && !billingSummary" class="bill-state-box">
          Memuat rincian tagihan dari server...
        </div>

        <div v-else-if="error" class="bill-error-box">
          {{ error }}
        </div>

        <div v-else-if="billingSummary" class="bill-date-accordion">
          <button
            type="button"
            class="bill-date-bar"
            :aria-expanded="isDateGroupOpen"
            @click="isDateGroupOpen = !isDateGroupOpen"
          >
            <span class="bill-date-label">
              {{ displayVisitDate }}
              <template v-if="billingSummary.invoice_number"> &bull; Invoice: {{ billingSummary.invoice_number }}</template>
            </span>
            <span class="bill-date-meta">
              <span class="font-mono bill-date-total">{{ formatCurrency(billingSummary.verified_subtotal) }}</span>
              <span class="bill-date-chevron">{{ isDateGroupOpen ? '−' : '+' }}</span>
            </span>
          </button>

          <div v-show="isDateGroupOpen" class="bill-date-content">
            <div class="cw-table-wrap">
              <table class="cw-table bill-table">
                <thead>
                  <tr>
                    <th>No</th>
                    <th>Kategori</th>
                    <th>Uraian Layanan / Item</th>
                    <th>Sumber</th>
                    <th>Qty</th>
                    <th>Tarif Satuan</th>
                    <th>Diskon</th>
                    <th>Subtotal</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-if="lineItems.length === 0">
                    <td colspan="9" style="text-align: center; color: #94a3b8; padding: 1.2rem;">
                      Belum ada layanan atau rincian tagihan pada kunjungan ini.
                    </td>
                  </tr>
                  <tr v-for="(row, idx) in lineItems" v-else :key="row.id">
                    <td>{{ idx + 1 }}</td>
                    <td><span class="cw-pill">{{ jenisLabel(row.jenis) }}</span></td>
                    <td>
                      <div style="font-weight: 600;">{{ row.name }}</div>
                      <div v-if="row.code" class="font-mono" style="font-size: 0.78rem; color: #64748b;">{{ row.code }}</div>
                    </td>
                    <td style="font-size: 0.8rem; color: #475569;">{{ sourceLabel(row.source) }}</td>
                    <td class="font-mono">{{ row.qty }}</td>
                    <td class="font-mono">{{ formatCurrency(row.price) }}</td>
                    <td class="font-mono">{{ formatCurrency(row.discount ?? 0) }}</td>
                    <td class="font-mono font-bold">{{ formatCurrency(row.subtotal) }}</td>
                    <td>
                      <span class="cw-pill">{{ row.status }}</span>
                    </td>
                  </tr>
                </tbody>
                <tfoot>
                  <tr class="bill-total-row">
                    <td colspan="7" class="text-right font-bold">Subtotal Terverifikasi</td>
                    <td colspan="2" class="font-mono font-bold total-amount">{{ formatCurrency(billingSummary.verified_subtotal) }}</td>
                  </tr>
                  <tr class="bill-total-row">
                    <td colspan="7" class="text-right font-bold">Diskon Tercatat / Sudah Dibayar</td>
                    <td colspan="2" class="font-mono">
                      {{ formatCurrency(billingSummary.recorded_discount) }} / {{ formatCurrency(billingSummary.paid_amount) }}
                    </td>
                  </tr>
                  <tr class="bill-total-row">
                    <td colspan="7" class="text-right font-bold">Sisa Tagihan</td>
                    <td colspan="2" class="font-mono font-bold total-amount">{{ formatCurrency(billingSummary.remaining_balance) }}</td>
                  </tr>
                </tfoot>
              </table>
            </div>
            <p v-if="(billingSummary.unpriced_item_count ?? 0) > 0" class="bill-unpriced-note">
              Terdapat {{ billingSummary.unpriced_item_count }} item layanan yang belum memiliki tarif terpetakan sehingga tidak dijumlahkan ke subtotal.
            </p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.bill-page-wrap {
  display: flex;
  flex-direction: column;
  gap: 1.15rem;
}

.bill-panel {
  background: #ffffff;
  border: 1px solid var(--color-border-soft);
  border-radius: 10px;
  overflow: hidden;
}

.bill-panel-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  padding: 0.78rem 1.25rem;
  background: #f8fafc;
  border-bottom: 1px solid var(--color-border-soft);
  flex-wrap: wrap;
}

.bill-panel-title {
  font-size: 0.95rem;
  font-weight: 700;
  color: var(--color-text-navy);
  letter-spacing: 0.015em;
}

.bill-panel-body {
  padding: 1.15rem 1.25rem;
}

.bill-date-accordion {
  border: 1px solid var(--color-border-soft);
  border-radius: 9px;
  overflow: hidden;
}

.bill-date-bar {
  width: 100%;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  padding: 0.78rem 1rem;
  background: #f8fafc;
  border: none;
  cursor: pointer;
  font-family: inherit;
  text-align: left;
  transition: background-color 0.15s ease;
}

.bill-date-bar:hover {
  background: #f1f5f9;
}

.bill-date-label {
  font-size: 0.9rem;
  font-weight: 600;
  color: var(--color-text-navy);
}

.bill-date-meta {
  display: inline-flex;
  align-items: center;
  gap: 0.75rem;
}

.bill-date-total {
  font-size: 0.86rem;
  font-weight: 700;
  color: var(--color-primary-dark);
}

.bill-date-chevron {
  font-size: 1rem;
  font-weight: 700;
  color: var(--color-text-secondary);
}

.bill-date-content {
  padding: 0.9rem 1rem;
  border-top: 1px solid var(--color-border-soft);
  background: #ffffff;
}

.bill-readonly-notice {
  margin: 0 0 0.9rem;
  padding: 0.65rem 0.95rem;
  border-radius: 6px;
  background: #f0f9ff;
  border: 1px solid #bae6fd;
  color: #0369a1;
  font-size: 0.83rem;
}

.bill-state-box {
  padding: 1rem;
  text-align: center;
  color: #64748b;
  font-size: 0.88rem;
}

.bill-error-box {
  padding: 0.85rem 1rem;
  border-radius: 6px;
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #b91c1c;
  font-size: 0.85rem;
}

.bill-unpriced-note {
  margin: 0.65rem 0 0;
  font-size: 0.82rem;
  color: #b45309;
  font-weight: 500;
}

.bill-total-row td {
  background: #f8fafc;
  border-top: 2px solid var(--color-border-soft);
  padding: 0.8rem 0.85rem;
}

.total-amount {
  color: var(--color-primary-dark);
  font-size: 1rem;
}

.text-right {
  text-align: right;
}

.bill-complete-footer {
  display: flex;
  justify-content: center;
}

.btn-complete-billing {
  min-width: 124px;
}

.btn-complete-billing svg {
  width: 15px;
  height: 15px;
  flex-shrink: 0;
}
</style>

