<script setup>
const props = defineProps({
  isOpen: {
    type: Boolean,
    required: true
  },
  item: {
    type: Object,
    default: null
  },
  loading: {
    type: Boolean,
    default: false
  },
  error: {
    type: String,
    default: null
  }
});

const emit = defineEmits(['close', 'retry']);

const formatRupiah = (val) => {
  return 'Rp' + Number(val || 0).toLocaleString('id-ID');
};

const getExpirationBadgeClass = (item) => {
  if (!item) return 'badge-normal';
  if (item.is_expired || item.isExpired) return 'badge-expired';
  if (item.is_expiring_soon || item.isExpiringSoon) return 'badge-expiring';
  return 'badge-normal';
};

const getExpirationLabel = (item) => {
  if (!item) return '-';
  if (item.is_expired || item.isExpired) return 'Kedaluwarsa';
  if (item.is_expiring_soon || item.isExpiringSoon) return 'Mendekati ED';
  return 'Aman';
};
</script>

<template>
  <Teleport to="body">
    <div v-if="isOpen" class="modal-overlay" @click.self="emit('close')">
      <div class="modal-card">
        <div class="modal-header">
          <div>
            <h3 class="modal-title">Detail Saldo Stok Sediaan</h3>
            <p v-if="item" class="modal-subtitle">
              {{ item.medicine?.name || item.medicine_name || '-' }}
            </p>
          </div>
          <button
            type="button"
            class="btn-close"
            aria-label="Tutup modal detail"
            @click="emit('close')"
          >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <line x1="18" y1="6" x2="6" y2="18"></line>
              <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
          </button>
        </div>

        <div class="modal-body">
          <div v-if="props.loading" class="detail-state-box">
            <span class="spinner-small"></span>
            <span>Memuat detail stok sediaan dari server...</span>
          </div>

          <div v-else-if="props.error" class="detail-state-box detail-error" role="alert">
            <span>{{ props.error }}</span>
            <button type="button" class="btn-retry-detail" @click="emit('retry')">
              Coba Lagi
            </button>
          </div>

          <div v-else-if="item" class="detail-grid">
            <div class="detail-item">
              <span class="detail-label">Gudang (Read-Only)</span>
              <strong class="detail-value">{{ item.warehouse?.name || item.warehouse_name || '-' }}</strong>
            </div>

            <div class="detail-item">
              <span class="detail-label">Kode & Nama Sediaan</span>
              <strong class="detail-value">
                {{ item.medicine?.code || item.medicine_code || '-' }} — {{ item.medicine?.name || item.medicine_name || '-' }}
              </strong>
            </div>

            <div class="detail-item">
              <span class="detail-label">Satuan</span>
              <strong class="detail-value">{{ item.unit?.name || item.unit_name || '-' }}</strong>
            </div>

            <div class="detail-item">
              <span class="detail-label">Nomor Batch</span>
              <strong class="detail-value font-mono">{{ item.batch_number || '-' }}</strong>
            </div>

            <div class="detail-item">
              <span class="detail-label">Tanggal Kedaluwarsa</span>
              <div class="exp-row">
                <strong class="detail-value">{{ item.expiration_date_display || item.expiration_date || '-' }}</strong>
                <span class="expiration-pill" :class="getExpirationBadgeClass(item)">
                  {{ getExpirationLabel(item) }}
                </span>
              </div>
            </div>

            <div class="detail-item">
              <span class="detail-label">Stok Saat Ini</span>
              <strong class="detail-value stock-highlight">{{ item.stock ?? item.quantity ?? 0 }} {{ item.unit?.name || item.unit_name || 'Unit' }}</strong>
            </div>

            <div class="detail-item">
              <span class="detail-label">Harga Beli (Faktur)</span>
              <strong class="detail-value">{{ formatRupiah(item.purchase_price) }}</strong>
            </div>

            <div class="detail-item">
              <span class="detail-label">Harga Jual</span>
              <strong class="detail-value">{{ formatRupiah(item.selling_price) }}</strong>
            </div>

            <div class="detail-item">
              <span class="detail-label">Tanggal Transaksi Terakhir</span>
              <span class="detail-value">{{ item.transaction_date || '-' }}</span>
            </div>

            <div class="detail-item">
              <span class="detail-label">Petugas Pencatat</span>
              <span class="detail-value">{{ item.editor_name || '-' }}</span>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn-secondary" @click="emit('close')">Tutup</button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<style scoped>
.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.5);
  backdrop-filter: blur(4px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1050;
  padding: 1rem;
}

.modal-card {
  background: #ffffff;
  border-radius: 14px;
  width: 100%;
  max-width: 640px;
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
  overflow: hidden;
}

.modal-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  padding: 1.25rem 1.5rem;
  border-bottom: 1px solid #f1f5f9;
}

.modal-title {
  margin: 0;
  font-size: 1.1rem;
  font-weight: 700;
  color: #0f172a;
}

.modal-subtitle {
  margin: 0.25rem 0 0;
  font-size: 0.85rem;
  color: #64748b;
}

.btn-close {
  background: transparent;
  border: none;
  color: #64748b;
  padding: 0.25rem;
  cursor: pointer;
}

.btn-close svg {
  width: 20px;
  height: 20px;
}

.modal-body {
  padding: 1.5rem;
}

.detail-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1rem 1.25rem;
}

.detail-item {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.detail-label {
  font-size: 0.75rem;
  font-weight: 600;
  color: #64748b;
}

.detail-value {
  font-size: 0.9rem;
  color: #0f172a;
}

.stock-highlight {
  color: #0f766e;
}

.exp-row {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.expiration-pill {
  padding: 0.15rem 0.5rem;
  border-radius: 6px;
  font-size: 0.72rem;
  font-weight: 600;
}

.badge-normal {
  background: #f1f5f9;
  color: #334155;
}

.badge-expiring {
  background: #fef3c7;
  color: #b45309;
}

.badge-expired {
  background: #fee2e2;
  color: #b91c1c;
}

.detail-state-box {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.75rem;
  padding: 2rem 1rem;
  text-align: center;
  color: #475569;
  font-size: 0.88rem;
}

.detail-state-box.detail-error {
  color: #b91c1c;
  background: #fef2f2;
  border: 1px solid #fecaca;
  border-radius: 10px;
}

.btn-retry-detail {
  padding: 0.35rem 0.85rem;
  border-radius: 6px;
  border: 1px solid #fca5a5;
  background: #ffffff;
  color: #b91c1c;
  font-size: 0.8rem;
  font-weight: 600;
  cursor: pointer;
}

.modal-footer {
  padding: 1rem 1.5rem;
  border-top: 1px solid #f1f5f9;
  display: flex;
  justify-content: flex-end;
  background: #f8fafc;
}

.btn-secondary {
  padding: 0.5rem 1.15rem;
  border-radius: 8px;
  border: 1px solid #cbd5e1;
  background: #ffffff;
  color: #475569;
  font-size: 0.875rem;
  font-weight: 500;
  cursor: pointer;
}

.spinner-small {
  width: 20px;
  height: 20px;
  border: 2px solid #cbd5e1;
  border-top-color: #0d9488;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

@media (max-width: 640px) {
  .detail-grid {
    grid-template-columns: 1fr;
  }
}
</style>
