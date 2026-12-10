<script setup>
import { computed } from 'vue'
import { ArrowDown, ArrowUp, ArrowUpDown, Eye, List, Plus, SearchX, Volume2 } from 'lucide-vue-next'
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseEmptyState from '@/components/ui/BaseEmptyState.vue'
import BasePagination from '@/components/ui/BasePagination.vue'
import { fieldControlClass } from '@/components/ui/fieldControlClass'
import {
  BILLING_PER_PAGE_OPTIONS,
  formatBillingTimeWithSeconds,
  formatDateLong,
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
  { key: 'no', label: 'No.', align: 'text-center', class: 'w-12' },
  { key: 'antrian', label: 'No. Antrian', sortable: true, class: 'whitespace-nowrap' },
  { key: 'waktu', label: 'Waktu', sortable: true, class: 'whitespace-nowrap' },
  { key: 'nama', label: 'Nama', sortable: true, class: 'min-w-60' },
  { key: 'klinik', label: 'Klinik', sortable: true, class: 'col-clinic whitespace-nowrap' },
  { key: 'exam_status', label: 'Status Pemeriksaan', sortable: true, class: 'whitespace-nowrap' },
  { key: 'pharmacy_status', label: 'Status Farmasi', sortable: true, class: 'whitespace-nowrap' },
  { key: 'payment_status', label: 'Status Bayar', sortable: true, class: 'whitespace-nowrap' },
  { key: 'actions', label: 'Aksi', align: 'text-center', class: 'w-32' },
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
</script>

<template>
  <section class="billing-daily-card overflow-hidden rounded-xl border border-line bg-surface">
    <header class="flex flex-col gap-3 border-b border-line px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
      <div class="flex items-center gap-3">
        <div
          class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary-subtle text-primary-strong"
          aria-hidden="true"
        >
          <List class="size-5" />
        </div>
        <div>
          <div class="flex flex-wrap items-center gap-2">
            <h2 class="text-base font-bold text-fg">DAFTAR PASIEN BILLING</h2>
            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="getBillingBadgeClass('primary')">
              {{ meta.total }} Data
            </span>
          </div>
          <p class="text-xs text-fg-muted">
            Ringkasan halaman — Terverifikasi:
            <strong class="font-mono text-fg">{{ formatRupiah(pageVerifiedSubtotal) }}</strong>
            &bull; Sisa Tagihan:
            <strong class="font-mono text-fg">{{ formatRupiah(pageRemainingBalance) }}</strong>
          </p>
        </div>
      </div>

      <label for="billing-records-perpage" class="flex items-center gap-2 text-sm text-fg-muted">
        <select
          id="billing-records-perpage"
          :value="meta.perPage"
          aria-label="Jumlah data billing per halaman"
          :disabled="loading"
          :class="[fieldControlClass(), 'w-auto']"
          @change="emit('update:perPage', Number($event.target.value))"
        >
          <option v-for="opt in BILLING_PER_PAGE_OPTIONS" :key="opt" :value="opt">{{ opt }}</option>
        </select>
        <span>records</span>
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

    <div class="space-y-4 p-5">
      <BaseAlert v-if="error" tone="danger">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <span>{{ error }}</span>
          <BaseButton size="sm" variant="secondary" @click="emit('retry')">Coba Lagi</BaseButton>
        </div>
      </BaseAlert>

      <div class="overflow-hidden rounded-xl border border-line bg-surface">
        <div class="overflow-x-auto">
          <table class="w-full border-collapse text-sm">
            <caption class="sr-only">Tabel Daftar Tagihan Billing Rawat Jalan</caption>
            <thead class="bg-canvas">
              <tr>
                <th
                  v-for="col in TABLE_COLUMNS"
                  :key="col.key"
                  scope="col"
                  class="border-b border-line px-4 py-3 text-left text-xs font-semibold tracking-wide whitespace-nowrap text-fg-muted uppercase"
                  :class="[col.align, col.class]"
                >
                  <button
                    v-if="col.sortable"
                    type="button"
                    class="inline-flex cursor-pointer items-center gap-1 bg-transparent p-0 font-semibold text-fg-muted uppercase hover:text-fg"
                    @click="emit('sort', col.key)"
                  >
                    <span>{{ col.label }}</span>
                    <component :is="sortIcon(col.key)" class="size-3.5" aria-hidden="true" />
                  </button>
                  <span v-else>{{ col.label }}</span>
                </th>
              </tr>
            </thead>

            <tbody class="divide-y divide-line" :aria-busy="loading || undefined">
              <template v-if="loading">
                <tr v-for="n in 5" :key="`skeleton-${n}`">
                  <td v-for="col in TABLE_COLUMNS" :key="col.key" class="px-4 py-3.5">
                    <div class="h-4 animate-pulse rounded bg-line" />
                  </td>
                </tr>
              </template>

              <tr v-else-if="records.length === 0">
                <td :colspan="TABLE_COLUMNS.length">
                  <BaseEmptyState
                    :icon="SearchX"
                    :title="hasActiveFilter ? 'Tidak ada data billing sesuai filter.' : 'Belum ada data tagihan rawat jalan.'"
                    :description="
                      hasActiveFilter
                        ? 'Ubah kata kunci pencarian, periode tanggal, status bayar, klinik, atau jaminan.'
                        : 'Tagihan kunjungan pasien rawat jalan dari database akan tampil di daftar ini.'
                    "
                  >
                    <template v-if="hasActiveFilter" #action>
                      <BaseButton size="sm" variant="secondary" @click="emit('reset')">Reset Filter</BaseButton>
                    </template>
                  </BaseEmptyState>
                </td>
              </tr>

              <template v-else>
                <tr
                  v-for="(row, index) in records"
                  :key="row.visit_id || row.id"
                  class="transition-colors hover:bg-canvas"
                >
                  <td class="px-4 py-3 text-center font-mono text-xs text-fg-muted">
                    {{ (meta.page - 1) * meta.perPage + index + 1 }}
                  </td>

                  <td class="px-4 py-3 font-mono text-sm font-bold text-primary whitespace-nowrap">
                    {{ row.queue_number }}
                  </td>

                  <td class="px-4 py-3 whitespace-nowrap">
                    <div class="text-sm font-medium text-fg">
                      {{ formatDateLong(row.service_date, { emptyText: '—', padDay: true }) }}
                    </div>
                    <div class="font-mono text-xs text-fg-muted">
                      {{ formatBillingTimeWithSeconds(row.service_time) }}
                    </div>
                  </td>

                  <td class="px-4 py-3">
                    <div class="font-semibold text-fg">{{ row.patient_name }}</div>
                    <div class="text-xs text-fg-muted">
                      {{ row.medical_record_number }} | {{ row.gender || '—' }} | {{ row.birth_date || '—' }} |
                      {{ formatGuarantorShort(row.guarantor_type) }}
                    </div>
                  </td>

                  <td class="px-4 py-3 text-sm text-fg whitespace-nowrap">{{ row.polyclinic }}</td>

                  <td class="px-4 py-3 whitespace-nowrap">
                    <span
                      class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
                      :class="getBillingBadgeClass(getBillingExamTone(row.exam_status))"
                    >
                      {{ row.exam_status || 'Belum Dilayani' }}
                    </span>
                  </td>

                  <td class="px-4 py-3 whitespace-nowrap">
                    <span
                      class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
                      :class="getBillingBadgeClass(getBillingPharmacyTone(row.pharmacy_status))"
                    >
                      {{ row.pharmacy_status || 'Tidak Ada Resep' }}
                    </span>
                  </td>

                  <td class="px-4 py-3 whitespace-nowrap">
                    <div class="space-y-1">
                      <span
                        class="status-pill inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
                        :class="getBillingBadgeClass(getBillingPaymentTone(row.status))"
                      >
                        {{ row.status }}
                      </span>
                      <div class="font-mono text-xs font-semibold text-fg">
                        {{ formatRupiah(row.verified_subtotal) }}
                      </div>
                      <div v-if="row.unpriced_item_count > 0" class="text-[11px] text-amber-700">
                        {{ row.unpriced_item_count }} item belum bertarif
                      </div>
                    </div>
                  </td>

                  <td class="px-4 py-3">
                    <div class="flex items-center justify-center gap-1">
                      <BaseButton
                        size="icon"
                        variant="secondary"
                        class="btn-action-bill"
                        :aria-label="`Buka rincian tagihan ${row.patient_name}`"
                        @click="emit('open-bill', row)"
                      >
                        <Plus class="size-4" aria-hidden="true" />
                      </BaseButton>
                      <BaseButton
                        size="icon"
                        variant="ghost"
                        :aria-label="`Pratinjau cepat ${row.patient_name}`"
                        @click="emit('preview-bill', row)"
                      >
                        <Eye class="size-4" aria-hidden="true" />
                      </BaseButton>
                      <BaseButton
                        size="icon"
                        variant="ghost"
                        class="btn-action-call"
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
      </div>

      <BasePagination
        v-if="meta.total > 0 && !error"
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
