<script setup>
import { computed, ref, onMounted } from 'vue';
import { useRadiologyItemGroups } from '@/composables/useRadiologyItemGroups';
import { radiologyItemGroupsService } from '@/services/master-data/radiologyItemGroups.service';
import RadiologyItemGroupTable from './components/RadiologyItemGroupTable.vue';
import RadiologyItemGroupFilters from './components/RadiologyItemGroupFilters.vue';
import RadiologyItemGroupModal from './components/RadiologyItemGroupModal.vue';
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
  fetchGroups,
  createGroup,
  updateGroup,
  deleteGroup,
  setPage,
  setSort
} = useRadiologyItemGroups();

const formModalOpen = ref(false);
const deleteDialogOpen = ref(false);
const selectedGroup = ref(null);
const groupToDelete = ref(null);
const formErrors = ref({});
const isLoadingDetail = ref(false);
const detailError = ref(null);
let latestEditRequest = 0;

const hasFilters = computed(() => Boolean(filters.search));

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
  selectedGroup.value = null;
  formErrors.value = {};
  isLoadingDetail.value = false;
  detailError.value = null;
  formModalOpen.value = true;
};

const openEditModal = async (item) => {
  const requestId = ++latestEditRequest;
  selectedGroup.value = null;
  formErrors.value = {};
  detailError.value = null;
  isLoadingDetail.value = true;
  formModalOpen.value = true;

  try {
    const response = await radiologyItemGroupsService.getGroup(item.id);
    if (requestId !== latestEditRequest) return;

    const detail = response?.data ?? response;
    if (detail?.id) {
      selectedGroup.value = detail;
    } else {
      detailError.value = 'Detail kelompok item radiologi tidak ditemukan.';
    }
  } catch (err) {
    if (requestId !== latestEditRequest) return;
    detailError.value = err.response?.data?.message || 'Gagal memuat detail kelompok item radiologi. Silakan tutup dan coba lagi.';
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
  latestEditRequest += 1;
  formModalOpen.value = false;
  selectedGroup.value = null;
  formErrors.value = {};
  isLoadingDetail.value = false;
  detailError.value = null;
};

const resetFilters = () => {
  filters.search = '';
  pagination.current_page = 1;
  fetchGroups();
};

const openDeleteDialog = (item) => {
  groupToDelete.value = item;
  deleteDialogOpen.value = true;
};

const closeDeleteDialog = () => {
  if (submitting.value) return;
  deleteDialogOpen.value = false;
  groupToDelete.value = null;
};

const handleFilter = ({ key, value }) => {
  filters[key] = value;
  pagination.current_page = 1;
  fetchGroups();
};

const handleFormSubmit = async (payload) => {
  formErrors.value = {};

  const isEditing = Boolean(selectedGroup.value);
  let result;

  if (isEditing) {
    result = await updateGroup(selectedGroup.value.id, payload);
  } else {
    result = await createGroup(payload);
  }

  if (result.success) {
    formModalOpen.value = false;
    selectedGroup.value = null;
    showToast({
      type: 'success',
      title: 'Berhasil',
      message: isEditing
        ? 'Kelompok item radiologi berhasil diperbarui.'
        : 'Kelompok item radiologi berhasil ditambahkan.'
    });
    fetchGroups();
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
  if (!groupToDelete.value || submitting.value) return;

  const result = await deleteGroup(groupToDelete.value.id);

  if (result.success) {
    deleteDialogOpen.value = false;
    groupToDelete.value = null;
    showToast({
      type: 'success',
      title: 'Berhasil',
      message: 'Kelompok item radiologi berhasil dihapus.'
    });

    // Adjust pagination if deleting the only record on later page
    if (items.value.length === 1 && pagination.current_page > 1) {
      pagination.current_page--;
    }

    fetchGroups();
  } else {
    let errorMessage = 'Kelompok item radiologi gagal dihapus. Silakan coba lagi.';
    if (typeof result.error === 'string') {
      errorMessage = result.error;
    } else if (result.error?.response?.data?.message) {
      errorMessage = result.error.response.data.message;
    }

    deleteDialogOpen.value = false;
    groupToDelete.value = null;
    showToast({
      type: 'error',
      title: 'Gagal Menghapus',
      message: errorMessage
    });
  }
};

onMounted(() => {
  fetchGroups();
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
      title="Kelompok Item Rad"
      subtitle="Kelola master data kelompok item radiologi."
      :breadcrumbs="[
        { label: 'Dashboard', active: false },
        { label: 'Master Data', active: false },
        { label: 'Data Radiologi', active: false },
        { label: 'Kelompok Item Rad', active: true }
      ]"
    >
      <template #actions>
        <button type="button" class="btn-primary" @click="openAddModal">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
          </svg>
          Tambah Kelompok Item Rad
        </button>
      </template>
    </MasterDataPageHeader>

    <!-- Content -->
    <div class="page-content">
      <RadiologyItemGroupFilters 
        :filters="filters"
        :loading="loading"
        @filter="handleFilter"
        @refresh="fetchGroups"
      />
      
      <MasterDataErrorState 
        v-if="error" 
        :error="error" 
        @retry="fetchGroups" 
      />
      
      <template v-else>
        <MasterDataEmptyState 
          v-if="!loading && items.length === 0" 
          :is-search="hasFilters"
        >
          <template #action>
            <button v-if="hasFilters" type="button" class="btn-secondary" @click="resetFilters">
              Atur Ulang Filter
            </button>
            <button v-else type="button" class="btn-primary" @click="openAddModal">
              Tambah Kelompok Item Rad
            </button>
          </template>
        </MasterDataEmptyState>
        
        <template v-else>
          <RadiologyItemGroupTable 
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
    <RadiologyItemGroupModal 
      :is-open="formModalOpen"
      :group="selectedGroup"
      :is-loading-detail="isLoadingDetail"
      :detail-error="detailError"
      :is-submitting="submitting"
      :errors="formErrors"
      @close="closeFormModal"
      @submit="handleFormSubmit"
    />
    
    <MasterDataDeleteDialog 
      :is-open="deleteDialogOpen"
      title="Hapus Kelompok Item Radiologi"
      :item-name="groupToDelete ? groupToDelete.name : ''"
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
