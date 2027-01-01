<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import {
  ArrowDown,
  ArrowUp,
  ArrowUpDown,
  ChevronDown,
  FileText,
  Inbox,
  MoreVertical,
  PackageCheck,
  RotateCcw,
  SearchX,
  Stethoscope,
  Volume2,
} from 'lucide-vue-next'
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseEmptyState from '@/components/ui/BaseEmptyState.vue'
import BasePagination from '@/components/ui/BasePagination.vue'
import { fieldControlClass } from '@/components/ui/fieldControlClass'
import {
  formatBirthDateDMY,
  formatIndonesianDateShort,
  formatTimeHMS,
  getPharmacyBadgeClass,
  getPharmacyRowActions,
  getPharmacyStatusTone,
  PHARMACY_PER_PAGE_OPTIONS,
} from '@/composables/pharmacy/pharmacy.helpers'
import PharmacyFiltersBar from './PharmacyFiltersBar.vue'

const props = defineProps({
  panelTitle: {
    type: String,
    required: true,
  },
  orders: {
    type: Array,
    required: true,
  },
  meta: {
    type: Object,
    required: true,
  },
  filters: {
    type: Object,
    required: true,
  },
  clinics: {
    type: Array,
    default: () => [],
  },
  dateRangeError: {
    type: String,
    default: '',
  },
  hasSearchCriteria: {
    type: Boolean,
    default: false,
  },
  isTodayPeriod: {
    type: Boolean,
    default: true,
  },
  showSimulationBadge: {
    type: Boolean,
    default: false,
  },
  sortKey: {
    type: String,
    default: 'orderAt',
  },
  sortDirection: {
    type: String,
    default: 'desc',
  },
  loading: {
    type: Boolean,
    default: false,
  },
  error: {
    type: String,
    default: '',
  },
})

const emit = defineEmits([
  'update-filter',
  'update:perPage',
  'page-change',
  'sort',
  'search',
  'reset',
  'retry',
  'select-action',
])

// Satu sumber definisi lebar kolom (<colgroup>) agar header dan isi tabel tetap konsisten.
// Total lebar kolom tetap = 872px (sm+), menyisakan minimal ~176px+ (hingga 738px di 1920px) untuk Nama.
const TABLE_COLUMNS = [
  { key: 'no', label: 'No', align: 'text-center', colClass: 'w-10', thClass: 'px-1.5' },
  { key: 'queueNumber', label: 'No Antrian', sortable: true, colClass: 'w-20', thClass: 'px-2' },
  { key: 'admissionAt', label: 'Waktu Admisi', sortable: true, colClass: 'w-24', thClass: 'px-2' },
  { key: 'orderAt', label: 'Waktu Order', sortable: true, colClass: 'w-24', thClass: 'px-2' },
  { key: 'patientName', label: 'Nama', sortable: true, colClass: 'w-auto', thClass: 'px-2.5' },
  { key: 'clinic', label: 'Klinik', sortable: true, colClass: 'w-24', thClass: 'px-2' },
  { key: 'doctor', label: 'Dokter Pengirim', sortable: true, colClass: 'w-27', thClass: 'px-2' },
  {
    key: 'dispensingStatus',
    label: 'Penyerahan Obat',
    sortable: true,
    colClass: 'w-24',
    thClass: 'px-2',
  },
  {
    key: 'prescriptionStatus',
    label: 'Status',
    sortable: true,
    colClass: 'w-36',
    thClass: 'px-2 whitespace-nowrap',
  },
  {
    key: 'actions',
    label: 'Aksi',
    align: 'text-center',
    colClass: 'w-16 sm:w-29',
    thClass: 'sticky right-0 z-20 border-l border-line bg-canvas px-2 whitespace-nowrap',
  },
]

const sortIcon = (key) => {
  if (props.sortKey !== key) return ArrowUpDown
  return props.sortDirection === 'desc' ? ArrowDown : ArrowUp
}

const sortState = (key) => {
  if (props.sortKey !== key) return undefined
  return props.sortDirection === 'desc' ? 'descending' : 'ascending'
}

// Teleported action dropdown menu with viewport-safe positioning and focus restoration
const activeMenuOrderId = ref(null)
const menuCoords = ref({ top: '0px', left: '0px' })
const menuRef = ref(null)
const triggerRefs = new Map()

const activeMenuOrder = computed(() =>
  activeMenuOrderId.value
    ? props.orders.find((row) => row.id === activeMenuOrderId.value) ?? null
    : null,
)

const activeMenuActions = computed(() => getPharmacyRowActions(activeMenuOrder.value))

const ACTION_ICONS = {
  examine: { icon: Stethoscope, class: 'text-primary' },
  detail: { icon: FileText, class: 'text-primary' },
  call_queue: { icon: Volume2, class: 'text-primary' },
  dispense: { icon: PackageCheck, class: 'text-success' },
  cancel_complete: { icon: RotateCcw, class: 'text-danger' },
}

function setTriggerRef(orderId, el) {
  if (el) {
    const domEl = el.$el || el
    triggerRefs.set(orderId, domEl)
  } else {
    triggerRefs.delete(orderId)
  }
}

function getTriggerEl(orderId) {
  return triggerRefs.get(orderId) || null
}

function closeMenu({ restoreFocus = false } = {}) {
  const closingId = activeMenuOrderId.value
  activeMenuOrderId.value = null
  if (restoreFocus && closingId) {
    nextTick(() => {
      getTriggerEl(closingId)?.focus()
    })
  }
}

function computeMenuCoords(triggerEl, menuSize = {}) {
  const rect = triggerEl?.getBoundingClientRect?.()
  if (!rect) return { top: '0px', left: '0px' }

  const menuWidth = menuSize.width > 0 ? menuSize.width : 216
  const menuHeight = menuSize.height > 0 ? menuSize.height : 188
  const viewportWidth = window.innerWidth || 1280
  const viewportHeight = window.innerHeight || 768

  let left = rect.right - menuWidth
  if (left < 12) left = 12
  if (left + menuWidth > viewportWidth - 12) {
    left = Math.max(12, viewportWidth - menuWidth - 12)
  }

  let top = rect.bottom + 6
  if (top + menuHeight > viewportHeight - 12) {
    top = Math.max(12, rect.top - menuHeight - 6)
  }

  return {
    top: `${Math.round(top)}px`,
    left: `${Math.round(left)}px`,
  }
}

function toggleMenu(event, row) {
  if (activeMenuOrderId.value === row.id) {
    closeMenu()
    return
  }

  const triggerEl = event.currentTarget
  const actions = getPharmacyRowActions(row)
  activeMenuOrderId.value = row.id
  menuCoords.value = computeMenuCoords(triggerEl, {
    width: 216,
    height: actions.length <= 3 ? 148 : 188,
  })

  nextTick(() => {
    const renderedRect = menuRef.value?.getBoundingClientRect?.()
    if (renderedRect && (renderedRect.width > 0 || renderedRect.height > 0)) {
      menuCoords.value = computeMenuCoords(triggerEl, {
        width: renderedRect.width,
        height: renderedRect.height,
      })
    }
    const firstItem = menuRef.value?.querySelector('[role="menuitem"]')
    firstItem?.focus()
  })
}

function handleSelectMenuAction(actionType) {
  const targetOrder = activeMenuOrder.value
  if (!targetOrder) return
  const triggerEl = getTriggerEl(targetOrder.id)
  closeMenu({ restoreFocus: false })
  emit('select-action', { actionType, order: targetOrder, triggerEl })
}

function handleMenuKeydown(event) {
  if (event.key === 'Escape') {
    event.preventDefault()
    event.stopPropagation()
    closeMenu({ restoreFocus: true })
    return
  }

  const items = Array.from(menuRef.value?.querySelectorAll('[role="menuitem"]') || [])
  if (!items.length) return

  const currentIndex = items.indexOf(document.activeElement)
  if (event.key === 'ArrowDown') {
    event.preventDefault()
    items[(currentIndex + 1) % items.length]?.focus()
  } else if (event.key === 'ArrowUp') {
    event.preventDefault()
    items[(currentIndex - 1 + items.length) % items.length]?.focus()
  } else if (event.key === 'Home') {
    event.preventDefault()
    items[0]?.focus()
  } else if (event.key === 'End') {
    event.preventDefault()
    items[items.length - 1]?.focus()
  }
}

function handleDocumentClick(event) {
  if (!activeMenuOrder.value) return
  const target = event.target
  if (target?.closest?.('.pharmacy-action-menu-portal') || target?.closest?.('.btn-pharmacy-actions')) {
    return
  }
  closeMenu({ restoreFocus: false })
}

function handleViewportChange() {
  if (activeMenuOrder.value) {
    closeMenu({ restoreFocus: false })
  }
}

function handleWindowKeydown(event) {
  if (event.key === 'Escape' && activeMenuOrder.value) {
    event.preventDefault()
    closeMenu({ restoreFocus: true })
  }
}

onMounted(() => {
  document.addEventListener('click', handleDocumentClick)
  document.addEventListener('keydown', handleWindowKeydown)
  window.addEventListener('resize', handleViewportChange)
  window.addEventListener('scroll', handleViewportChange, true)
})

onBeforeUnmount(() => {
  document.removeEventListener('click', handleDocumentClick)
  document.removeEventListener('keydown', handleWindowKeydown)
  window.removeEventListener('resize', handleViewportChange)
  window.removeEventListener('scroll', handleViewportChange, true)
})

const listSectionRef = ref(null)

function focusListArea() {
  const target = listSectionRef.value?.querySelector('#pharmacy-search-input') || listSectionRef.value
  target?.focus?.()
}

defineExpose({ focusListArea })

const emptyStateConfig = computed(() => {
  if (props.hasSearchCriteria) {
    return {
      icon: SearchX,
      title: 'Hasil pencarian resep tidak ditemukan.',
      description: 'Ubah kata kunci NIK/No. RM/nama, status resep, atau klinik lalu klik Cari Data Pasien.',
    }
  }
  return {
    icon: Inbox,
    title: 'Belum ada resep pada periode tersebut.',
    description: props.isTodayPeriod
      ? 'Belum ada antrean resep untuk tanggal admisi hari ini.'
      : 'Tidak ada data antrean resep pada rentang tanggal admisi yang dipilih.',
  }
})
</script>

<template>
  <section ref="listSectionRef" tabindex="-1" class="min-w-0 rounded-xl border border-line bg-surface outline-none">
    <header class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2.5 border-b border-line px-4 py-3 sm:px-5">
      <div class="flex min-w-0 flex-wrap items-center gap-2.5">
        <h2 class="m-0 text-base font-bold text-fg">{{ panelTitle }}</h2>
        <span
          v-if="showSimulationBadge"
          class="inline-flex items-center rounded-full border border-line bg-canvas px-2.5 py-0.5 text-xs font-medium text-fg-muted"
        >
          Data simulasi
        </span>
      </div>

      <label for="pharmacy-records-perpage" class="flex shrink-0 items-center gap-2 text-sm text-fg-muted">
        <span class="w-24">
          <select
            id="pharmacy-records-perpage"
            :value="meta.perPage"
            aria-label="Jumlah data per halaman"
            :disabled="loading"
            :class="[fieldControlClass(), 'h-10 min-w-24']"
            @change="emit('update:perPage', Number($event.target.value))"
          >
            <option v-for="opt in PHARMACY_PER_PAGE_OPTIONS" :key="opt" :value="opt">
              {{ opt }}
            </option>
          </select>
        </span>
        <span class="whitespace-nowrap">per halaman</span>
      </label>
    </header>

    <PharmacyFiltersBar
      :filters="filters"
      :clinics="clinics"
      :date-range-error="dateRangeError"
      :loading="loading"
      @update-filter="emit('update-filter', $event)"
      @search="emit('search')"
      @reset="emit('reset')"
    />

    <div v-if="error" class="px-4 py-4 sm:px-5">
      <BaseAlert tone="danger">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <span>{{ error }}</span>
          <BaseButton size="sm" variant="secondary" @click="emit('retry')">
            Coba Lagi
          </BaseButton>
        </div>
      </BaseAlert>
    </div>

    <div
      v-else-if="loading || orders.length > 0"
      class="overflow-x-auto focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary"
      role="region"
      aria-label="Daftar antrean resep pasien farmasi"
      tabindex="0"
    >
      <table class="w-full min-w-[65.5rem] table-fixed border-separate border-spacing-0 text-sm">
        <caption class="sr-only">
          Tabel {{ panelTitle }} Farmasi Pasien
        </caption>
        <colgroup>
          <col v-for="col in TABLE_COLUMNS" :key="col.key" :class="col.colClass" />
        </colgroup>
        <thead class="bg-canvas">
          <tr>
            <th
              v-for="col in TABLE_COLUMNS"
              :key="col.key"
              scope="col"
              :aria-sort="sortState(col.key)"
              class="border-b border-line py-2.5 text-xs leading-tight font-semibold text-fg-muted"
              :class="[col.align || 'text-left', col.thClass]"
            >
              <button
                v-if="col.sortable"
                type="button"
                class="inline-flex cursor-pointer items-center gap-1 rounded border-0 bg-transparent p-0 text-left font-sans text-xs leading-tight font-semibold text-fg-muted hover:text-primary-strong focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                @click="emit('sort', col.key)"
              >
                <span>{{ col.label }}</span>
                <component :is="sortIcon(col.key)" class="size-3.5 shrink-0" aria-hidden="true" />
              </button>
              <span v-else>{{ col.label }}</span>
            </th>
          </tr>
        </thead>

        <tbody :aria-busy="loading || undefined">
          <template v-if="loading">
            <tr v-for="n in 5" :key="`pharmacy-skeleton-${n}`">
              <td v-for="col in TABLE_COLUMNS" :key="col.key" class="border-b border-line px-2 py-3">
                <div class="h-4 animate-pulse rounded bg-line" />
              </td>
            </tr>
          </template>

          <template v-else>
            <tr
              v-for="(row, index) in orders"
              :key="row.id"
              class="group transition-colors hover:bg-canvas"
              :class="{ 'bg-canvas': activeMenuOrder?.id === row.id }"
            >
              <td class="border-b border-line px-1.5 py-2.5 text-center align-top text-xs text-fg-muted tabular-nums">
                {{ (meta.page - 1) * meta.perPage + index + 1 }}
              </td>

              <td class="border-b border-line px-2 py-2.5 align-top font-mono text-sm font-bold text-primary tabular-nums">
                {{ row.queueNumber ? row.queueNumber : '—' }}
              </td>

              <td class="border-b border-line px-2 py-2.5 align-top whitespace-nowrap">
                <div class="text-xs leading-tight font-medium text-fg">
                  {{ formatIndonesianDateShort(row.admissionDate) }}
                </div>
                <div class="mt-0.5 font-mono text-xs leading-tight text-fg-muted tabular-nums">
                  {{ formatTimeHMS(row.admissionTime) }}
                </div>
              </td>

              <td class="border-b border-line px-2 py-2.5 align-top whitespace-nowrap">
                <div class="text-xs leading-tight font-medium text-fg">
                  {{ formatIndonesianDateShort(row.orderDate) }}
                </div>
                <div class="mt-0.5 font-mono text-xs leading-tight text-fg-muted tabular-nums">
                  {{ formatTimeHMS(row.orderTime) }}
                </div>
              </td>

              <td class="border-b border-line px-2.5 py-2.5 align-top">
                <div class="font-semibold leading-snug text-fg wrap-break-word">{{ row.patientName }}</div>
                <div class="mt-0.5 flex flex-wrap items-baseline gap-x-1.5 text-xs leading-snug text-fg-muted">
                  <span class="whitespace-nowrap">
                    No. RM {{ row.medicalRecordNumber || '—' }}<span aria-hidden="true" class="ml-1.5">·</span>
                  </span>
                  <span class="whitespace-nowrap">
                    {{ row.gender || '—' }} · {{ formatBirthDateDMY(row.birthDate) }}
                  </span>
                </div>
                <div class="mt-0.5 text-xs leading-snug text-fg-muted wrap-break-word">
                  {{ row.guarantor || '—' }}
                </div>
              </td>

              <td class="border-b border-line px-2 py-2.5 align-top text-xs leading-snug text-fg wrap-break-word">
                {{ row.clinic || '—' }}
              </td>

              <td class="border-b border-line px-2 py-2.5 align-top text-xs leading-snug text-fg wrap-break-word">
                {{ row.doctor || '—' }}
              </td>

              <td class="border-b border-line px-2 py-2.5 align-top text-xs leading-snug font-medium text-fg wrap-break-word">
                {{ row.dispensingStatus || 'Belum diserahkan' }}
              </td>

              <td class="border-b border-line px-2 py-2.5 align-top whitespace-nowrap">
                <span
                  class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
                  :class="getPharmacyBadgeClass(getPharmacyStatusTone(row.prescriptionStatus))"
                >
                  {{ row.prescriptionStatus }}
                </span>
              </td>

              <td
                class="sticky right-0 z-10 border-b border-l border-line px-2 py-2.5 text-center align-top transition-colors group-hover:bg-canvas"
                :class="activeMenuOrder?.id === row.id ? 'bg-canvas' : 'bg-surface'"
              >
                <BaseButton
                  :ref="(el) => setTriggerRef(row.id, el)"
                  size="sm"
                  variant="secondary"
                  class="btn-pharmacy-actions"
                  :title="`Aksi resep ${row.id}`"
                  :aria-label="`Aksi resep ${row.id} (${row.patientName})`"
                  aria-haspopup="menu"
                  :aria-expanded="activeMenuOrder?.id === row.id ? 'true' : 'false'"
                  @click.stop="toggleMenu($event, row)"
                >
                  <MoreVertical class="size-3.5 shrink-0" aria-hidden="true" />
                  <span class="hidden sm:inline">Aksi</span>
                  <ChevronDown class="hidden size-3 shrink-0 sm:inline" aria-hidden="true" />
                </BaseButton>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>

    <BaseEmptyState
      v-else
      :icon="emptyStateConfig.icon"
      :title="emptyStateConfig.title"
      :description="emptyStateConfig.description"
    >
      <template v-if="hasSearchCriteria || !isTodayPeriod" #action>
        <BaseButton size="sm" variant="secondary" class="btn-empty-reset-pharmacy" @click="emit('reset')">
          Reset Filter
        </BaseButton>
      </template>
    </BaseEmptyState>

    <div v-if="meta.total > 0 && !error" class="border-t border-line px-4 py-2.5 sm:px-5">
      <BasePagination
        :page="meta.page"
        :last-page="meta.lastPage"
        :total="meta.total"
        :from="meta.from"
        :to="meta.to"
        :disabled="loading"
        @change="emit('page-change', $event)"
      />
    </div>

    <Teleport to="body">
      <div
        v-if="activeMenuOrder"
        ref="menuRef"
        role="menu"
        :aria-label="`Menu aksi order ${activeMenuOrder.id}`"
        class="pharmacy-action-menu-portal fixed z-50 w-54 rounded-xl border border-line bg-surface p-1.5 shadow-lg"
        :style="menuCoords"
        @keydown="handleMenuKeydown"
      >
        <button
          v-for="action in activeMenuActions"
          :key="action.key"
          type="button"
          role="menuitem"
          :title="action.label"
          class="flex w-full cursor-pointer items-center gap-2.5 rounded-lg border-0 bg-transparent px-3 py-2 text-left text-xs font-medium text-fg transition-colors"
          :class="
            action.tone === 'danger'
              ? 'hover:bg-danger-subtle hover:text-danger-strong focus-visible:bg-danger-subtle focus-visible:outline-2 focus-visible:outline-danger'
              : 'hover:bg-canvas hover:text-primary-strong focus-visible:bg-canvas focus-visible:outline-2 focus-visible:outline-primary'
          "
          @click="handleSelectMenuAction(action.key)"
        >
          <component
            :is="ACTION_ICONS[action.key].icon"
            class="size-4 shrink-0"
            :class="ACTION_ICONS[action.key].class"
            aria-hidden="true"
          />
          <span>{{ action.label }}</span>
        </button>
      </div>
    </Teleport>
  </section>
</template>
