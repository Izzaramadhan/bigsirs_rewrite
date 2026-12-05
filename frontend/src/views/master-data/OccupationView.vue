<script setup>
import { ref, onMounted, watch } from 'vue'
import { useOccupations } from '@/composables/useOccupations'
import OccupationFormModal from '@/components/master-data/occupations/OccupationFormModal.vue'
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
  occupations,
  meta,
  loading,
  submitting,
  error,
  fetchOccupations,
  deleteOccupation,
} = useOccupations()

const toast = ref({
  show: false,
  type: 'success',
  title: '',
  message: '',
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
const selectedOccupation = ref(null)

const isDeleteModalOpen = ref(false)
const occupationToDelete = ref(null)

const loadData = async () => {
  const loaded = await fetchOccupations({
    page: currentPage.value,
    per_page: perPage.value,
    search: appliedSearch.value || undefined,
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
  selectedOccupation.value = null
  isFormModalOpen.value = true
}

const openEditModal = (occupation) => {
  selectedOccupation.value = { ...occupation }
  isFormModalOpen.value = true
}

const onFormSuccess = () => {
  const isEditing = Boolean(selectedOccupation.value)
  isFormModalOpen.value = false
  loadData()
  showToast({
    type: 'success',
    title: 'Berhasil',
    message: isEditing ? 'Data pekerjaan berhasil diperbarui.' : 'Data pekerjaan berhasil ditambahkan.',
  })
}

const confirmDelete = (occupation) => {
  occupationToDelete.value = occupation
  isDeleteModalOpen.value = true
}

const handleDelete = async () => {
  if (submitting.value || !occupationToDelete.value) return

  try {
    await deleteOccupation(occupationToDelete.value.id)
    isDeleteModalOpen.value = false
    await loadData()
    showToast({ type: 'success', title: 'Berhasil', message: 'Data pekerjaan berhasil diarsipkan.' })
  } catch (err) {
    showToast({
      type: 'error',
      title: 'Gagal Mengarsipkan',
      message: err.response?.data?.message || 'Data pekerjaan gagal diarsipkan.',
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
      title="Pekerjaan"
      subtitle="Kelola data dasar jenis pekerjaan."
      :breadcrumbs="[
        { label: 'Dashboard', active: false },
        { label: 'Data Dasar', active: false },
        { label: 'Pekerjaan', active: true },
      ]"
    >
      <template #actions>
        <button type="button" class="btn-primary" @click="openAddModal">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="5" x2="12" y2="19" />
            <line x1="5" y1="12" x2="19" y2="12" />
          </svg>
          Tambah Pekerjaan
        </button>
      </template>
    </MasterDataPageHeader>

    <div class="page-content">
      <div class="filters-container">
        <MasterDataSearchInput
          v-model="searchQuery"
          placeholder="Cari pekerjaan..."
        />

        <div class="filter-selects">
          <div class="filters-actions">
            <button type="button" class="btn-icon" @click="handleRefresh" title="Refresh Data" :disabled="loading">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" :class="{ spin: loading }">
                <polyline points="23 4 23 10 17 10" />
                <polyline points="1 20 1 14 7 14" />
                <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15" />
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
          v-if="!loading && occupations.length === 0"
          :is-search="Boolean(appliedSearch)"
          title="Belum ada pekerjaan"
          message="Tambahkan pekerjaan pertama untuk mengisi daftar ini."
          search-message="Tidak ada pekerjaan yang cocok dengan pencarian."
        >
          <template #action>
            <button v-if="appliedSearch" type="button" class="btn-outline" @click="resetSearch">
              Atur Ulang Filter
            </button>
            <button v-else type="button" class="btn-primary" @click="openAddModal">
              Tambah Pekerjaan
            </button>
          </template>
        </MasterDataEmptyState>

        <template v-else>
          <div class="table-wrapper">
            <div class="table-container">
              <table class="data-table" aria-label="Daftar pekerjaan" :aria-busy="loading">
                <thead>
                  <tr>
                    <th class="col-no">No</th>
                    <th class="col-name">Pekerjaan</th>
                    <th class="col-actions text-center">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <MasterDataSkeletonRow v-if="loading" :columns="3" :rows="5" />

                  <template v-else>
                    <tr v-for="(item, index) in occupations" :key="item.id">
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
              to: meta.to,
            }"
            :loading="loading"
            :item-count="occupations.length"
            @page-change="handlePageChange"
          />
        </template>
      </template>
    </div>

    <OccupationFormModal
      :is-open="isFormModalOpen"
      :occupation="selectedOccupation"
      @close="isFormModalOpen = false"
      @success="onFormSuccess"
    />

    <MasterDataDeleteDialog
      :is-open="isDeleteModalOpen"
      title="Arsipkan Pekerjaan?"
      :item-name="occupationToDelete?.name || ''"
      confirm-text="Ya, Arsipkan"
      warning-message="Data yang diarsipkan akan disembunyikan dari daftar."
      :is-submitting="submitting"
      @close="!submitting && (isDeleteModalOpen = false)"
      @confirm="handleDelete"
    />
  </div>
</template>
