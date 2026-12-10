<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useGoodsIssues } from '@/composables/useGoodsIssues';
import AppToast from '@/components/common/AppToast.vue';
import BaseButton from '@/components/ui/BaseButton.vue';
import MasterDataPageHeader from '@/components/master-data/shared/MasterDataPageHeader.vue';
import { Plus } from 'lucide-vue-next';
import GoodsIssueFormModal from './components/GoodsIssueFormModal.vue';
import GoodsIssueTable from './components/GoodsIssueTable.vue';

const router = useRouter();

const {
  filters,
  paginationInfo,
  loading,
  submitting,
  officers,
  createIssue,
  exporting,
  error,
  paginatedIssues,
  fetchIssues,
  setPage,
  setPerPage,
  exportIssuesCsv
} = useGoodsIssues();

const showForm = ref(false);
const saveError = ref('');
const saveErrors = ref({});

function openForm() {
  saveError.value = '';
  saveErrors.value = {};
  showForm.value = true;
}

async function saveDraft(payload) {
  if (submitting.value) return;
  const result = await createIssue(payload);
  if (result.success) {
    showForm.value = false;
    await router.push({ name: 'logistics.goods-issues.detail', params: { id: result.data.id } });
  } else {
    saveError.value = result.message;
    saveErrors.value = result.errors;
  }
}

// Toast Notification State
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

const handleViewDetail = (issue) => {
  router.push({ name: 'logistics.goods-issues.detail', params: { id: issue.id } });
};

const handleSearch = (query) => {
  filters.search = query;
  setPage(1);
  fetchIssues({ search: query });
};

const handleResetFilter = () => {
  filters.search = '';
  setPage(1);
  fetchIssues({ search: '' });
};

const handleRefresh = () => {
  fetchIssues();
};

const handleExport = async () => {
  const res = await exportIssuesCsv();
  if (!res.success) {
    showToast({
      type: 'error',
      title: 'Gagal Ekspor',
      message: res.message || 'Gagal mengekspor data pengeluaran barang.'
    });
  }
};
</script>

<template>
  <div class="page-container goods-issue-page">
    <!-- Notification Toast -->
    <AppToast
      :show="toast.show"
      :type="toast.type"
      :title="toast.title"
      :message="toast.message"
      @close="closeToast"
    />

    <MasterDataPageHeader
      title="Pengeluaran Barang"
      subtitle="Kelola pengeluaran obat dan sediaan untuk kebutuhan nonpenjualan."
      :breadcrumbs="[
        { label: 'Logistik Farmasi', active: false },
        { label: 'Pengeluaran Barang', active: true }
      ]"
    >
      <template #actions>
        <BaseButton @click="openForm">
          <template #icon><Plus class="size-4" aria-hidden="true" /></template>
          Tambah Pengeluaran
        </BaseButton>
      </template>
    </MasterDataPageHeader>

    <!-- Page Content Flow -->
    <div class="page-content">
      <GoodsIssueTable
        :items="paginatedIssues"
        :pagination-info="paginationInfo"
        :loading="loading"
        :exporting="exporting"
        :error="error"
        :search="filters.search"
        @view="handleViewDetail"
        @search="handleSearch"
        @refresh="handleRefresh"
        @export="handleExport"
        @retry="fetchIssues"
        @page-change="setPage"
        @per-page-change="setPerPage"
        @reset-filter="handleResetFilter"
      />
    </div>
    <GoodsIssueFormModal
      v-if="showForm"
      :is-open="showForm"
      :officers="officers"
      :is-submitting="submitting"
      :api-error="saveError"
      :api-errors="saveErrors"
      @close="showForm = false"
      @submit="saveDraft"
    />
  </div>
</template>

<style scoped>
.goods-issue-page {
  animation: fadeIn 0.25s ease-out;
}

@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(4px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

</style>
