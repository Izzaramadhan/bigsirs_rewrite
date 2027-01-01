<script setup>
import { computed } from 'vue'
import { RotateCcw, Search } from 'lucide-vue-next'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import BaseSearchInput from '@/components/ui/BaseSearchInput.vue'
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
    class="border-b border-line bg-canvas/50 px-4 py-4 sm:px-5"
    @submit.prevent="emit('search')"
  >
    <div class="grid grid-cols-1 gap-x-4 gap-y-3 sm:grid-cols-2 xl:grid-cols-12">
      <div class="min-w-0 sm:order-1 xl:order-none xl:col-span-3">
        <label for="pharmacy-search-input" class="mb-1.5 block text-xs font-semibold text-fg">
          NIK / No. Rekam Medis / Nama Pasien
        </label>
        <BaseSearchInput
          id="pharmacy-search-input"
          :model-value="filters.search"
          :disabled="loading"
          label="Cari pasien berdasarkan NIK, nomor rekam medis, atau nama pasien"
          placeholder="Cari NIK, No. RM, atau nama pasien..."
          @update:model-value="emit('update-filter', { key: 'search', value: $event })"
        />
      </div>

      <div class="min-w-0 sm:order-3 sm:col-span-2 xl:order-none xl:col-span-5">
        <span id="pharmacy-date-range-label" class="mb-1.5 block text-xs font-semibold text-fg">
          Periode Tanggal Admisi
        </span>
        <div
          role="group"
          aria-labelledby="pharmacy-date-range-label"
          class="grid grid-cols-1 gap-2 min-[420px]:grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] min-[420px]:items-center"
        >
          <BaseInput
            id="pharmacy-start-date"
            type="date"
            aria-label="Tanggal mulai admisi"
            :disabled="loading"
            :invalid="Boolean(dateRangeError)"
            :model-value="filters.startDate"
            @update:model-value="emit('update-filter', { key: 'startDate', value: $event })"
          />
          <span class="hidden text-center text-xs text-fg-muted min-[420px]:inline" aria-hidden="true">-</span>
          <BaseInput
            id="pharmacy-end-date"
            type="date"
            aria-label="Tanggal akhir admisi"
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
          class="mt-1.5 text-xs font-medium text-danger-strong"
        >
          {{ dateRangeError }}
        </p>
      </div>

      <div class="min-w-0 sm:order-2 xl:order-none xl:col-span-2">
        <label for="pharmacy-status-filter" class="mb-1.5 block text-xs font-semibold text-fg">
          Status Resep
        </label>
        <select
          id="pharmacy-status-filter"
          :value="filters.status"
          aria-label="Filter Status Resep"
          :disabled="loading"
          :class="fieldControlClass()"
          @change="emit('update-filter', { key: 'status', value: $event.target.value })"
        >
          <option v-for="statusOption in PHARMACY_STATUS_OPTIONS" :key="statusOption" :value="statusOption">
            {{ statusOption }}
          </option>
        </select>
      </div>

      <div class="min-w-0 sm:order-4 sm:col-span-2 xl:order-none xl:col-span-2">
        <label for="pharmacy-clinic-filter" class="mb-1.5 block text-xs font-semibold text-fg">
          Poliklinik
        </label>
        <select
          id="pharmacy-clinic-filter"
          :value="filters.polyclinic"
          aria-label="Filter Poliklinik"
          :disabled="loading"
          :class="fieldControlClass()"
          @change="emit('update-filter', { key: 'polyclinic', value: $event.target.value })"
        >
          <option value="Semua Klinik">Semua Klinik</option>
          <option v-for="clinic in normalizedClinics" :key="clinic.value" :value="clinic.value">
            {{ clinic.label }}
          </option>
        </select>
      </div>
    </div>

    <div class="mt-3.5 flex flex-wrap items-center justify-end gap-2">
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
  </form>
</template>
