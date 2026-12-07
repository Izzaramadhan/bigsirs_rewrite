<script setup>
import { ref, reactive, watch } from 'vue'
import MasterDataFormModal from '@/components/master-data/shared/MasterDataFormModal.vue'
import SearchableSelect from '@/components/common/SearchableSelect.vue'
import lookupService from '@/services/lookup.service'

const props = defineProps({
  isOpen: {
    type: Boolean,
    default: false,
  },
  floor: {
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
  building_id: '',
  name: '',
  description: '',
})

const clientErrors = reactive({})
const buildingOptions = ref([])
const loadingBuildings = ref(false)
const buildingLoadError = ref(null)
let latestBuildingRequest = 0

const clearClientErrors = () => {
  Object.keys(clientErrors).forEach((key) => delete clientErrors[key])
}

const clearFieldError = (field) => {
  if (clientErrors[field]) {
    delete clientErrors[field]
  }
}

const loadBuildings = async (selectedId = null) => {
  const requestId = ++latestBuildingRequest
  loadingBuildings.value = true
  buildingLoadError.value = null
  try {
    const params = selectedId ? { ids: String(selectedId) } : {}
    const items = await lookupService.getBuildings(params)
    if (requestId !== latestBuildingRequest) return

    const mapped = (Array.isArray(items) ? items : []).map((b) => ({
      id: b.id,
      name: b.name,
      label: b.name,
      value: b.id,
    }))

    if (
      selectedId &&
      props.floor?.building &&
      String(props.floor.building.id) === String(selectedId) &&
      !mapped.some((opt) => String(opt.id) === String(selectedId))
    ) {
      mapped.unshift({
        id: props.floor.building.id,
        name: props.floor.building.name,
        label: props.floor.building.name,
        value: props.floor.building.id,
      })
    }

    buildingOptions.value = mapped
  } catch {
    if (requestId !== latestBuildingRequest) return
    buildingLoadError.value = 'Gagal memuat data gedung. Silakan coba kembali.'
    buildingOptions.value = []
  } finally {
    if (requestId === latestBuildingRequest) {
      loadingBuildings.value = false
    }
  }
}

const populateForm = (data) => {
  form.building_id = data.building_id || data.building?.id || ''
  form.name = data.name || ''
  form.description = data.description || ''
  clearClientErrors()
}

const resetForm = () => {
  form.building_id = ''
  form.name = ''
  form.description = ''
  clearClientErrors()
}

watch(
  () => props.isOpen,
  async (isOpen) => {
    if (!isOpen) {
      latestBuildingRequest += 1
      loadingBuildings.value = false
      buildingLoadError.value = null
      resetForm()
      return
    }

    const selectedId = props.floor ? props.floor.building_id || props.floor.building?.id || null : null
    if (props.floor) {
      populateForm(props.floor)
    } else {
      resetForm()
    }

    await loadBuildings(selectedId)

    if (props.isOpen && props.floor) {
      populateForm(props.floor)
    }
  },
  { immediate: true },
)

watch(
  () => props.floor,
  (newFloor) => {
    if (props.isOpen && newFloor) {
      populateForm(newFloor)
    }
  },
)

const validateClient = () => {
  clearClientErrors()
  let valid = true

  if (!form.building_id) {
    clientErrors.building_id = 'Nama gedung wajib dipilih.'
    valid = false
  }

  const trimmedName = form.name ? form.name.trim() : ''
  if (!trimmedName) {
    clientErrors.name = 'Nama lantai wajib diisi.'
    valid = false
  } else if (trimmedName.length > 100) {
    clientErrors.name = 'Nama lantai maksimal 100 karakter.'
    valid = false
  }

  return valid
}

const handleSubmit = () => {
  if (props.isSubmitting || props.isLoadingDetail || props.detailError) return
  if (!validateClient()) return

  const trimmedDescription = form.description ? form.description.trim() : ''
  const payload = {
    building_id: form.building_id ? Number(form.building_id) : '',
    name: form.name.trim(),
    description: trimmedDescription || null,
  }
  emit('submit', payload)
}

const fieldError = (field) => {
  if (clientErrors[field]) {
    return clientErrors[field]
  }
  if (!props.errors?.[field]) return null
  return Array.isArray(props.errors[field]) ? props.errors[field][0] : props.errors[field]
}
</script>

<template>
  <MasterDataFormModal
    :is-open="isOpen"
    :title="floor ? 'Edit Lantai' : 'Tambah Lantai'"
    :submit-text="floor ? 'Simpan Perubahan' : 'Simpan'"
    :is-submitting="isSubmitting"
    :is-submit-disabled="isSubmitting || isLoadingDetail || Boolean(detailError) || loadingBuildings || buildingOptions.length === 0"
    size="md"
    @close="$emit('close')"
    @submit="handleSubmit"
  >
    <div class="modal-form">
      <div v-if="isLoadingDetail" class="alert-info" role="status">
        Memuat detail lantai...
      </div>
      <div v-else-if="detailError" class="alert-error" role="alert">
        {{ detailError }}
      </div>

      <!-- General error alert -->
      <div v-if="errors.general" class="alert-error" role="alert">
        {{ errors.general }}
      </div>

      <!-- Error when loading buildings fails -->
      <div v-if="!loadingBuildings && buildingLoadError" class="alert-error">
        <span>{{ buildingLoadError }}</span>
        <button
          type="button"
          class="btn-retry"
          @click="loadBuildings(form.building_id || null)"
        >
          Coba Lagi
        </button>
      </div>

      <!-- Notice when no buildings available -->
      <div v-else-if="!loadingBuildings && buildingOptions.length === 0" class="alert-warning">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="alert-icon">
          <circle cx="12" cy="12" r="10"></circle>
          <line x1="12" y1="8" x2="12" y2="12"></line>
          <line x1="12" y1="16" x2="12.01" y2="16"></line>
        </svg>
        <div>
          <strong>Data Gedung belum tersedia.</strong>
          <p class="alert-desc">
            Silakan tambahkan data pada menu <em>Data Gedung</em> terlebih dahulu sebelum menambahkan data lantai.
          </p>
        </div>
      </div>

      <!-- Field 1: Nama Gedung -->
      <div class="form-group">
        <label for="floor-building-id" class="form-label required">Nama Gedung</label>
        <SearchableSelect
          id="floor-building-id"
          v-model="form.building_id"
          :options="buildingOptions"
          :loading="loadingBuildings"
          :disabled="loadingBuildings || buildingOptions.length === 0 || isSubmitting || isLoadingDetail || Boolean(detailError)"
          placeholder="Pilih gedung"
          search-placeholder="Cari nama gedung..."
          empty-text="Tidak ada data gedung ditemukan."
          :is-invalid="!!fieldError('building_id')"
          @update:model-value="clearFieldError('building_id')"
        />
        <div v-if="fieldError('building_id')" class="invalid-feedback">
          {{ fieldError('building_id') }}
        </div>
      </div>

      <!-- Field 2: Nama Lantai -->
      <div class="form-group">
        <label for="floor-name" class="form-label required">Nama Lantai</label>
        <input autocomplete="off"
          id="floor-name"
          v-model="form.name"
          type="text"
          class="form-control"
          :class="{ 'is-invalid': fieldError('name') }"
          placeholder="Masukkan nama lantai"
          maxlength="100"
          :disabled="isSubmitting || isLoadingDetail || Boolean(detailError)"
          @input="clearFieldError('name')"
          required
        />
        <div v-if="fieldError('name')" class="invalid-feedback">
          {{ fieldError('name') }}
        </div>
      </div>

      <!-- Field 3: Deskripsi Lantai -->
      <div class="form-group">
        <label for="floor-description" class="form-label">Deskripsi Lantai</label>
        <textarea
          id="floor-description"
          v-model="form.description"
          class="form-control form-textarea"
          :class="{ 'is-invalid': fieldError('description') }"
          placeholder="Masukkan deskripsi lantai"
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
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  background-color: #fee2e2;
  border-left: 4px solid #ef4444;
  color: #b91c1c;
  padding: 0.75rem 1rem;
  border-radius: 4px;
  font-size: 0.9rem;
}

.btn-retry {
  padding: 0.25rem 0.65rem;
  border-radius: 4px;
  border: 1px solid #ef4444;
  background: #ffffff;
  color: #b91c1c;
  font-size: 0.8rem;
  font-weight: 500;
  cursor: pointer;
  white-space: nowrap;
}

.alert-warning {
  display: flex;
  gap: 0.75rem;
  align-items: flex-start;
  background-color: #fffbeb;
  border: 1px solid #fef3c7;
  border-left: 4px solid #f59e0b;
  color: #92400e;
  padding: 0.75rem 1rem;
  border-radius: 6px;
  font-size: 0.875rem;
}

.alert-icon {
  width: 20px;
  height: 20px;
  flex-shrink: 0;
  margin-top: 2px;
}

.alert-desc {
  margin: 0.25rem 0 0 0;
  font-size: 0.825rem;
  color: #78350f;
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
