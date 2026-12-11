<script setup>
import { computed } from 'vue'
import { ArrowDown, ArrowUp, ArrowUpDown, Eye, FileText, SearchX, Volume2 } from 'lucide-vue-next'
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseEmptyState from '@/components/ui/BaseEmptyState.vue'
import BasePagination from '@/components/ui/BasePagination.vue'
import { fieldControlClass } from '@/components/ui/fieldControlClass'
import {
  BILLING_PER_PAGE_OPTIONS,
  formatBillingTimeWithSeconds,
  formatBillingDate,
  formatGuarantorShort,
  formatRupiah,
  getBillingBadgeClass,
  getBillingExamTone,
  getBillingPaymentTone,
  getBillingPharmacyTone,
} from '@/composables/billing/billing.helpers'
import BillingFiltersCard from './BillingFiltersCard.vue'

const props = defineProps({
  records: {
    type: Array,
    required: true,
  },
  meta: {
    type: Object,
    required: true,
  },
  search: {
    type: String,
    default: '',
  },
  filters: {
    type: Object,
    required: true,
  },
  polyclinics: {
    type: Array,
    default: () => [],
  },
  sortKey: {
    type: String,
    default: '',
  },
  sortDirection: {
    type: String,
    default: 'asc',
  },
  pageVerifiedSubtotal: {
    type: Number,
    default: 0,
  },
  pageRemainingBalance: {
    type: Number,
    default: 0,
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
  'update:search',
  'update-filter',
  'update:perPage',
  'page-change',
  'sort',
  'search',
  'reset',
  'retry',
  'open-bill',
  'preview-bill',
  'call-patient',
])

const TABLE_COLUMNS = [
  { key: 'no', label: 'No.', align: 'text-center', class: 'w-10' },
  { key: 'antrian', label: 'Antrean', sortable: true, class: 'w-18' },
  { key: 'waktu', label: 'Waktu', sortable: true, class: 'w-25' },
  { key: 'nama', label: 'Pasien', sortable: true },
  { key: 'klinik', label: 'Klinik', sortable: true, class: 'w-28' },
  { key: 'exam_status', label: 'Pemeriksaan', sortable: true, class: 'w-29' },
  { key: 'pharmacy_status', label: 'Farmasi', sortable: true, class: 'w-27' },
  { key: 'payment_status', label: 'Status Bayar', sortable: true, class: 'w-28' },
  {
    key: 'actions',
    label: 'Aksi',
    align: 'text-center',
    class: 'sticky right-0 z-10 w-34 border-l border-line bg-canvas',
  },
]

const hasActiveFilter = computed(
  () =>
    Boolean(String(props.search || '').trim()) ||
    Boolean(props.filters.customStartDate) ||
    Boolean(props.filters.customEndDate) ||
    props.filters.polyclinic !== 'Semua Poliklinik' ||
    props.filters.guarantor !== 'Semua Jenis Penjamin' ||
    props.filters.status !== 'Semua',
)

const sortIcon = (key) => {
  if (props.sortKey !== key) return ArrowUpDown
  return props.sortDirection === 'desc' ? ArrowDown : ArrowUp
}

const sortState = (key) => {
  if (props.sortKey !== key) return undefined
  return props.sortDirection === 'desc' ? 'descending' : 'ascending'
}
</script>

<template>
  <section class="billing-daily-card min-w-0 rounded-xl border border-line bg-surface">
    <header
      class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3 border-b border-line px-4 py-4 sm:px-5"
    >
      <div class="flex min-w-0 flex-col gap-1.5">
        <h2 class="m-0 text-base font-bold text-fg">Daftar Pasien Billing</h2>
        <p class="m-0 flex flex-wrap gap-x-3 gap-y-1 text-xs text-fg-muted">
          <span>Ringkasan halaman</span>
          <span
            >Terverifikasi
            <strong class="text-fg tabular-nums">{{
              formatRupiah(pageVerifiedSubtotal)
            }}</strong></span
          >
          <span
            >Sisa tagihan
            <strong class="text-fg tabular-nums">{{
              formatRupiah(pageRemainingBalance)
            }}</strong></span
          >
        </p>
      </div>

      <label
        for="billing-records-perpage"
        class="flex shrink-0 items-center gap-2 text-sm text-fg-muted"
      >
        <span class="w-20">
          <select
            id="billing-records-perpage"
            :value="meta.perPage"
            aria-label="Jumlah data billing per halaman"
            :disabled="loading"
            :class="fieldControlClass()"
            @change="emit('update:perPage', Number($event.target.value))"
          >
            <option v-for="opt in BILLING_PER_PAGE_OPTIONS" :key="opt" :value="opt">
              {{ opt }}
            </option>
          </select>
        </span>
        <span>per halaman</span>
      </label>
    </header>

    <BillingFiltersCard
      :search="search"
      :filters="filters"
      :polyclinics="polyclinics"
      :loading="loading"
      @update:search="emit('update:search', $event)"
      @update-filter="emit('update-filter', $event)"
      @search="emit('search')"
      @reset="emit('reset')"
    />

    <div v-if="error" class="px-4 py-4 sm:px-5">
      <BaseAlert tone="danger">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <span>{{ error }}</span>
          <BaseButton size="sm" variant="secondary" @click="emit('retry')">Coba Lagi</BaseButton>
        </div>
      </BaseAlert>
    </div>

    <div
      v-if="loading || records.length"
      class="overflow-x-auto focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary"
      role="region"
      aria-label="Daftar tagihan rawat jalan"
      tabindex="0"
    >
      <table class="w-full min-w-[60rem] table-fixed border-separate border-spacing-0 text-sm">
        <caption class="sr-only">
          Tabel Daftar Tagihan Billing Rawat Jalan
        </caption>
        <thead class="bg-canvas">
          <tr>
            <th
              v-for="col in TABLE_COLUMNS"
              :key="col.key"
              scope="col"
              :aria-sort="sortState(col.key)"
              class="border-b border-line px-2.5 py-3 text-xs font-semibold text-fg-muted"
              :class="[col.align || 'text-left', col.class]"
            >
              <button
                v-if="col.sortable"
                type="button"
                class="inline-flex cursor-pointer items-center gap-1 rounded border-0 bg-transparent p-0 text-left font-sans text-xs font-semibold text-fg-muted hover:text-primary-strong focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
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
            <tr v-for="n in 5" :key="`skeleton-${n}`">
              <td v-for="col in TABLE_COLUMNS" :key="col.key" class="px-2.5 py-3.5">
                <div class="h-4 animate-pulse rounded bg-line" />
              </td>
            </tr>
          </template>

          <template v-else>
            <tr
              v-for="(row, index) in records"
              :key="row.visit_id || row.id"
              class="group transition-colors hover:bg-canvas"
            >
              <td
                class="border-b border-line px-2.5 py-3 text-center text-xs text-fg-muted tabular-nums"
              >
                {{ (meta.page - 1) * meta.perPage + index + 1 }}
              </td>

              <td
                class="border-b border-line px-2.5 py-3 font-bold text-primary tabular-nums wrap-break-word"
              >
                {{ row.queue_number }}
              </td>

              <td class="border-b border-line px-2.5 py-3 whitespace-nowrap">
                <div class="text-sm font-medium text-fg">
                  {{ formatBillingDate(row.service_date) }}
                </div>
                <div class="mt-0.5 text-xs text-fg-muted tabular-nums">
                  {{ formatBillingTimeWithSeconds(row.service_time) }}
                </div>
              </td>

              <td class="border-b border-line px-2.5 py-3">
                <div class="font-semibold text-fg wrap-break-word">{{ row.patient_name }}</div>
                <div class="mt-1 flex flex-wrap gap-x-1.5 gap-y-0.5 text-xs text-fg-muted">
                  <span>No. RM {{ row.medical_record_number }}</span>
                  <span v-if="row.gender">· {{ row.gender }}</span>
                  <span v-if="row.birth_date">· {{ formatBillingDate(row.birth_date) }}</span>
                </div>
                <div class="mt-0.5 text-xs text-fg-muted">
                  {{ formatGuarantorShort(row.guarantor_type) }}
                </div>
              </td>

              <td class="border-b border-line px-2.5 py-3 text-sm text-fg wrap-break-word">
                {{ row.polyclinic }}
              </td>

              <td class="border-b border-line px-2.5 py-3">
                <span
                  class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
                  :class="getBillingBadgeClass(getBillingExamTone(row.exam_status))"
                >
                  {{ row.exam_status || 'Belum Dilayani' }}
                </span>
              </td>

              <td class="border-b border-line px-2.5 py-3">
                <span
                  class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
                  :class="getBillingBadgeClass(getBillingPharmacyTone(row.pharmacy_status))"
                >
                  {{ row.pharmacy_status || 'Tidak Ada Resep' }}
                </span>
              </td>

              <td class="border-b border-line px-2.5 py-3">
                <div class="space-y-1">
                  <span
                    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
                    :class="getBillingBadgeClass(getBillingPaymentTone(row.status))"
                  >
                    {{ row.status }}
                  </span>
                  <div class="text-xs font-semibold text-fg tabular-nums">
                    {{ formatRupiah(row.net_total ?? row.verified_subtotal) }}
                  </div>
                  <div v-if="row.remaining_balance > 0 && row.paid_amount > 0" class="text-xs text-danger-strong tabular-nums">
                    Sisa {{ formatRupiah(row.remaining_balance) }}
                  </div>
                  <div v-if="row.needs_reconciliation" class="text-xs font-semibold text-warning-strong">
                    Header lama ambigu (tanpa id_visit)
                  </div>
                  <div v-else-if="row.unpriced_item_count > 0" class="text-xs text-warning-strong">
                    {{ row.unpriced_item_count }} item belum bertarif
                  </div>
                </div>
              </td>

              <td
                class="sticky right-0 z-10 border-b border-l border-line bg-surface px-2 py-3 group-hover:bg-canvas"
              >
                <div class="flex items-center justify-center gap-1">
                  <BaseButton
                    size="icon"
                    variant="secondary"
                    class="btn-action-bill"
                    title="Buka rincian tagihan"
                    :aria-label="`Buka rincian tagihan ${row.patient_name}`"
                    @click="emit('open-bill', row)"
                  >
                    <FileText class="size-4" aria-hidden="true" />
                  </BaseButton>
                  <BaseButton
                    size="icon"
                    variant="ghost"
                    title="Pratinjau tagihan"
                    :aria-label="`Pratinjau cepat ${row.patient_name}`"
                    @click="emit('preview-bill', row)"
                  >
                    <Eye class="size-4" aria-hidden="true" />
                  </BaseButton>
                  <BaseButton
                    size="icon"
                    variant="ghost"
                    class="btn-action-call"
                    title="Panggil pasien"
                    :aria-label="`Panggil pasien ${row.patient_name}`"
                    @click="emit('call-patient', row)"
                  >
                    <Volume2 class="size-4" aria-hidden="true" />
                  </BaseButton>
                </div>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>

    <BaseEmptyState
      v-else-if="!error"
      :icon="SearchX"
      :title="
        hasActiveFilter
          ? 'Tidak ada data billing sesuai filter.'
          : 'Belum ada data tagihan rawat jalan.'
      "
      :description="
        hasActiveFilter ? 'Ubah kata kunci atau reset filter untuk melihat tagihan lain.' : ''
      "
    >
      <template v-if="hasActiveFilter" #action>
        <BaseButton size="sm" variant="secondary" @click="emit('reset')">Reset Filter</BaseButton>
      </template>
    </BaseEmptyState>

    <div v-if="meta.total > 0 && !error" class="px-4 py-3 sm:px-5">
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
  </section>
</template>
