<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useServiceTypes } from '@/composables/useServiceTypes'
import ServiceTypeFormModal from '@/components/master-data/service-types/ServiceTypeFormModal.vue'
import AppToast from '@/components/common/AppToast.vue'
import MasterDataPageHeader from '@/components/master-data/shared/MasterDataPageHeader.vue'
import MasterDataPagination from '@/components/master-data/shared/MasterDataPagination.vue'
import MasterDataEmptyState from '@/components/master-data/shared/MasterDataEmptyState.vue'
import MasterDataErrorState from '@/components/master-data/shared/MasterDataErrorState.vue'
import MasterDataDeleteDialog from '@/components/master-data/shared/MasterDataDeleteDialog.vue'
import MasterDataSearchInput from '@/components/master-data/shared/MasterDataSearchInput.vue'
import MasterDataActionButtons from '@/components/master-data/shared/MasterDataActionButtons.vue'
import MasterDataSkeletonRow from '@/components/master-data/shared/MasterDataSkeletonRow.vue'

const {
  serviceTypes,
  meta,
  loading,
  submitting,
  error,
  fetchServiceTypes,
  deleteServiceType
} = useServiceTypes()

const isSubmitting = computed(() => Boolean(submitting?.value))

const toast = ref({
  show: false,
  type: 'success',
  title: '',
  message: ''
})

const showToast = ({ type = 'success', title, message }) => {
  toast.value = { show: true, type, title, message }
}

const closeToast = () => {
  toast.value.show = false
}

const searchQuery = ref('')
const appliedSearch = ref('')
const currentPage = ref(1)
const perPage = ref(10)

const isFormModalOpen = ref(false)
const selectedServiceType = ref(null)

const isDeleteModalOpen = ref(false)
const serviceTypeToDelete = ref(null)

const loadData = async () => {
  const loaded = await fetchServiceTypes({
    page: currentPage.value,
    per_page: perPage.value,
    search: appliedSearch.value || undefined
  })

  if (loaded && currentPage.value > (meta.value?.last_page || 1)) {
    currentPage.value = meta.value.last_page || 1
    return loadData()
  }
}

const handleSearch = () => {
  appliedSearch.value = searchQuery.value.trim()
  currentPage.value = 1
  loadData()
}

const resetSearch = () => {
  searchQuery.value = ''
  handleSearch()
}

const handleRefresh = () => {
  loadData()
}

const handlePageChange = (page) => {
  if (page < 1 || page > (meta.value?.last_page || 1) || page === currentPage.value) return
  currentPage.value = page
  loadData()
}

const openAddModal = () => {
  selectedServiceType.value = null
  isFormModalOpen.value = true
}

const openEditModal = (serviceType) => {
  selectedServiceType.value = { ...serviceType }
  isFormModalOpen.value = true
}

const onFormSuccess = () => {
  const isEditing = Boolean(selectedServiceType.value)
  isFormModalOpen.value = false
  loadData()
  showToast({
    type: 'success',
    title: 'Berhasil',
    message: isEditing ? 'Data jenis layanan berhasil diperbarui.' : 'Data jenis layanan berhasil ditambahkan.'
  })
}

const confirmDelete = (serviceType) => {
  serviceTypeToDelete.value = serviceType
  isDeleteModalOpen.value = true
}

const handleDelete = async () => {
  if (isSubmitting.value || !serviceTypeToDelete.value) return

  try {
    await deleteServiceType(serviceTypeToDelete.value.id)
    isDeleteModalOpen.value = false
    await loadData()
    showToast({ type: 'success', title: 'Berhasil', message: 'Data jenis layanan berhasil diarsipkan.' })
  } catch (err) {
    showToast({
      type: 'error',
      title: 'Gagal Mengarsipkan',
      message: err.response?.data?.message || 'Data jenis layanan gagal diarsipkan.'
    })
    isDeleteModalOpen.value = false
  }
}

watch(searchQuery, (value, _previous, onCleanup) => {
  if (value.trim() === appliedSearch.value) return
  const timeout = setTimeout(() => {
    if (value.trim() !== appliedSearch.value) {
      handleSearch()
    }
  }, 300)
  onCleanup(() => clearTimeout(timeout))
})

onMounted(() => {
  loadData()
})

const getRowNumber = (index) => {
  return (currentPage.value - 1) * perPage.value + index + 1
}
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

    <MasterDataPageHeader
      title="Jenis Layanan"
      subtitle="Kelola data dasar jenis layanan."
      :breadcrumbs="[
        { label: 'Dashboard', active: false },
        { label: 'Data Dasar', active: false },
        { label: 'Jenis Layanan', active: true }
      ]"
    >
      <template #actions>
        <button type="button" class="btn-primary" @click="openAddModal">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
          </svg>
          Tambah Jenis Layanan
        </button>
      </template>
    </MasterDataPageHeader>

    <div class="page-content">
      <div class="filters-container">
        <MasterDataSearchInput
          v-model="searchQuery"
          placeholder="Cari jenis layanan..."
        />

        <div class="filter-selects">
          <div class="filters-actions">
            <button type="button" class="btn-icon" @click="handleRefresh" title="Refresh Data" :disabled="loading">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" :class="{ 'spin': loading }">
                <polyline points="23 4 23 10 17 10"></polyline>
                <polyline points="1 20 1 14 7 14"></polyline>
                <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
              </svg>
            </button>
          </div>
        </div>
      </div>

      <MasterDataErrorState
        v-if="error"
        :error="error"
        @retry="loadData"
      />

      <template v-else>
        <MasterDataEmptyState
          v-if="!loading && serviceTypes.length === 0"
          :is-search="Boolean(appliedSearch)"
          title="Belum ada jenis layanan"
          message="Tambahkan jenis layanan pertama untuk mengisi daftar ini."
          search-message="Tidak ada jenis layanan yang cocok dengan pencarian."
        >
          <template #action>
            <button v-if="appliedSearch" type="button" class="btn-outline" @click="resetSearch">
              Atur Ulang Filter
            </button>
            <button v-else type="button" class="btn-primary" @click="openAddModal">
              Tambah Jenis Layanan
            </button>
          </template>
        </MasterDataEmptyState>

        <template v-else>
          <div class="table-wrapper">
            <div class="table-container">
              <table class="data-table" aria-label="Daftar jenis layanan" :aria-busy="loading">
                <thead>
                  <tr>
                    <th class="col-no">No</th>
                    <th class="col-name">Jenis Layanan</th>
                    <th class="col-actions text-center">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <MasterDataSkeletonRow v-if="loading" :columns="3" :rows="5" />

                  <template v-else>
                    <tr v-for="(item, index) in serviceTypes" :key="item.id">
                      <td class="col-no text-muted">{{ getRowNumber(index) }}</td>
                      <td class="col-name font-medium text-navy">{{ item.name }}</td>
                      <td class="actions-cell">
                        <MasterDataActionButtons
                          :show-toggle="false"
                          @edit="openEditModal(item)"
                          @delete="confirmDelete(item)"
                        />
                      </td>
                    </tr>
                  </template>
                </tbody>
              </table>
            </div>
          </div>

          <MasterDataPagination
            v-if="meta"
            :pagination="{
              current_page: currentPage,
              last_page: meta.last_page || 1,
              per_page: perPage,
              total: meta.total || 0,
              from: meta.from,
              to: meta.to
            }"
            :loading="loading"
            :item-count="serviceTypes.length"
            @page-change="handlePageChange"
          />
        </template>
      </template>
    </div>

    <ServiceTypeFormModal
      :is-open="isFormModalOpen"
      :service-type="selectedServiceType"
      @close="isFormModalOpen = false"
      @success="onFormSuccess"
    />

    <MasterDataDeleteDialog
      :is-open="isDeleteModalOpen"
      title="Arsipkan Jenis Layanan?"
      :item-name="serviceTypeToDelete?.name || ''"
      confirm-text="Ya, Arsipkan"
      warning-message="Data yang diarsipkan akan disembunyikan dari daftar."
      :is-submitting="isSubmitting"
      @close="!isSubmitting && (isDeleteModalOpen = false)"
      @confirm="handleDelete"
    />
  </div>
</template>
