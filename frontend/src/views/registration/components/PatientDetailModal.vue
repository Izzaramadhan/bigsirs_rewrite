<script setup>
import { computed } from 'vue';
import {
  formatDateWithAge,
  formatDateIndo,
  maskNik,
  formatGender
} from '@/utils/patientFormatters';
import { formatPatientRegion } from '@/composables/registration/patient.helpers';

const props = defineProps({
  isOpen: {
    type: Boolean,
    required: true
  },
  patient: {
    type: Object,
    default: () => null
  },
  loading: {
    type: Boolean,
    default: false
  },
  error: {
    type: String,
    default: ''
  }
});

const emit = defineEmits(['close', 'select', 'edit']);

const regionText = computed(() => formatPatientRegion(props.patient?.region));
const guarantorLabel = computed(() => {
  const g = props.patient?.guarantor;
  if (!g) return '—';
  return typeof g === 'object' ? (g.name || '—') : String(g);
});
const allergyText = computed(() => {
  const allergies = props.patient?.allergies;
  if (!allergies) return 'Tidak ada catatan alergi';
  if (typeof allergies === 'string') return allergies;
  if (allergies.status === 'ada') {
    return allergies.notes ? `Ada (${allergies.notes})` : 'Ada alergi';
  }
  return 'Tidak ada alergi';
});
const hasAllergy = computed(() => {
  const allergies = props.patient?.allergies;
  if (!allergies) return false;
  if (typeof allergies === 'object') return allergies.status === 'ada';
  return allergies !== 'Tidak ada alergi';
});
</script>

<template>
  <Teleport to="body">
    <div v-if="isOpen" class="modal-overlay" @click.self="emit('close')">
      <div class="modal-content modal-lg" role="dialog" aria-modal="true" aria-labelledby="patient-detail-title">
        <template v-if="loading">
          <div class="modal-header">
            <h3 id="patient-detail-title">Memuat Profil Pasien...</h3>
            <button type="button" class="btn-close" @click="emit('close')" aria-label="Tutup modal">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
              </svg>
            </button>
          </div>
          <div class="modal-body detail-state-box">
            Mengambil detail lengkap pasien dari server...
          </div>
        </template>

        <template v-else-if="error">
          <div class="modal-header">
            <h3 id="patient-detail-title">Gagal Memuat Detail Pasien</h3>
            <button type="button" class="btn-close" @click="emit('close')" aria-label="Tutup modal">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
              </svg>
            </button>
          </div>
          <div class="modal-body detail-state-box detail-state-error">
            {{ error }}
          </div>
          <div class="modal-footer">
            <button type="button" class="btn-cancel" @click="emit('close')">Tutup</button>
          </div>
        </template>

        <template v-else-if="patient">
          <div class="modal-header">
            <div class="header-info">
              <div class="header-badges">
                <span class="rm-tag">{{ patient.medical_record_number }}</span>
                <span
                  class="status-pill"
                  :class="patient.is_active ? 'pill-active' : 'pill-inactive'"
                >
                  {{ patient.is_active ? 'Pasien Aktif' : 'Pasien Tidak Aktif' }}
                </span>
                <span v-if="patient.fast_track" class="status-pill pill-fasttrack">
                  Fast Track
                </span>
              </div>
              <h3 id="patient-detail-title">{{ patient.name }}</h3>
              <p class="header-sub">
                NIK: {{ maskNik(patient.nik) }} &bull; Terdaftar sejak {{ formatDateIndo(patient.registered_at) }}
              </p>
            </div>

            <button
              type="button"
              class="btn-close"
              @click="emit('close')"
              aria-label="Tutup modal"
            >
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
              </svg>
            </button>
          </div>

          <div class="modal-body">
            <div class="detail-card-section">
              <h4 class="section-title">
                <span>Identitas Pribadi Pasien</span>
              </h4>

              <div class="info-grid">
                <div class="info-item">
                  <span class="info-label">Nomor Rekam Medis</span>
                  <span class="info-val font-bold font-primary">{{ patient.medical_record_number }}</span>
                </div>

                <div class="info-item">
                  <span class="info-label">Nomor Induk Kependudukan (NIK)</span>
                  <span class="info-val font-mono">{{ patient.nik || '—' }}</span>
                </div>

                <div class="info-item">
                  <span class="info-label">No. IHS SatuSehat</span>
                  <span class="info-val font-mono">{{ patient.ihs_number || 'Belum terhubung' }}</span>
                </div>

                <div class="info-item">
                  <span class="info-label">Nama Lengkap Pasien</span>
                  <span class="info-val font-semibold">{{ patient.name }}</span>
                </div>

                <div class="info-item">
                  <span class="info-label">Tempat &amp; Tanggal Lahir</span>
                  <span class="info-val">
                    {{ patient.birth_place ? `${patient.birth_place}, ` : '' }}{{ formatDateWithAge(patient.birth_date) }}
                  </span>
                </div>

                <div class="info-item">
                  <span class="info-label">Jenis Kelamin / Kebangsaan</span>
                  <span class="info-val">
                    {{ formatGender(patient.gender) }} ({{ patient.nationality || 'WNI' }})
                  </span>
                </div>

                <div class="info-item">
                  <span class="info-label">Golongan Darah</span>
                  <span class="info-val badge-blood">{{ patient.blood_type || '—' }}</span>
                </div>

                <div class="info-item">
                  <span class="info-label">Agama</span>
                  <span class="info-val">{{ patient.religion || '—' }}</span>
                </div>

                <div class="info-item">
                  <span class="info-label">Status Perkawinan</span>
                  <span class="info-val">{{ patient.marital_status || '—' }}</span>
                </div>

                <div class="info-item">
                  <span class="info-label">Pendidikan Terakhir</span>
                  <span class="info-val">{{ patient.education?.name || '—' }}</span>
                </div>

                <div class="info-item">
                  <span class="info-label">Pekerjaan</span>
                  <span class="info-val">{{ patient.occupation?.name || '—' }}</span>
                </div>
              </div>
            </div>

            <div class="detail-card-section">
              <h4 class="section-title">
                <span>Alamat Domisili &amp; Kontak</span>
              </h4>

              <div class="info-grid">
                <div class="info-item full-width">
                  <span class="info-label">Alamat Lengkap</span>
                  <span class="info-val">{{ patient.address || '—' }}</span>
                </div>

                <div class="info-item full-width">
                  <span class="info-label">Wilayah Administratif</span>
                  <span class="info-val">
                    {{ regionText }}
                    <span v-if="patient.postal_code"> &bull; Kode Pos: {{ patient.postal_code }}</span>
                  </span>
                </div>

                <div class="info-item">
                  <span class="info-label">Nomor Telepon / WhatsApp</span>
                  <span class="info-val font-mono">{{ patient.phone || '—' }}</span>
                </div>

                <div class="info-item">
                  <span class="info-label">Email</span>
                  <span class="info-val">{{ patient.email || '—' }}</span>
                </div>

                <div class="info-item full-width">
                  <span class="info-label">Keluarga Terdekat (Kontak Darurat)</span>
                  <span class="info-val">
                    {{ patient.emergency_contact?.name || '—' }}
                    <span v-if="patient.emergency_contact?.relationship"> ({{ patient.emergency_contact.relationship }})</span>
                    <small v-if="patient.emergency_contact?.phone" class="text-muted"> &bull; {{ patient.emergency_contact.phone }}</small>
                  </span>
                </div>
              </div>
            </div>

            <div class="detail-card-section">
              <h4 class="section-title">
                <span>Penjamin &amp; Catatan Klinis</span>
              </h4>

              <div class="info-grid">
                <div class="info-item">
                  <span class="info-label">Penjamin Biaya</span>
                  <span class="info-val badge-guarantor">{{ guarantorLabel }}</span>
                </div>

                <div class="info-item">
                  <span class="info-label">No. Kartu / Polis Asuransi</span>
                  <span class="info-val font-mono">{{ patient.insurance_number || '—' }}</span>
                </div>

                <div class="info-item">
                  <span class="info-label">Hak Kelas</span>
                  <span class="info-val">{{ patient.hak_kelas || '—' }}</span>
                </div>

                <div class="info-item">
                  <span class="info-label">Riwayat Alergi Pasien</span>
                  <span class="info-val" :class="hasAllergy ? 'text-danger font-semibold' : ''">
                    {{ allergyText }}
                  </span>
                </div>
              </div>
            </div>
          </div>

          <div class="modal-footer">
            <button
              type="button"
              class="btn-cancel"
              @click="emit('close')"
            >
              Tutup
            </button>

            <button
              type="button"
              class="btn-secondary"
              @click="emit('edit', patient)"
            >
              <span>Edit Data</span>
            </button>

            <button
              type="button"
              class="btn-primary"
              @click="emit('select', patient)"
            >
              <span>Lanjut ke Admisi</span>
            </button>
          </div>
        </template>
      </div>
    </div>
  </Teleport>
</template>

<style scoped>
.modal-lg {
  max-width: 780px;
}

.detail-state-box {
  padding: 2rem 1.5rem;
  text-align: center;
  font-size: 0.9rem;
  color: var(--color-text-muted);
}

.detail-state-error {
  color: #b91c1c;
}

.header-info {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.header-badges {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin-bottom: 0.25rem;
}

.rm-tag {
  background: var(--color-primary);
  color: #ffffff;
  font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
  font-size: 0.75rem;
  font-weight: 700;
  padding: 0.15rem 0.5rem;
  border-radius: 4px;
}

.status-pill {
  font-size: 0.7rem;
  font-weight: 600;
  padding: 0.15rem 0.5rem;
  border-radius: 9999px;
}

.pill-active {
  background: #dcfce7;
  color: #166534;
}

.pill-inactive {
  background: #f1f5f9;
  color: #64748b;
}

.pill-fasttrack {
  background: #fef3c7;
  color: #b45309;
}

.header-sub {
  font-size: 0.8rem;
  color: var(--color-text-muted);
  margin: 0;
}

.btn-close svg {
  width: 18px;
  height: 18px;
}

.modal-body {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
  max-height: 70vh;
  overflow-y: auto;
}

.detail-card-section {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 1rem 1.2rem;
}

.section-title {
  margin: 0 0 0.85rem 0;
  font-size: 0.85rem;
  font-weight: 700;
  color: #1e293b;
  padding-bottom: 0.5rem;
  border-bottom: 1px solid #e2e8f0;
}

.info-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.85rem 1.25rem;
}

.info-item {
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
}

.info-item.full-width {
  grid-column: span 2;
}

.info-label {
  font-size: 0.72rem;
  color: #64748b;
  font-weight: 600;
}

.info-val {
  font-size: 0.88rem;
  color: #0f172a;
}

.font-primary {
  color: var(--color-primary);
}

.font-mono {
  font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
}

.badge-blood {
  font-weight: 700;
}

.badge-guarantor {
  font-weight: 600;
  color: #1d4ed8;
}

.text-danger {
  color: #dc2626;
}

.text-muted {
  color: #64748b;
}

@media (max-width: 640px) {
  .info-grid {
    grid-template-columns: 1fr;
  }

  .info-item.full-width {
    grid-column: span 1;
  }
}
</style>
