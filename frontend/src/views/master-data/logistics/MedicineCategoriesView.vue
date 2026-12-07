<script setup>
import { ref, onMounted } from 'vue';
import { useMedicineCategories } from '@/composables/useMedicineCategories';
import { medicineCategoriesService } from '@/services/master-data/medicineCategories.service';
import MedicineCategoryTable from './components/MedicineCategoryTable.vue';
import MedicineCategoryFilters from './components/MedicineCategoryFilters.vue';
import MedicineCategoryFormModal from './components/MedicineCategoryFormModal.vue';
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
  fetchMedicineCategories,
  createMedicineCategory,
  updateMedicineCategory,
  deleteMedicineCategory,
  setPage,
  setSort
} = useMedicineCategories();

const formModalOpen = ref(false);
const deleteDialogOpen = ref(false);
const selectedCategory = ref(null);
const categoryToDelete = ref(null);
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
  selectedCategory.value = null;
  formErrors.value = {};
  isLoadingDetail.value = false;
  detailError.value = null;
  formModalOpen.value = true;
};

const openEditModal = async (item) => {
  const requestId = ++latestEditRequest;
  selectedCategory.value = { ...item };
  formErrors.value = {};
  isLoadingDetail.value = true;
  detailError.value = null;
  formModalOpen.value = true;

  try {
    const response = await medicineCategoriesService.getMedicineCategory(item.id);
    if (requestId !== latestEditRequest) return;
    const detail = response?.data ?? response;
    if (detail && typeof detail === 'object') {
      selectedCategory.value = detail;
    }
  } catch (err) {
    if (requestId !== latestEditRequest) return;
    detailError.value =
      err.response?.data?.message || 'Gagal memuat detail kategori obat. Silakan coba lagi.';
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
  selectedCategory.value = null;
};

const openDeleteDialog = (item) => {
  categoryToDelete.value = item;
  deleteDialogOpen.value = true;
};

const closeDeleteDialog = () => {
  if (submitting.value) return;
  deleteDialogOpen.value = false;
  categoryToDelete.value = null;
};

const handleFilter = ({ key, value }) => {
  filters[key] = value;
  pagination.current_page = 1;
  fetchMedicineCategories();
};

const resetFilters = () => {
  filters.search = '';
  pagination.current_page = 1;
  fetchMedicineCategories();
};

const handleFormSubmit = async (payload) => {
  formErrors.value = {};

  const isEditing = Boolean(selectedCategory.value);
  let result;

  if (isEditing) {
    result = await updateMedicineCategory(selectedCategory.value.id, payload);
  } else {
    result = await createMedicineCategory(payload);
  }

  if (result.success) {
    formModalOpen.value = false;
    selectedCategory.value = null;
    showToast({
      type: 'success',
      title: 'Berhasil',
      message: isEditing
        ? 'Kategori obat berhasil diperbarui.'
        : 'Kategori obat berhasil ditambahkan.'
    });
    fetchMedicineCategories();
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
  if (!categoryToDelete.value || submitting.value) return;

  const result = await deleteMedicineCategory(categoryToDelete.value.id);

  if (result.success) {
    deleteDialogOpen.value = false;
    categoryToDelete.value = null;
    showToast({
      type: 'success',
      title: 'Berhasil',
      message: 'Kategori obat berhasil dihapus.'
    });

    // Adjust pagination if deleting the only record on later page
    if (items.value.length === 1 && pagination.current_page > 1) {
      pagination.current_page--;
    }

    fetchMedicineCategories();
  } else {
    deleteDialogOpen.value = false;
    categoryToDelete.value = null;

    let errorMessage = 'Kategori obat gagal dihapus. Silakan coba lagi.';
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
  fetchMedicineCategories();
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
      title="Kategori Obat"
      subtitle="Kelola master data kategori obat."
      :breadcrumbs="[
        { label: 'Dashboard', active: false },
        { label: 'Master Data', active: false },
        { label: 'Logistik', active: false },
        { label: 'Kategori Obat', active: true }
      ]"
    >
      <template #actions>
        <button type="button" class="btn-primary" @click="openAddModal">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
          </svg>
          Tambah Kategori Obat
        </button>
      </template>
    </MasterDataPageHeader>

    <!-- Content -->
    <div class="page-content">
      <MedicineCategoryFilters
        :filters="filters"
        :loading="loading"
        @filter="handleFilter"
        @refresh="fetchMedicineCategories"
      />

      <MasterDataErrorState
        v-if="error"
        :error="error"
        @retry="fetchMedicineCategories"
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
              Tambah Kategori Obat
            </button>
          </template>
        </MasterDataEmptyState>

        <template v-else>
          <MedicineCategoryTable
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
    <MedicineCategoryFormModal
      :is-open="formModalOpen"
      :category="selectedCategory"
      :is-submitting="submitting"
      :is-loading-detail="isLoadingDetail"
      :detail-error="detailError"
      :errors="formErrors"
      @close="closeFormModal"
      @submit="handleFormSubmit"
    />

    <MasterDataDeleteDialog
      :is-open="deleteDialogOpen"
      title="Hapus Kategori Obat"
      :item-name="categoryToDelete ? categoryToDelete.name : ''"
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
