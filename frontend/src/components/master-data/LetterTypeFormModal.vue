<template>
  <MasterDataFormModal
    :is-open="isOpen"
    :title="letterTypeData ? 'Edit Surat' : 'Tambah Surat'"
    :is-submitting="loading"
    size="md"
    @close="closeModal"
    @submit="submitForm"
  >
    <div class="modal-form">
      <div v-if="fieldError('general')" class="alert-error">
        {{ fieldError('general') }}
      </div>

      <div class="form-group">
        <label for="name" class="form-label required">Nama Surat</label>
        <input
          autocomplete="off"
          type="text"
          id="name"
          v-model="form.name"
          maxlength="50"
          class="form-input"
          :class="{ 'has-error': fieldError('name') }"
          aria-required="true"
          :aria-invalid="Boolean(fieldError('name'))"
          :aria-describedby="fieldError('name') ? 'letter-name-error' : undefined"
          placeholder="Masukkan nama surat"
          @input="clearFieldError('name')"
        />
        <div v-if="fieldError('name')" id="letter-name-error" class="invalid-feedback" role="alert">{{ fieldError('name') }}</div>
      </div>

      <div class="form-group">
        <label for="description" class="form-label">Deskripsi</label>
        <textarea
          id="description"
          v-model="form.description"
          maxlength="255"
          class="form-textarea"
          :class="{ 'has-error': fieldError('description') }"
          placeholder="Masukkan deskripsi (opsional)"
          rows="3"
          @input="clearFieldError('description')"
        ></textarea>
        <div v-if="fieldError('description')" class="invalid-feedback">{{ fieldError('description') }}</div>
      </div>

      <div class="form-group">
        <label for="legacy_resource" class="form-label">Resource</label>
        <input
          autocomplete="off"
          type="text"
          id="legacy_resource"
          v-model="form.legacy_resource"
          maxlength="255"
          class="form-input"
          :class="{ 'has-error': fieldError('legacy_resource') }"
          placeholder="Masukkan resource"
          @input="clearFieldError('legacy_resource')"
        />
        <div v-if="fieldError('legacy_resource')" class="invalid-feedback">{{ fieldError('legacy_resource') }}</div>
      </div>
    </div>
  </MasterDataFormModal>
</template>

<script setup>
import { ref, watch } from 'vue'
import MasterDataFormModal from '@/components/master-data/shared/MasterDataFormModal.vue'

const MAX_NAME_LENGTH = 50
const MAX_DESCRIPTION_LENGTH = 255
const MAX_RESOURCE_LENGTH = 255

const props = defineProps({
  isOpen: {
    type: Boolean,
    default: false
  },
  letterTypeData: {
    type: Object,
    default: null
  },
  loading: {
    type: Boolean,
    default: false
  },
  errors: {
    type: Object,
    default: () => ({})
  }
})

const emit = defineEmits(['close', 'submit'])

const form = ref({
  name: '',
  description: '',
  legacy_resource: ''
})

const clientErrors = ref({})

watch(() => props.isOpen, (newVal) => {
  if (newVal) {
    clientErrors.value = {}
    if (props.letterTypeData) {
      form.value = {
        name: props.letterTypeData.name ?? '',
        description: props.letterTypeData.description ?? '',
        legacy_resource: props.letterTypeData.legacy_resource ?? ''
      }
    } else {
      form.value = {
        name: '',
        description: '',
        legacy_resource: ''
      }
    }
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

const validate = () => {
  const nextErrors = {}
  const trimmedName = form.value.name?.trim() ?? ''
  const trimmedDesc = form.value.description?.trim() ?? ''
  const trimmedResource = form.value.legacy_resource?.trim() ?? ''

  if (!trimmedName) {
    nextErrors.name = 'Nama surat wajib diisi'
  } else if (trimmedName.length > MAX_NAME_LENGTH) {
    nextErrors.name = `Nama surat maksimal ${MAX_NAME_LENGTH} karakter`
  }

  if (trimmedDesc.length > MAX_DESCRIPTION_LENGTH) {
    nextErrors.description = `Deskripsi surat maksimal ${MAX_DESCRIPTION_LENGTH} karakter`
  }

  if (trimmedResource.length > MAX_RESOURCE_LENGTH) {
    nextErrors.legacy_resource = `Resource surat maksimal ${MAX_RESOURCE_LENGTH} karakter`
  }

  clientErrors.value = nextErrors
  return Object.keys(nextErrors).length === 0
}

const closeModal = () => {
  if (!props.loading) {
    emit('close')
  }
}

const submitForm = () => {
  if (props.loading || !validate()) return

  const trimmedDesc = form.value.description?.trim() ?? ''
  const trimmedResource = form.value.legacy_resource?.trim() ?? ''

  emit('submit', {
    name: form.value.name.trim(),
    description: trimmedDesc === '' ? null : trimmedDesc,
    legacy_resource: trimmedResource === '' ? null : trimmedResource
  })
}
</script>

<style scoped>
.alert-error {
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #dc2626;
  padding: 0.75rem 1rem;
  border-radius: 6px;
  font-size: 0.875rem;
  margin-bottom: 1rem;
}

.bg-gray-100 {
  background-color: #f3f4f6;
}

.text-gray-500 {
  color: #6b7280;
}
</style>
