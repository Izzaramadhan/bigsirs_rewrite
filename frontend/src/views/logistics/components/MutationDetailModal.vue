<script setup>
import { computed, ref, watch } from 'vue';

const props = defineProps({
  isOpen: {
    type: Boolean,
    required: true
  },
  mutation: {
    type: Object,
    default: null
  },
  loading: {
    type: Boolean,
    default: false
  },
  submitting: {
    type: Boolean,
    default: false
  },
  error: {
    type: String,
    default: null
  },
  actionError: {
    type: String,
    default: ''
  }
});

const emit = defineEmits([
  'close',
  'retry',
  'submit',
  'approve',
  'reject',
  'ship',
  'receive',
  'cancel',
  'reverse',
  'delete'
]);

const reasonMode = ref(''); // 'reject' | 'cancel' | 'reverse' | ''
const reasonText = ref('');
const localError = ref('');
const isDeleteConfirmOpen = ref(false);

const reasonMeta = computed(() => ({
  reject: {
    title: 'Tolak Pengajuan Mutasi',
    label: 'Alasan Penolakan',
    placeholder: 'Tuliskan alasan penolakan pengajuan mutasi...',
    submitLabel: 'Konfirmasi Tolak',
    tone: 'danger'
  },
  cancel: {
    title: 'Batalkan Mutasi Barang',
    label: 'Alasan Pembatalan',
    placeholder: 'Tuliskan alasan pembatalan mutasi...',
    submitLabel: 'Konfirmasi Batalkan',
    tone: 'danger'
  },
  reverse: {
    title: 'Buat Transaksi Pembalik Mutasi',
    label: 'Alasan Pembalikan Mutasi',
    placeholder: 'Tuliskan alasan pengembalian stok ke gudang asal...',
    submitLabel: 'Buat Transaksi Pembalik',
    tone: 'warning'
  }
}[reasonMode.value] || null));

watch(
  () => [props.isOpen, props.mutation?.id, props.mutation?.workflowStatus],
  () => {
    reasonMode.value = '';
    reasonText.value = '';
    localError.value = '';
    isDeleteConfirmOpen.value = false;
  }
);

const workflowStatus = computed(() => props.mutation?.workflowStatus || 'historical');

const workflowBadgeClass = computed(() => {
  switch (workflowStatus.value) {
    case 'draft':
      return 'status-pill status-draft';
    case 'pending_approval':
      return 'status-pill status-pending';
    case 'approved':
      return 'status-pill status-approved';
    case 'shipped':
      return 'status-pill status-shipped';
    case 'received':
      return 'status-pill status-received';
    case 'rejected':
    case 'cancelled':
      return 'status-pill status-danger';
    default:
      return 'wh-badge target-badge';
  }
});

const openReasonPanel = (mode) => {
  isDeleteConfirmOpen.value = false;
  localError.value = '';
  reasonText.value = '';
  reasonMode.value = mode;
};

const submitReasonAction = () => {
  const trimmed = reasonText.value.trim();
  if (!trimmed) {
    localError.value = 'Alasan wajib diisi.';
    return;
  }
  localError.value = '';
  const mode = reasonMode.value;
  if (mode === 'reject') emit('reject', trimmed);
  else if (mode === 'cancel') emit('cancel', trimmed);
  else if (mode === 'reverse') emit('reverse', trimmed);
};

const printMutation = () => {
  window.print();
};

const formatDateTime = (isoStr) => {
  if (!isoStr) return '-';
  const d = new Date(isoStr);
  if (Number.isNaN(d.getTime())) return String(isoStr);
  return d.toLocaleString('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  });
};

const formatRupiah = (val) => {
  return 'Rp' + Number(val || 0).toLocaleString('id-ID');
};

const totalValue = computed(() => {
  if (props.mutation?.totalValue !== undefined && props.mutation?.totalValue !== null) {
    return Number(props.mutation.totalValue);
  }
  if (!props.mutation?.items) return 0;
  return props.mutation.items.reduce((sum, it) => {
    const sub = it.subtotal !== undefined && it.subtotal !== null
      ? Number(it.subtotal)
      : (Number(it.quantity) || 0) * (Number(it.unitPrice) || 0);
    return sum + sub;
  }, 0);
});
</script>

<template>
  <Teleport to="body">
    <div v-if="isOpen && (mutation || loading || error)" class="modal-overlay" @click.self="$emit('close')">
      <div class="modal-content mutation-detail-modal">
        <!-- Header -->
        <div class="modal-header">
          <div class="header-left">
            <div class="title-row">
              <h3 class="modal-title">{{ mutation?.mutationNumber || 'Detail Mutasi' }}</h3>
              <span v-if="mutation" :class="workflowBadgeClass">{{ mutation.statusLabel || 'Tervalidasi' }}</span>
            </div>
            <p class="modal-subtitle">Rincian data dan sediaan mutasi barang antarunit farmasi</p>
          </div>
          <button type="button" class="btn-close" @click="$emit('close')" aria-label="Tutup">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <line x1="18" y1="6" x2="6" y2="18"></line>
              <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
          </button>
        </div>

        <!-- Body -->
        <div class="modal-body">
          <div v-if="loading" class="detail-state-box">
            <span>Memuat detail mutasi dari server...</span>
          </div>
          <div v-else-if="error" class="detail-state-box detail-error" role="alert">
            <span>{{ error }}</span>
            <button type="button" class="btn-outline" @click="$emit('retry')">Coba Lagi</button>
          </div>
          <template v-else-if="mutation">
          <div v-if="mutation.rejectReason" class="workflow-banner workflow-banner-danger" role="status">
            <strong>Ditolak:</strong> {{ mutation.rejectReason }}
          </div>
          <div v-else-if="mutation.cancelReason" class="workflow-banner workflow-banner-danger" role="status">
            <strong>Dibatalkan:</strong> {{ mutation.cancelReason }}
          </div>
          <div v-if="mutation.reversedMutationId" class="workflow-banner workflow-banner-info" role="status">
            <strong>Transaksi Pembalik</strong> untuk Mutasi #{{ mutation.reversedMutationId }}
            <span v-if="mutation.reversalReason"> — {{ mutation.reversalReason }}</span>
          </div>
          <div v-else-if="mutation.reversalMutationId" class="workflow-banner workflow-banner-warning" role="status">
            Mutasi ini telah dibalik melalui <strong>Mutasi #{{ mutation.reversalMutationId }}</strong>.
          </div>

          <!-- 1. Bagian DATA MUTASI -->
          <div class="detail-section-card card">
            <div class="section-card-header">
              <div class="section-title-wrap">
                <svg class="section-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <rect x="3" y="3" width="7" height="7"></rect>
                  <rect x="14" y="3" width="7" height="7"></rect>
                  <rect x="14" y="14" width="7" height="7"></rect>
                  <rect x="3" y="14" width="7" height="7"></rect>
                </svg>
                <h4 class="section-title">Data Mutasi</h4>
              </div>
            </div>

            <div class="section-card-body">
              <div class="detail-grid-2col">
                <!-- Left Column: Tanggal Mutasi & Catatan -->
                <div class="detail-col">
                  <div class="detail-field">
                    <span class="field-label">Tanggal Mutasi</span>
                    <strong class="field-value text-navy">{{ mutation.dateDisplay || '-' }}</strong>
                  </div>

                  <div class="detail-field">
                    <span class="field-label">Catatan</span>
                    <p class="field-value text-muted notes-para">{{ mutation.notes || '-' }}</p>
                  </div>
                </div>

                <!-- Right Column: Gudang Asal & Gudang Tujuan -->
                <div class="detail-col">
                  <div class="detail-field">
                    <span class="field-label">Gudang Asal</span>
                    <div>
                      <span class="wh-badge source-badge font-semibold">
                        {{ mutation.sourceWarehouse || '-' }}
                      </span>
                    </div>
                  </div>

                  <div class="detail-field">
                    <span class="field-label">Gudang Tujuan</span>
                    <div>
                      <span class="wh-badge target-badge font-semibold">
                        {{ mutation.targetWarehouse || '-' }}
                      </span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- 2. Bagian LIST SEDIAAN -->
          <div class="detail-section-card card">
            <div class="section-card-header">
              <div class="section-title-wrap">
                <svg class="section-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <line x1="8" y1="6" x2="21" y2="6"></line>
                  <line x1="8" y1="12" x2="21" y2="12"></line>
                  <line x1="8" y1="18" x2="21" y2="18"></line>
                  <line x1="3" y1="6" x2="3.01" y2="6"></line>
                  <line x1="3" y1="12" x2="3.01" y2="12"></line>
                  <line x1="3" y1="18" x2="3.01" y2="18"></line>
                </svg>
                <h4 class="section-title">List Sediaan</h4>
              </div>
            </div>

            <div class="section-card-body p-0">
              <div class="detail-table-container">
                <table class="detail-table">
                  <thead>
                    <tr>
                      <th class="col-name">Nama</th>
                      <th class="col-unit">Satuan</th>
                      <th class="col-qty text-center">Jumlah</th>
                      <th class="col-price text-right">Harga</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-if="!mutation.items || mutation.items.length === 0">
                      <td colspan="4" class="text-center py-4 text-muted">
                        Tidak ada item sediaan tercatat.
                      </td>
                    </tr>
                    <tr v-else v-for="(it, idx) in mutation.items" :key="it.id || idx">
                      <!-- 1. Nama -->
                      <td class="col-name">
                        <strong class="text-navy font-semibold">{{ it.medicineName }}</strong>
                        <span v-if="it.medicineCode || it.batchNumber || it.expiredDate" class="item-code-helper text-muted">
                          {{ [it.medicineCode, it.batchNumber ? `Batch: ${it.batchNumber}` : null, it.expiredDate ? `ED: ${it.expiredDate}` : null].filter(Boolean).join(' • ') }}
                        </span>
                      </td>

                      <!-- 2. Satuan -->
                      <td class="col-unit text-muted font-medium">
                        {{ it.unit || 'Unit' }}
                      </td>

                      <!-- 3. Jumlah -->
                      <td class="col-qty text-center font-bold text-navy">
                        {{ (Number(it.quantity) || 0).toLocaleString('id-ID') }}
                      </td>

                      <!-- 4. Harga (Subtotal) -->
                      <td class="col-price text-right font-bold text-navy">
                        {{ formatRupiah(it.subtotal ?? ((Number(it.quantity) || 0) * (Number(it.unitPrice) || 0))) }}
                      </td>
                    </tr>
                  </tbody>
                  <!-- Total Nilai Sediaan Footer Row -->
                  <tfoot v-if="mutation.items && mutation.items.length > 0">
                    <tr class="total-row">
                      <td colspan="3" class="total-label text-right font-bold text-navy">
                        TOTAL NILAI SEDIAAN
                      </td>
                      <td class="total-value text-right font-bold text-primary">
                        {{ formatRupiah(totalValue) }}
                      </td>
                    </tr>
                  </tfoot>
                </table>
              </div>
            </div>
          </div>

          <!-- 3. Riwayat Status Mutasi -->
          <div v-if="mutation.statusLogs && mutation.statusLogs.length > 0" class="detail-section-card card">
            <div class="section-card-header">
              <div class="section-title-wrap">
                <h4 class="section-title">Riwayat Status Mutasi</h4>
              </div>
            </div>
            <div class="section-card-body">
              <ul class="status-timeline">
                <li v-for="log in mutation.statusLogs" :key="log.id" class="timeline-item">
                  <div class="timeline-head">
                    <span class="font-semibold text-navy">{{ log.to_status_label || log.to_status }}</span>
                    <span class="text-muted text-xs">{{ formatDateTime(log.created_at) }}</span>
                  </div>
                  <div class="timeline-meta">
                    <span v-if="log.actor_name">Oleh: {{ log.actor_name }}</span>
                    <span v-if="log.note"> • {{ log.note }}</span>
                  </div>
                </li>
              </ul>
            </div>
          </div>

          <!-- Form Input Alasan Tolak / Batal / Pembalik -->
          <form v-if="reasonMode && reasonMeta" class="workflow-action-panel" @submit.prevent="submitReasonAction">
            <h4 class="section-title" style="margin: 0 0 0.5rem;">{{ reasonMeta.title }}</h4>
            <label for="mutation-workflow-reason" class="field-label">{{ reasonMeta.label }}</label>
            <textarea
              id="mutation-workflow-reason"
              v-model="reasonText"
              class="workflow-reason-input"
              rows="2"
              maxlength="255"
              :placeholder="reasonMeta.placeholder"
              required
            ></textarea>
            <p v-if="localError || actionError" class="workflow-error" role="alert">{{ localError || actionError }}</p>
            <div class="workflow-panel-actions">
              <button type="button" class="btn-outline" :disabled="submitting" @click="reasonMode = ''; localError = ''">Batal</button>
              <button type="submit" class="btn-workflow-danger" :disabled="submitting">
                {{ submitting ? 'Memproses...' : reasonMeta.submitLabel }}
              </button>
            </div>
          </form>

          <!-- Konfirmasi Hapus Draf -->
          <div v-else-if="isDeleteConfirmOpen" class="workflow-action-panel workflow-panel-danger" role="alertdialog">
            <p style="margin: 0;">Yakin ingin menghapus draf mutasi <strong>{{ mutation.mutationNumber }}</strong>?</p>
            <p v-if="actionError" class="workflow-error" role="alert">{{ actionError }}</p>
            <div class="workflow-panel-actions">
              <button type="button" class="btn-outline" :disabled="submitting" @click="isDeleteConfirmOpen = false">Batal</button>
              <button type="button" class="btn-workflow-danger" :disabled="submitting" @click="emit('delete', mutation)">
                {{ submitting ? 'Menghapus...' : 'Konfirmasi Hapus Draf' }}
              </button>
            </div>
          </div>
          <p v-else-if="actionError" class="workflow-error" role="alert">{{ actionError }}</p>
          </template>
        </div>

        <!-- Footer -->
        <div class="modal-footer modal-footer-split">
          <div v-if="mutation && !loading" class="workflow-footer-buttons">
            <template v-if="workflowStatus === 'draft'">
              <button type="button" class="btn-workflow-primary" :disabled="submitting" @click="emit('submit', mutation)">
                Ajukan Persetujuan
              </button>
              <button type="button" class="btn-outline" :disabled="submitting" @click="openReasonPanel('cancel')">
                Batalkan
              </button>
              <button type="button" class="btn-workflow-danger-outline" :disabled="submitting" @click="reasonMode = ''; isDeleteConfirmOpen = true">
                Hapus Draf
              </button>
            </template>
            <template v-else-if="workflowStatus === 'pending_approval'">
              <button type="button" class="btn-workflow-primary" :disabled="submitting" @click="emit('approve', mutation)">
                Setujui
              </button>
              <button type="button" class="btn-workflow-danger-outline" :disabled="submitting" @click="openReasonPanel('reject')">
                Tolak
              </button>
              <button type="button" class="btn-outline" :disabled="submitting" @click="openReasonPanel('cancel')">
                Batalkan
              </button>
            </template>
            <template v-else-if="workflowStatus === 'approved'">
              <button type="button" class="btn-workflow-primary" :disabled="submitting" @click="emit('ship', mutation)">
                Kirim Barang
              </button>
              <button type="button" class="btn-outline" :disabled="submitting" @click="openReasonPanel('cancel')">
                Batalkan
              </button>
            </template>
            <template v-else-if="workflowStatus === 'shipped'">
              <button type="button" class="btn-workflow-primary" :disabled="submitting" @click="emit('receive', mutation)">
                Konfirmasi Penerimaan
              </button>
              <button type="button" class="btn-workflow-danger-outline" :disabled="submitting" @click="openReasonPanel('cancel')">
                Batalkan
              </button>
            </template>
            <template v-else-if="workflowStatus === 'received' && !mutation.reversalMutationId && !mutation.reversedMutationId">
              <button type="button" class="btn-workflow-warning" :disabled="submitting" @click="openReasonPanel('reverse')">
                Transaksi Pembalik
              </button>
            </template>
          </div>
          <div class="footer-right-buttons">
            <button type="button" class="btn-outline" @click="printMutation">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                <polyline points="6 9 6 2 18 2 18 9"></polyline>
                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                <rect x="6" y="14" width="12" height="8"></rect>
              </svg>
              <span>Cetak Bukti Mutasi</span>
            </button>
            <button type="button" class="btn-secondary" @click="$emit('close')">
              Tutup
            </button>
          </div>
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

.mutation-detail-modal {
  background: #ffffff;
  border-radius: 14px;
  width: 100%;
  max-width: 860px;
  max-height: 90vh;
  display: flex;
  flex-direction: column;
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
  overflow: hidden;
}

.modal-header {
  padding: 1.25rem 1.5rem;
  border-bottom: 1px solid var(--color-border-soft, #e2e8f0);
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-shrink: 0;
}

.title-row {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.modal-title {
  font-size: 1.15rem;
  font-weight: 700;
  color: var(--color-primary, #087f78);
  margin: 0;
}

.modal-subtitle {
  font-size: 0.82rem;
  color: var(--color-text-secondary, #64748b);
  margin: 0.2rem 0 0 0;
}

.modal-body {
  padding: 1.5rem;
  overflow-y: auto;
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.modal-footer {
  padding: 1rem 1.5rem;
  border-top: 1px solid var(--color-border-soft, #e2e8f0);
  display: flex;
  justify-content: flex-end;
  gap: 0.75rem;
  flex-shrink: 0;
  background: #f8fafc;
}

/* Detail Section Cards */
.detail-section-card {
  background: #ffffff;
  border: 1px solid var(--color-border-soft, #e2e8f0);
  border-radius: 10px;
  overflow: hidden;
}

.section-card-header {
  padding: 0.85rem 1.25rem;
  background: #f8fafc;
  border-bottom: 1px solid var(--color-border-soft, #e8edf3);
}

.section-title-wrap {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.section-icon {
  width: 17px;
  height: 17px;
  color: var(--color-primary, #087f78);
}

.section-title {
  font-size: 0.92rem;
  font-weight: 700;
  color: var(--color-text-navy, #17243d);
  margin: 0;
}

.section-card-body {
  padding: 1.25rem;
}

.detail-grid-2col {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1.25rem 2rem;
}

.detail-col {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.detail-field {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.field-label {
  font-size: 0.76rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--color-text-secondary, #64748b);
}

.field-value {
  font-size: 0.88rem;
}

.notes-para {
  margin: 0;
  line-height: 1.45;
  white-space: pre-wrap;
}

/* Table */
.detail-table-container {
  width: 100%;
  overflow-x: auto;
}

.detail-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.84rem;
}

.detail-table th {
  background: #f8fafc;
  padding: 0.75rem 1rem;
  font-size: 0.72rem;
  font-weight: 700;
  letter-spacing: 0.04em;
  color: var(--color-text-secondary, #64748b);
  border-bottom: 1px solid var(--color-border-soft, #e2e8f0);
  text-align: left;
}

.detail-table td {
  padding: 0.85rem 1rem;
  border-bottom: 1px solid var(--color-border-soft, #e8edf3);
  vertical-align: middle;
}

.col-name { min-width: 200px; }
.col-unit { width: 100px; }
.col-qty { width: 100px; }
.col-price { width: 150px; }

.item-code-helper {
  display: block;
  font-size: 0.72rem;
  margin-top: 0.15rem;
}

.detail-state-box {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0.75rem;
  padding: 2.25rem 1rem;
  color: var(--color-text-secondary, #64748b);
  font-size: 0.88rem;
  text-align: center;
}

.detail-state-box.detail-error {
  color: #b91c1c;
  background: #fef2f2;
  border: 1px solid #fecaca;
  border-radius: 10px;
}

.total-row td {
  background: #f8fafc;
  padding: 0.95rem 1rem;
  border-top: 2px solid var(--color-border-soft, #e2e8f0);
}

.total-label {
  font-size: 0.82rem;
  letter-spacing: 0.04em;
}

.total-value {
  font-size: 0.98rem;
}

/* Badges */
.wh-badge {
  display: inline-flex;
  align-items: center;
  padding: 0.25rem 0.65rem;
  border-radius: 6px;
  font-size: 0.78rem;
}

.source-badge {
  background: #f1f5f9;
  color: #334155;
  border: 1px solid #e2e8f0;
}

.target-badge {
  background: #ecfdf5;
  color: #065f46;
  border: 1px solid #a7f3d0;
}

@media (max-width: 768px) {
  .detail-grid-2col {
    grid-template-columns: 1fr;
  }
}

.status-pill {
  display: inline-flex;
  align-items: center;
  padding: 0.25rem 0.65rem;
  border-radius: 999px;
  font-size: 0.76rem;
  font-weight: 600;
}

.status-draft { background: #f1f5f9; color: #334155; }
.status-pending { background: #fef3c7; color: #92400e; }
.status-approved { background: #dbeafe; color: #1e40af; }
.status-shipped { background: #e0e7ff; color: #3730a3; }
.status-received { background: #ecfdf5; color: #065f46; }
.status-danger { background: #fee2e2; color: #991b1b; }

.workflow-banner {
  padding: 0.75rem 1rem;
  border-radius: 8px;
  font-size: 0.84rem;
  margin-bottom: 1rem;
}

.workflow-banner-danger { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
.workflow-banner-warning { background: #fffbeb; color: #92400e; border: 1px solid #fde68a; }
.workflow-banner-info { background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; }

.status-timeline {
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
}

.timeline-item {
  border-left: 2px solid #cbd5e1;
  padding-left: 0.75rem;
}

.timeline-head {
  display: flex;
  justify-content: space-between;
  gap: 0.5rem;
  font-size: 0.84rem;
}

.timeline-meta {
  font-size: 0.78rem;
  color: #64748b;
}

.workflow-action-panel {
  margin-top: 1rem;
  padding: 1rem;
  border-radius: 10px;
  border: 1px solid #cbd5e1;
  background: #f8fafc;
}

.workflow-panel-danger {
  border-color: #fecaca;
  background: #fef2f2;
  color: #7f1d1d;
}

.workflow-reason-input {
  width: 100%;
  padding: 0.5rem 0.65rem;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  font-size: 0.85rem;
}

.workflow-error {
  margin: 0.5rem 0 0;
  color: #dc2626;
  font-size: 0.82rem;
  font-weight: 600;
}

.workflow-panel-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.5rem;
  margin-top: 0.75rem;
}

.modal-footer-split {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.75rem;
}

.workflow-footer-buttons,
.footer-right-buttons {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}

.btn-workflow-primary {
  background: #087f78;
  color: #ffffff;
  border: none;
  border-radius: 8px;
  padding: 0.5rem 0.9rem;
  font-size: 0.84rem;
  font-weight: 600;
  cursor: pointer;
}

.btn-workflow-warning {
  background: #d97706;
  color: #ffffff;
  border: none;
  border-radius: 8px;
  padding: 0.5rem 0.9rem;
  font-size: 0.84rem;
  font-weight: 600;
  cursor: pointer;
}

.btn-workflow-danger {
  background: #dc2626;
  color: #ffffff;
  border: none;
  border-radius: 8px;
  padding: 0.5rem 0.9rem;
  font-size: 0.84rem;
  font-weight: 600;
  cursor: pointer;
}

.btn-workflow-danger-outline {
  background: #ffffff;
  color: #dc2626;
  border: 1px solid #fca5a5;
  border-radius: 8px;
  padding: 0.5rem 0.9rem;
  font-size: 0.84rem;
  font-weight: 600;
  cursor: pointer;
}
</style>
