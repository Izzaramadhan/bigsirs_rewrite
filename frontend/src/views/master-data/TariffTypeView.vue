<script setup>
import { computed, ref, onMounted } from 'vue';
import { useTariffTypes } from '@/composables/useTariffTypes';
import tariffTypeService from '@/services/tariffType';
import TariffTypeTable from '@/components/master-data/tariff-types/TariffTypeTable.vue';
import TariffTypeFilters from '@/components/master-data/tariff-types/TariffTypeFilters.vue';
import TariffTypeFormModal from '@/components/master-data/tariff-types/TariffTypeFormModal.vue';
import MasterDataPageHeader from '@/components/master-data/shared/MasterDataPageHeader.vue';
import MasterDataPagination from '@/components/master-data/shared/MasterDataPagination.vue';
import MasterDataEmptyState from '@/components/master-data/shared/MasterDataEmptyState.vue';
import MasterDataErrorState from '@/components/master-data/shared/MasterDataErrorState.vue';
import MasterDataDeleteDialog from '@/components/master-data/shared/MasterDataDeleteDialog.vue';
import AppToast from '@/components/common/AppToast.vue';

const {
  tariffTypes,
  pagination,
  filters,
  sort,
  loading,
  submitting,
  error,
  fetchTariffTypes,
  createTariffType,
  updateTariffType,
  toggleStatus,
  deleteTariffType,
  setPage,
  setSort
} = useTariffTypes();

const formModalOpen = ref(false);
const deleteDialogOpen = ref(false);
const selectedItem = ref(null);
const formErrors = ref({});
const statusLoadingId = ref(null);
let latestEditRequest = 0;

const hasActiveFilter = computed(() => Boolean(
  filters.search
  || (filters.is_active !== '' && filters.is_active !== null && filters.is_active !== undefined)
));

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
  selectedItem.value = null;
  formErrors.value = {};
  formModalOpen.value = true;
};

const openEditModal = async (item) => {
  const requestId = ++latestEditRequest;
  formErrors.value = {};
  selectedItem.value = { ...item };
  formModalOpen.value = true;

  try {
    const response = await tariffTypeService.getTariffType(item.id);
    if (requestId !== latestEditRequest) return;

    const detail = response?.data?.data || response?.data || response;
    if (detail?.id) {
      selectedItem.value = detail;
    }
  } catch (err) {
    if (requestId !== latestEditRequest) return;
    console.error('Failed to load tariff type detail:', err);
  }
};

const openDeleteDialog = (item) => {
  selectedItem.value = item;
  deleteDialogOpen.value = true;
};

const handleFilter = ({ key, value }) => {
  filters[key] = value;
  pagination.current_page = 1;
  fetchTariffTypes();
};

const handleResetFilters = () => {
  filters.search = '';
  filters.is_active = '';
  pagination.current_page = 1;
  fetchTariffTypes();
};

const handleToggleStatus = async (item) => {
  statusLoadingId.value = item.id;
  const targetActive = item.is_active === false;
  const result = await toggleStatus(item.id, targetActive);
  statusLoadingId.value = null;

  if (result.success) {
    showToast({
      type: 'success',
      title: 'Berhasil',
      message: targetActive ? 'Jenis tarif diaktifkan.' : 'Jenis tarif dinonaktifkan.'
    });
    fetchTariffTypes();
  } else {
    showToast({
      type: 'error',
      title: 'Gagal Mengubah Status',
      message: result.error?.response?.data?.message || 'Status jenis tarif gagal diubah.'
    });
  }
};

const handleFormSubmit = async (payload) => {
  formErrors.value = {};
  const isEditing = Boolean(selectedItem.value);

  try {
    if (isEditing) {
      await updateTariffType(selectedItem.value.id, payload);
    } else {
      await createTariffType(payload);
    }

    formModalOpen.value = false;
    showToast({
      type: 'success',
      title: 'Berhasil',
      message: isEditing
        ? 'Jenis tarif berhasil diperbarui.'
        : 'Jenis tarif berhasil ditambahkan.'
    });
    fetchTariffTypes();
  } catch (err) {
    if (err.response?.status === 422) {
      formErrors.value = err.response.data.errors || {};
      showToast({
        type: 'error',
        title: 'Validasi Gagal',
        message: err.response?.data?.message || 'Mohon periksa kembali form pengisian.'
      });
    } else {
      showToast({
        type: 'error',
        title: 'Gagal',
        message: err.response?.data?.message || `Gagal ${isEditing ? 'memperbarui' : 'menambahkan'} jenis tarif.`
      });
    }
  }
};

const handleDeleteConfirm = async () => {
  try {
    await deleteTariffType(selectedItem.value.id);
    deleteDialogOpen.value = false;

    if (tariffTypes.value.length === 1 && pagination.current_page > 1) {
      pagination.current_page--;
    }

    showToast({
      type: 'success',
      title: 'Berhasil',
      message: 'Jenis tarif berhasil dihapus.'
    });
    fetchTariffTypes();
  } catch (err) {
    let errorMessage = 'Gagal menghapus jenis tarif.';

    if (err.response?.status === 409 || err.response?.status === 422) {
      errorMessage = err.response?.data?.message || 'Jenis tarif tidak dapat dihapus karena masih digunakan.';
    } else if (err.response?.data?.message) {
      errorMessage = err.response.data.message;
    }

    showToast({
      type: 'error',
      title: 'Gagal Menghapus',
      message: errorMessage
    });
    deleteDialogOpen.value = false;
  }
};

onMounted(() => {
  fetchTariffTypes();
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
      title="Jenis Tarif"
      subtitle="Kelola master data jenis tarif dan persentase komponennya."
      :breadcrumbs="[
        { label: 'Dashboard', active: false },
        { label: 'Master Data', active: false },
        { label: 'Tindakan', active: false },
        { label: 'Jenis Tarif', active: true }
      ]"
    >
      <template #actions>
        <button type="button" class="btn-primary" @click="openAddModal">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
          </svg>
          Tambah Jenis Tarif
        </button>
      </template>
    </MasterDataPageHeader>

    <!-- Content -->
    <div class="page-content">
      <TariffTypeFilters 
        :filters="filters"
        :loading="loading"
        @filter="handleFilter"
        @reset="handleResetFilters"
        @refresh="fetchTariffTypes"
      />
      
      <MasterDataErrorState 
        v-if="error" 
        :error="error" 
        @retry="fetchTariffTypes" 
      />
      
      <template v-else>
        <MasterDataEmptyState 
          v-if="!loading && tariffTypes.length === 0" 
          :is-search="hasActiveFilter"
        >
          <template #action v-if="!hasActiveFilter">
            <button class="btn-primary" @click="openAddModal">Tambah Jenis Tarif</button>
          </template>
        </MasterDataEmptyState>
        
        <template v-else>
          <TariffTypeTable 
            :items="tariffTypes"
            :pagination="pagination"
            :sort-config="sort"
            :loading="loading"
            :status-loading-id="statusLoadingId"
            @sort="setSort"
            @edit="openEditModal"
            @toggle-status="handleToggleStatus"
            @delete="openDeleteDialog"
          />
          
          <MasterDataPagination 
            :pagination="pagination"
            :loading="loading"
            :item-count="tariffTypes.length"
            @page-change="setPage"
          />
        </template>
      </template>
    </div>

    <!-- Modals -->
    <TariffTypeFormModal 
      :is-open="formModalOpen"
      :edit-data="selectedItem"
      :is-submitting="submitting"
      :errors="formErrors"
      @close="formModalOpen = false"
      @submit="handleFormSubmit"
    />
    
    <MasterDataDeleteDialog 
      :is-open="deleteDialogOpen"
      title="Hapus Jenis Tarif?"
      :item-name="selectedItem ? selectedItem.name : ''"
      warning-message="Tindakan ini tidak dapat dibatalkan. Pastikan jenis tarif ini tidak terhubung dengan tindakan lain."
      :is-submitting="submitting"
      @close="deleteDialogOpen = false"
      @confirm="handleDeleteConfirm"
    />
  </div>
</template>

<style scoped>
</style>
