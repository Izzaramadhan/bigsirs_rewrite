<script setup>
import { computed, reactive, ref, watch } from 'vue'
import {
  ADMISSION_CASE_TYPE_OPTIONS,
  ADMISSION_VISIT_TYPE_OPTIONS,
  formatNowDateTimeDisplay,
  generateAdmissionIdempotencyKey,
  isBpjsGuarantor,
  isDatangSendiriReferral,
  isSelfPayGuarantor,
  resolveDefaultGuarantorId,
  splitAdmissionDateTimeToApi,
} from '@/composables/admission/admission.helpers'
import { maskNik, formatGender } from '@/utils/patientFormatters'

const props = defineProps({
  isOpen: {
    type: Boolean,
    required: true,
  },
  polyclinics: {
    type: Array,
    default: () => [],
  },
  doctors: {
    type: Array,
    default: () => [],
  },
  doctorState: {
    type: String,
    default: 'idle',
  },
  doctorPlaceholder: {
    type: String,
    default: 'Pilih Poliklinik terlebih dahulu',
  },
  guarantors: {
    type: Array,
    default: () => [],
  },
  referralSources: {
    type: Array,
    default: () => [],
  },
  nextQueueNumber: {
    type: String,
    default: '',
  },
  patient: {
    type: Object,
    default: null,
  },
  submitting: {
    type: Boolean,
    default: false,
  },
  fieldErrors: {
    type: Object,
    default: () => ({}),
  },
  serverError: {
    type: String,
    default: '',
  },
})

const emit = defineEmits(['close', 'submit', 'clinic-change'])

const localErrors = ref({})
let currentIdempotencyKey = generateAdmissionIdempotencyKey()

const form = reactive({
  polyclinic_id: '',
  doctor_id: '',
  guarantor_id: '',
  insurance_number: '',
  referral_source_id: '',
  referral_name: '',
  visit_type: 'rawat-jalan',
  case_type: ADMISSION_CASE_TYPE_OPTIONS[0].value,
  admission_datetime: formatNowDateTimeDisplay(),
  notes: '',
})

const mergedErrors = computed(() => ({
  ...props.fieldErrors,
  ...localErrors.value,
}))

const selectedGuarantorObj = computed(
  () => props.guarantors.find((g) => String(g.id) === String(form.guarantor_id)) || null,
)

const isSelfPay = computed(() => {
  if (!selectedGuarantorObj.value) return false
  return isSelfPayGuarantor(selectedGuarantorObj.value)
})

const isBpjs = computed(() => isBpjsGuarantor(selectedGuarantorObj.value))

const selectedReferralObj = computed(
  () => props.referralSources.find((r) => String(r.id) === String(form.referral_source_id)) || null,
)

const isReferralNameDisabled = computed(() => {
  if (!form.referral_source_id) return true
  return isDatangSendiriReferral(selectedReferralObj.value)
})

function resetForm() {
  localErrors.value = {}
  currentIdempotencyKey = generateAdmissionIdempotencyKey()
  form.polyclinic_id = ''
  form.doctor_id = ''
  form.guarantor_id = resolveDefaultGuarantorId(props.patient, props.guarantors)
  form.insurance_number = isSelfPay.value ? '' : (props.patient?.insurance_number || '')
  const ds = props.referralSources.find((r) => isDatangSendiriReferral(r))
  form.referral_source_id = ds ? String(ds.id) : (props.referralSources[0] ? String(props.referralSources[0].id) : '')
  form.referral_name = ''
  form.visit_type = 'rawat-jalan'
  form.case_type = ADMISSION_CASE_TYPE_OPTIONS[0].value
  form.admission_datetime = formatNowDateTimeDisplay()
  form.notes = ''
}

watch(
  () => [props.isOpen, props.patient],
  ([open]) => {
    if (open) {
      resetForm()
    }
  },
  { immediate: true },
)

watch(
  () => props.guarantors,
  () => {
    if (props.isOpen && !form.guarantor_id) {
      form.guarantor_id = resolveDefaultGuarantorId(props.patient, props.guarantors)
    }
  },
)

watch(
  () => props.referralSources,
  () => {
    if (props.isOpen && !form.referral_source_id && props.referralSources.length > 0) {
      const ds = props.referralSources.find((r) => isDatangSendiriReferral(r))
      form.referral_source_id = ds ? String(ds.id) : String(props.referralSources[0].id)
    }
  },
)

function handleClinicChange() {
  form.doctor_id = ''
  localErrors.value = { ...localErrors.value, polyclinic_id: '', polyclinic: '', doctor_id: '', doctor: '' }
  const { admission_date } = splitAdmissionDateTimeToApi(form.admission_datetime)
  emit('clinic-change', {
    polyclinicId: form.polyclinic_id ? Number(form.polyclinic_id) : null,
    date: admission_date,
  })
}

function handleGuarantorChange() {
  localErrors.value = { ...localErrors.value, guarantor_id: '', guarantor: '', insurance_number: '' }
}

function handleReferralChange() {
  localErrors.value = { ...localErrors.value, referral_source_id: '', referral_name: '' }
  if (isReferralNameDisabled.value) {
    form.referral_name = ''
  }
}

function handleClose() {
  if (props.submitting) return
  emit('close')
}

function handleSubmit() {
  if (props.submitting) return
  const errs = {}
  if (!props.patient?.id) errs.patient_id = 'Pilih pasien terdaftar terlebih dahulu.'
  if (!form.polyclinic_id) errs.polyclinic_id = 'Poliklinik tujuan wajib dipilih.'
  if (!form.doctor_id) errs.doctor_id = 'Dokter DPJP wajib dipilih.'
  if (!form.guarantor_id) errs.guarantor_id = 'Jenis penjamin wajib dipilih.'
  if (isBpjs.value && !String(form.insurance_number || '').trim()) {
    errs.insurance_number = 'Nomor kartu BPJS/JKN wajib diisi.'
  }
  if (!isReferralNameDisabled.value && !String(form.referral_name || '').trim()) {
    errs.referral_name = 'Nama asal rujukan wajib diisi.'
  }

  localErrors.value = errs
  if (Object.keys(errs).length > 0) return

  const { admission_date, admission_time } = splitAdmissionDateTimeToApi(form.admission_datetime)

  emit('submit', {
    patient_id: Number(props.patient.id),
    polyclinic_id: Number(form.polyclinic_id),
    doctor_id: Number(form.doctor_id),
    guarantor_id: Number(form.guarantor_id),
    insurance_number: isSelfPay.value ? null : (String(form.insurance_number || '').trim() || null),
    referral_source_id: form.referral_source_id ? Number(form.referral_source_id) : null,
    referral_name: isReferralNameDisabled.value ? null : (String(form.referral_name || '').trim() || null),
    visit_type: form.visit_type,
    case_type: form.case_type,
    admission_date,
    admission_time,
    notes: String(form.notes || '').trim() || null,
    idempotency_key: currentIdempotencyKey,
  })
}
</script>

<template>
  <div v-if="isOpen" class="modal-overlay" @click.self="handleClose">
    <div class="modal-content modal-md" role="dialog" aria-modal="true" aria-labelledby="modal-add-title">
      <div class="modal-header">
        <div class="header-icon-title">
          <div class="header-avatar-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
              <circle cx="9" cy="7" r="4"></circle>
              <line x1="19" y1="8" x2="19" y2="14"></line>
              <line x1="22" y1="11" x2="16" y2="11"></line>
            </svg>
          </div>
          <div>
            <h3 id="modal-add-title">Tambah Admisi Rawat Jalan</h3>
            <p class="header-sub">
              <template v-if="nextQueueNumber">
                Estimasi Nomor Antrean Berikutnya: <strong class="text-primary font-mono">{{ nextQueueNumber }}</strong>
              </template>
              <template v-else>
                Nomor antrean otomatis diterbitkan server sesuai poliklinik &amp; tanggal kunjungan
              </template>
            </p>
          </div>
        </div>

        <button
          type="button"
          class="btn-close"
          :disabled="submitting"
          aria-label="Tutup modal"
          @click="handleClose"
        >
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="18" y1="6" x2="6" y2="18"></line>
            <line x1="6" y1="6" x2="18" y2="18"></line>
          </svg>
        </button>
      </div>

      <div class="modal-body">
        <div v-if="serverError" class="modal-error-banner" role="alert">
          {{ serverError }}
        </div>

        <div v-if="mergedErrors.patient_id" class="modal-error-banner" role="alert">
          {{ mergedErrors.patient_id }}
        </div>

        <form autocomplete="off" class="add-admission-form" @submit.prevent="handleSubmit">
          <div class="form-row-2">
            <div class="form-group">
              <label class="form-label" for="add-patient-name">Nama Lengkap Pasien</label>
              <input
                id="add-patient-name"
                :value="patient?.name || ''"
                type="text"
                class="form-input"
                readonly
                placeholder="Pilih pasien dari hasil pencarian"
              />
            </div>

            <div class="form-group">
              <label class="form-label" for="add-patient-rm">Nomor Rekam Medis (RM)</label>
              <input
                id="add-patient-rm"
                :value="patient?.medical_record_number || ''"
                type="text"
                class="form-input font-mono"
                readonly
                placeholder="—"
              />
            </div>
          </div>

          <div class="form-row-2">
            <div class="form-group">
              <label class="form-label" for="add-patient-nik">NIK Pasien</label>
              <input
                id="add-patient-nik"
                :value="maskNik(patient?.nik)"
                type="text"
                class="form-input font-mono"
                readonly
              />
            </div>

            <div class="form-group">
              <label class="form-label" for="add-patient-gender">Jenis Kelamin</label>
              <input
                id="add-patient-gender"
                :value="formatGender(patient?.gender)"
                type="text"
                class="form-input"
                readonly
              />
            </div>
          </div>

          <div class="form-row-2">
            <div class="form-group">
              <label class="form-label" for="add-poly">
                Poliklinik Tujuan <span class="required-mark">*</span>
              </label>
              <select
                id="add-poly"
                v-model="form.polyclinic_id"
                class="form-select"
                :disabled="submitting"
                required
                @change="handleClinicChange"
              >
                <option value="">-- Pilih Poliklinik --</option>
                <option v-for="p in polyclinics" :key="p.id" :value="String(p.id)">
                  {{ p.name }}
                </option>
              </select>
              <span v-if="mergedErrors.polyclinic_id || mergedErrors.polyclinic" class="field-error">
                {{ mergedErrors.polyclinic_id || mergedErrors.polyclinic }}
              </span>
            </div>

            <div class="form-group">
              <label class="form-label" for="add-doctor">
                Dokter DPJP <span class="required-mark">*</span>
              </label>
              <select
                id="add-doctor"
                v-model="form.doctor_id"
                class="form-select"
                :disabled="submitting || !form.polyclinic_id || doctorState === 'loading' || doctors.length === 0"
                required
              >
                <option value="">{{ doctorPlaceholder }}</option>
                <option v-for="d in doctors" :key="d.id" :value="String(d.id)">
                  {{ d.label || d.name }}
                </option>
              </select>
              <span v-if="mergedErrors.doctor_id || mergedErrors.doctor" class="field-error">
                {{ mergedErrors.doctor_id || mergedErrors.doctor }}
              </span>
            </div>
          </div>

          <div class="form-row-2">
            <div class="form-group">
              <label class="form-label" for="add-guarantor">
                Jenis Penjamin <span class="required-mark">*</span>
              </label>
              <select
                id="add-guarantor"
                v-model="form.guarantor_id"
                class="form-select"
                :disabled="submitting"
                required
                @change="handleGuarantorChange"
              >
                <option value="">-- Pilih Penjamin --</option>
                <option v-for="g in guarantors" :key="g.id" :value="String(g.id)">
                  {{ g.name }}
                </option>
              </select>
              <span v-if="mergedErrors.guarantor_id || mergedErrors.guarantor" class="field-error">
                {{ mergedErrors.guarantor_id || mergedErrors.guarantor }}
              </span>
            </div>

            <div class="form-group">
              <label class="form-label" for="add-insurance-number">
                Nomor Kartu Asuransi / BPJS <span v-if="isBpjs" class="required-mark">*</span>
              </label>
              <input
                id="add-insurance-number"
                v-model="form.insurance_number"
                type="text"
                maxlength="30"
                class="form-input font-mono"
                :disabled="submitting || isSelfPay || !form.guarantor_id"
                :placeholder="isSelfPay ? 'Tidak diperlukan untuk UMUM' : 'Nomor kartu asuransi / BPJS'"
                autocomplete="off"
              />
              <span v-if="mergedErrors.insurance_number" class="field-error">
                {{ mergedErrors.insurance_number }}
              </span>
            </div>
          </div>

          <div class="form-row-2">
            <div class="form-group">
              <label class="form-label" for="add-referral-source">Asal Rujukan</label>
              <select
                id="add-referral-source"
                v-model="form.referral_source_id"
                class="form-select"
                :disabled="submitting"
                @change="handleReferralChange"
              >
                <option value="">-- Pilih Asal Rujukan --</option>
                <option v-for="r in referralSources" :key="r.id" :value="String(r.id)">
                  {{ r.name }}
                </option>
              </select>
            </div>

            <div class="form-group">
              <label class="form-label" for="add-referral-name">
                Nama Asal Rujukan <span v-if="!isReferralNameDisabled" class="required-mark">*</span>
              </label>
              <input
                id="add-referral-name"
                v-model="form.referral_name"
                type="text"
                maxlength="255"
                class="form-input"
                :disabled="submitting || isReferralNameDisabled"
                :placeholder="isReferralNameDisabled ? 'Datang Sendiri' : 'Nama faskes / perujuk'"
                autocomplete="off"
              />
              <span v-if="mergedErrors.referral_name" class="field-error">
                {{ mergedErrors.referral_name }}
              </span>
            </div>
          </div>

          <div class="form-row-2">
            <div class="form-group">
              <label class="form-label" for="add-visit-type">Jenis Kunjungan</label>
              <select id="add-visit-type" v-model="form.visit_type" class="form-select" :disabled="submitting">
                <option v-for="v in ADMISSION_VISIT_TYPE_OPTIONS" :key="v.value" :value="v.value">
                  {{ v.label }}
                </option>
              </select>
            </div>

            <div class="form-group">
              <label class="form-label" for="add-case-type">Kasus</label>
              <select id="add-case-type" v-model="form.case_type" class="form-select" :disabled="submitting">
                <option v-for="c in ADMISSION_CASE_TYPE_OPTIONS" :key="c.value" :value="c.value">
                  {{ c.label }}
                </option>
              </select>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="add-notes">Catatan / Keluhan Pasien</label>
            <textarea
              id="add-notes"
              v-model="form.notes"
              class="form-textarea"
              rows="2"
              maxlength="2000"
              :disabled="submitting"
              placeholder="Keluhan pendaftaran pasien..."
            ></textarea>
          </div>
        </form>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn-cancel" :disabled="submitting" @click="handleClose">
          Batal
        </button>

        <button
          type="button"
          class="btn-primary"
          :disabled="submitting || !patient?.id"
          @click="handleSubmit"
        >
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="20 6 9 17 4 12"></polyline>
          </svg>
          <span>{{ submitting ? 'Menyimpan...' : 'Daftarkan Admisi' }}</span>
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.modal-md {
  max-width: 660px;
}

.header-icon-title {
  display: flex;
  align-items: center;
  gap: 0.85rem;
}

.header-avatar-icon {
  width: 38px;
  height: 38px;
  border-radius: 10px;
  background: var(--color-primary-light);
  color: var(--color-primary);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.header-avatar-icon svg {
  width: 20px;
  height: 20px;
}

.header-sub {
  margin: 0.15rem 0 0 0;
  font-size: 0.8rem;
  color: var(--color-text-secondary);
}

.modal-error-banner {
  margin-bottom: 0.9rem;
  padding: 0.7rem 0.9rem;
  border-radius: 8px;
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #b91c1c;
  font-size: 0.82rem;
  font-weight: 500;
}

.add-admission-form {
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
}

.form-row-2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1rem;
}

.field-error {
  display: block;
  margin-top: 0.25rem;
  font-size: 0.75rem;
  color: #dc2626;
}

.font-mono {
  font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
}

.text-primary {
  color: var(--color-primary);
}

@media (max-width: 640px) {
  .form-row-2 {
    grid-template-columns: 1fr;
  }
}
</style>
