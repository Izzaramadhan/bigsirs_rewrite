<script setup>
import { computed, ref, onMounted } from 'vue';
import { useRadiologyTypes } from '@/composables/useRadiologyTypes';
import { radiologyTypesService } from '@/services/master-data/radiologyTypes.service';
import RadiologyTypeTable from './components/RadiologyTypeTable.vue';
import RadiologyTypeFilters from './components/RadiologyTypeFilters.vue';
import RadiologyTypeModal from './components/RadiologyTypeModal.vue';
import MasterDataPageHeader from '@/components/master-data/shared/MasterDataPageHeader.vue';
import MasterDataPagination from '@/components/master-data/shared/MasterDataPagination.vue';
import MasterDataEmptyState from '@/components/master-data/shared/MasterDataEmptyState.vue';
import MasterDataErrorState from '@/components/master-data/shared/MasterDataErrorState.vue';
import MasterDataDeleteDialog from '@/components/master-data/shared/MasterDataDeleteDialog.vue';
import AppToast from '@/components/common/AppToast.vue';

const {
  items,
  pagination,
  filters,
  sort,
  loading,
  submitting,
  error,
  fetchTypes,
  createType,
  updateType,
  deleteType,
  setPage,
  setSort
} = useRadiologyTypes();

const formModalOpen = ref(false);
const deleteDialogOpen = ref(false);
const selectedType = ref(null);
const typeToDelete = ref(null);
const formErrors = ref({});
const isLoadingDetail = ref(false);
const detailError = ref(null);
let latestEditRequest = 0;

const hasFilters = computed(() => Boolean(filters.search));
const showEmptyState = computed(() => !loading.value && !error.value && items.value.length === 0);

const toast = ref({
  show: false,
  type: 'success',
  title: '',
  message: ''
});

const showToast = ({ type = 'success', title, message }) => {
  toast.value = { show: true, type, title, message };
};

const closeToast = () => {
  toast.value.show = false;
};

const openAddModal = () => {
  latestEditRequest += 1;
  selectedType.value = null;
  formErrors.value = {};
  isLoadingDetail.value = false;
  detailError.value = null;
  formModalOpen.value = true;
};

const openEditModal = async (item) => {
  const requestId = ++latestEditRequest;
  selectedType.value = null;
  formErrors.value = {};
  detailError.value = null;
  isLoadingDetail.value = true;
  formModalOpen.value = true;

  try {
    const response = await radiologyTypesService.getById(item.id);
    if (requestId !== latestEditRequest) return;

    const detail = response?.data?.data ?? response?.data ?? response;
    if (detail?.id) {
      selectedType.value = detail;
    } else {
      detailError.value = 'Detail tipe radiologi tidak ditemukan.';
    }
  } catch (err) {
    if (requestId !== latestEditRequest) return;
    detailError.value = err.response?.data?.message || 'Gagal memuat detail tipe radiologi. Silakan tutup dan coba lagi.';
    showToast({
      type: 'error',
      title: 'Gagal Memuat Detail',
      message: detailError.value
    });
  } finally {
    if (requestId === latestEditRequest) {
      isLoadingDetail.value = false;
    }
  }
};

const closeFormModal = () => {
  if (submitting.value) return;
  latestEditRequest += 1;
  formModalOpen.value = false;
  selectedType.value = null;
  formErrors.value = {};
  isLoadingDetail.value = false;
  detailError.value = null;
};

const openDeleteDialog = (item) => {
  typeToDelete.value = item;
  deleteDialogOpen.value = true;
};

const closeDeleteDialog = () => {
  if (submitting.value) return;
  deleteDialogOpen.value = false;
  typeToDelete.value = null;
};

const handleFilter = ({ key, value }) => {
  if (filters[key] === value) return;
  filters[key] = value;
  pagination.current_page = 1;
  fetchTypes();
};

const resetFilters = () => {
  filters.search = '';
  pagination.current_page = 1;
  fetchTypes();
};

const handleFormSubmit = async (payload) => {
  if (isLoadingDetail.value || detailError.value) return;
  formErrors.value = {};

  const isEditing = Boolean(selectedType.value);
  let result;

  if (isEditing) {
    result = await updateType(selectedType.value.id, payload);
  } else {
    result = await createType(payload);
  }

  if (result.success) {
    formModalOpen.value = false;
    selectedType.value = null;
    showToast({
      type: 'success',
      title: 'Berhasil',
      message: isEditing
        ? 'Tipe radiologi berhasil diperbarui.'
        : 'Tipe radiologi berhasil ditambahkan.'
    });
    fetchTypes();
  } else {
    if (result.errors || result.error?.response?.status === 422) {
      formErrors.value = result.errors || result.error?.response?.data?.errors || {};
      showToast({
        type: 'error',
        title: isEditing ? 'Gagal Memperbarui' : 'Gagal Menambahkan',
        message: result.error?.response?.data?.message || (typeof result.error === 'string' ? result.error : 'Silakan periksa kembali data yang dimasukkan.')
      });
    } else {
      const msg = typeof result.error === 'string'
        ? result.error
        : (result.error?.response?.data?.message || 'Terjadi kesalahan sistem. Silakan coba lagi.');
      formErrors.value = { general: msg };
      showToast({
        type: 'error',
        title: isEditing ? 'Gagal Memperbarui' : 'Gagal Menambahkan',
        message: msg
      });
    }
  }
};

const handleDeleteConfirm = async () => {
  if (!typeToDelete.value || submitting.value) return;

  const result = await deleteType(typeToDelete.value.id);

  if (result.success) {
    deleteDialogOpen.value = false;
    typeToDelete.value = null;
    showToast({
      type: 'success',
      title: 'Berhasil',
      message: 'Tipe radiologi berhasil dihapus.'
    });

    // Adjust pagination if deleting the only record on later page
    if (items.value.length === 1 && pagination.current_page > 1) {
      pagination.current_page--;
    }

    fetchTypes();
  } else {
    let errorMessage = 'Tipe radiologi gagal dihapus. Silakan coba lagi.';
    if (typeof result.error === 'string') {
      errorMessage = result.error;
    } else if (result.error?.response?.data?.message) {
      errorMessage = result.error.response.data.message;
    }

    deleteDialogOpen.value = false;
    typeToDelete.value = null;
    showToast({
      type: 'error',
      title: 'Gagal Menghapus',
      message: errorMessage
    });
  }
};

onMounted(() => {
  fetchTypes();
});
</script>

<template>
  <div class="page-container">
    <AppToast 
      :show="toast.show"
      :type="toast.type"
      :title="toast.title"
      :message="toast.message"
      @close="closeToast"
    />

    <!-- Header -->
    <MasterDataPageHeader 
      title="Tipe Radiologi"
      subtitle="Kelola master data tipe radiologi."
      :breadcrumbs="[
        { label: 'Dashboard', active: false },
        { label: 'Master Data', active: false },
        { label: 'Data Radiologi', active: false },
        { label: 'Tipe Radiologi', active: true }
      ]"
    >
      <template #actions>
        <button type="button" class="btn-primary" @click="openAddModal">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
          </svg>
          Tambah Tipe Radiologi
        </button>
      </template>
    </MasterDataPageHeader>

    <!-- Content -->
    <div class="page-content">
      <RadiologyTypeFilters 
        :filters="filters"
        :loading="loading"
        @filter="handleFilter"
        @refresh="fetchTypes"
      />
      
      <MasterDataErrorState 
        v-if="error" 
        :error="error" 
        @retry="fetchTypes" 
      />
      
      <template v-else>
        <MasterDataEmptyState 
          v-if="showEmptyState" 
          :is-search="hasFilters"
        >
          <template #action>
            <button v-if="hasFilters" type="button" class="btn-outline" @click="resetFilters">
              Atur Ulang Filter
            </button>
            <button v-else class="btn-primary" @click="openAddModal">Tambah Tipe Radiologi</button>
          </template>
        </MasterDataEmptyState>
        
        <template v-else>
          <RadiologyTypeTable 
            :items="items"
            :pagination="pagination"
            :sort="sort"
            :loading="loading"
            @sort="setSort"
            @edit="openEditModal"
            @delete="openDeleteDialog"
          />
          
          <MasterDataPagination 
            :pagination="pagination"
            :loading="loading"
            :item-count="items.length"
            @page-change="setPage"
          />
        </template>
      </template>
    </div>

    <!-- Modals -->
    <RadiologyTypeModal 
      :is-open="formModalOpen"
      :type="selectedType"
      :is-loading-detail="isLoadingDetail"
      :detail-error="detailError"
      :is-submitting="submitting"
      :errors="formErrors"
      @close="closeFormModal"
      @submit="handleFormSubmit"
    />
    
    <MasterDataDeleteDialog 
      :is-open="deleteDialogOpen"
      title="Hapus Tipe Radiologi"
      :item-name="typeToDelete ? typeToDelete.name : ''"
      warning-message="Pastikan data yang dipilih sudah benar. Data yang dihapus tidak dapat dikembalikan."
      :is-submitting="submitting"
      @close="closeDeleteDialog"
      @confirm="handleDeleteConfirm"
    />
  </div>
</template>

<style scoped>
.page-container {
  display: flex;
  flex-direction: column;
  gap: 24px;
}

.page-content {
  display: flex;
  flex-direction: column;
  gap: 16px;
}
</style>
