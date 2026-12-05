<script setup>
import { ref, onMounted, watch } from 'vue'
import { useEducations } from '@/composables/useEducations'
import EducationFormModal from '@/components/master-data/educations/EducationFormModal.vue'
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
  educations,
  meta,
  loading,
  submitting,
  error,
  fetchEducations,
  deleteEducation,
} = useEducations()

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
const selectedEducation = ref(null)

const isDeleteModalOpen = ref(false)
const educationToDelete = ref(null)

const loadData = async () => {
  const loaded = await fetchEducations({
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
  selectedEducation.value = null
  isFormModalOpen.value = true
}

const openEditModal = (education) => {
  selectedEducation.value = { ...education }
  isFormModalOpen.value = true
}

const onFormSuccess = () => {
  const isEditing = Boolean(selectedEducation.value)
  isFormModalOpen.value = false
  loadData()
  showToast({
    type: 'success',
    title: 'Berhasil',
    message: isEditing ? 'Data pendidikan berhasil diperbarui.' : 'Data pendidikan berhasil ditambahkan.',
  })
}

const confirmDelete = (education) => {
  educationToDelete.value = education
  isDeleteModalOpen.value = true
}

const handleDelete = async () => {
  if (submitting.value || !educationToDelete.value) return

  try {
    await deleteEducation(educationToDelete.value.id)
    isDeleteModalOpen.value = false
    await loadData()
    showToast({ type: 'success', title: 'Berhasil', message: 'Data pendidikan berhasil diarsipkan.' })
  } catch (err) {
    showToast({
      type: 'error',
      title: 'Gagal Mengarsipkan',
      message: err.response?.data?.message || 'Data pendidikan gagal diarsipkan.',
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
      title="Pendidikan"
      subtitle="Kelola data dasar tingkat pendidikan."
      :breadcrumbs="[
        { label: 'Dashboard', active: false },
        { label: 'Data Dasar', active: false },
        { label: 'Pendidikan', active: true },
      ]"
    >
      <template #actions>
        <button type="button" class="btn-primary" @click="openAddModal">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="5" x2="12" y2="19" />
            <line x1="5" y1="12" x2="19" y2="12" />
          </svg>
          Tambah Pendidikan
        </button>
      </template>
    </MasterDataPageHeader>

    <div class="page-content">
      <div class="filters-container">
        <MasterDataSearchInput
          v-model="searchQuery"
          placeholder="Cari tingkat pendidikan..."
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
          v-if="!loading && educations.length === 0"
          :is-search="Boolean(appliedSearch)"
          title="Belum ada pendidikan"
          message="Tambahkan tingkat pendidikan pertama untuk mengisi daftar ini."
          search-message="Tidak ada tingkat pendidikan yang cocok dengan pencarian."
        >
          <template #action>
            <button v-if="appliedSearch" type="button" class="btn-outline" @click="resetSearch">
              Atur Ulang Filter
            </button>
            <button v-else type="button" class="btn-primary" @click="openAddModal">
              Tambah Pendidikan
            </button>
          </template>
        </MasterDataEmptyState>

        <template v-else>
          <div class="table-wrapper">
            <div class="table-container">
              <table class="data-table" aria-label="Daftar pendidikan" :aria-busy="loading">
                <thead>
                  <tr>
                    <th class="col-no">No</th>
                    <th class="col-name">Pendidikan</th>
                    <th class="col-actions text-center">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <MasterDataSkeletonRow v-if="loading" :columns="3" :rows="5" />

                  <template v-else>
                    <tr v-for="(item, index) in educations" :key="item.id">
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
            :item-count="educations.length"
            @page-change="handlePageChange"
          />
        </template>
      </template>
    </div>

    <EducationFormModal
      :is-open="isFormModalOpen"
      :education="selectedEducation"
      @close="isFormModalOpen = false"
      @success="onFormSuccess"
    />

    <MasterDataDeleteDialog
      :is-open="isDeleteModalOpen"
      title="Arsipkan Pendidikan?"
      :item-name="educationToDelete?.name || ''"
      confirm-text="Ya, Arsipkan"
      warning-message="Data yang diarsipkan akan disembunyikan dari daftar."
      :is-submitting="submitting"
      @close="!submitting && (isDeleteModalOpen = false)"
      @confirm="handleDelete"
    />
  </div>
</template>
