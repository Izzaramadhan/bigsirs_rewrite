<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRegionReference } from '@/composables/useRegionReference'
import { useRegionOptions } from '@/composables/useRegionOptions'
import RegionReferenceFormModal from './RegionReferenceFormModal.vue'
import AppToast from '@/components/common/AppToast.vue'
import MasterDataPageHeader from '@/components/master-data/shared/MasterDataPageHeader.vue'
import MasterDataPagination from '@/components/master-data/shared/MasterDataPagination.vue'
import MasterDataEmptyState from '@/components/master-data/shared/MasterDataEmptyState.vue'
import MasterDataErrorState from '@/components/master-data/shared/MasterDataErrorState.vue'
import MasterDataDeleteDialog from '@/components/master-data/shared/MasterDataDeleteDialog.vue'
import MasterDataSearchInput from '@/components/master-data/shared/MasterDataSearchInput.vue'
import MasterDataActionButtons from '@/components/master-data/shared/MasterDataActionButtons.vue'
import MasterDataSkeletonRow from '@/components/master-data/shared/MasterDataSkeletonRow.vue'

const props = defineProps({
  title: { type: String, required: true },
  subtitle: { type: String, required: true },
  resource: { type: String, required: true },
  parentLabel: { type: String, required: true },
  parentKey: { type: String, required: true },
  loadOptions: { type: Function, required: true },
  parentGroup: { type: Object, default: null },
})

const label = props.title.toLowerCase()
const sentenceLabel = label[0].toUpperCase() + label.slice(1)
const parentField = props.parentKey + '_id'
const parentName = props.parentKey + '_name'
const groupField = props.parentGroup && props.parentGroup.key + '_id'
const groupName = props.parentGroup && props.parentGroup.key + '_name'
const { items, meta, loading, error, submitting, fetchItems, saveItem, archiveItem } = useRegionReference(props.resource, label)

const searchQuery = ref('')
const appliedSearch = ref('')
const parentFilter = ref('')
const groupFilter = ref('')
const currentPage = ref(1)
const hasFilters = computed(() => Boolean(appliedSearch.value || parentFilter.value || groupFilter.value))
const recordsAreEmpty = computed(() => !loading.value && !error.value && !items.value.length)

const {
  options: parentOptions, loading: loadingParents, error: parentError, load: loadParents, reset: resetParents,
} = useRegionOptions(props.loadOptions, props.parentLabel)
const {
  options: groupOptions, loading: loadingGroups, error: groupError, load: loadGroups,
} = useRegionOptions(() => props.parentGroup.loadOptions(), props.parentGroup?.label ?? '')
const selectedRecord = ref(null)
const formOpen = ref(false)
const archiveOpen = ref(false)
const formErrors = ref({})
const submitError = ref('')
const toast = ref({ show: false })

function loadFilterParents() {
  if (!props.parentGroup) return loadParents()
  if (groupFilter.value) return loadParents(groupFilter.value)
}

async function loadData() {
  const loaded = await fetchItems({
    page: currentPage.value,
    per_page: 10,
    search: appliedSearch.value || undefined,
    [parentField]: parentFilter.value || undefined,
    ...(groupFilter.value ? { [groupField]: groupFilter.value } : {}),
  })

  if (loaded && currentPage.value > meta.value.last_page) {
    currentPage.value = meta.value.last_page
    return loadData()
  }
}

function applyFilters() {
  appliedSearch.value = searchQuery.value.trim()
  currentPage.value = 1
  loadData()
}

function resetFilters() {
  searchQuery.value = ''
  parentFilter.value = ''
  groupFilter.value = ''
  if (props.parentGroup) resetParents()
  applyFilters()
}

function changeGroupFilter() {
  parentFilter.value = ''
  resetParents()
  loadFilterParents()
  applyFilters()
}

watch(searchQuery, (value, _previous, onCleanup) => {
  if (value.trim() === appliedSearch.value) return
  const timeout = setTimeout(() => {
    if (value.trim() !== appliedSearch.value) applyFilters()
  }, 300)
  onCleanup(() => clearTimeout(timeout))
})

function changePage(page) {
  currentPage.value = page
  loadData()
}

function openForm(record = null) {
  selectedRecord.value = record
  formErrors.value = {}
  submitError.value = ''
  formOpen.value = true
}

function openArchive(record) {
  selectedRecord.value = record
  archiveOpen.value = true
}

function showToast(type, title, message) {
  toast.value = { show: true, type, title, message }
}

async function submitItem(payload) {
  if (submitting.value) return

  formErrors.value = {}
  submitError.value = ''
  const id = selectedRecord.value?.id ?? null

  try {
    await saveItem(payload, id)
    formOpen.value = false
    showToast('success', 'Berhasil', sentenceLabel + (id === null ? ' ditambahkan.' : ' diperbarui.'))
    loadData()
  } catch (err) {
    const response = err.response?.data
    if (response?.errors) {
      formErrors.value = response.errors
    } else {
      submitError.value = response?.message || 'Data ' + label + ' gagal disimpan.'
    }
  }
}

async function confirmArchive() {
  if (submitting.value || !selectedRecord.value) return

  try {
    await archiveItem(selectedRecord.value.id)
    showToast('success', 'Berhasil', sentenceLabel + ' diarsipkan.')
    loadData()
  } catch (err) {
    showToast('error', 'Gagal Mengarsipkan', err.response?.data?.message || sentenceLabel + ' gagal diarsipkan.')
  } finally {
    archiveOpen.value = false
  }
}

onMounted(() => {
  loadData()
  if (props.parentGroup) {
    loadGroups()
  } else {
    loadFilterParents()
  }
})
</script>

<template>
  <div class="page-container">
    <AppToast v-bind="toast" @close="toast.show = false" />

    <MasterDataPageHeader
      :title="title"
      :subtitle="subtitle"
      :breadcrumbs="[
        { label: 'Dashboard', active: false },
        { label: 'Master Data', active: false },
        { label: 'Data Dasar', active: false },
        { label: title, active: true },
      ]"
    >
      <template v-if="!recordsAreEmpty || hasFilters" #actions>
        <button type="button" class="btn-primary" @click="openForm()">Tambah {{ title }}</button>
      </template>
    </MasterDataPageHeader>

    <div class="page-content">
      <div class="filters-container region-filters">
        <MasterDataSearchInput v-model="searchQuery" :placeholder="'Cari kode atau nama ' + label + '...'" />
        <div class="filter-actions">
          <select
            v-if="parentGroup"
            v-model="groupFilter"
            class="form-select region-parent-filter"
            :aria-label="'Filter ' + parentGroup.label.toLowerCase()"
            :disabled="loadingGroups"
            @change="changeGroupFilter"
          >
            <option value="">Semua {{ parentGroup.label }}</option>
            <option v-for="option in groupOptions" :key="option.id" :value="option.id">{{ option.name }}</option>
          </select>
          <select
            v-model="parentFilter"
            class="form-select region-parent-filter"
            :aria-label="'Filter ' + parentLabel.toLowerCase()"
            :disabled="loadingParents || Boolean(parentGroup && !groupFilter)"
            @change="applyFilters"
          >
            <option value="">Semua {{ parentLabel }}</option>
            <option v-for="option in parentOptions" :key="option.id" :value="option.id">{{ option.name }}</option>
          </select>
          <button type="button" class="btn-outline" :disabled="loading" @click="loadData">Muat Ulang</button>
        </div>
        <div v-if="parentGroup && (groupError || parentError)" class="filter-error" role="alert">
          {{ groupError || parentError }}
          <button type="button" class="btn-outline" @click="groupError ? loadGroups() : loadFilterParents()">
            Coba Lagi
          </button>
        </div>
      </div>

      <MasterDataErrorState v-if="error" :error="error" @retry="loadData" />

      <MasterDataEmptyState
        v-else-if="recordsAreEmpty"
        :is-search="hasFilters"
        :title="'Belum ada ' + label"
        :message="'Tambahkan ' + label + ' pertama untuk mengisi daftar ini.'"
        :search-message="'Tidak ada ' + label + ' yang cocok dengan pencarian atau filter.'"
      >
        <template #action>
          <button v-if="hasFilters" type="button" class="btn-outline" @click="resetFilters">Atur Ulang Filter</button>
          <button v-else type="button" class="btn-primary" @click="openForm()">Tambah {{ title }}</button>
        </template>
      </MasterDataEmptyState>

      <template v-else>
        <div class="table-wrapper">
          <div class="table-container">
            <table class="data-table" :aria-label="'Daftar ' + label" :aria-busy="loading">
              <thead>
                <tr>
                  <th scope="col" class="col-no">No</th>
                  <th scope="col">Kode</th>
                  <th scope="col">{{ title }}</th>
                  <th scope="col">{{ parentLabel }}</th>
                  <th v-if="parentGroup" scope="col">{{ parentGroup.label }}</th>
                  <th scope="col" class="col-actions text-center">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <MasterDataSkeletonRow v-if="loading" :columns="parentGroup ? 6 : 5" :rows="5" />
                <template v-else>
                  <tr v-for="(item, index) in items" :key="item.id">
                    <td class="col-no text-muted">{{ (meta?.from ?? 1) + index }}</td>
                    <td>{{ item.code || '—' }}</td>
                    <td class="font-medium text-navy">{{ item.name }}</td>
                    <td>{{ item[parentName] || (parentLabel + ' ' + item[parentField]) }}</td>
                    <td v-if="parentGroup">{{ item[groupName] || '—' }}</td>
                    <td class="actions-cell">
                      <MasterDataActionButtons @edit="openForm(item)" @delete="openArchive(item)" />
                    </td>
                  </tr>
                </template>
              </tbody>
            </table>
          </div>
        </div>

        <MasterDataPagination
          v-if="meta"
          :pagination="meta"
          :loading="loading"
          :item-count="items.length"
          @page-change="changePage"
        />
      </template>
    </div>

    <RegionReferenceFormModal
      :is-open="formOpen"
      :title="title"
      :record="selectedRecord"
      :parent-label="parentLabel"
      :parent-key="parentKey"
      :parent-options="parentOptions"
      :loading-parents="loadingParents"
      :parent-error="parentError"
      :parent-group="parentGroup"
      :group-options="groupOptions"
      :loading-groups="loadingGroups"
      :group-error="groupError"
      :load-options="loadOptions"
      :submitting="submitting"
      :errors="formErrors"
      :submit-error="submitError"
      @close="formOpen = false"
      @submit="submitItem"
      @retry-parents="loadFilterParents"
      @retry-groups="loadGroups"
    />

    <MasterDataDeleteDialog
      :is-open="archiveOpen"
      :title="'Arsipkan ' + title + '?'"
      :item-name="selectedRecord?.name ?? ''"
      :confirm-message="'Arsipkan ' + (selectedRecord?.name ?? '') + '?'"
      confirm-text="Ya, Arsipkan"
      warning-message="Data yang diarsipkan akan disembunyikan dari daftar."
      :is-submitting="submitting"
      @close="!submitting && (archiveOpen = false)"
      @confirm="confirmArchive"
    />
  </div>
</template>

<style scoped>
.region-filters,
.filter-actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.75rem;
}

.region-parent-filter {
  width: auto;
  min-width: 12rem;
}

.filter-error {
  flex-basis: 100%;
  color: var(--color-danger);
}

.data-table {
  min-width: 34rem;
}
</style>
