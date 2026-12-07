<script setup>
import { ref, onMounted } from 'vue';
import { useMedicationSignas } from '@/composables/useMedicationSignas';
import { medicationSignasService } from '@/services/master-data/medicationSignas.service';
import MedicationSignaTable from './components/MedicationSignaTable.vue';
import MedicationSignaFilters from './components/MedicationSignaFilters.vue';
import MedicationSignaFormModal from './components/MedicationSignaFormModal.vue';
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
  fetchMedicationSignas,
  createMedicationSigna,
  updateMedicationSigna,
  deleteMedicationSigna,
  setPage,
  setSort
} = useMedicationSignas();

const formModalOpen = ref(false);
const deleteDialogOpen = ref(false);
const selectedSigna = ref(null);
const signaToDelete = ref(null);
const formErrors = ref({});
const isLoadingDetail = ref(false);
const detailError = ref('');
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
  latestEditRequest++;
  isLoadingDetail.value = false;
  detailError.value = '';
  selectedSigna.value = null;
  formErrors.value = {};
  formModalOpen.value = true;
};

const openEditModal = async (item) => {
  const requestId = ++latestEditRequest;
  selectedSigna.value = { ...item };
  formErrors.value = {};
  detailError.value = '';
  isLoadingDetail.value = true;
  formModalOpen.value = true;

  try {
    const response = await medicationSignasService.getMedicationSigna(item.id);
    if (requestId !== latestEditRequest || !formModalOpen.value) {
      return;
    }

    const detail = response?.data || response;
    if (detail && detail.id !== undefined) {
      selectedSigna.value = detail;
    }
  } catch (err) {
    if (requestId !== latestEditRequest || !formModalOpen.value) {
      return;
    }
    detailError.value = err.response?.data?.message || 'Gagal memuat detail signa obat.';
  } finally {
    if (requestId === latestEditRequest) {
      isLoadingDetail.value = false;
    }
  }
};

const closeFormModal = () => {
  if (submitting.value) return;
  latestEditRequest++;
  isLoadingDetail.value = false;
  detailError.value = '';
  formModalOpen.value = false;
  selectedSigna.value = null;
  formErrors.value = {};
};

const openDeleteDialog = (item) => {
  signaToDelete.value = item;
  deleteDialogOpen.value = true;
};

const closeDeleteDialog = () => {
  if (submitting.value) return;
  deleteDialogOpen.value = false;
  signaToDelete.value = null;
};

const handleFilter = ({ key, value }) => {
  filters[key] = value;
  pagination.current_page = 1;
  fetchMedicationSignas();
};

const resetFilters = () => {
  filters.search = '';
  pagination.current_page = 1;
  fetchMedicationSignas();
};

const handleFormSubmit = async (payload) => {
  formErrors.value = {};

  const isEditing = Boolean(selectedSigna.value);
  let result;

  if (isEditing) {
    result = await updateMedicationSigna(selectedSigna.value.id, payload);
  } else {
    result = await createMedicationSigna(payload);
  }

  if (result.success) {
    formModalOpen.value = false;
    selectedSigna.value = null;
    showToast({
      type: 'success',
      title: 'Berhasil',
      message: isEditing
        ? 'Signa obat berhasil diperbarui.'
        : 'Signa obat berhasil ditambahkan.'
    });
    fetchMedicationSignas();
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
  if (!signaToDelete.value || submitting.value) return;

  const result = await deleteMedicationSigna(signaToDelete.value.id);

  if (result.success) {
    deleteDialogOpen.value = false;
    signaToDelete.value = null;
    showToast({
      type: 'success',
      title: 'Berhasil',
      message: 'Signa obat berhasil dihapus.'
    });

    // Adjust pagination if deleting the only record on later page
    if (items.value.length === 1 && pagination.current_page > 1) {
      pagination.current_page--;
    }

    fetchMedicationSignas();
  } else {
    deleteDialogOpen.value = false;
    signaToDelete.value = null;
    let errorMessage = 'Signa obat gagal dihapus. Silakan coba lagi.';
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
  fetchMedicationSignas();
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
      title="Signa Obat"
      subtitle="Kelola master data signa obat."
      :breadcrumbs="[
        { label: 'Dashboard', active: false },
        { label: 'Master Data', active: false },
        { label: 'Logistik', active: false },
        { label: 'Signa Obat', active: true }
      ]"
    >
      <template #actions>
        <button type="button" class="btn-primary" @click="openAddModal">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
          </svg>
          Tambah Signa Obat
        </button>
      </template>
    </MasterDataPageHeader>

    <!-- Content -->
    <div class="page-content">
      <MedicationSignaFilters
        :filters="filters"
        :loading="loading"
        @filter="handleFilter"
        @refresh="fetchMedicationSignas"
      />

      <MasterDataErrorState
        v-if="error"
        :error="error"
        @retry="fetchMedicationSignas"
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
              Tambah Signa Obat
            </button>
          </template>
        </MasterDataEmptyState>

        <template v-else>
          <MedicationSignaTable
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
    <MedicationSignaFormModal
      :is-open="formModalOpen"
      :signa="selectedSigna"
      :is-submitting="submitting"
      :is-loading-detail="isLoadingDetail"
      :detail-error="detailError"
      :errors="formErrors"
      @close="closeFormModal"
      @submit="handleFormSubmit"
    />

    <MasterDataDeleteDialog
      :is-open="deleteDialogOpen"
      title="Hapus Signa Obat"
      :item-name="signaToDelete ? signaToDelete.name : ''"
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
