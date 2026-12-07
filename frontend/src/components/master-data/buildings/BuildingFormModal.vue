<script setup>
import { reactive, watch } from 'vue'
import MasterDataFormModal from '@/components/master-data/shared/MasterDataFormModal.vue'

const props = defineProps({
  isOpen: {
    type: Boolean,
    default: false,
  },
  building: {
    type: Object,
    default: null,
  },
  isSubmitting: {
    type: Boolean,
    default: false,
  },
  isLoadingDetail: {
    type: Boolean,
    default: false,
  },
  detailError: {
    type: String,
    default: null,
  },
  errors: {
    type: Object,
    default: () => ({}),
  },
})

const emit = defineEmits(['close', 'submit'])

const form = reactive({
  name: '',
  description: '',
})

const clientErrors = reactive({})

const clearClientErrors = () => {
  Object.keys(clientErrors).forEach((key) => delete clientErrors[key])
}

const populateForm = (data) => {
  form.name = data.name || ''
  form.description = data.description || ''
  clearClientErrors()
}

const resetForm = () => {
  form.name = ''
  form.description = ''
  clearClientErrors()
}

watch(
  () => props.isOpen,
  (isOpen) => {
    if (!isOpen) {
      resetForm()
      return
    }

    if (props.building) {
      populateForm(props.building)
    } else {
      resetForm()
    }
  },
  { immediate: true },
)

watch(
  () => props.building,
  (newBuilding) => {
    if (props.isOpen && newBuilding) {
      populateForm(newBuilding)
    }
  },
)

const clearFieldError = (field) => {
  if (clientErrors[field]) {
    delete clientErrors[field]
  }
}

const fieldError = (field) => {
  if (clientErrors[field]) {
    return clientErrors[field]
  }
  if (!props.errors?.[field]) return null
  return Array.isArray(props.errors[field]) ? props.errors[field][0] : props.errors[field]
}

const validateClient = () => {
  clearClientErrors()
  let valid = true

  const trimmedName = form.name ? form.name.trim() : ''
  if (!trimmedName) {
    clientErrors.name = 'Nama gedung wajib diisi.'
    valid = false
  } else if (trimmedName.length > 100) {
    clientErrors.name = 'Nama gedung maksimal 100 karakter.'
    valid = false
  }

  return valid
}

const handleSubmit = () => {
  if (props.isSubmitting || props.isLoadingDetail || props.detailError) return
  if (!validateClient()) return

  const trimmedDescription = form.description ? form.description.trim() : ''
  const payload = {
    name: form.name.trim(),
    description: trimmedDescription || null,
  }
  emit('submit', payload)
}
</script>

<template>
  <MasterDataFormModal
    :is-open="isOpen"
    :title="building ? 'Edit Gedung' : 'Tambah Gedung'"
    :submit-text="building ? 'Simpan Perubahan' : 'Simpan'"
    :is-submitting="isSubmitting"
    :is-submit-disabled="isSubmitting || isLoadingDetail || Boolean(detailError)"
    size="md"
    @close="$emit('close')"
    @submit="handleSubmit"
  >
    <div class="modal-form">
      <div v-if="isLoadingDetail" class="alert-info" role="status">
        Memuat detail gedung...
      </div>
      <div v-else-if="detailError" class="alert-error" role="alert">
        {{ detailError }}
      </div>

      <!-- General error alert -->
      <div v-if="errors.general" class="alert-error" role="alert">
        {{ errors.general }}
      </div>

      <div class="form-group">
        <label for="building-name" class="form-label required">Nama Gedung</label>
        <input autocomplete="off"
          id="building-name"
          v-model="form.name"
          type="text"
          class="form-control"
          :class="{ 'is-invalid': fieldError('name') }"
          placeholder="Masukkan nama gedung"
          maxlength="100"
          :disabled="isSubmitting || isLoadingDetail || Boolean(detailError)"
          @input="clearFieldError('name')"
          required
        />
        <div v-if="fieldError('name')" class="invalid-feedback">
          {{ fieldError('name') }}
        </div>
      </div>

      <div class="form-group">
        <label for="building-description" class="form-label">Deskripsi Gedung</label>
        <textarea
          id="building-description"
          v-model="form.description"
          class="form-control form-textarea"
          :class="{ 'is-invalid': fieldError('description') }"
          placeholder="Masukkan deskripsi gedung"
          rows="3"
          maxlength="65535"
          :disabled="isSubmitting || isLoadingDetail || Boolean(detailError)"
          @input="clearFieldError('description')"
        ></textarea>
        <div v-if="fieldError('description')" class="invalid-feedback">
          {{ fieldError('description') }}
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

.alert-info {
  background-color: #eff6ff;
  border-left: 4px solid #3b82f6;
  color: #1d4ed8;
  padding: 0.75rem 1rem;
  border-radius: 4px;
  font-size: 0.9rem;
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
  content: ' *';
  color: #ef4444;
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
