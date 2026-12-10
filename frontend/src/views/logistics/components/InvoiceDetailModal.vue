<script setup>
import InvoiceStatusBadge from './InvoiceStatusBadge.vue';

defineProps({
  isOpen: {
    type: Boolean,
    default: false
  },
  invoice: {
    type: Object,
    default: null
  },
  loading: {
    type: Boolean,
    default: false
  },
  error: {
    type: String,
    default: ''
  },
  formatRupiah: {
    type: Function,
    required: true
  },
  formatDateIndo: {
    type: Function,
    required: true
  },
  isOverdue: {
    type: Function,
    required: true
  },
  getDueStatusText: {
    type: Function,
    required: true
  }
});

const emit = defineEmits(['close', 'retry']);
</script>

<template>
  <Teleport to="body">
    <div v-if="isOpen" class="modal-overlay" @click.self="emit('close')">
      <div class="modal-container detail-modal">
        <!-- Modal Header -->
        <div class="modal-header">
          <div class="header-left">
            <h3 class="modal-title">Detail Faktur Pembelian</h3>
            <span v-if="invoice" class="invoice-tag">{{ invoice.invoiceNumber }}</span>
          </div>
          <button
            type="button"
            class="btn-close-modal"
            aria-label="Tutup Modal"
            @click="emit('close')"
          >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <line x1="18" y1="6" x2="6" y2="18"></line>
              <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
          </button>
        </div>

        <!-- Modal Body -->
        <div class="modal-body">
          <div v-if="loading" class="detail-state-box">
            <span>Memuat detail faktur dari server...</span>
          </div>

          <div v-else-if="error" class="detail-state-box detail-error" role="alert">
            <span>{{ error }}</span>
            <button type="button" class="btn-outline" @click="emit('retry')">Coba Lagi</button>
          </div>

          <template v-else-if="invoice">
            <!-- Header Info Cards -->
            <div class="info-grid">
              <div class="info-item">
                <div class="info-label">Nomor Faktur</div>
                <div class="info-value font-semibold text-navy">{{ invoice.invoiceNumber }}</div>
              </div>

              <div class="info-item">
                <div class="info-label">Gudang Penerima</div>
                <div class="info-value font-medium text-navy">{{ invoice.warehouseName || '-' }}</div>
              </div>

              <div class="info-item">
                <div class="info-label">Tanggal Faktur</div>
                <div class="info-value font-medium text-navy">{{ formatDateIndo(invoice.invoiceDate) }}</div>
              </div>

              <div class="info-item">
                <div class="info-label">Supplier</div>
                <div class="info-value font-semibold text-navy">{{ invoice.supplierName }}</div>
                <div v-if="invoice.supplierPhone || invoice.supplierAddress" class="info-subtext">
                  {{ [invoice.supplierPhone, invoice.supplierAddress].filter(Boolean).join(' • ') }}
                </div>
              </div>

              <div class="info-item">
                <div class="info-label">Status Pembayaran</div>
                <div class="info-value">
                  <InvoiceStatusBadge
                    :status="invoice.status"
                    :is-overdue="isOverdue(invoice.dueDate, invoice.status)"
                  />
                </div>
              </div>

              <div class="info-item">
                <div class="info-label">Jatuh Tempo &amp; Pelunasan</div>
                <div class="info-value due-container">
                  <template v-if="invoice.status === 'Lunas'">
                    <span class="font-medium text-navy">
                      {{ invoice.paidAt ? `Lunas pada ${formatDateIndo(invoice.paidAt)}` : 'Lunas' }}
                    </span>
                  </template>
                  <template v-else-if="invoice.dueDate">
                    <span :class="{ 'text-danger font-semibold': isOverdue(invoice.dueDate, invoice.status) }">
                      {{ formatDateIndo(invoice.dueDate) }}
                    </span>
                    <span
                      class="due-pill"
                      :class="isOverdue(invoice.dueDate, invoice.status) ? 'pill-overdue' : 'pill-pending'"
                    >
                      {{ getDueStatusText(invoice) }}
                    </span>
                  </template>
                  <template v-else>
                    <span class="text-muted">-</span>
                  </template>
                </div>
              </div>
            </div>

            <!-- Notes Box if any -->
            <div v-if="invoice.notes" class="notes-box">
              <div class="notes-label">Catatan Faktur:</div>
              <p class="notes-text">{{ invoice.notes }}</p>
            </div>

            <!-- Items Section -->
            <div class="detail-items-section">
              <h4 class="section-title">Rincian Item Obat / BMHP</h4>
              <div class="items-table-container">
                <table class="detail-table">
                  <thead>
                    <tr>
                      <th class="text-center">No</th>
                      <th>Nama Obat</th>
                      <th>No. Batch</th>
                      <th>Expired Date</th>
                      <th class="text-center">Qty</th>
                      <th class="text-center">Satuan</th>
                      <th class="text-right">Harga Beli</th>
                      <th class="text-right">Harga Jual</th>
                      <th class="text-right">Diskon</th>
                      <th class="text-right">Subtotal</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-if="!invoice.items || invoice.items.length === 0">
                      <td colspan="10" class="text-center text-muted" style="padding: 1.5rem;">
                        Tidak ada rincian item terdaftar untuk faktur ini.
                      </td>
                    </tr>
                    <tr v-for="(item, idx) in invoice.items" :key="item.id || idx">
                      <td class="text-center text-muted">{{ idx + 1 }}</td>
                      <td>
                        <div class="font-semibold text-navy">{{ item.medicineName }}</div>
                        <div v-if="item.medicineCode" class="text-xs text-muted">{{ item.medicineCode }}</div>
                      </td>
                      <td>{{ item.batchNumber || '-' }}</td>
                      <td>{{ item.expiredDate ? formatDateIndo(item.expiredDate) : '-' }}</td>
                      <td class="text-center font-medium">
                        {{ item.quantity }}
                        <span v-if="item.isRepack" class="repack-pill">Repack</span>
                      </td>
                      <td class="text-center text-muted">{{ item.unit || '-' }}</td>
                      <td class="text-right">{{ formatRupiah(item.price) }}</td>
                      <td class="text-right">
                        {{ item.sellingPrice != null ? formatRupiah(item.sellingPrice) : '-' }}
                      </td>
                      <td class="text-right">
                        {{
                          item.discountType === 'percentage'
                            ? `${item.discount}%`
                            : formatRupiah(item.discountAmount ?? item.discount)
                        }}
                      </td>
                      <td class="text-right font-semibold text-navy">{{ formatRupiah(item.subtotal) }}</td>
                    </tr>
                  </tbody>
                </table>
              </div>

              <!-- Summary Breakdown -->
              <div class="grand-total-container">
                <div class="summary-breakdown">
                  <div class="summary-line">
                    <span>Subtotal</span>
                    <span>{{ formatRupiah(invoice.subtotalAmount) }}</span>
                  </div>
                  <div class="summary-line">
                    <span>Diskon</span>
                    <span>{{ formatRupiah(invoice.discountAmount) }}</span>
                  </div>
                  <div class="summary-line">
                    <span>{{ invoice.taxType === 'ppn_11' ? 'PPN (11%)' : 'PPN (Non PPN)' }}</span>
                    <span>{{ formatRupiah(invoice.taxAmount) }}</span>
                  </div>
                  <div class="total-row">
                    <span class="total-label">Total Nilai Faktur</span>
                    <span class="total-amount text-primary">{{ formatRupiah(invoice.totalAmount) }}</span>
                  </div>
                </div>
              </div>
            </div>
          </template>
        </div>

        <!-- Modal Footer -->
        <div class="modal-footer">
          <button type="button" class="btn-outline" @click="emit('close')">Tutup</button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<style scoped>
.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.6);
  backdrop-filter: blur(4px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1050;
  padding: 1rem;
}

.detail-modal {
  max-width: 960px;
  width: 100%;
  background: var(--color-card-bg, #ffffff);
  border-radius: 14px;
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
  overflow: hidden;
  display: flex;
  flex-direction: column;
  max-height: 90vh;
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-shrink: 0;
  padding: 1.25rem 1.5rem;
  border-bottom: 1px solid var(--color-border-soft, #e2e8f0);
}

.header-left {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.75rem;
}

.modal-title {
  margin: 0;
  font-size: 1.15rem;
  font-weight: 700;
  color: #17243d;
}

.invoice-tag {
  font-size: 0.78rem;
  font-weight: 700;
  color: #087f78;
  background: #dff7f4;
  padding: 0.2rem 0.6rem;
  border-radius: 999px;
}

.btn-close-modal {
  border: none;
  background: transparent;
  width: 32px;
  height: 32px;
  flex-shrink: 0;
  cursor: pointer;
  color: #64748b;
}

.modal-body {
  padding: 1.5rem;
  overflow-y: auto;
}

.modal-footer {
  padding: 1rem 1.5rem;
  border-top: 1px solid var(--color-border-soft, #e2e8f0);
  display: flex;
  justify-content: flex-end;
  flex-shrink: 0;
  background: #f8fafc;
}

.detail-state-box {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.75rem;
  padding: 2.5rem;
  color: #64748b;
}

.detail-error {
  color: #b91c1c;
}

.info-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 1.15rem;
  margin-bottom: 1.25rem;
  padding: 1rem;
  background: #f8fafc;
  border-radius: 8px;
}

.info-label {
  font-size: 0.72rem;
  font-weight: 700;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 0.03em;
  margin-bottom: 0.25rem;
}

.info-value {
  font-size: 0.95rem;
}

.info-subtext {
  font-size: 0.75rem;
  color: #64748b;
  margin-top: 0.2rem;
}

.due-container {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  flex-wrap: wrap;
}

.due-pill {
  font-size: 0.72rem;
  font-weight: 600;
  padding: 0.15rem 0.45rem;
  border-radius: 4px;
}

.pill-overdue {
  background: #fee2e2;
  color: #b91c1c;
}

.pill-pending {
  background: #f1f5f9;
  color: #475569;
}

.notes-box {
  padding: 0.75rem 1rem;
  background: #fffbeb;
  border: 1px solid #fef3c7;
  border-radius: 8px;
  margin-bottom: 1.25rem;
}

.notes-label {
  font-size: 0.75rem;
  font-weight: 700;
  color: #92400e;
}

.notes-text {
  margin: 0.25rem 0 0;
  font-size: 0.85rem;
  color: #78350f;
}

.detail-items-section {
  margin-top: 1.25rem;
}

.section-title {
  margin: 0 0 0.75rem 0;
  font-size: 0.95rem;
  font-weight: 700;
  color: #17243d;
}

.items-table-container {
  overflow-x: auto;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  background: #ffffff;
}

.detail-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.82rem;
  min-width: 760px;
}

.detail-table th {
  background: #f8fafc;
  padding: 0.65rem 0.75rem;
  font-size: 0.72rem;
  font-weight: 700;
  color: #64748b;
  border-bottom: 1px solid #e2e8f0;
}

.detail-table td {
  padding: 0.65rem 0.75rem;
  border-bottom: 1px solid #f1f5f9;
  color: #17243d;
}

.repack-pill {
  display: inline-block;
  margin-left: 0.35rem;
  padding: 0.1rem 0.4rem;
  font-size: 0.68rem;
  font-weight: 600;
  border-radius: 4px;
  background: #e0f2fe;
  color: #0369a1;
}

.grand-total-container {
  display: flex;
  justify-content: flex-end;
  margin-top: 1rem;
  padding: 0.85rem 1rem;
  background: #f8fafc;
  border-radius: 8px;
}

.summary-breakdown {
  min-width: 280px;
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.summary-line {
  display: flex;
  justify-content: space-between;
  font-size: 0.85rem;
  color: #475569;
}

.total-row {
  display: flex;
  justify-content: space-between;
  align-items: baseline;
  gap: 1.5rem;
  padding-top: 0.45rem;
  border-top: 1px solid #cbd5e1;
}

.total-label {
  font-size: 0.95rem;
  font-weight: 600;
  color: #17243d;
}

.total-amount {
  font-size: 1.25rem;
  font-weight: 800;
}

.text-navy {
  color: #17243d;
}

.text-primary {
  color: #087f78;
}

.text-danger {
  color: #d64545;
}

.text-muted {
  color: #64748b;
}

.text-xs {
  font-size: 0.72rem;
}

@media (max-width: 640px) {
  .info-grid {
    grid-template-columns: 1fr;
  }
}
</style>
