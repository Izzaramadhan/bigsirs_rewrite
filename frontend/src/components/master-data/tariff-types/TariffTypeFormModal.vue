<script setup>
import { reactive, watch, computed, ref } from 'vue';
import SearchableSelect from '@/components/common/SearchableSelect.vue';
import lookupService from '@/services/lookup.service';
import MasterDataFormModal from '@/components/master-data/shared/MasterDataFormModal.vue';

const props = defineProps({
  isOpen: {
    type: Boolean,
    default: false
  },
  editData: {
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

const submitError = ref('');

const form = reactive({
  name: '',
  code: '',
  description: '',
  components: []
});

const populateForm = (data) => {
  form.name = data.name || '';
  form.code = data.code || '';
  form.description = data.description || '';
  form.components = data.components ? data.components.map(c => ({
    id: c.id,
    tariff_component_id: c.tariff_component_id,
    name: c.component ? c.component.name : 'Unknown',
    percentage: c.percentage,
    needs_review: c.needs_review
  })) : [];
};

const resetForm = () => {
  form.name = '';
  form.code = '';
  form.description = '';
  form.components = [];
};

watch(
  () => [props.isOpen, props.editData],
  ([isOpen, editData]) => {
    if (!isOpen) return;

    if (editData) {
      populateForm(editData);
    } else {
      resetForm();
    }
    submitError.value = '';
  },
  { immediate: true }
);

const fetchComponents = ({ search }) => lookupService.getTariffComponents({
  search,
  is_active: true,
  per_page: 100
});

const selectComponent = (id, component) => {
  if (!component || form.components.some(item => item.tariff_component_id === id)) return;

  form.components.push({
    id: null,
    tariff_component_id: id,
    name: component.name,
    percentage: 0,
    needs_review: false
  });
};

const removeComponent = (index) => {
  form.components.splice(index, 1);
};

const totalPercentage = computed(() => {
  return form.components.reduce((sum, comp) => sum + Number(comp.percentage || 0), 0);
});

const totalIsValid = computed(() => Math.abs(totalPercentage.value - 100) <= 0.000001);

const percentageStatus = computed(() => {
  const total = totalPercentage.value;
  if (totalIsValid.value) return 'success';
  if (total < 100) return 'warning';
  return 'danger';
});

const handleSubmit = () => {
  submitError.value = '';
  if (!totalIsValid.value) {
    submitError.value = form.components.length === 0
      ? 'Pilih minimal satu komponen pembentuk tarif.'
      : 'Total persentase komponen harus 100%.';
    return;
  }
  const trimmedCode = form.code ? form.code.trim().toUpperCase() : '';
  const trimmedDescription = form.description ? form.description.trim() : '';
  const payload = {
    name: form.name.trim(),
    code: trimmedCode === '' ? null : trimmedCode,
    description: trimmedDescription === '' ? null : trimmedDescription,
    components: form.components.map(c => ({
      ...(c.id ? { id: c.id } : {}),
      tariff_component_id: c.tariff_component_id,
      percentage: Number(c.percentage)
    }))
  };
  emit('submit', payload);
};

const fieldError = (field) => {
  const value = props.errors?.[field];
  if (Array.isArray(value)) return value[0] || null;
  return value || null;
};
</script>

<template>
  <MasterDataFormModal
    :is-open="isOpen"
    :title="editData ? 'Edit Jenis Tarif' : 'Tambah Jenis Tarif'"
    :is-submitting="isSubmitting"
    size="lg"
    @close="$emit('close')"
    @submit="handleSubmit"
  >
    <div class="modal-form">
      <div v-if="errors.general" class="alert-error">
        {{ errors.general }}
      </div>

      <div class="form-row">
        <div class="form-group flex-1">
          <label for="name" class="form-label required">Nama Jenis Tarif</label>
          <input autocomplete="off"
            id="name"
            v-model="form.name"
            type="text"
            class="form-control"
            :class="{ 'is-invalid': fieldError('name') }"
            required
            maxlength="255"
          >
          <div v-if="fieldError('name')" class="invalid-feedback">{{ fieldError('name') }}</div>
        </div>
        
        <div class="form-group flex-1">
          <label for="code" class="form-label">Kode</label>
          <input autocomplete="off"
            id="code"
            v-model="form.code"
            type="text"
            class="form-control uppercase"
            :class="{ 'is-invalid': fieldError('code') }"
            placeholder="Opsional, maks. 10 karakter"
            maxlength="10"
          >
          <div v-if="fieldError('code')" class="invalid-feedback">{{ fieldError('code') }}</div>
        </div>
      </div>

      <div class="form-group">
        <label for="description" class="form-label">Deskripsi <span class="text-muted font-normal text-sm">(Opsional)</span></label>
        <textarea
          id="description"
          v-model="form.description"
          class="form-control form-textarea"
          :class="{ 'is-invalid': fieldError('description') }"
          placeholder="Masukkan deskripsi jenis tarif"
          maxlength="255"
          rows="3"
        ></textarea>
        <div v-if="fieldError('description')" class="invalid-feedback">{{ fieldError('description') }}</div>
      </div>

      <hr class="divider" />
      
      <div class="components-section">
        <h3 class="section-title">Komponen Pembentuk Tarif</h3>
        
        <div class="form-group">
          <label for="tariff-component" class="form-label required">Cari & Tambah Komponen</label>
          <SearchableSelect
            id="tariff-component"
            placeholder="Pilih komponen tarif"
            search-placeholder="Ketik nama komponen tarif..."
            :fetch-options="fetchComponents"
            @update:model-value="selectComponent"
          />
          <div v-if="!totalIsValid && (submitError || fieldError('components_total'))" class="invalid-feedback block mt-1" role="alert">
            {{ submitError || fieldError('components_total') }}
          </div>
          <div v-if="fieldError('components')" class="invalid-feedback block mt-1" role="alert">{{ fieldError('components') }}</div>
        </div>

        <div class="components-table-wrapper">
          <table class="components-table">
            <thead>
              <tr>
                <th>Nama Komponen</th>
                <th width="150">Persentase (%)</th>
                <th width="80" class="text-center">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="form.components.length === 0">
                <td colspan="3" class="text-center text-muted py-3">Belum ada komponen dipilih</td>
              </tr>
              <tr v-for="(comp, idx) in form.components" :key="idx">
                <td class="font-medium text-navy">
                  {{ comp.name }}
                  <div v-if="fieldError(`components.${idx}.tariff_component_id`) || fieldError(`components.${idx}.id`)" class="invalid-feedback">
                    {{ fieldError(`components.${idx}.tariff_component_id`) || fieldError(`components.${idx}.id`) }}
                  </div>
                </td>
                <td>
                  <div class="percentage-input">
                    <input autocomplete="off" 
                      type="number" 
                      v-model="comp.percentage" 
                      class="form-control text-right" 
                      min="0" 
                      max="100" 
                      step="0.01"
                      required
                    />
                    <span class="pct-sign">%</span>
                  </div>
                  <div v-if="fieldError(`components.${idx}.percentage`)" class="invalid-feedback">
                    {{ fieldError(`components.${idx}.percentage`) }}
                  </div>
                </td>
                <td class="text-center">
                  <button type="button" class="btn-icon delete" @click="removeComponent(idx)" title="Hapus Komponen">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <polyline points="3 6 5 6 21 6"></polyline>
                      <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                    </svg>
                  </button>
                </td>
              </tr>
            </tbody>
            <tfoot>
              <tr>
                <td class="text-right font-medium">Total Persentase:</td>
                <td class="font-bold text-right" :class="`text-${percentageStatus}`">
                  {{ totalPercentage }}%
                </td>
                <td></td>
              </tr>
            </tfoot>
          </table>
          <div v-if="!totalIsValid && form.components.length > 0" class="alert-warning mt-2">
            Total persentase komponen harus 100%. Saat ini {{ totalPercentage }}%.
          </div>
        </div>
      </div>
    </div>
  </MasterDataFormModal>
</template>

<style scoped>
.modal-form {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.form-row {
  display: flex;
  gap: 1rem;
}

.flex-1 {
  flex: 1;
}

.alert-error {
  background-color: #fee2e2;
  border-left: 4px solid #ef4444;
  color: #b91c1c;
  padding: 0.75rem 1rem;
  border-radius: 4px;
  font-size: 0.9rem;
}

.alert-warning {
  background-color: #fef3c7;
  border-left: 4px solid #f59e0b;
  color: #b45309;
  padding: 0.75rem 1rem;
  border-radius: 4px;
  font-size: 0.85rem;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.form-label {
  font-weight: 500;
  font-size: 0.9rem;
  color: var(--color-text-navy);
}

.required::after {
  content: '*';
  color: #ef4444;
  margin-left: 0.25rem;
}

.form-control {
  padding: 0.6rem 0.75rem;
  border: 1px solid var(--color-border-soft);
  border-radius: 6px;
  font-size: 0.95rem;
  transition: all 0.2s;
  background-color: #fff;
  width: 100%;
}

.form-control.uppercase {
  text-transform: uppercase;
}

.form-control:focus {
  outline: none;
  border-color: var(--color-primary);
  box-shadow: 0 0 0 3px var(--color-primary-light);
}

.form-textarea {
  resize: vertical;
  min-height: 80px;
}

.is-invalid {
  border-color: #ef4444;
}

.is-invalid:focus {
  border-color: #ef4444;
  box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1);
}

.invalid-feedback {
  font-size: 0.8rem;
  color: #ef4444;
  margin-top: 0.25rem;
}

.block {
  display: block;
}

.mt-1 {
  margin-top: 0.25rem;
}

.mt-2 {
  margin-top: 0.5rem;
}

.divider {
  border: none;
  border-top: 1px solid var(--color-border-soft);
  margin: 0.5rem 0;
}

.section-title {
  font-size: 1.05rem;
  font-weight: 600;
  color: var(--color-text-navy);
  margin: 0 0 1rem 0;
}

/* Table styles inside modal */
.components-table-wrapper {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  overflow: hidden;
  margin-top: 0.5rem;
}

.components-table {
  width: 100%;
  border-collapse: collapse;
}

.components-table th,
.components-table td {
  padding: 0.75rem 1rem;
  border-bottom: 1px solid #e2e8f0;
  font-size: 0.9rem;
}

.components-table th {
  background: #f1f5f9;
  text-align: left;
  font-weight: 600;
  color: #475569;
}

.components-table tfoot td {
  background: #f1f5f9;
}

.components-table tbody tr {
  background: white;
}

.percentage-input {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.btn-icon {
  background: transparent;
  border: none;
  cursor: pointer;
  padding: 0.25rem;
  color: #94a3b8;
  border-radius: 4px;
  transition: all 0.2s;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.btn-icon:hover {
  background: #fee2e2;
  color: #ef4444;
}

.btn-icon svg {
  width: 18px;
  height: 18px;
}

.text-navy { color: var(--color-text-navy); }
.text-muted { color: var(--color-text-secondary); }
.text-center { text-align: center; }
.text-right { text-align: right; }
.font-medium { font-weight: 500; }
.font-bold { font-weight: 600; }
.text-success { color: #16a34a; }
.text-warning { color: #d97706; }
.text-danger { color: #dc2626; }
.py-3 { padding-top: 0.75rem; padding-bottom: 0.75rem; }
</style>
