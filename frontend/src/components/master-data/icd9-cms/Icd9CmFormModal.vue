<script setup>
import { reactive, ref, computed, watch } from 'vue';
import icd9cmService from '@/services/master-data/icd9cm.service';
import MasterDataFormModal from '@/components/master-data/shared/MasterDataFormModal.vue';

const props = defineProps({
  isOpen: {
    type: Boolean,
    default: false
  },
  item: {
    type: Object,
    default: null
  },
  code: {
    type: Object,
    default: null
  },
  isSubmitting: {
    type: Boolean,
    default: false
  },
  errors: {
    type: Object,
    default: () => ({})
  }
});

const emit = defineEmits(['close', 'submit']);

const form = reactive({
  code: '',
  name: '',
  inacbg_code: '',
  inacbg_name: '',
  class_1_tariff: '',
  class_2_tariff: '',
  class_3_tariff: ''
});

const loadingDetail = ref(false);
const detailError = ref('');
const clientErrors = ref({});
const initialForm = ref(null);
let detailFetchId = 0;

const parseTariff = (val) => {
  if (val === '' || val === null || val === undefined) return null;
  const num = typeof val === 'string' ? Number(val.replace(/[^0-9.-]/g, '')) : Number(val);
  return Number.isNaN(num) ? null : num;
};

const buildNormalizedPayload = () => ({
  code: form.code.trim(),
  name: form.name.trim(),
  inacbg_code: form.inacbg_code.trim() || null,
  inacbg_name: form.inacbg_name.trim() || null,
  class_1_tariff: parseTariff(form.class_1_tariff),
  class_2_tariff: parseTariff(form.class_2_tariff),
  class_3_tariff: parseTariff(form.class_3_tariff)
});

const mergedErrors = computed(() => ({
  ...props.errors,
  ...clientErrors.value
}));

const clearFieldError = (field) => {
  if (clientErrors.value[field]) {
    const next = { ...clientErrors.value };
    delete next[field];
    clientErrors.value = next;
  }
};

const populateForm = (data) => {
  form.code = data?.code || '';
  form.name = data?.name || '';
  form.inacbg_code = data?.inacbg_code || '';
  form.inacbg_name = data?.inacbg_name || '';
  form.class_1_tariff = data?.class_1_tariff ?? '';
  form.class_2_tariff = data?.class_2_tariff ?? '';
  form.class_3_tariff = data?.class_3_tariff ?? '';
  initialForm.value = buildNormalizedPayload();
};

const resetForm = () => {
  form.code = '';
  form.name = '';
  form.inacbg_code = '';
  form.inacbg_name = '';
  form.class_1_tariff = '';
  form.class_2_tariff = '';
  form.class_3_tariff = '';
  initialForm.value = null;
  clientErrors.value = {};
  detailError.value = '';
  loadingDetail.value = false;
};

watch(() => props.isOpen, async (isOpen) => {
  const fetchId = ++detailFetchId;

  if (!isOpen) {
    resetForm();
    return;
  }

  clientErrors.value = {};
  detailError.value = '';

  const targetItem = props.item || props.code;
  if (targetItem) {
    populateForm(targetItem);

    if (targetItem.id) {
      loadingDetail.value = true;
      try {
        const response = await icd9cmService.getDetail(targetItem.id);
        if (fetchId !== detailFetchId || !props.isOpen) return;
        populateForm(response?.data || targetItem);
      } catch {
        if (fetchId !== detailFetchId || !props.isOpen) return;
        detailError.value = 'Gagal memuat detail terbaru ICD-9. Menampilkan data dari tabel.';
        populateForm(targetItem);
      } finally {
        if (fetchId === detailFetchId) {
          loadingDetail.value = false;
        }
      }
    }
  } else {
    resetForm();
  }
}, { immediate: true });

const handleSubmit = () => {
  if (loadingDetail.value) return;

  const isEditing = Boolean(props.item || props.code);
  const nextErrors = {};
  const fullPayload = buildNormalizedPayload();

  if (!fullPayload.code) {
    nextErrors.code = 'Kode ICD-9 wajib diisi.';
  } else if (fullPayload.code.length > 255) {
    nextErrors.code = 'Kode ICD-9 maksimal 255 karakter.';
  }

  if (!fullPayload.name) {
    nextErrors.name = 'Nama ICD-9 wajib diisi.';
  }

  if ((fullPayload.inacbg_code || '').length > 100) {
    nextErrors.inacbg_code = 'Kode INACBG maksimal 100 karakter.';
  }

  const validateTariff = (value, label, isUnchanged) => {
    if (value === null) return null;
    if (value < 0) return `${label} tidak boleh bernilai negatif.`;
    if (isEditing && isUnchanged) return null;
    if (value > 16777200) return `${label} maksimal Rp16.777.200 sesuai batas kolom FLOAT SIMRS.`;
    if (Number(value.toPrecision(6)) !== value) {
      return `${label} maksimal 6 digit signifikan agar tersimpan presisi di kolom FLOAT SIMRS.`;
    }
    return null;
  };

  const c1Err = validateTariff(
    fullPayload.class_1_tariff,
    'Tarif Kelas 1',
    initialForm.value !== null && fullPayload.class_1_tariff === initialForm.value.class_1_tariff
  );
  if (c1Err) nextErrors.class_1_tariff = c1Err;
  const c2Err = validateTariff(
    fullPayload.class_2_tariff,
    'Tarif Kelas 2',
    initialForm.value !== null && fullPayload.class_2_tariff === initialForm.value.class_2_tariff
  );
  if (c2Err) nextErrors.class_2_tariff = c2Err;
  const c3Err = validateTariff(
    fullPayload.class_3_tariff,
    'Tarif Kelas 3',
    initialForm.value !== null && fullPayload.class_3_tariff === initialForm.value.class_3_tariff
  );
  if (c3Err) nextErrors.class_3_tariff = c3Err;

  clientErrors.value = nextErrors;
  if (Object.keys(nextErrors).length > 0) return;

  if (isEditing && initialForm.value) {
    const changedPayload = {};
    for (const [key, value] of Object.entries(fullPayload)) {
      if (value !== initialForm.value[key]) {
        changedPayload[key] = value;
      }
    }
    emit('submit', changedPayload);
    return;
  }

  emit('submit', fullPayload);
};

const fieldError = (field) => {
  const err = mergedErrors.value?.[field];
  if (Array.isArray(err)) return err[0];
  if (typeof err === 'string') return err;
  return null;
};
</script>

<template>
  <MasterDataFormModal
    :is-open="isOpen"
    :title="item || code ? 'Edit ICD-9' : 'Tambah ICD-9'"
    :submit-text="item || code ? 'Perbarui' : 'Simpan'"
    :is-submitting="isSubmitting"
    :is-submit-disabled="loadingDetail"
    size="md"
    @close="$emit('close')"
    @submit="handleSubmit"
  >
    <div class="modal-form">
      <div v-if="loadingDetail" class="alert-info">
        Memuat detail ICD-9...
      </div>
      <div v-if="detailError" class="alert-warning">
        {{ detailError }}
      </div>
      <!-- General Error Alert -->
      <div v-if="mergedErrors.general" class="alert-error">
        {{ mergedErrors.general }}
      </div>

      <div class="form-grid">
        <!-- 1. Kode -->
        <div class="form-group form-group--full">
          <label for="code" class="form-label required">Kode</label>
          <input autocomplete="off"
            id="code"
            v-model="form.code"
            type="text"
            class="form-control"
            :class="{ 'is-invalid': fieldError('code') }"
            placeholder="Contoh: 87.44"
            maxlength="255"
            @input="clearFieldError('code')"
            required
          >
          <div v-if="fieldError('code')" class="invalid-feedback">{{ fieldError('code') }}</div>
        </div>

        <!-- 2. Nama -->
        <div class="form-group form-group--full">
          <label for="name" class="form-label required">Nama</label>
          <textarea
            id="name"
            v-model="form.name"
            class="form-control form-textarea"
            :class="{ 'is-invalid': fieldError('name') }"
            placeholder="Nama lengkap prosedur ICD-9"
            maxlength="65535"
            rows="3"
            @input="clearFieldError('name')"
            required
          ></textarea>
          <div v-if="fieldError('name')" class="invalid-feedback">{{ fieldError('name') }}</div>
        </div>

        <!-- 3. Kode INACBG -->
        <div class="form-group">
          <label for="inacbg_code" class="form-label">Kode INACBG</label>
          <input autocomplete="off"
            id="inacbg_code"
            v-model="form.inacbg_code"
            type="text"
            class="form-control"
            :class="{ 'is-invalid': fieldError('inacbg_code') }"
            placeholder="Contoh: U-1-01-I"
            maxlength="100"
          >
          <div v-if="fieldError('inacbg_code')" class="invalid-feedback">{{ fieldError('inacbg_code') }}</div>
        </div>

        <!-- 4. Nama INACBG -->
        <div class="form-group">
          <label for="inacbg_name" class="form-label">Nama INACBG</label>
          <input autocomplete="off"
            id="inacbg_name"
            v-model="form.inacbg_name"
            type="text"
            class="form-control"
            :class="{ 'is-invalid': fieldError('inacbg_name') }"
            placeholder="Deskripsi kelompok INACBG (opsional)"
            maxlength="65535"
          >
          <div v-if="fieldError('inacbg_name')" class="invalid-feedback">{{ fieldError('inacbg_name') }}</div>
        </div>

        <!-- Section: Tarif Kelas 1, 2, 3 -->
        <div class="tariff-section form-group--full">
          <div class="tariff-header">
            <span class="tariff-title">Tarif Kelas INACBG</span>
            <span class="tariff-subtitle">Nominal tarif per kelas perawatan (dalam Rupiah)</span>
          </div>
          <div class="tariff-inputs-grid">
            <!-- 5. Tarif Kelas 1 -->
            <div class="form-group">
              <label for="class_1_tariff" class="form-label">Tarif Kelas 1</label>
              <div class="input-currency-wrapper">
                <span class="currency-prefix">Rp</span>
                <input autocomplete="off"
                  id="class_1_tariff"
                  v-model="form.class_1_tariff"
                  type="number"
                  min="0"
                  step="any"
                  class="form-control currency-input"
                  :class="{ 'is-invalid': fieldError('class_1_tariff') }"
                  placeholder="0"
                >
              </div>
              <div v-if="fieldError('class_1_tariff')" class="invalid-feedback">{{ fieldError('class_1_tariff') }}</div>
            </div>

            <!-- 6. Tarif Kelas 2 -->
            <div class="form-group">
              <label for="class_2_tariff" class="form-label">Tarif Kelas 2</label>
              <div class="input-currency-wrapper">
                <span class="currency-prefix">Rp</span>
                <input autocomplete="off"
                  id="class_2_tariff"
                  v-model="form.class_2_tariff"
                  type="number"
                  min="0"
                  step="any"
                  class="form-control currency-input"
                  :class="{ 'is-invalid': fieldError('class_2_tariff') }"
                  placeholder="0"
                >
              </div>
              <div v-if="fieldError('class_2_tariff')" class="invalid-feedback">{{ fieldError('class_2_tariff') }}</div>
            </div>

            <!-- 7. Tarif Kelas 3 -->
            <div class="form-group">
              <label for="class_3_tariff" class="form-label">Tarif Kelas 3</label>
              <div class="input-currency-wrapper">
                <span class="currency-prefix">Rp</span>
                <input autocomplete="off"
                  id="class_3_tariff"
                  v-model="form.class_3_tariff"
                  type="number"
                  min="0"
                  step="any"
                  class="form-control currency-input"
                  :class="{ 'is-invalid': fieldError('class_3_tariff') }"
                  placeholder="0"
                >
              </div>
              <div v-if="fieldError('class_3_tariff')" class="invalid-feedback">{{ fieldError('class_3_tariff') }}</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </MasterDataFormModal>
</template>

<style scoped>
.modal-form {
  padding: 0.25rem 0;
}

.alert-error {
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #dc2626;
  padding: 0.75rem 1rem;
  border-radius: 8px;
  font-size: 0.875rem;
  margin-bottom: 1.25rem;
}

.alert-info {
  background: #f0f9ff;
  border: 1px solid #bae6fd;
  color: #0369a1;
  padding: 0.625rem 0.875rem;
  border-radius: 8px;
  font-size: 0.8125rem;
  margin-bottom: 1rem;
}

.alert-warning {
  background: #fffbeb;
  border: 1px solid #fde68a;
  color: #b45309;
  padding: 0.625rem 0.875rem;
  border-radius: 8px;
  font-size: 0.8125rem;
  margin-bottom: 1rem;
}

.form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1.25rem;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 0.375rem;
}

.form-group--full {
  grid-column: 1 / -1;
}

.form-label {
  font-size: 0.875rem;
  font-weight: 500;
  color: var(--color-text-navy, #17243D);
}

.form-label.required::after {
  content: ' *';
  color: var(--color-danger, #ef4444);
}

.form-control {
  width: 100%;
  padding: 0.55rem 0.75rem;
  border: 1px solid var(--color-border-soft, #e2e8f0);
  border-radius: 8px;
  font-size: 0.875rem;
  font-family: inherit;
  color: var(--color-text-navy, #17243D);
  background-color: #ffffff;
  transition: all 0.2s;
  box-sizing: border-box;
}

.form-control:focus {
  outline: none;
  border-color: var(--color-primary, #087f78);
  box-shadow: 0 0 0 3px rgba(8, 127, 120, 0.12);
}

.form-control.is-invalid {
  border-color: var(--color-danger, #ef4444);
}

.form-control.is-invalid:focus {
  box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.12);
}

.form-textarea {
  resize: vertical;
  min-height: 70px;
}

.invalid-feedback {
  font-size: 0.75rem;
  color: var(--color-danger, #ef4444);
  margin-top: 0.125rem;
}

.tariff-section {
  background: var(--color-page-bg, #f8fafc);
  border: 1px solid var(--color-border-soft, #e2e8f0);
  border-radius: 10px;
  padding: 1rem;
}

.tariff-header {
  margin-bottom: 0.75rem;
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
}

.tariff-title {
  font-size: 0.875rem;
  font-weight: 600;
  color: var(--color-text-navy, #17243D);
}

.tariff-subtitle {
  font-size: 0.75rem;
  color: var(--color-text-secondary, #64748b);
}

.tariff-inputs-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 1rem;
}

.input-currency-wrapper {
  position: relative;
  display: flex;
  align-items: center;
}

.currency-prefix {
  position: absolute;
  left: 0.75rem;
  font-size: 0.8125rem;
  font-weight: 600;
  color: var(--color-text-secondary, #64748b);
  pointer-events: none;
}

.currency-input {
  padding-left: 2.25rem;
}

@media (max-width: 640px) {
  .form-grid {
    grid-template-columns: 1fr;
  }
  .tariff-inputs-grid {
    grid-template-columns: 1fr;
  }
}
</style>
