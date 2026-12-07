<script setup>
import { computed, onMounted, ref } from 'vue'
import { CircleAlert, Inbox, Plus, SearchX } from 'lucide-vue-next'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseConfirmDialog from '@/components/ui/BaseConfirmDialog.vue'
import BaseEmptyState from '@/components/ui/BaseEmptyState.vue'
import BasePageHeader from '@/components/ui/BasePageHeader.vue'
import BasePagination from '@/components/ui/BasePagination.vue'
import BedFilters from '@/components/master-data/beds/BedFilters.vue'
import BedFormModal from '@/components/master-data/beds/BedFormModal.vue'
import BedTable from '@/components/master-data/beds/BedTable.vue'
import { formatBedRoom } from '@/components/master-data/beds/bed.helpers'
import { useBeds } from '@/composables/useBeds'
import { useToast } from '@/composables/core/useToast'
import { bedsService } from '@/services/master-data/beds.service'

const {
  items,
  meta,
  filters,
  loading,
  loadError,
  saving,
  fetchItems,
  setPage,
  setFilters,
  create,
  update,
  remove,
} = useBeds()
const toast = useToast()

// ── Form tambah / edit ────────────────────────────────────────────────
const formOpen = ref(false)
const editingBed = ref(null)
const formErrors = ref({})
const detailLoading = ref(false)
const detailError = ref('')
let latestEditRequest = 0

const hasFilters = computed(() => Boolean(filters.search) || Boolean(filters.room_id))

async function openForm(bed = null) {
  const requestId = ++latestEditRequest
  editingBed.value = bed ? { ...bed } : null
  formErrors.value = {}
  detailError.value = ''
  detailLoading.value = false
  formOpen.value = true

  if (!bed || typeof bedsService.get !== 'function') return

  detailLoading.value = true
  try {
    const response = await bedsService.get(bed.id)
    if (requestId !== latestEditRequest || !formOpen.value) return
    const detail = response?.data ?? response
    if (detail && detail.id !== undefined) {
      editingBed.value = detail
    }
  } catch (err) {
    if (requestId !== latestEditRequest || !formOpen.value) return
    detailError.value =
      err.response?.data?.message || 'Gagal memuat detail bed. Silakan tutup dan coba lagi.'
  } finally {
    if (requestId === latestEditRequest) {
      detailLoading.value = false
    }
  }
}

function closeForm() {
  if (saving.value) return
  latestEditRequest += 1
  formOpen.value = false
  detailLoading.value = false
  detailError.value = ''
  editingBed.value = null
  formErrors.value = {}
}

async function handleSubmit(payload) {
  const isEdit = Boolean(editingBed.value)
  const result = isEdit ? await update(editingBed.value.id, payload) : await create(payload)

  if (!result.ok) {
    formErrors.value = result.error.fieldErrors
    toast.error(result.error.message)
    return
  }

  closeForm()
  toast.success(isEdit ? 'Data bed berhasil diperbarui.' : 'Data bed berhasil ditambahkan.')
}

// ── Hapus ─────────────────────────────────────────────────────────────
const deletingBed = ref(null)

const deleteMessage = computed(() =>
  deletingBed.value
    ? `Apakah Anda yakin ingin menghapus “${deletingBed.value.name}” dari “${formatBedRoom(deletingBed.value)}”?`
    : '',
)

async function handleDelete() {
  const result = await remove(deletingBed.value.id)
  deletingBed.value = null

  if (result.ok) toast.success('Data bed berhasil dihapus.')
  else toast.error(result.error.message)
}

onMounted(fetchItems)
</script>

<template>
  <div class="flex flex-col gap-6">
    <BasePageHeader
      title="Data Bed"
      description="Kelola data tempat tidur berdasarkan kamar, bangsal, dan kelas perawatan rumah sakit."
      :breadcrumbs="['Dashboard', 'Master Data', 'Data Bed']"
    >
      <template #actions>
        <BaseButton @click="openForm()">
          <template #icon><Plus class="size-4" aria-hidden="true" /></template>
          Tambah Bed
        </BaseButton>
      </template>
    </BasePageHeader>

    <BedFilters
      :search="filters.search"
      :room-id="filters.room_id"
      :loading="loading"
      @update:search="setFilters({ search: $event })"
      @update:room-id="setFilters({ room_id: $event })"
      @refresh="fetchItems"
    />

    <div v-if="loadError" class="rounded-xl border border-line bg-surface">
      <BaseEmptyState
        :icon="CircleAlert"
        tone="danger"
        title="Data bed gagal dimuat"
        :description="loadError"
      >
        <template #action>
          <BaseButton variant="secondary" @click="fetchItems">Coba lagi</BaseButton>
        </template>
      </BaseEmptyState>
    </div>

    <template v-else>
      <BedTable
        :items="items"
        :loading="loading"
        :offset="(meta.page - 1) * meta.perPage"
        @edit="openForm"
        @delete="deletingBed = $event"
      >
        <template #empty>
          <BaseEmptyState
            v-if="hasFilters"
            :icon="SearchX"
            title="Bed tidak ditemukan"
            :description="
              filters.search
                ? `Tidak ada bed yang cocok dengan “${filters.search}”.`
                : 'Tidak ada bed pada kamar yang dipilih.'
            "
          />
          <BaseEmptyState
            v-else
            :icon="Inbox"
            title="Belum ada data bed"
            description="Tambahkan bed pertama untuk mulai mengelola tempat tidur."
          >
            <template #action>
              <BaseButton @click="openForm()">Tambah Bed</BaseButton>
            </template>
          </BaseEmptyState>
        </template>
      </BedTable>

      <BasePagination
        :page="meta.page"
        :last-page="meta.lastPage"
        :total="meta.total"
        :from="meta.from"
        :to="meta.to"
        :disabled="loading"
        @change="setPage"
      />
    </template>

    <BedFormModal
      :open="formOpen"
      :bed="editingBed"
      :saving="saving"
      :detail-loading="detailLoading"
      :detail-error="detailError"
      :server-errors="formErrors"
      @close="closeForm"
      @submit="handleSubmit"
    />

    <BaseConfirmDialog
      :open="Boolean(deletingBed)"
      title="Hapus Bed"
      :message="deleteMessage"
      confirm-text="Hapus"
      :loading="saving"
      @close="deletingBed = null"
      @confirm="handleDelete"
    />
  </div>
</template>
