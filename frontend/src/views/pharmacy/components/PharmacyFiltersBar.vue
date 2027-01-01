<script setup>
import { computed } from 'vue'
import { RotateCcw, Search } from 'lucide-vue-next'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import { fieldControlClass } from '@/components/ui/fieldControlClass'
import { PHARMACY_STATUS_OPTIONS } from '@/composables/pharmacy/pharmacy.helpers'

const props = defineProps({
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
  loading: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['update-filter', 'search', 'reset'])

const normalizedClinics = computed(() =>
  (Array.isArray(props.clinics) ? props.clinics : []).map((clinic) => {
    if (clinic && typeof clinic === 'object') {
      const value =
        clinic.id !== undefined && clinic.id !== null
          ? String(clinic.id)
          : String(clinic.name ?? '')
      const label = String(clinic.name ?? clinic.nama ?? value)
      return { value, label }
    }
    const text = String(clinic ?? '')
    return { value: text, label: text }
  }),
)
</script>

<template>
  <form
    autocomplete="off"
    class="@container border-b border-line bg-canvas/50 px-4 py-3 sm:px-5"
    @submit.prevent="emit('search')"
  >
    <div class="grid grid-cols-1 gap-x-3 gap-y-2.5 @xl:grid-cols-2 @4xl:grid-cols-12">
      <div class="min-w-0 @xl:col-span-2 @4xl:col-span-6 @6xl:col-span-4">
        <label for="pharmacy-search-input" class="mb-1 block text-xs font-semibold text-fg">
          NIK / No. Rekam Medis / Nama Pasien
        </label>
        <div class="relative w-full">
          <Search
            class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-fg-muted"
            aria-hidden="true"
          />
          <input
            id="pharmacy-search-input"
            type="search"
            autocomplete="off"
            :value="filters.search"
            :disabled="loading"
            aria-label="Cari pasien berdasarkan NIK, nomor rekam medis, atau nama pasien"
            placeholder="Cari NIK, No. RM, atau nama"
            :class="[fieldControlClass({ withIcon: true }), 'h-10.5']"
            @input="emit('update-filter', { key: 'search', value: $event.target.value })"
          />
        </div>
      </div>

      <div class="min-w-0 @xl:col-span-2 @4xl:col-span-6 @6xl:col-span-4">
        <span id="pharmacy-date-range-label" class="mb-1 block text-xs font-semibold text-fg">
          Periode Tanggal Admisi
        </span>
        <div
          role="group"
          aria-labelledby="pharmacy-date-range-label"
          class="grid grid-cols-1 gap-2 @[340px]:grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] @[340px]:items-center"
        >
          <BaseInput
            id="pharmacy-start-date"
            type="date"
            aria-label="Tanggal mulai admisi"
            class="h-10.5"
            :disabled="loading"
            :invalid="Boolean(dateRangeError)"
            :model-value="filters.startDate"
            @update:model-value="emit('update-filter', { key: 'startDate', value: $event })"
          />
          <span
            class="hidden text-center text-sm font-medium text-fg-muted @[340px]:inline"
            aria-hidden="true"
          >
            –
          </span>
          <BaseInput
            id="pharmacy-end-date"
            type="date"
            aria-label="Tanggal akhir admisi"
            class="h-10.5"
            :disabled="loading"
            :invalid="Boolean(dateRangeError)"
            :model-value="filters.endDate"
            @update:model-value="emit('update-filter', { key: 'endDate', value: $event })"
          />
        </div>
        <p
          v-if="dateRangeError"
          id="pharmacy-date-range-error"
          role="alert"
          class="mt-1 text-xs font-medium text-danger-strong"
        >
          {{ dateRangeError }}
        </p>
      </div>

      <div class="min-w-0 @xl:col-span-1 @4xl:col-span-3 @6xl:col-span-2">
        <label for="pharmacy-status-filter" class="mb-1 block text-xs font-semibold text-fg">
          Status Resep
        </label>
        <select
          id="pharmacy-status-filter"
          :value="filters.status"
          aria-label="Filter Status Resep"
          :disabled="loading"
          :class="[fieldControlClass(), 'h-10.5']"
          @change="emit('update-filter', { key: 'status', value: $event.target.value })"
        >
          <option v-for="statusOption in PHARMACY_STATUS_OPTIONS" :key="statusOption" :value="statusOption">
            {{ statusOption }}
          </option>
        </select>
      </div>

      <div class="min-w-0 @xl:col-span-1 @4xl:col-span-4 @6xl:col-span-2">
        <label for="pharmacy-clinic-filter" class="mb-1 block text-xs font-semibold text-fg">
          Poliklinik
        </label>
        <select
          id="pharmacy-clinic-filter"
          :value="filters.polyclinic"
          aria-label="Filter Poliklinik"
          :disabled="loading"
          :class="[fieldControlClass(), 'h-10.5']"
          @change="emit('update-filter', { key: 'polyclinic', value: $event.target.value })"
        >
          <option value="Semua Klinik">Semua Klinik</option>
          <option v-for="clinic in normalizedClinics" :key="clinic.value" :value="clinic.value">
            {{ clinic.label }}
          </option>
        </select>
      </div>

      <div class="flex flex-wrap items-end justify-end gap-2 pt-0.5 @xl:col-span-2 @4xl:col-span-5 @4xl:pt-0 @6xl:col-span-12">
        <BaseButton type="submit" variant="primary" class="btn-search-pharmacy" :loading="loading">
          <template #icon><Search class="size-4" aria-hidden="true" /></template>
          <span>Cari Data Pasien</span>
        </BaseButton>
        <BaseButton
          type="button"
          variant="secondary"
          class="btn-reset-pharmacy"
          :disabled="loading"
          @click="emit('reset')"
        >
          <template #icon><RotateCcw class="size-4" aria-hidden="true" /></template>
          <span>Reset Filter</span>
        </BaseButton>
      </div>
    </div>
  </form>
</template>
