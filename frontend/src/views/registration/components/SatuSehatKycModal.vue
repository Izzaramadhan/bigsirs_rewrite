<script setup>
import { ref, watch } from 'vue';

const props = defineProps({
  isOpen: {
    type: Boolean,
    required: true
  },
  initialNik: {
    type: String,
    default: ''
  }
});

const emit = defineEmits(['close']);

const nik = ref('');
const patientName = ref('');
const kycError = ref('');
const integrationNotice = ref('');

watch(
  () => props.isOpen,
  (open) => {
    if (open) {
      nik.value = /^\d{1,16}$/.test(String(props.initialNik || '').trim())
        ? String(props.initialNik).trim()
        : '';
      patientName.value = '';
      kycError.value = '';
      integrationNotice.value = '';
    }
  }
);

const handleCheckStatus = () => {
  const cleanNik = nik.value.trim();
  if (!/^\d{16}$/.test(cleanNik)) {
    kycError.value = 'NIK harus terdiri dari 16 digit angka.';
    integrationNotice.value = '';
    return;
  }

  kycError.value = '';
  integrationNotice.value =
    'Integrasi SATUSEHAT KYC belum tersedia pada environment ini. Status KYC belum dapat diverifikasi tanpa respons resmi SATUSEHAT.';
};
</script>

<template>
  <Teleport to="body">
    <div v-if="isOpen" class="modal-overlay" @click.self="emit('close')">
      <div class="modal-content modal-sm" role="dialog" aria-modal="true" aria-labelledby="kyc-modal-title">
        <div class="modal-header">
          <div class="kyc-title-group">
            <div class="kyc-icon-badge" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                <polyline points="9 12 11 14 15 10"></polyline>
              </svg>
            </div>
            <div>
              <h3 id="kyc-modal-title">Verifikasi SatuSehat KYC</h3>
              <p>Memerlukan integrasi SATUSEHAT Kemenkes aktif</p>
            </div>
          </div>

          <button type="button" class="btn-close" @click="emit('close')" aria-label="Tutup modal">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="18" y1="6" x2="6" y2="18"></line>
              <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
          </button>
        </div>

        <div class="modal-body">
          <div class="kyc-unconfigured-banner" role="note">
            <strong>Status Integrasi: Belum Terhubung</strong>
            <p>
              Layanan SATUSEHAT KYC tidak aktif pada server lokal ini, sehingga verifikasi otomatis dan penarikan No. IHS tidak dilakukan secara simulasi.
            </p>
          </div>

          <form autocomplete="off" class="kyc-form" @submit.prevent="handleCheckStatus">
            <div class="form-group">
              <label class="form-label" for="kyc-nik">
                NIK (16 Digit) <span class="required-mark">*</span>
              </label>
              <input
                id="kyc-nik"
                v-model="nik"
                type="text"
                maxlength="16"
                class="form-input font-mono"
                :class="{ 'has-error': Boolean(kycError) }"
                placeholder="Contoh: 3471011205860001"
                autocomplete="off"
              />
              <span v-if="kycError" class="error-message">{{ kycError }}</span>
            </div>

            <div class="form-group">
              <label class="form-label" for="kyc-name">Nama Lengkap Sesuai KTP (Opsional)</label>
              <input
                id="kyc-name"
                v-model="patientName"
                type="text"
                class="form-input"
                placeholder="Nama lengkap pasien"
                autocomplete="off"
              />
            </div>

            <div v-if="integrationNotice" class="kyc-warning-box" role="alert">
              {{ integrationNotice }}
            </div>
          </form>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn-cancel kyc-btn-cancel" @click="emit('close')">
            Tutup
          </button>
          <button
            type="button"
            class="btn-primary kyc-btn-verify"
            @click="handleCheckStatus"
          >
            Cek Status Integrasi
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<style scoped>
.kyc-title-group {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.kyc-icon-badge {
  width: 36px;
  height: 36px;
  border-radius: 9px;
  background: var(--color-primary-light);
  color: var(--color-primary);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.kyc-icon-badge svg {
  width: 19px;
  height: 19px;
}

.btn-close svg {
  width: 18px;
  height: 18px;
}

.kyc-unconfigured-banner {
  margin-bottom: 0.85rem;
  padding: 0.75rem 0.9rem;
  border-radius: 8px;
  border: 1px solid #fed7aa;
  background: #fffbeb;
  color: #9a3412;
  font-size: 0.8rem;
  line-height: 1.45;
}

.kyc-unconfigured-banner strong {
  display: block;
  margin-bottom: 0.2rem;
}

.kyc-unconfigured-banner p {
  margin: 0;
}

.kyc-form {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.kyc-warning-box {
  margin-top: 0.5rem;
  background: #fef2f2;
  border: 1px solid #fecaca;
  border-radius: 8px;
  padding: 0.75rem 0.85rem;
  color: #991b1b;
  font-size: 0.82rem;
  line-height: 1.4;
}
</style>
