<script setup>
import { ref, onMounted } from 'vue';
import { useSuppliers } from '@/composables/useSuppliers';
import { suppliersService } from '@/services/master-data/suppliers.service';
import SupplierTable from './components/SupplierTable.vue';
import SupplierFilters from './components/SupplierFilters.vue';
import SupplierFormModal from './components/SupplierFormModal.vue';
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
  fetchSuppliers,
  createSupplier,
  updateSupplier,
  deleteSupplier,
  setPage,
  setSort
} = useSuppliers();

const formModalOpen = ref(false);
const deleteDialogOpen = ref(false);
const selectedSupplier = ref(null);
const supplierToDelete = ref(null);
const formErrors = ref({});
const isLoadingDetail = ref(false);
const detailError = ref(null);
let latestEditRequest = 0;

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
  selectedSupplier.value = null;
  formErrors.value = {};
  isLoadingDetail.value = false;
  detailError.value = null;
  formModalOpen.value = true;
};

const openEditModal = async (item) => {
  const requestId = ++latestEditRequest;
  selectedSupplier.value = { ...item };
  formErrors.value = {};
  isLoadingDetail.value = true;
  detailError.value = null;
  formModalOpen.value = true;

  try {
    const response = await suppliersService.getSupplier(item.id);
    if (requestId !== latestEditRequest) return;
    const detail = response?.data ?? response;
    if (detail && typeof detail === 'object') {
      selectedSupplier.value = detail;
    }
  } catch (err) {
    if (requestId !== latestEditRequest) return;
    detailError.value =
      err.response?.data?.message || 'Gagal memuat detail supplier. Silakan coba lagi.';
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
  isLoadingDetail.value = false;
  detailError.value = null;
  formErrors.value = {};
  selectedSupplier.value = null;
};

const openDeleteDialog = (item) => {
  supplierToDelete.value = item;
  deleteDialogOpen.value = true;
};

const closeDeleteDialog = () => {
  if (submitting.value) return;
  deleteDialogOpen.value = false;
  supplierToDelete.value = null;
};

const handleFilter = ({ key, value }) => {
  filters[key] = value;
  pagination.current_page = 1;
  fetchSuppliers();
};

const resetFilters = () => {
  filters.search = '';
  pagination.current_page = 1;
  fetchSuppliers();
};

const handleFormSubmit = async (payload) => {
  formErrors.value = {};

  const isEditing = Boolean(selectedSupplier.value);
  let result;

  if (isEditing) {
    result = await updateSupplier(selectedSupplier.value.id, payload);
  } else {
    result = await createSupplier(payload);
  }

  if (result.success) {
    formModalOpen.value = false;
    selectedSupplier.value = null;
    showToast({
      type: 'success',
      title: 'Berhasil',
      message: isEditing
        ? 'Supplier berhasil diperbarui.'
        : 'Supplier berhasil ditambahkan.'
    });
    fetchSuppliers();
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
  if (!supplierToDelete.value || submitting.value) return;

  const result = await deleteSupplier(supplierToDelete.value.id);

  if (result.success) {
    deleteDialogOpen.value = false;
    supplierToDelete.value = null;
    showToast({
      type: 'success',
      title: 'Berhasil',
      message: 'Supplier berhasil dihapus.'
    });

    // Adjust pagination if deleting the only record on later page
    if (items.value.length === 1 && pagination.current_page > 1) {
      pagination.current_page--;
    }

    fetchSuppliers();
  } else {
    deleteDialogOpen.value = false;
    supplierToDelete.value = null;

    let errorMessage = 'Supplier gagal dihapus. Silakan coba lagi.';
    if (typeof result.error === 'string') {
      errorMessage = result.error;
    } else if (result.error?.response?.data?.message) {
      errorMessage = result.error.response.data.message;
    }

    showToast({
      type: 'error',
      title: 'Gagal Menghapus',
      message: errorMessage
    });
  }
};

onMounted(() => {
  fetchSuppliers();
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
      title="Supplier"
      subtitle="Kelola master data supplier."
      :breadcrumbs="[
        { label: 'Dashboard', active: false },
        { label: 'Master Data', active: false },
        { label: 'Logistik', active: false },
        { label: 'Supplier', active: true }
      ]"
    >
      <template #actions>
        <button type="button" class="btn-primary" @click="openAddModal">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
          </svg>
          Tambah Supplier
        </button>
      </template>
    </MasterDataPageHeader>

    <!-- Content -->
    <div class="page-content">
      <SupplierFilters
        :filters="filters"
        :loading="loading"
        @filter="handleFilter"
        @refresh="fetchSuppliers"
      />

      <MasterDataErrorState
        v-if="error"
        :error="error"
        @retry="fetchSuppliers"
      />

      <template v-else>
        <MasterDataEmptyState
          v-if="!loading && items.length === 0"
          :is-search="!!filters.search"
        >
          <template #action>
            <button v-if="filters.search" type="button" class="btn-secondary" @click="resetFilters">
              Atur Ulang Filter
            </button>
            <button v-else type="button" class="btn-primary" @click="openAddModal">
              Tambah Supplier
            </button>
          </template>
        </MasterDataEmptyState>

        <template v-else>
          <SupplierTable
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
    <SupplierFormModal
      :is-open="formModalOpen"
      :supplier="selectedSupplier"
      :is-submitting="submitting"
      :is-loading-detail="isLoadingDetail"
      :detail-error="detailError"
      :errors="formErrors"
      @close="closeFormModal"
      @submit="handleFormSubmit"
    />

    <MasterDataDeleteDialog
      :is-open="deleteDialogOpen"
      title="Hapus Supplier"
      :item-name="supplierToDelete ? supplierToDelete.name : ''"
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
