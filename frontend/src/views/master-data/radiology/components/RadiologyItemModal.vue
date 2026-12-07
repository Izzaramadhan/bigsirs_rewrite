<script setup>
import { computed, ref, reactive, watch } from 'vue';
import MasterDataFormModal from '@/components/master-data/shared/MasterDataFormModal.vue';
import axios from '@/utils/axios';

const props = defineProps({
  isOpen: {
    type: Boolean,
    default: false
  },
  item: {
    type: Object,
    default: null
  },
  isLoadingDetail: {
    type: Boolean,
    default: false
  },
  detailError: {
    type: String,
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
  name: '',
  radiology_item_group_id: '',
  is_active: true
});

const clientErrors = reactive({});

// Lookups for Kelompok Item
const groups = ref([]);
const loadingGroups = ref(false);
const errorGroups = ref(null);
const groupSearch = ref('');
const groupMeta = reactive({
  current_page: 1,
  last_page: 1
});
const hasMoreGroups = computed(() => groupMeta.current_page < groupMeta.last_page);
let latestGroupsRequest = 0;
let groupSearchTimeout = null;
let ignoreNextGroupSearchWatch = false;

const mergeSavedGroupOption = (list, savedGroup) => {
  if (!savedGroup?.id || list.some((g) => g.id === savedGroup.id)) {
    return list;
  }
  return [...list, savedGroup];
};

const fetchGroups = async (forceGroupId = null, { page = 1, append = false, search = groupSearch.value } = {}) => {
  const requestId = ++latestGroupsRequest;
  loadingGroups.value = true;
  errorGroups.value = null;
  try {
    const params = { page };
    if (forceGroupId) {
      params.ids = forceGroupId;
    }
    if (search && search.trim()) {
      params.search = search.trim();
    }
    const response = await axios.get('/lookups/radiology-item-groups', { params });
    if (requestId !== latestGroupsRequest) return;

    const fetched = response.data?.data || response.data || [];
    const normalized = Array.isArray(fetched) ? fetched : [];
    const meta = response.data?.meta;

    groupMeta.current_page = meta?.current_page || page;
    groupMeta.last_page = meta?.last_page || page;

    let updatedList = append ? [...groups.value] : [];
    normalized.forEach((grp) => {
      if (!updatedList.some((existing) => existing.id === grp.id)) {
        updatedList.push(grp);
      }
    });

    updatedList = mergeSavedGroupOption(updatedList, props.item?.group);
    groups.value = updatedList;
  } catch {
    if (requestId !== latestGroupsRequest) return;
    errorGroups.value = 'Gagal memuat kelompok item radiologi.';
  } finally {
    if (requestId === latestGroupsRequest) {
      loadingGroups.value = false;
    }
  }
};

const loadMoreGroups = () => {
  if (loadingGroups.value || !hasMoreGroups.value) return;
  fetchGroups(props.item?.radiology_item_group_id || form.radiology_item_group_id || null, {
    page: groupMeta.current_page + 1,
    append: true
  });
};

const resetForm = () => {
  form.name = '';
  form.radiology_item_group_id = '';
  form.is_active = true;
  if (groupSearchTimeout) {
    clearTimeout(groupSearchTimeout);
    groupSearchTimeout = null;
  }
  if (groupSearch.value !== '') {
    ignoreNextGroupSearchWatch = true;
    groupSearch.value = '';
  }
  groupMeta.current_page = 1;
  groupMeta.last_page = 1;
  Object.keys(clientErrors).forEach((key) => delete clientErrors[key]);
};

const populateForm = (data) => {
  form.name = data.name || '';
  form.radiology_item_group_id = data.radiology_item_group_id !== undefined && data.radiology_item_group_id !== null
    ? Number(data.radiology_item_group_id)
    : '';
  form.is_active = (data.is_active !== undefined && data.is_active !== null)
    ? Boolean(data.is_active)
    : true;
  Object.keys(clientErrors).forEach((key) => delete clientErrors[key]);

  // Ensure groups list contains this item's group even if on later page or inactive
  if (data.radiology_item_group_id) {
    groups.value = mergeSavedGroupOption(groups.value, data.group);
  }
};

watch(
  () => props.isOpen,
  (isOpen) => {
    if (isOpen) {
      if (props.item) {
        populateForm(props.item);
      } else {
        resetForm();
      }
      fetchGroups(props.item?.radiology_item_group_id);
    } else {
      latestGroupsRequest += 1;
      resetForm();
    }
  },
  { immediate: true }
);

watch(
  () => props.item,
  (newItem) => {
    if (props.isOpen && newItem) {
      populateForm(newItem);
      if (newItem.radiology_item_group_id && !groups.value.some((g) => g.id === newItem.radiology_item_group_id)) {
        fetchGroups(newItem.radiology_item_group_id);
      }
    }
  }
);

watch(groupSearch, (newVal) => {
  if (ignoreNextGroupSearchWatch) {
    ignoreNextGroupSearchWatch = false;
    return;
  }
  if (groupSearchTimeout) clearTimeout(groupSearchTimeout);
  groupSearchTimeout = setTimeout(() => {
    fetchGroups(props.item?.radiology_item_group_id || form.radiology_item_group_id || null, {
      page: 1,
      append: false,
      search: newVal
    });
  }, 300);
});

const clearFieldError = (field) => {
  if (clientErrors[field]) {
    delete clientErrors[field];
  }
};

const fieldError = (field) => {
  if (clientErrors[field]) {
    return clientErrors[field];
  }
  if (!props.errors || !props.errors[field]) return null;
  return Array.isArray(props.errors[field]) ? props.errors[field][0] : props.errors[field];
};

const validateClient = () => {
  Object.keys(clientErrors).forEach((k) => delete clientErrors[k]);
  let isValid = true;

  if (!form.name || !form.name.trim()) {
    clientErrors.name = 'Nama item radiologi wajib diisi.';
    isValid = false;
  } else if (form.name.trim().length > 255) {
    clientErrors.name = 'Nama item radiologi maksimal 255 karakter.';
    isValid = false;
  }

  if (!form.radiology_item_group_id) {
    clientErrors.radiology_item_group_id = 'Kelompok item radiologi wajib dipilih.';
    isValid = false;
  }

  return isValid;
};

const handleSubmit = () => {
  if (props.isLoadingDetail || props.detailError) return;
  if (!validateClient()) return;

  const payload = {
    name: form.name.trim(),
    radiology_item_group_id: Number(form.radiology_item_group_id),
    is_active: Boolean(form.is_active)
  };

  emit('submit', payload);
};
</script>

<template>
  <MasterDataFormModal
    :is-open="isOpen"
    :title="item || isLoadingDetail || detailError ? 'Edit Item Radiologi' : 'Tambah Item Radiologi'"
    :submit-text="isLoadingDetail ? 'Memuat...' : (item ? 'Simpan Perubahan' : 'Simpan')"
    :is-submitting="isSubmitting"
    :is-submit-disabled="isLoadingDetail || Boolean(detailError)"
    size="md"
    @close="emit('close')"
    @submit="handleSubmit"
  >
    <div class="modal-form-container">
      <div v-if="isLoadingDetail" class="helper-loading" role="status">
        Memuat detail item radiologi...
      </div>

      <div v-if="detailError" class="alert-error" role="alert">
        {{ detailError }}
      </div>

      <!-- General Error Alert -->
      <div v-if="errors?.general" class="alert-error" role="alert">
        {{ errors.general }}
      </div>

      <div class="form-grid">
        <!-- 1. Nama Item -->
        <div class="form-group form-group--full">
          <label for="name" class="form-label required">Nama Item</label>
          <input
            id="name"
            v-model="form.name"
            type="text"
            class="form-control"
            :class="{ 'is-invalid': fieldError('name') }"
            placeholder="Masukkan nama item radiologi"
            maxlength="255"
            autocomplete="off"
            :disabled="isSubmitting || isLoadingDetail || Boolean(detailError)"
            @input="clearFieldError('name')"
            required
          />
          <div v-if="fieldError('name')" class="invalid-feedback">
            {{ fieldError('name') }}
          </div>
        </div>

        <!-- 2. Kelompok Item Radiologi -->
        <div class="form-group form-group--full">
          <label for="radiology_item_group_id" class="form-label required">Kelompok Item Radiologi</label>
          <input
            id="group_search"
            v-model="groupSearch"
            type="search"
            class="form-control form-control--search"
            placeholder="Cari kelompok item radiologi..."
            autocomplete="off"
            :disabled="isSubmitting || isLoadingDetail || Boolean(detailError)"
          />
          <select
            id="radiology_item_group_id"
            v-model="form.radiology_item_group_id"
            class="form-control form-select"
            :class="{ 'is-invalid': fieldError('radiology_item_group_id') }"
            :disabled="isSubmitting || isLoadingDetail || Boolean(detailError) || loadingGroups"
            @change="clearFieldError('radiology_item_group_id')"
            required
          >
            <option value="">-- Pilih Kelompok Item Radiologi --</option>
            <option
              v-for="grp in groups"
              :key="grp.id"
              :value="grp.id"
            >
              {{ grp.name }}
            </option>
          </select>
          <div v-if="loadingGroups" class="field-hint">
            Memuat daftar kelompok item...
          </div>
          <div v-if="hasMoreGroups" class="field-hint">
            <button
              type="button"
              class="btn-retry btn-load-more"
              :disabled="loadingGroups || isSubmitting"
              @click="loadMoreGroups"
            >
              Muat kelompok lainnya
            </button>
          </div>
          <div v-if="errorGroups" class="field-error-hint">
            {{ errorGroups }}
            <button
              type="button"
              class="btn-retry"
              @click="fetchGroups(props.item?.radiology_item_group_id || form.radiology_item_group_id || null, { page: 1, append: false })"
            >
              Coba Lagi
            </button>
          </div>
          <div v-if="fieldError('radiology_item_group_id')" class="invalid-feedback">
            {{ fieldError('radiology_item_group_id') }}
          </div>
        </div>

        <!-- 3. Status Tampil -->
        <div class="form-group form-group--full">
          <label class="form-label required">Status Tampil</label>
          <div class="status-radio-group">
            <label class="status-radio-item" :class="{ 'is-selected': form.is_active === true }">
              <input
                id="status_active"
                type="radio"
                v-model="form.is_active"
                :value="true"
                name="radiology_item_status"
                :disabled="isSubmitting || isLoadingDetail || Boolean(detailError)"
                @change="clearFieldError('is_active')"
              />
              <span class="status-radio-label">Aktif</span>
            </label>
            <label class="status-radio-item" :class="{ 'is-selected': form.is_active === false }">
              <input
                id="status_inactive"
                type="radio"
                v-model="form.is_active"
                :value="false"
                name="radiology_item_status"
                :disabled="isSubmitting || isLoadingDetail || Boolean(detailError)"
                @change="clearFieldError('is_active')"
              />
              <span class="status-radio-label">Nonaktif</span>
            </label>
          </div>
          <div v-if="fieldError('is_active')" class="invalid-feedback">
            {{ fieldError('is_active') }}
          </div>
        </div>
      </div>
    </div>
  </MasterDataFormModal>
</template>

<style scoped>
.modal-form-container {
  display: flex;
  flex-direction: column;
}

.helper-loading {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  color: #475569;
  padding: 0.75rem 1rem;
  border-radius: 6px;
  font-size: 0.875rem;
  margin-bottom: 1.25rem;
}

.form-control--search {
  margin-bottom: 0.5rem;
}

.alert-error {
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #dc2626;
  padding: 0.75rem 1rem;
  border-radius: 6px;
  font-size: 0.875rem;
  margin-bottom: 1.25rem;
}

.form-grid {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.form-group {
  display: flex;
  flex-direction: column;
}

.form-group--full {
  width: 100%;
}

.form-label {
  display: block;
  font-size: 0.875rem;
  font-weight: 500;
  color: var(--color-text-navy, #0f172a);
  margin-bottom: 0.375rem;
}

.form-label.required::after {
  content: " *";
  color: #ef4444;
}

.form-control {
  width: 100%;
  padding: 0.625rem 0.875rem;
  font-size: 0.875rem;
  line-height: 1.25rem;
  color: var(--color-text-navy, #0f172a);
  background-color: #ffffff;
  border: 1px solid var(--color-border-soft, #cbd5e1);
  border-radius: 6px;
  transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
}

.form-control:focus {
  outline: none;
  border-color: var(--color-primary, #0f766e);
  box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.15);
}

.form-control.is-invalid {
  border-color: #ef4444;
}

.form-control.is-invalid:focus {
  box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.15);
}

.form-control:disabled {
  background-color: #f8fafc;
  cursor: not-allowed;
  opacity: 0.75;
}

.form-select {
  cursor: pointer;
}

.invalid-feedback {
  display: block;
  font-size: 0.8125rem;
  color: #ef4444;
  margin-top: 0.375rem;
}

.field-hint {
  font-size: 0.8125rem;
  color: var(--color-text-secondary, #64748b);
  margin-top: 0.25rem;
}

.field-error-hint {
  font-size: 0.8125rem;
  color: #ef4444;
  margin-top: 0.25rem;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.btn-retry {
  background: none;
  border: none;
  color: var(--color-primary, #0f766e);
  cursor: pointer;
  padding: 0;
  text-decoration: underline;
  font-size: 0.8125rem;
}

.status-radio-group {
  display: flex;
  gap: 1rem;
  margin-top: 0.25rem;
}

.status-radio-item {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.5rem 1rem;
  border: 1px solid var(--color-border-soft, #cbd5e1);
  border-radius: 6px;
  cursor: pointer;
  background-color: #ffffff;
  transition: all 0.2s;
  user-select: none;
}

.status-radio-item:hover {
  border-color: var(--color-primary, #0f766e);
  background-color: #f0fdfa;
}

.status-radio-item.is-selected {
  border-color: var(--color-primary, #0f766e);
  background-color: #f0fdfa;
}

.status-radio-item input[type="radio"] {
  cursor: pointer;
  accent-color: var(--color-primary, #0f766e);
}

.status-radio-label {
  font-size: 0.875rem;
  font-weight: 500;
  color: var(--color-text-navy, #0f172a);
}
</style>
