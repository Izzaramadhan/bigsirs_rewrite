<script setup>
import { computed } from 'vue'
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import {
  formatIndonesianDateLong,
  formatTimeHMS,
  getPharmacyBadgeClass,
  getPharmacyStatusTone,
} from '@/composables/pharmacy/pharmacy.helpers'

const props = defineProps({
  open: {
    type: Boolean,
    default: false,
  },
  actionType: {
    type: String,
    default: '',
  },
  order: {
    type: Object,
    default: null,
  },
})

const emit = defineEmits(['close'])

const ACTION_CONFIG = {
  examine: {
    title: 'Lakukan Pemeriksaan',
    description: 'Pratinjau pemeriksaan resep Farmasi untuk order terpilih.',
    notice:
      'Alur Lakukan Pemeriksaan Farmasi masih berupa pratinjau simulasi tahap awal. Halaman ini belum mengubah status resep, mengurangi stok, atau memproses tagihan.',
  },
  call_queue: {
    title: 'Pratinjau: Panggil Antrian Pasien',
    description: 'Simulasi pemanggilan antrean pasien di loket Farmasi.',
    notice:
      'Aksi Panggil Antrian Pasien masih berupa simulasi tahap awal. Sistem tidak memanggil pengeras suara, tidak mencatat status panggilan ke server, dan tidak mengubah status kunjungan.',
  },
  dispense: {
    title: 'Pratinjau: Penyerahan Obat',
    description: 'Simulasi dialog penyerahan obat kepada pasien.',
    notice:
      'Aksi Penyerahan Obat masih berupa simulasi tahap awal. Sistem tidak mengubah status penyerahan obat, tidak mengurangi stok farmasi, dan tidak meneruskan perubahan ke Billing karena aturan bisnis penyerahan dan penagihan masih menunggu konfirmasi kebijakan perusahaan.',
  },
  cancel_complete: {
    title: 'Pratinjau: Batal Selesai Farmasi',
    description: 'Simulasi pembatalan status selesai farmasi untuk order resep.',
    notice:
      'Aksi Batal Selesai Farmasi masih berupa simulasi tahap awal. Sistem tidak mengubah status klinis/resep, tidak membatalkan transaksi, dan tidak membuka atau mengubah status Billing.',
  },
}

const config = computed(
  () =>
    ACTION_CONFIG[props.actionType] || {
      title: 'Pratinjau Aksi Farmasi',
      description: 'Dialog pratinjau simulasi.',
      notice: 'Aksi ini masih berupa simulasi tahap awal dan belum mengubah data transaksi.',
    },
)
</script>

<template>
  <BaseModal
    :open="open && Boolean(order)"
    size="md"
    :title="config.title"
    :description="config.description"
    @close="emit('close')"
  >
    <div v-if="order" class="space-y-4">
      <BaseAlert tone="warning">
        {{ config.notice }}
      </BaseAlert>

      <dl class="space-y-2 rounded-xl border border-line bg-canvas/50 p-4 text-sm">
        <div class="flex justify-between gap-2">
          <dt class="text-fg-muted">ID Order</dt>
          <dd class="font-mono text-xs font-semibold text-fg">{{ order.id }}</dd>
        </div>
        <div class="flex justify-between gap-2">
          <dt class="text-fg-muted">Nama Pasien</dt>
          <dd class="font-semibold text-fg">{{ order.patientName }}</dd>
        </div>
        <div class="flex justify-between gap-2">
          <dt class="text-fg-muted">NIK</dt>
          <dd class="font-mono text-xs text-fg">{{ order.nik || '—' }}</dd>
        </div>
        <div class="flex justify-between gap-2">
          <dt class="text-fg-muted">No. RM / No. Antrian</dt>
          <dd class="font-mono text-xs text-fg">
            {{ order.medicalRecordNumber || '—' }} · {{ order.queueNumber || '—' }}
          </dd>
        </div>
        <div class="flex justify-between gap-2">
          <dt class="text-fg-muted">Klinik / Dokter Pengirim</dt>
          <dd class="text-right text-fg">{{ order.clinic || '—' }} · {{ order.doctor || '—' }}</dd>
        </div>
        <div class="flex justify-between gap-2">
          <dt class="text-fg-muted">Waktu Order</dt>
          <dd class="text-xs text-fg">
            {{ formatIndonesianDateLong(order.orderDate) }} {{ formatTimeHMS(order.orderTime) }}
          </dd>
        </div>
        <div class="flex items-center justify-between gap-2">
          <dt class="text-fg-muted">Status Resep</dt>
          <dd>
            <span
              class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
              :class="getPharmacyBadgeClass(getPharmacyStatusTone(order.prescriptionStatus))"
            >
              {{ order.prescriptionStatus }}
            </span>
          </dd>
        </div>
        <div class="flex justify-between gap-2">
          <dt class="text-fg-muted">Penyerahan Obat</dt>
          <dd class="font-medium text-fg">{{ order.dispensingStatus }}</dd>
        </div>
      </dl>
    </div>

    <template #footer>
      <BaseButton variant="secondary" class="btn-close-action-preview" @click="emit('close')">
        Tutup
      </BaseButton>
    </template>
  </BaseModal>
</template>
