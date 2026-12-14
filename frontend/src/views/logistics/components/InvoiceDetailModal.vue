<script setup>
import { reactive, ref, watch } from 'vue';
import InvoiceStatusBadge from './InvoiceStatusBadge.vue';

const props = defineProps({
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
  submitting: {
    type: Boolean,
    default: false
  },
  actionError: {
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

const emit = defineEmits(['close', 'retry', 'edit', 'update-payment', 'delete']);

const isPaymentFormOpen = ref(false);
const isDeleteConfirmOpen = ref(false);
const localActionError = ref('');

const paymentForm = reactive({
  status: 'Belum Lunas',
  paidAmount: 0,
  paidAt: '',
  dueDate: '',
  notes: ''
});

const todayYmd = () => new Date().toISOString().split('T')[0];

const syncPaymentFormFromInvoice = (inv) => {
  if (!inv) return;
  paymentForm.status = inv.status === 'Lunas' ? 'Lunas' : 'Belum Lunas';
  paymentForm.paidAmount = Number(inv.paidAmount ?? 0);
  paymentForm.paidAt = inv.paidAt ? String(inv.paidAt).slice(0, 10) : '';
  paymentForm.dueDate = inv.dueDate ? String(inv.dueDate).slice(0, 10) : '';
  paymentForm.notes = inv.notes || '';
};

watch(
  () => [props.isOpen, props.invoice],
  ([open, inv]) => {
    if (open && inv) {
      syncPaymentFormFromInvoice(inv);
    }
    if (!open) {
      isPaymentFormOpen.value = false;
      isDeleteConfirmOpen.value = false;
      localActionError.value = '';
    }
  }
);

const openPaymentForm = () => {
  if (!props.invoice) return;
  syncPaymentFormFromInvoice(props.invoice);
  isDeleteConfirmOpen.value = false;
  localActionError.value = '';
  isPaymentFormOpen.value = true;
};

const fillFullSettlement = () => {
  if (!props.invoice) return;
  paymentForm.status = 'Lunas';
  paymentForm.paidAmount = Number(props.invoice.totalAmount ?? 0);
  if (!paymentForm.paidAt) {
    paymentForm.paidAt = todayYmd();
  }
};

const handlePaymentSubmit = () => {
  localActionError.value = '';
  const total = Number(props.invoice?.totalAmount ?? 0);
  const paid = Number(paymentForm.paidAmount);
  if (!Number.isFinite(paid) || paid < 0) {
    localActionError.value = 'Nominal pembayaran tidak valid.';
    return;
  }
  if (paid > total + 0.009) {
    localActionError.value = 'Nominal pembayaran tidak boleh melebihi total faktur.';
    return;
  }
  const invDate = props.invoice?.invoiceDate ? String(props.invoice.invoiceDate).slice(0, 10) : null;
  if (paymentForm.status === 'Lunas') {
    if (!paymentForm.paidAt) {
      paymentForm.paidAt = todayYmd();
    }
    if (invDate && paymentForm.paidAt < invDate) {
      localActionError.value = 'Tanggal pelunasan tidak boleh lebih awal dari tanggal faktur.';
      return;
    }
  } else {
    if (paid >= total) {
      localActionError.value = 'Gunakan status Lunas apabila jumlah pembayaran sudah melunasi total faktur.';
      return;
    }
    if (!paymentForm.dueDate) {
      localActionError.value = 'Tanggal jatuh tempo wajib diisi saat status pembayaran Belum Lunas.';
      return;
    }
    if (invDate && paymentForm.dueDate < invDate) {
      localActionError.value = 'Tanggal jatuh tempo tidak boleh lebih awal dari tanggal faktur.';
      return;
    }
  }
  emit('update-payment', {
    status: paymentForm.status,
    paidAmount: paid,
    paidAt: paymentForm.status === 'Lunas' ? paymentForm.paidAt : null,
    dueDate: paymentForm.status === 'Belum Lunas' ? (paymentForm.dueDate || null) : null,
    notes: paymentForm.notes.trim() || null
  });
};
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
                  <div class="summary-line">
                    <span>Sudah Dibayar</span>
                    <span class="font-semibold">{{ formatRupiah(invoice.paidAmount) }}</span>
                  </div>
                  <div class="summary-line">
                    <span>Sisa Tagihan</span>
                    <span :class="(invoice.remainingAmount ?? Math.max(0, invoice.totalAmount - invoice.paidAmount)) > 0 ? 'text-danger font-semibold' : 'text-primary font-semibold'">
                      {{ formatRupiah(invoice.remainingAmount ?? Math.max(0, invoice.totalAmount - invoice.paidAmount)) }}
                    </span>
                  </div>
                  <div v-if="(invoice.overpaymentAmount ?? 0) > 0" class="summary-line">
                    <span>Kelebihan Bayar</span>
                    <span class="font-semibold text-primary">{{ formatRupiah(invoice.overpaymentAmount) }}</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Payment Update Form -->
            <form
              v-if="isPaymentFormOpen"
              id="invoice-payment-form"
              class="action-panel"
              @submit.prevent="handlePaymentSubmit"
            >
              <div class="action-panel-header">
                <h4 class="section-title" style="margin: 0;">Perbarui Pembayaran Faktur</h4>
                <button
                  type="button"
                  class="btn-quick-settle"
                  :disabled="submitting"
                  @click="fillFullSettlement"
                >
                  Lunasi Penuh ({{ formatRupiah(invoice.totalAmount) }})
                </button>
              </div>
              <div class="payment-form-grid">
                <div class="form-field">
                  <label for="payment-status-select">Status Pembayaran</label>
                  <select id="payment-status-select" v-model="paymentForm.status" class="field-control">
                    <option value="Belum Lunas">Belum Lunas</option>
                    <option value="Lunas">Lunas</option>
                  </select>
                </div>
                <div class="form-field">
                  <label for="payment-paid-amount">Nominal Dibayar</label>
                  <input
                    id="payment-paid-amount"
                    v-model.number="paymentForm.paidAmount"
                    type="number"
                    min="0"
                    :max="invoice.totalAmount"
                    step="0.01"
                    class="field-control"
                    required
                  />
                </div>
                <div v-if="paymentForm.status === 'Lunas'" class="form-field">
                  <label for="payment-paid-at">Tanggal Pelunasan</label>
                  <input
                    id="payment-paid-at"
                    v-model="paymentForm.paidAt"
                    type="date"
                    class="field-control"
                    required
                  />
                </div>
                <div v-else class="form-field">
                  <label for="payment-due-date">Tanggal Jatuh Tempo</label>
                  <input
                    id="payment-due-date"
                    v-model="paymentForm.dueDate"
                    type="date"
                    class="field-control"
                    required
                  />
                </div>
              </div>
              <div class="form-field" style="margin-top: 0.75rem;">
                <label for="payment-notes">Catatan Pembayaran / Faktur</label>
                <input
                  id="payment-notes"
                  v-model="paymentForm.notes"
                  type="text"
                  maxlength="2000"
                  class="field-control"
                  placeholder="Catatan pelunasan atau referensi transfer..."
                />
              </div>
              <p v-if="localActionError || actionError" class="text-danger action-error-text" role="alert">
                {{ localActionError || actionError }}
              </p>
              <div class="action-panel-buttons">
                <button type="button" class="btn-outline" :disabled="submitting" @click="isPaymentFormOpen = false">Batal</button>
                <button type="submit" class="btn-primary-action" :disabled="submitting">
                  {{ submitting ? 'Menyimpan...' : 'Simpan Pembayaran' }}
                </button>
              </div>
            </form>

            <!-- Delete Confirmation Panel -->
            <div v-if="isDeleteConfirmOpen" class="action-panel action-panel-danger" role="alertdialog">
              <p class="confirm-delete-text">
                Yakin ingin membatalkan/menghapus faktur <strong>{{ invoice.invoiceNumber }}</strong>? Faktur hanya dapat dihapus jika batch stok masuknya belum terpakai.
              </p>
              <p v-if="actionError" class="text-danger action-error-text" role="alert">{{ actionError }}</p>
              <div class="action-panel-buttons">
                <button type="button" class="btn-outline" :disabled="submitting" @click="isDeleteConfirmOpen = false">Kembali</button>
                <button type="button" class="btn-danger-action" :disabled="submitting" @click="emit('delete', invoice)">
                  {{ submitting ? 'Menghapus...' : 'Konfirmasi Hapus Faktur' }}
                </button>
              </div>
            </div>
          </template>
        </div>

        <!-- Modal Footer -->
        <div class="modal-footer modal-footer-actions">
          <div v-if="invoice && !loading" class="footer-left-actions">
            <button
              type="button"
              class="btn-primary-action"
              :disabled="submitting"
              @click="openPaymentForm"
            >
              Perbarui Pembayaran
            </button>
            <button
              type="button"
              class="btn-outline"
              :disabled="submitting"
              @click="emit('edit', invoice)"
            >
              Koreksi Faktur
            </button>
            <button
              type="button"
              class="btn-danger-outline"
              :disabled="submitting"
              @click="isPaymentFormOpen = false; isDeleteConfirmOpen = true"
            >
              Batalkan Faktur
            </button>
          </div>
          <button type="button" class="btn-outline" :disabled="submitting" @click="emit('close')">Tutup</button>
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
  .info-grid,
  .payment-form-grid {
    grid-template-columns: 1fr;
  }
}

.action-panel {
  margin-top: 1.25rem;
  padding: 1rem;
  border-radius: 10px;
  border: 1px solid #cbd5e1;
  background: #f8fafc;
}

.action-panel-danger {
  border-color: #fecaca;
  background: #fef2f2;
}

.action-panel-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  margin-bottom: 0.75rem;
}

.payment-form-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.75rem;
}

.form-field {
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
}

.form-field label {
  font-size: 0.78rem;
  font-weight: 600;
  color: #334155;
}

.field-control {
  width: 100%;
  padding: 0.5rem 0.65rem;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  font-size: 0.85rem;
  background: #ffffff;
}

.btn-quick-settle {
  border: 1px solid #087f78;
  color: #087f78;
  background: #ecfdf5;
  border-radius: 6px;
  padding: 0.3rem 0.65rem;
  font-size: 0.78rem;
  font-weight: 600;
  cursor: pointer;
}

.action-panel-buttons {
  display: flex;
  justify-content: flex-end;
  gap: 0.5rem;
  margin-top: 0.85rem;
}

.action-error-text {
  margin: 0.5rem 0 0;
  font-size: 0.82rem;
  font-weight: 600;
}

.confirm-delete-text {
  margin: 0;
  font-size: 0.86rem;
  color: #7f1d1d;
}

.modal-footer-actions {
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.75rem;
}

.footer-left-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}

.btn-primary-action {
  background: #087f78;
  color: #ffffff;
  border: none;
  border-radius: 8px;
  padding: 0.5rem 0.9rem;
  font-size: 0.85rem;
  font-weight: 600;
  cursor: pointer;
}

.btn-danger-outline {
  background: #ffffff;
  color: #dc2626;
  border: 1px solid #fca5a5;
  border-radius: 8px;
  padding: 0.5rem 0.9rem;
  font-size: 0.85rem;
  font-weight: 600;
  cursor: pointer;
}

.btn-danger-action {
  background: #dc2626;
  color: #ffffff;
  border: none;
  border-radius: 8px;
  padding: 0.5rem 0.9rem;
  font-size: 0.85rem;
  font-weight: 600;
  cursor: pointer;
}
</style>
