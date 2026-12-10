<script setup>
import { RotateCcw, Search } from 'lucide-vue-next'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import BaseSearchInput from '@/components/ui/BaseSearchInput.vue'
import { fieldControlClass } from '@/components/ui/fieldControlClass'
import {
  BILLING_GUARANTOR_OPTIONS,
  BILLING_STATUS_OPTIONS,
} from '@/composables/billing/billing.helpers'

defineProps({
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
  loading: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['update:search', 'update-filter', 'search', 'reset'])
</script>

<template>
  <form
    autocomplete="off"
    class="grid grid-cols-1 gap-x-4 gap-y-3 border-b border-line bg-canvas/50 px-4 py-4 sm:grid-cols-2 sm:px-5 xl:grid-cols-12"
    @submit.prevent="emit('search')"
  >
    <div class="min-w-0 xl:col-span-5">
      <label for="billing-search-input" class="mb-1.5 block text-xs font-semibold text-fg">
        Cari pasien atau tagihan
      </label>
      <BaseSearchInput
        id="billing-search-input"
        :model-value="search"
        label="Cari NIK, No. RM, Nama pasien, atau No. Invoice"
        placeholder="Nama, NIK, No. RM, atau No. Invoice"
        @update:model-value="emit('update:search', $event)"
      />
    </div>

    <div class="min-w-0 xl:col-span-7">
      <span id="billing-date-range-label" class="mb-1.5 block text-xs font-semibold text-fg"
        >Periode Kunjungan</span
      >
      <div
        role="group"
        aria-labelledby="billing-date-range-label"
        class="grid grid-cols-1 gap-2 min-[400px]:grid-cols-2"
      >
        <BaseInput
          id="billing-start-date"
          type="date"
          aria-label="Tanggal Awal"
          :model-value="filters.customStartDate"
          @update:model-value="emit('update-filter', { key: 'customStartDate', value: $event })"
        />
        <BaseInput
          id="billing-end-date"
          type="date"
          aria-label="Tanggal Akhir"
          :model-value="filters.customEndDate"
          @update:model-value="emit('update-filter', { key: 'customEndDate', value: $event })"
        />
      </div>
    </div>

    <div class="min-w-0 xl:col-span-2">
      <label for="billing-payment-status-filter" class="mb-1.5 block text-xs font-semibold text-fg">
        Status Bayar
      </label>
      <select
        id="billing-payment-status-filter"
        :value="filters.status"
        aria-label="Filter Status Bayar"
        :disabled="loading"
        :class="fieldControlClass()"
        @change="emit('update-filter', { key: 'status', value: $event.target.value })"
      >
        <option value="Semua">Semua Status</option>
        <option v-for="st in BILLING_STATUS_OPTIONS" :key="st" :value="st">{{ st }}</option>
      </select>
    </div>

    <div class="min-w-0 xl:col-span-3">
      <label for="billing-polyclinic-filter" class="mb-1.5 block text-xs font-semibold text-fg">
        Poliklinik
      </label>
      <select
        id="billing-polyclinic-filter"
        :value="filters.polyclinic"
        aria-label="Filter Poliklinik"
        :disabled="loading"
        :class="fieldControlClass()"
        @change="emit('update-filter', { key: 'polyclinic', value: $event.target.value })"
      >
        <option value="Semua Poliklinik">Semua Poliklinik</option>
        <option v-for="poly in polyclinics" :key="poly" :value="poly">{{ poly }}</option>
      </select>
    </div>

    <div class="min-w-0 xl:col-span-3">
      <label for="billing-guarantor-filter" class="mb-1.5 block text-xs font-semibold text-fg">
        Jenis Jaminan
      </label>
      <select
        id="billing-guarantor-filter"
        :value="filters.guarantor"
        aria-label="Filter Jenis Jaminan"
        :disabled="loading"
        :class="fieldControlClass()"
        @change="emit('update-filter', { key: 'guarantor', value: $event.target.value })"
      >
        <option value="Semua Jenis Penjamin">Semua Jaminan</option>
        <option v-for="g in BILLING_GUARANTOR_OPTIONS" :key="g.value" :value="g.value">
          {{ g.label }}
        </option>
      </select>
    </div>

    <div class="flex flex-wrap items-end gap-2 sm:justify-end xl:col-span-4">
      <BaseButton type="submit" variant="primary" class="btn-search-billing" :loading="loading">
        <template #icon><Search class="size-4" aria-hidden="true" /></template>
        <span>Cari Data Pasien</span>
      </BaseButton>
      <BaseButton
        type="button"
        variant="secondary"
        class="btn-reset-billing"
        :disabled="loading"
        @click="emit('reset')"
      >
        <template #icon><RotateCcw class="size-4" aria-hidden="true" /></template>
        <span>Reset Filter</span>
      </BaseButton>
    </div>
  </form>
</template>
