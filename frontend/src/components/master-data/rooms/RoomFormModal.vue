<script setup>
import { ref, reactive, watch, computed } from 'vue'
import MasterDataFormModal from '@/components/master-data/shared/MasterDataFormModal.vue'
import SearchableSelect from '@/components/common/SearchableSelect.vue'
import AddRoomClassDialog from './AddRoomClassDialog.vue'
import lookupService from '@/services/lookup.service'
import { roomClassesService } from '@/services/master-data/roomClasses.service'

const props = defineProps({
  isOpen: {
    type: Boolean,
    default: false,
  },
  room: {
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

const emit = defineEmits(['close', 'submit', 'toast'])

const form = reactive({
  ward_id: '',
  code: '',
  name: '',
  room_class_id: '',
  description: '',
})

const clientErrors = reactive({})

const wardOptions = ref([])
const loadingWards = ref(false)
const wardLoadError = ref(null)
let latestWardRequest = 0

const roomClassOptions = ref([])
const loadingRoomClasses = ref(false)
const roomClassLoadError = ref(null)
let latestRoomClassRequest = 0

const addRoomClassDialog = reactive({
  isOpen: false,
  initialName: '',
  isSubmitting: false,
  errorMessage: '',
})

const isSubmitDisabled = computed(() => {
  return (
    props.isLoadingDetail ||
    Boolean(props.detailError) ||
    loadingWards.value ||
    wardOptions.value.length === 0
  )
})

const formatWardOption = (w) => {
  let displayName = w.ward_display_name || w.display_name
  if (!displayName) {
    const floor = w.floor
    if (floor) {
      if (floor.building?.name) {
        displayName = `${w.name} (${floor.name} - ${floor.building.name})`
      } else {
        displayName = `${w.name} (${floor.name})`
      }
    } else {
      displayName = w.name
    }
  }
  return {
    id: w.id,
    name: displayName,
    label: displayName,
    value: w.id,
  }
}

const loadWards = async (selectedId = null) => {
  const requestId = ++latestWardRequest
  loadingWards.value = true
  wardLoadError.value = null
  try {
    const params = selectedId ? { ids: String(selectedId) } : {}
    const items = await lookupService.getWards(params)
    if (requestId !== latestWardRequest) return

    const mapped = (Array.isArray(items) ? items : []).map(formatWardOption)

    if (
      selectedId &&
      props.room?.ward &&
      String(props.room.ward.id) === String(selectedId) &&
      !mapped.some((opt) => String(opt.id) === String(selectedId))
    ) {
      mapped.unshift(formatWardOption(props.room.ward))
    }

    wardOptions.value = mapped
  } catch {
    if (requestId !== latestWardRequest) return
    wardLoadError.value = 'Gagal memuat data bangsal. Silakan coba kembali.'
    wardOptions.value = []
  } finally {
    if (requestId === latestWardRequest) {
      loadingWards.value = false
    }
  }
}

const loadRoomClasses = async (searchQuery = '') => {
  const requestId = ++latestRoomClassRequest
  loadingRoomClasses.value = true
  roomClassLoadError.value = null
  try {
    const params = { search: searchQuery }
    if (form.room_class_id) {
      params.ids = String(form.room_class_id)
    }
    const response = await roomClassesService.getRoomClassOptions(params)
    if (requestId !== latestRoomClassRequest) return

    const items = response.data || []
    roomClassOptions.value = items.map((c) => ({
      id: c.id,
      name: c.name,
      code: c.code,
      label: c.name,
      value: c.id,
    }))

    // Preserve selected class if not present in options list
    const currentClassId = form.room_class_id
    if (currentClassId && !roomClassOptions.value.some((c) => String(c.id) === String(currentClassId))) {
      const currentClassObj = props.room?.room_class || props.room?.class
      if (currentClassObj && String(currentClassObj.id) === String(currentClassId)) {
        roomClassOptions.value.unshift({
          id: currentClassObj.id,
          name: currentClassObj.name,
          code: currentClassObj.code,
          label: currentClassObj.name,
          value: currentClassObj.id,
        })
      }
    }
  } catch {
    if (requestId !== latestRoomClassRequest) return
    roomClassLoadError.value = 'Gagal memuat data kelas. Silakan coba kembali.'
    roomClassOptions.value = []
  } finally {
    if (requestId === latestRoomClassRequest) {
      loadingRoomClasses.value = false
    }
  }
}

const handleSearchRoomClass = async (query) => {
  await loadRoomClasses(query)
}

const handleCreateRoomClass = (name) => {
  addRoomClassDialog.initialName = name
  addRoomClassDialog.errorMessage = ''
  addRoomClassDialog.isOpen = true
}

const handleCloseAddRoomClass = () => {
  if (addRoomClassDialog.isSubmitting) return
  addRoomClassDialog.isOpen = false
  addRoomClassDialog.errorMessage = ''
}

const handleSubmitAddRoomClass = async (name) => {
  addRoomClassDialog.isSubmitting = true
  addRoomClassDialog.errorMessage = ''
  try {
    const res = await roomClassesService.createRoomClass({ name })
    const newClass = res?.data ?? res

    if (newClass?.id) {
      const exists = roomClassOptions.value.some((c) => String(c.id) === String(newClass.id))
      if (!exists) {
        roomClassOptions.value.unshift({
          id: newClass.id,
          name: newClass.name,
          code: newClass.code,
          label: newClass.name,
          value: newClass.id,
        })
      }
      form.room_class_id = newClass.id
      clearFieldError('room_class_id')
      addRoomClassDialog.isOpen = false

      emit('toast', {
        type: 'success',
        title: 'Berhasil',
        message: 'Data kelas berhasil ditambahkan.',
      })
    }
  } catch (err) {
    const msg =
      err.response?.data?.errors?.name?.[0] ||
      err.response?.data?.message ||
      'Gagal menambahkan data kelas.'
    addRoomClassDialog.errorMessage = msg
  } finally {
    addRoomClassDialog.isSubmitting = false
  }
}

const populateForm = (data) => {
  form.ward_id = data.ward_id || data.ward?.id || ''
  form.code = data.code || ''
  form.name = data.name || ''
  const classVal = data.room_class_id || data.class_id || data.room_class?.id || data.class?.id || ''
  form.room_class_id = classVal ? Number(classVal) : ''
  form.description = data.description || ''

  // Ensure room class is in options
  const classObj = data.room_class || data.class
  if (classObj && form.room_class_id) {
    const exists = roomClassOptions.value.some((c) => String(c.id) === String(form.room_class_id))
    if (!exists) {
      roomClassOptions.value.unshift({
        id: classObj.id,
        name: classObj.name,
        code: classObj.code,
        label: classObj.name,
        value: classObj.id,
      })
    }
  }
}

const resetForm = () => {
  form.ward_id = ''
  form.code = ''
  form.name = ''
  form.room_class_id = ''
  form.description = ''
  Object.keys(clientErrors).forEach((k) => delete clientErrors[k])
  addRoomClassDialog.isOpen = false
  addRoomClassDialog.errorMessage = ''
}

watch(
  () => props.isOpen,
  async (isOpen) => {
    if (!isOpen) {
      latestWardRequest += 1
      latestRoomClassRequest += 1
      loadingWards.value = false
      loadingRoomClasses.value = false
      wardLoadError.value = null
      roomClassLoadError.value = null
      resetForm()
      return
    }

    const selectedWardId = props.room ? props.room.ward_id || props.room.ward?.id || null : null
    if (props.room) {
      populateForm(props.room)
    } else {
      resetForm()
    }

    await Promise.all([loadWards(selectedWardId), loadRoomClasses()])

    if (props.isOpen && props.room) {
      populateForm(props.room)
    }
  },
  { immediate: true },
)

watch(
  () => props.room,
  (newRoom) => {
    if (props.isOpen && newRoom) {
      populateForm(newRoom)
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
  Object.keys(clientErrors).forEach((k) => delete clientErrors[k])
  let isValid = true

  if (!form.ward_id) {
    clientErrors.ward_id = 'Bangsal wajib dipilih.'
    isValid = false
  }

  const trimmedCode = form.code ? form.code.trim() : ''
  if (trimmedCode.length > 10) {
    clientErrors.code = 'Kode kamar maksimal 10 karakter.'
    isValid = false
  }

  const trimmedName = form.name ? form.name.trim() : ''
  if (!trimmedName) {
    clientErrors.name = 'Nama kamar wajib diisi.'
    isValid = false
  } else if (trimmedName.length > 100) {
    clientErrors.name = 'Nama kamar maksimal 100 karakter.'
    isValid = false
  }

  if (!form.room_class_id) {
    clientErrors.room_class_id = 'Kelas wajib dipilih.'
    isValid = false
  }

  return isValid
}

const handleSubmit = () => {
  if (isSubmitDisabled.value) return
  if (!validateClient()) return

  const trimmedCode = form.code ? form.code.trim() : ''
  const trimmedDescription = form.description ? form.description.trim() : ''
  const payload = {
    ward_id: form.ward_id ? Number(form.ward_id) : '',
    code: trimmedCode || null,
    name: form.name.trim(),
    room_class_id: form.room_class_id ? Number(form.room_class_id) : '',
    class_id: form.room_class_id ? Number(form.room_class_id) : '',
    description: trimmedDescription || null,
  }
  emit('submit', payload)
}
</script>

<template>
  <MasterDataFormModal
    :is-open="isOpen"
    :title="room ? 'Edit Kamar' : 'Tambah Kamar'"
    :submit-text="room ? 'Simpan Perubahan' : 'Simpan'"
    :is-submitting="isSubmitting"
    :is-submit-disabled="isSubmitDisabled"
    size="md"
    @close="$emit('close')"
    @submit="handleSubmit"
  >
    <div class="modal-form">
      <div v-if="isLoadingDetail" class="alert-info" role="status">
        Memuat detail kamar...
      </div>
      <div v-else-if="detailError" class="alert-error" role="alert">
        {{ detailError }}
      </div>

      <!-- General error alert -->
      <div v-if="errors.general" class="alert-error" role="alert">
        {{ errors.general }}
      </div>

      <!-- Error when loading wards fails -->
      <div v-if="!loadingWards && wardLoadError" class="alert-error">
        <span>{{ wardLoadError }}</span>
        <button type="button" class="btn-retry" @click="loadWards(form.ward_id || null)">
          Coba Lagi
        </button>
      </div>

      <!-- Notice when no wards available -->
      <div v-else-if="!loadingWards && wardOptions.length === 0" class="alert-warning">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="alert-icon">
          <circle cx="12" cy="12" r="10"></circle>
          <line x1="12" y1="8" x2="12" y2="12"></line>
          <line x1="12" y1="16" x2="12.01" y2="16"></line>
        </svg>
        <div>
          <strong>Data Bangsal belum tersedia.</strong>
          <p class="alert-desc">
            Silakan tambahkan data pada menu <em>Data Gedung</em>, <em>Data Lantai</em>, dan <em>Data Bangsal</em> terlebih dahulu sebelum menambahkan data kamar.
          </p>
        </div>
      </div>

      <!-- Field 1: Bangsal -->
      <div class="form-group">
        <label for="room-ward-id" class="form-label required">Bangsal</label>
        <SearchableSelect
          id="room-ward-id"
          v-model="form.ward_id"
          :options="wardOptions"
          :loading="loadingWards"
          :disabled="loadingWards || wardOptions.length === 0"
          placeholder="Pilih bangsal"
          search-placeholder="Cari bangsal, lantai, atau gedung..."
          empty-text="Tidak ada data bangsal ditemukan."
          :is-invalid="!!fieldError('ward_id')"
          @update:model-value="clearFieldError('ward_id')"
        />
        <div v-if="fieldError('ward_id')" class="invalid-feedback">
          {{ fieldError('ward_id') }}
        </div>
      </div>

      <!-- Field 2: Kode -->
      <div class="form-group">
        <label for="room-code" class="form-label">Kode</label>
        <input
          id="room-code"
          v-model="form.code"
          type="text"
          maxlength="10"
          autocomplete="off"
          class="form-control"
          :class="{ 'is-invalid': fieldError('code') }"
          placeholder="Masukkan kode kamar (opsional, maks 10 karakter)"
          @input="clearFieldError('code')"
        />
        <div v-if="fieldError('code')" class="invalid-feedback">
          {{ fieldError('code') }}
        </div>
      </div>

      <!-- Field 3: Nama Kamar -->
      <div class="form-group">
        <label for="room-name" class="form-label required">Nama Kamar</label>
        <input
          id="room-name"
          v-model="form.name"
          type="text"
          maxlength="100"
          autocomplete="off"
          class="form-control"
          :class="{ 'is-invalid': fieldError('name') }"
          placeholder="Masukkan nama kamar"
          required
          @input="clearFieldError('name')"
        />
        <div v-if="fieldError('name')" class="invalid-feedback">
          {{ fieldError('name') }}
        </div>
      </div>

      <!-- Field 4: Kelas -->
      <div class="form-group">
        <label for="room-class-id" class="form-label required">Kelas</label>
        <SearchableSelect
          id="room-class-id"
          v-model="form.room_class_id"
          :options="roomClassOptions"
          placeholder="Pilih atau cari kelas"
          search-placeholder="Cari kelas..."
          empty-text="Data kelas tidak ditemukan"
          :loading="loadingRoomClasses"
          :error="roomClassLoadError"
          :is-invalid="!!fieldError('room_class_id')"
          :disabled="isSubmitting"
          server-search
          clearable
          creatable
          create-prompt='Tambah kelas “[name]”'
          @search="handleSearchRoomClass"
          @create="handleCreateRoomClass"
          @update:model-value="clearFieldError('room_class_id')"
        />
        <div v-if="fieldError('room_class_id')" class="invalid-feedback">
          {{ fieldError('room_class_id') }}
        </div>
      </div>

      <!-- Field 5: Deskripsi -->
      <div class="form-group">
        <label for="room-description" class="form-label">Deskripsi</label>
        <textarea
          id="room-description"
          v-model="form.description"
          class="form-control form-textarea"
          :class="{ 'is-invalid': fieldError('description') }"
          placeholder="Masukkan deskripsi kamar"
          rows="3"
          @input="clearFieldError('description')"
        ></textarea>
        <div v-if="fieldError('description')" class="invalid-feedback">
          {{ fieldError('description') }}
        </div>
      </div>
    </div>
  </MasterDataFormModal>

  <!-- Add Room Class Inline Modal Dialog -->
  <AddRoomClassDialog
    :is-open="addRoomClassDialog.isOpen"
    :initial-name="addRoomClassDialog.initialName"
    :is-submitting="addRoomClassDialog.isSubmitting"
    :error-message="addRoomClassDialog.errorMessage"
    @close="handleCloseAddRoomClass"
    @submit="handleSubmitAddRoomClass"
  />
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
  color: #1e40af;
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

.form-control:disabled {
  background-color: var(--color-page-bg, #f8fafc);
  color: var(--color-text-secondary, #94a3b8);
  cursor: not-allowed;
  border-color: var(--color-border-soft, #e2e8f0);
}

.form-control:focus:not(:disabled) {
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
