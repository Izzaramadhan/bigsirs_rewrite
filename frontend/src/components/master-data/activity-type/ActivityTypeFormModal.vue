<script setup>
import { ref, watch } from 'vue'
import { useActivityTypes } from '@/composables/useActivityTypes'

const MAX_NAME_LENGTH = 100

const props = defineProps({
  isOpen: {
    type: Boolean,
    default: false
  },
  activityType: {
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
})

const emit = defineEmits(['close', 'submit'])

const { lookupActivityTypes } = useActivityTypes()

const form = ref({
  name: '',
  parent_id: null
})

const clientErrors = ref({})
const parentOptions = ref([])
const loadingOptions = ref(false)
let lookupSequence = 0

const loadParentOptions = async (excludeId) => {
  const sequence = ++lookupSequence
  loadingOptions.value = true
  try {
    const options = await lookupActivityTypes(excludeId)
    if (sequence === lookupSequence) {
      parentOptions.value = options
    }
  } finally {
    if (sequence === lookupSequence) {
      loadingOptions.value = false
    }
  }
}

watch(() => props.isOpen, (newVal) => {
  if (newVal) {
    clientErrors.value = {}
    if (props.activityType) {
      form.value = {
        name: props.activityType.name ?? '',
        parent_id: props.activityType.parent_id ?? null
      }
    } else {
      form.value = {
        name: '',
        parent_id: null
      }
    }
    loadParentOptions(props.activityType?.id ?? null)
  } else {
    lookupSequence++
  }
}, { immediate: true })

const clearFieldError = (field) => {
  if (clientErrors.value[field]) {
    const next = { ...clientErrors.value }
    delete next[field]
    clientErrors.value = next
  }
}

const fieldError = (field) => {
  if (clientErrors.value[field]) {
    return clientErrors.value[field]
  }
  const serverError = props.errors?.[field]
  if (!serverError) return null
  return Array.isArray(serverError) ? serverError[0] : serverError
}

const handleClose = () => {
  if (!props.isSubmitting) {
    emit('close')
  }
}

const validate = () => {
  const nextErrors = {}
  const trimmedName = form.value.name?.trim() ?? ''

  if (!trimmedName) {
    nextErrors.name = 'Nama Jenis Kegiatan wajib diisi'
  } else if (trimmedName.length > MAX_NAME_LENGTH) {
    nextErrors.name = `Nama Jenis Kegiatan maksimal ${MAX_NAME_LENGTH} karakter`
  }

  clientErrors.value = nextErrors
  return Object.keys(nextErrors).length === 0
}

const handleSubmit = () => {
  if (props.isSubmitting || !validate()) return

  emit('submit', {
    name: form.value.name.trim(),
    parent_id: form.value.parent_id ?? null
  })
}
</script>

<template>
  <Teleport to="body">
    <div v-if="isOpen" class="modal-overlay" @click.self="handleClose" role="dialog" aria-modal="true">
      <div class="modal-content">
        <div class="modal-header">
          <h2 class="modal-title">
            {{ activityType ? 'Edit Jenis Kegiatan' : 'Tambah Jenis Kegiatan' }}
          </h2>
          <button type="button" class="btn-close" @click="handleClose" :disabled="isSubmitting" aria-label="Close">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <line x1="18" y1="6" x2="6" y2="18"></line>
              <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
          </button>
        </div>

        <form autocomplete="off" novalidate @submit.prevent="handleSubmit" class="modal-form">
          <div class="modal-body">
            <div v-if="fieldError('general')" class="alert-error">
              {{ fieldError('general') }}
            </div>

            <div class="form-group">
              <label for="name">Nama Jenis Kegiatan <span class="text-danger">*</span></label>
              <input
                autocomplete="off"
                id="name"
                v-model="form.name"
                type="text"
                maxlength="100"
                class="form-input"
                :class="{ 'has-error': fieldError('name') }"
                placeholder="Masukkan nama Jenis Kegiatan"
                @input="clearFieldError('name')"
              />
              <span v-if="fieldError('name')" class="error-text">
                {{ fieldError('name') }}
              </span>
            </div>

            <div class="form-group">
              <label for="parent_id">Induk</label>
              <select
                id="parent_id"
                v-model="form.parent_id"
                class="form-input"
                :class="{ 'has-error': fieldError('parent_id') }"
                :disabled="isSubmitting || loadingOptions"
                @change="clearFieldError('parent_id')"
              >
                <option :value="null">Tidak memiliki induk</option>
                <option v-for="option in parentOptions" :key="option.id" :value="option.id">
                  {{ option.name }}
                </option>
              </select>
              <span v-if="fieldError('parent_id')" class="error-text">
                {{ fieldError('parent_id') }}
              </span>
            </div>
          </div>

          <div class="modal-footer">
            <button type="button" class="btn-cancel" @click="handleClose" :disabled="isSubmitting">
              Batal
            </button>
            <button type="submit" class="btn-submit" :disabled="isSubmitting">
              <span v-if="isSubmitting" class="spinner"></span>
              {{ isSubmitting ? 'Menyimpan...' : (activityType ? 'Simpan Perubahan' : 'Simpan') }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </Teleport>
</template>

<style scoped>
.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 500;
  padding: 1rem;
  backdrop-filter: blur(2px);
}

.modal-content {
  background: #ffffff;
  border-radius: 12px;
  width: 100%;
  max-width: 500px;
  max-height: 90vh;
  display: flex;
  flex-direction: column;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
}

.modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 1.25rem 1.5rem;
  border-bottom: 1px solid var(--color-border-soft);
}

.modal-title {
  margin: 0;
  font-size: 1.25rem;
  font-weight: 700;
  color: var(--color-text-navy);
}

.btn-close {
  background: none;
  border: none;
  cursor: pointer;
  color: var(--color-text-secondary);
  padding: 0.25rem;
  border-radius: 4px;
  display: flex;
  align-items: center;
  transition: all 0.2s;
}

.btn-close:hover {
  background: var(--color-page-bg);
  color: var(--color-text-navy);
}

.btn-close svg {
  width: 20px;
  height: 20px;
}

.modal-form {
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.modal-body {
  padding: 1.5rem;
  overflow-y: auto;
}

.form-group {
  margin-bottom: 1.25rem;
}

.form-group:last-child {
  margin-bottom: 0;
}

.form-group label {
  display: block;
  margin-bottom: 0.5rem;
  font-size: 0.9rem;
  font-weight: 500;
  color: var(--color-text-navy);
}

.text-danger {
  color: #ef4444;
}

.form-input {
  width: 100%;
  padding: 0.6rem 0.75rem;
  border: 1px solid var(--color-border-soft);
  border-radius: 6px;
  font-size: 0.95rem;
  color: var(--color-text-navy);
  transition: all 0.2s;
  box-sizing: border-box;
}

.form-input:focus {
  outline: none;
  border-color: var(--color-primary);
  box-shadow: 0 0 0 3px var(--color-primary-light);
}

.form-input.has-error {
  border-color: #ef4444;
}

.form-input.has-error:focus {
  box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1);
}

.error-text {
  display: block;
  margin-top: 0.35rem;
  font-size: 0.8rem;
  color: #ef4444;
}

.alert-error {
  background: #fef2f2;
  border-left: 4px solid #ef4444;
  color: #991b1b;
  padding: 0.75rem 1rem;
  border-radius: 4px;
  margin-bottom: 1.25rem;
  font-size: 0.9rem;
}

.modal-footer {
  padding: 1.25rem 1.5rem;
  border-top: 1px solid var(--color-border-soft);
  display: flex;
  justify-content: flex-end;
  gap: 0.75rem;
  background: #f8fafc;
  border-bottom-left-radius: 12px;
  border-bottom-right-radius: 12px;
}

.btn-cancel {
  background: #ffffff;
  color: var(--color-text-secondary);
  border: 1px solid var(--color-border-soft);
  padding: 0.6rem 1.25rem;
  border-radius: 6px;
  font-weight: 600;
  font-size: 0.9rem;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-cancel:hover:not(:disabled) {
  background: var(--color-page-bg);
}

.btn-submit {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  background: var(--color-primary);
  color: #ffffff;
  border: none;
  padding: 0.6rem 1.25rem;
  border-radius: 6px;
  font-weight: 600;
  font-size: 0.9rem;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-submit:hover:not(:disabled) {
  opacity: 0.9;
}

.btn-submit:disabled, .btn-cancel:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.spinner {
  width: 16px;
  height: 16px;
  border: 2px solid rgba(255, 255, 255, 0.3);
  border-radius: 50%;
  border-top-color: #ffffff;
  animation: spin 0.8s linear infinite;
}

.flex { display: flex; }
.items-center { align-items: center; }
.gap-2 { gap: 0.5rem; }
.form-checkbox {
  width: 1rem;
  height: 1rem;
  accent-color: var(--color-primary);
}

@keyframes spin {
  to { transform: rotate(360deg); }
}
</style>
