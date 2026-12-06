<script setup>
import { computed, ref, onMounted } from 'vue';
import { useLaboratoryCategories } from '@/composables/useLaboratoryCategories';
import { laboratoryCategoriesService } from '@/services/master-data/laboratoryCategories.service';
import LaboratoryCategoryTable from '@/components/master-data/laboratory-categories/LaboratoryCategoryTable.vue';
import LaboratoryCategoryFilters from '@/components/master-data/laboratory-categories/LaboratoryCategoryFilters.vue';
import LaboratoryCategoryFormModal from '@/components/master-data/laboratory-categories/LaboratoryCategoryFormModal.vue';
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
  fetchLaboratoryCategories,
  createLaboratoryCategory,
  updateLaboratoryCategory,
  deleteLaboratoryCategory,
  setPage,
  setSort
} = useLaboratoryCategories();

const hasFilters = computed(
  () => Boolean(filters.search) || filters.is_active !== null || Boolean(filters.type)
);
const showEmptyState = computed(() => !loading.value && !error.value && items.value.length === 0);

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
  selectedCategory.value = null;
  formErrors.value = {};
  detailError.value = null;
  isLoadingDetail.value = true;
  formModalOpen.value = true;

  try {
    const response = await laboratoryCategoriesService.getLaboratoryCategory(item.id);
    if (requestId !== latestEditRequest) return;

    const detail = response?.data ?? response;
    if (detail?.id) {
      selectedCategory.value = detail;
    } else {
      detailError.value = 'Detail kategori lab tidak ditemukan.';
    }
  } catch (err) {
    if (requestId !== latestEditRequest) return;
    detailError.value = err.response?.data?.message || 'Gagal memuat detail kategori lab. Silakan tutup dan coba lagi.';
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
  selectedCategory.value = null;
  formErrors.value = {};
  isLoadingDetail.value = false;
  detailError.value = null;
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
  if (filters[key] === value) return;
  filters[key] = value;
  pagination.current_page = 1;
  fetchLaboratoryCategories();
};

const resetFilters = () => {
  filters.search = '';
  filters.is_active = null;
  filters.type = '';
  pagination.current_page = 1;
  fetchLaboratoryCategories();
};

const handleFormSubmit = async (payload) => {
  if (isLoadingDetail.value || detailError.value) return;
  formErrors.value = {};

  const isEditing = Boolean(selectedCategory.value);
  let result;

  if (isEditing) {
    result = await updateLaboratoryCategory(selectedCategory.value.id, payload);
  } else {
    result = await createLaboratoryCategory(payload);
  }

  if (result.success) {
    formModalOpen.value = false;
    selectedCategory.value = null;
    showToast({
      type: 'success',
      title: 'Berhasil',
      message: isEditing
        ? 'Kategori lab berhasil diperbarui.'
        : 'Kategori lab berhasil ditambahkan.'
    });
    fetchLaboratoryCategories();
  } else {
    if (result.error?.response?.status === 422) {
      formErrors.value = result.error.response.data.errors || {};
      showToast({
        type: 'error',
        title: isEditing ? 'Gagal Memperbarui' : 'Gagal Menambahkan',
        message: result.error.response.data.message || 'Silakan periksa kembali data yang dimasukkan.'
      });
    } else {
      formErrors.value = { general: result.error?.response?.data?.message || 'Terjadi kesalahan sistem. Silakan coba lagi.' };
      showToast({
        type: 'error',
        title: isEditing ? 'Gagal Memperbarui' : 'Gagal Menambahkan',
        message: result.error?.response?.data?.message || 'Terjadi kesalahan sistem. Silakan coba lagi.'
      });
    }
  }
};

const handleDeleteConfirm = async () => {
  if (!categoryToDelete.value) return;

  const result = await deleteLaboratoryCategory(categoryToDelete.value.id);

  if (result.success) {
    deleteDialogOpen.value = false;
    categoryToDelete.value = null;
    showToast({
      type: 'success',
      title: 'Berhasil',
      message: 'Kategori lab berhasil diarsipkan.'
    });

    if (items.value.length === 1 && pagination.current_page > 1) {
      pagination.current_page--;
    }

    fetchLaboratoryCategories();
  } else {
    const errorMessage = result.error?.response?.data?.message || 'Kategori lab gagal diarsipkan. Silakan coba lagi.';
    deleteDialogOpen.value = false;
    categoryToDelete.value = null;

    showToast({
      type: 'error',
      title: 'Gagal Mengarsipkan',
      message: errorMessage
    });
  }
};

onMounted(() => {
  fetchLaboratoryCategories();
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
      title="Kategori Lab"
      subtitle="Kelola master data kategori laboratorium."
      :breadcrumbs="[
        { label: 'Dashboard', active: false },
        { label: 'Master Data', active: false },
        { label: 'Data Lab', active: false },
        { label: 'Kategori Lab', active: true }
      ]"
    >
      <template v-if="!showEmptyState || hasFilters" #actions>
        <button type="button" class="btn-primary" @click="openAddModal">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
          </svg>
          Tambah Kategori Lab
        </button>
      </template>
    </MasterDataPageHeader>

    <!-- Content -->
    <div class="page-content">
      <LaboratoryCategoryFilters
        :filters="filters"
        :loading="loading"
        @filter="handleFilter"
        @refresh="fetchLaboratoryCategories"
      />

      <MasterDataErrorState
        v-if="error"
        :error="error"
        @retry="fetchLaboratoryCategories"
      />

      <template v-else>
        <MasterDataEmptyState
          v-if="showEmptyState"
          :is-search="hasFilters"
          title="Belum ada kategori lab"
          message="Tambahkan kategori lab pertama untuk mengisi daftar ini."
          search-message="Tidak ada kategori lab yang cocok. Ubah kata kunci atau atur ulang filter."
        >
          <template #action>
            <button v-if="hasFilters" type="button" class="btn-outline" @click="resetFilters">
              Atur Ulang Filter
            </button>
            <button v-else type="button" class="btn-primary" @click="openAddModal">
              Tambah Kategori Lab
            </button>
          </template>
        </MasterDataEmptyState>

        <template v-else>
          <LaboratoryCategoryTable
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
    <LaboratoryCategoryFormModal
      :is-open="formModalOpen"
      :category="selectedCategory"
      :is-loading-detail="isLoadingDetail"
      :detail-error="detailError"
      :is-submitting="submitting"
      :errors="formErrors"
      @close="closeFormModal"
      @submit="handleFormSubmit"
    />

    <MasterDataDeleteDialog
      :is-open="deleteDialogOpen"
      title="Arsipkan Kategori Lab"
      :item-name="categoryToDelete ? categoryToDelete.name : ''"
      warning-message="Kategori yang sedang dipakai grup atau master lab tidak dapat diarsipkan."
      confirm-text="Arsipkan"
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
