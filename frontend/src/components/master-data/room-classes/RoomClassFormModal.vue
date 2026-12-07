<script setup>
import { computed, reactive, watch } from 'vue'
import MasterDataFormModal from '@/components/master-data/shared/MasterDataFormModal.vue'

const props = defineProps({
  isOpen: {
    type: Boolean,
    default: false,
  },
  roomClass: {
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
  code: '',
  price: '',
  description: '',
  aplicare_code: '',
  sirs_code: '',
})

const clientErrors = reactive({})

const isSubmitDisabled = computed(() => props.isLoadingDetail || Boolean(props.detailError))

const populateForm = (data) => {
  form.name = data.name || ''
  form.code = data.code || ''
  form.price =
    data.price !== null && data.price !== undefined && data.price !== ''
      ? Number(data.price).toLocaleString('id-ID')
      : ''
  form.description = data.description || ''
  form.aplicare_code = data.aplicare_code || ''
  form.sirs_code = data.sirs_code || ''
}

const resetForm = () => {
  form.name = ''
  form.code = ''
  form.price = ''
  form.description = ''
  form.aplicare_code = ''
  form.sirs_code = ''
  Object.keys(clientErrors).forEach((key) => delete clientErrors[key])
}

watch(
  () => props.isOpen,
  (newVal) => {
    if (newVal) {
      if (props.roomClass) {
        populateForm(props.roomClass)
      } else {
        resetForm()
      }
      Object.keys(clientErrors).forEach((key) => delete clientErrors[key])
    } else {
      resetForm()
    }
  },
  { immediate: true },
)

watch(
  () => props.roomClass,
  (newClass) => {
    if (props.isOpen && newClass) {
      populateForm(newClass)
    }
  },
)

const clearFieldError = (field) => {
  if (clientErrors[field]) {
    delete clientErrors[field]
  }
}

const formatPriceInput = (event) => {
  clearFieldError('price')
  let val = event.target.value
  val = val.replace(/[^\d]/g, '')
  if (val === '') {
    form.price = ''
    return
  }
  const num = Number(val)
  form.price = num.toLocaleString('id-ID')
}

const parsePrice = (priceVal) => {
  if (priceVal === '' || priceVal === null || priceVal === undefined) return null
  if (typeof priceVal === 'number') return priceVal
  const clean = String(priceVal).replace(/[^\d]/g, '')
  return clean ? Number(clean) : null
}

const validateForm = () => {
  Object.keys(clientErrors).forEach((key) => delete clientErrors[key])
  let isValid = true

  const trimmedName = form.name ? form.name.trim() : ''
  if (!trimmedName) {
    clientErrors.name = 'Nama kelas wajib diisi.'
    isValid = false
  } else if (trimmedName.length > 50) {
    clientErrors.name = 'Nama kelas maksimal 50 karakter.'
    isValid = false
  }

  const trimmedCode = form.code ? form.code.trim() : ''
  if (trimmedCode.length > 10) {
    clientErrors.code = 'Kode kelas maksimal 10 karakter.'
    isValid = false
  }

  const numPrice = parsePrice(form.price)
  if (numPrice !== null) {
    if (isNaN(numPrice)) {
      clientErrors.price = 'Harga kelas harus berupa angka.'
      isValid = false
    } else if (numPrice < 0) {
      clientErrors.price = 'Harga kelas tidak boleh bernilai negatif.'
      isValid = false
    } else if (numPrice > 9999999999) {
      clientErrors.price = 'Harga kelas maksimal 10 digit.'
      isValid = false
    }
  }

  const trimmedDesc = form.description ? form.description.trim() : ''
  if (trimmedDesc.length > 50) {
    clientErrors.description = 'Deskripsi kelas maksimal 50 karakter.'
    isValid = false
  }

  const trimmedAplicare = form.aplicare_code ? form.aplicare_code.trim() : ''
  if (trimmedAplicare.length > 5) {
    clientErrors.aplicare_code = 'Kode Aplicare maksimal 5 karakter.'
    isValid = false
  }

  const trimmedSirs = form.sirs_code ? form.sirs_code.trim() : ''
  if (trimmedSirs.length > 100) {
    clientErrors.sirs_code = 'Kode SIRS maksimal 100 karakter.'
    isValid = false
  }

  return isValid
}

const handleSubmit = () => {
  if (isSubmitDisabled.value) return
  if (!validateForm()) return

  const trimmedCode = form.code ? form.code.trim() : ''
  const trimmedDesc = form.description ? form.description.trim() : ''
  const trimmedAplicare = form.aplicare_code ? form.aplicare_code.trim() : ''
  const trimmedSirs = form.sirs_code ? form.sirs_code.trim() : ''

  emit('submit', {
    name: form.name.trim(),
    code: trimmedCode || null,
    price: parsePrice(form.price),
    description: trimmedDesc || null,
    aplicare_code: trimmedAplicare || null,
    sirs_code: trimmedSirs || null,
  })
}

const handleClose = () => {
  emit('close')
}

const getErrorMessage = (field) => {
  if (clientErrors[field]) return clientErrors[field]
  if (props.errors[field]) {
    return Array.isArray(props.errors[field]) ? props.errors[field][0] : props.errors[field]
  }
  return null
}
</script>

<template>
  <MasterDataFormModal
    :is-open="isOpen"
    :title="roomClass ? 'Edit Kelas' : 'Tambah Kelas'"
    :submit-text="roomClass ? 'Simpan Perubahan' : 'Simpan'"
    :is-submitting="isSubmitting"
    :is-submit-disabled="isSubmitDisabled"
    @close="handleClose"
    @submit="handleSubmit"
  >
    <div class="form-container">
      <div v-if="isLoadingDetail" class="alert-info" role="status">
        Memuat detail kelas...
      </div>
      <div v-else-if="detailError" class="alert-error" role="alert">
        {{ detailError }}
      </div>
      <div v-if="errors.general" class="alert-error" role="alert">
        {{ errors.general }}
      </div>

      <!-- 1. Nama Kelas -->
      <div class="form-group">
        <label for="room-class-name-input" class="form-label">
          Nama Kelas <span class="required-mark">*</span>
        </label>
        <input
          id="room-class-name-input"
          v-model="form.name"
          type="text"
          autocomplete="off"
          class="form-input"
          :class="{ 'has-error': Boolean(getErrorMessage('name')) }"
          placeholder="Masukkan nama kelas"
          maxlength="50"
          :disabled="isSubmitting"
          @input="clearFieldError('name')"
        />
        <span v-if="getErrorMessage('name')" class="error-message">
          {{ getErrorMessage('name') }}
        </span>
      </div>

      <!-- 2. Kode Kelas -->
      <div class="form-group">
        <label for="room-class-code-input" class="form-label">Kode Kelas</label>
        <input
          id="room-class-code-input"
          v-model="form.code"
          type="text"
          autocomplete="off"
          class="form-input"
          :class="{ 'has-error': Boolean(getErrorMessage('code')) }"
          placeholder="Masukkan kode kelas (opsional, maks 10 karakter)"
          maxlength="10"
          :disabled="isSubmitting"
          @input="clearFieldError('code')"
        />
        <span v-if="getErrorMessage('code')" class="error-message">
          {{ getErrorMessage('code') }}
        </span>
      </div>

      <!-- 3. Harga Kelas -->
      <div class="form-group">
        <label for="room-class-price-input" class="form-label">Harga Kelas</label>
        <div class="input-currency-wrapper" :class="{ 'has-error': Boolean(getErrorMessage('price')) }">
          <span class="currency-prefix">Rp</span>
          <input
            id="room-class-price-input"
            v-model="form.price"
            type="text"
            autocomplete="off"
            class="currency-input"
            placeholder="Masukkan harga kelas"
            :disabled="isSubmitting"
            @input="formatPriceInput"
          />
        </div>
        <span v-if="getErrorMessage('price')" class="error-message">
          {{ getErrorMessage('price') }}
        </span>
      </div>

      <!-- 4. Deskripsi -->
      <div class="form-group">
        <label for="room-class-description-input" class="form-label">Deskripsi</label>
        <textarea
          id="room-class-description-input"
          v-model="form.description"
          class="form-textarea"
          :class="{ 'has-error': Boolean(getErrorMessage('description')) }"
          placeholder="Masukkan deskripsi kelas (maks 50 karakter)"
          rows="3"
          maxlength="50"
          :disabled="isSubmitting"
          @input="clearFieldError('description')"
        ></textarea>
        <span v-if="getErrorMessage('description')" class="error-message">
          {{ getErrorMessage('description') }}
        </span>
      </div>

      <!-- 5. Kode Aplicare -->
      <div class="form-group">
        <label for="room-class-aplicare-input" class="form-label">Kode Aplicare</label>
        <input
          id="room-class-aplicare-input"
          v-model="form.aplicare_code"
          type="text"
          autocomplete="off"
          class="form-input"
          :class="{ 'has-error': Boolean(getErrorMessage('aplicare_code')) }"
          placeholder="Masukkan kode Aplicare (maks 5 karakter)"
          maxlength="5"
          :disabled="isSubmitting"
          @input="clearFieldError('aplicare_code')"
        />
        <span class="helper-text">
          Kode sementara disimpan secara lokal dan belum terintegrasi dengan layanan Aplicare/BPJS.
        </span>
        <span v-if="getErrorMessage('aplicare_code')" class="error-message">
          {{ getErrorMessage('aplicare_code') }}
        </span>
      </div>

      <!-- 6. Kode SIRS -->
      <div class="form-group">
        <label for="room-class-sirs-input" class="form-label">Kode SIRS</label>
        <input
          id="room-class-sirs-input"
          v-model="form.sirs_code"
          type="text"
          autocomplete="off"
          class="form-input"
          :class="{ 'has-error': Boolean(getErrorMessage('sirs_code')) }"
          placeholder="Masukkan kode SIRS"
          maxlength="100"
          :disabled="isSubmitting"
          @input="clearFieldError('sirs_code')"
        />
        <span class="helper-text">
          Kode sementara disimpan secara lokal dan belum terintegrasi dengan layanan SIRS.
        </span>
        <span v-if="getErrorMessage('sirs_code')" class="error-message">
          {{ getErrorMessage('sirs_code') }}
        </span>
      </div>
    </div>
  </MasterDataFormModal>
</template>

<style scoped>
.form-container {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.alert-info {
  background-color: #eff6ff;
  border-left: 4px solid #3b82f6;
  color: #1e40af;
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
  gap: 0.375rem;
}

.form-label {
  font-size: 0.875rem;
  font-weight: 500;
  color: var(--color-text-primary, #1e293b);
}

.required-mark {
  color: #ef4444;
}

.form-input,
.form-textarea {
  width: 100%;
  padding: 0.625rem 0.875rem;
  font-size: 0.875rem;
  border-radius: 6px;
  border: 1px solid var(--color-border-soft, #cbd5e1);
  background-color: #ffffff;
  color: var(--color-text-primary, #1e293b);
  transition: all 0.2s ease;
  font-family: inherit;
}

.form-input:focus,
.form-textarea:focus {
  outline: none;
  border-color: var(--color-primary, #0ea5e9);
  box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.15);
}

.form-input.has-error,
.form-textarea.has-error {
  border-color: #ef4444;
}

.form-textarea {
  resize: vertical;
  min-height: 80px;
}

.input-currency-wrapper {
  display: flex;
  align-items: center;
  border-radius: 6px;
  border: 1px solid var(--color-border-soft, #cbd5e1);
  background-color: #ffffff;
  transition: all 0.2s ease;
  overflow: hidden;
}

.input-currency-wrapper:focus-within {
  border-color: var(--color-primary, #0ea5e9);
  box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.15);
}

.input-currency-wrapper.has-error {
  border-color: #ef4444;
}

.currency-prefix {
  padding: 0.625rem 0.875rem;
  font-size: 0.875rem;
  font-weight: 500;
  background-color: var(--color-page-bg, #f8fafc);
  color: var(--color-text-secondary, #64748b);
  border-right: 1px solid var(--color-border-soft, #cbd5e1);
  user-select: none;
}

.currency-input {
  flex: 1;
  border: none;
  padding: 0.625rem 0.875rem;
  font-size: 0.875rem;
  color: var(--color-text-primary, #1e293b);
  background: transparent;
  outline: none;
}

.currency-input:disabled {
  background-color: var(--color-page-bg, #f8fafc);
  cursor: not-allowed;
}

.helper-text {
  font-size: 0.75rem;
  color: var(--color-text-secondary, #64748b);
  line-height: 1.3;
}

.error-message {
  font-size: 0.75rem;
  color: #ef4444;
}
</style>
