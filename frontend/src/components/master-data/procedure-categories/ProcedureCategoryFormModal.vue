<script setup>
import { reactive, watch } from 'vue';
import MasterDataFormModal from '@/components/master-data/shared/MasterDataFormModal.vue';

const props = defineProps({
  isOpen: {
    type: Boolean,
    default: false
  },
  category: {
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
  description: ''
});

const populateForm = (data) => {
  form.code = data.code || '';
  form.name = data.name || '';
  form.description = data.description || '';
};

const resetForm = () => {
  form.code = '';
  form.name = '';
  form.description = '';
};

watch(
  () => [props.isOpen, props.category],
  ([isOpen, category]) => {
    if (!isOpen) return;

    if (category) {
      populateForm(category);
    } else {
      resetForm();
    }
  },
  { immediate: true }
);

const handleSubmit = () => {
  const trimmedCode = form.code ? form.code.trim() : '';
  const trimmedDescription = form.description ? form.description.trim() : '';
  const payload = {
    code: trimmedCode !== '' ? trimmedCode : null,
    name: form.name.trim(),
    description: trimmedDescription !== '' ? trimmedDescription : null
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
    :title="category ? 'Edit Kategori Tindakan' : 'Tambah Kategori Tindakan'"
    :is-submitting="isSubmitting"
    size="md"
    @close="$emit('close')"
    @submit="handleSubmit"
  >
    <div class="modal-form">
      <!-- General error -->
      <div v-if="errors.general" class="alert-error">
        {{ errors.general }}
      </div>

      <div class="form-group">
        <label for="code" class="form-label">Kode</label>
        <input
          id="code"
          v-model="form.code"
          type="text"
          class="form-control"
          :class="{ 'is-invalid': fieldError('code') }"
          placeholder="Opsional, maks. 3 karakter (misal: KGA)"
          maxlength="3"
          autocomplete="off"
        >
        <div v-if="fieldError('code')" class="invalid-feedback">{{ fieldError('code') }}</div>
      </div>

      <div class="form-group">
        <label for="name" class="form-label required">Kategori Tindakan</label>
        <input
          id="name"
          v-model="form.name"
          type="text"
          class="form-control"
          :class="{ 'is-invalid': fieldError('name') }"
          placeholder="Misal: Tindakan Bedah"
          required
          maxlength="255"
          autocomplete="off"
        >
        <div v-if="fieldError('name')" class="invalid-feedback">{{ fieldError('name') }}</div>
      </div>

      <div class="form-group">
        <label for="description" class="form-label">Deskripsi</label>
        <textarea
          id="description"
          v-model="form.description"
          class="form-control form-textarea"
          :class="{ 'is-invalid': fieldError('description') }"
          placeholder="Misal: Kategori untuk seluruh tindakan pembedahan..."
          rows="3"
        ></textarea>
        <div v-if="fieldError('description')" class="invalid-feedback">{{ fieldError('description') }}</div>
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

.alert-error {
  background-color: #fee2e2;
  border-left: 4px solid #ef4444;
  color: #b91c1c;
  padding: 0.75rem 1rem;
  border-radius: 4px;
  font-size: 0.9rem;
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
</style>
