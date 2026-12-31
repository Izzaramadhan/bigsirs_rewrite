<script setup>
import { computed } from 'vue'
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseDataTable from '@/components/ui/BaseDataTable.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import {
  computeCompoundPriceFromIngredients,
  computeItemSubtotal,
  formatBirthDateDMY,
  formatIndonesianDateLong,
  formatTimeHMS,
  getPharmacyBadgeClass,
  getPharmacyStatusTone,
} from '@/composables/pharmacy/pharmacy.helpers'
import { formatRupiah } from '@/utils/billingFormatters'

const props = defineProps({
  open: {
    type: Boolean,
    default: false,
  },
  order: {
    type: Object,
    default: null,
  },
})

const emit = defineEmits(['close'])

const prescriptionItems = computed(() =>
  Array.isArray(props.order?.prescriptions) ? props.order.prescriptions : [],
)

const compoundItems = computed(() =>
  Array.isArray(props.order?.compounds) ? props.order.compounds : [],
)

const prescriptionColumns = [
  { key: 'no', label: 'No', align: 'center', class: 'w-12' },
  { key: 'medicineName', label: 'Nama Obat / Racikan' },
  { key: 'qty', label: 'Jumlah', class: 'whitespace-nowrap' },
  { key: 'signa', label: 'Aturan Pakai (Signa)' },
  { key: 'subtotal', label: 'Sub Total', class: 'whitespace-nowrap' },
  { key: 'notes', label: 'Catatan' },
]
</script>

<template>
  <BaseModal
    :open="open && Boolean(order)"
    size="lg"
    title="Detail Pemeriksaan & Resep"
    :description="order ? `Order ${order.id} — Ringkasan baca-saja data pasien dan resep simulasi.` : ''"
    @close="emit('close')"
  >
    <div v-if="order" class="space-y-5">
      <BaseAlert tone="info">
        Menampilkan data simulasi baca-saja. Rincian pemeriksaan dan item resep ini belum terhubung ke transaksi klinik maupun pengurangan stok.
      </BaseAlert>

      <div class="grid grid-cols-1 gap-4 rounded-xl border border-line bg-canvas/50 p-4 sm:grid-cols-2">
        <div class="space-y-2">
          <h3 class="text-xs font-semibold tracking-wide text-fg-muted uppercase">Identitas Pasien</h3>
          <dl class="space-y-1.5 text-sm">
            <div class="flex justify-between gap-2">
              <dt class="text-fg-muted">Nama Pasien</dt>
              <dd class="text-right font-semibold text-fg">{{ order.patientName }}</dd>
            </div>
            <div class="flex justify-between gap-2">
              <dt class="text-fg-muted">NIK</dt>
              <dd class="text-right font-mono text-xs text-fg">{{ order.nik || '—' }}</dd>
            </div>
            <div class="flex justify-between gap-2">
              <dt class="text-fg-muted">No. RM</dt>
              <dd class="text-right font-mono text-xs font-semibold text-fg">{{ order.medicalRecordNumber || '—' }}</dd>
            </div>
            <div class="flex justify-between gap-2">
              <dt class="text-fg-muted">Jenis Kelamin / Tgl Lahir</dt>
              <dd class="text-right text-fg">{{ order.gender || '—' }} / {{ formatBirthDateDMY(order.birthDate) }}</dd>
            </div>
            <div class="flex justify-between gap-2">
              <dt class="text-fg-muted">Penjamin</dt>
              <dd class="text-right font-medium text-fg">{{ order.guarantor || '—' }}</dd>
            </div>
          </dl>
        </div>

        <div class="space-y-2">
          <h3 class="text-xs font-semibold tracking-wide text-fg-muted uppercase">Ringkasan Kunjungan &amp; Order</h3>
          <dl class="space-y-1.5 text-sm">
            <div class="flex justify-between gap-2">
              <dt class="text-fg-muted">ID Order</dt>
              <dd class="text-right font-mono text-xs font-semibold text-fg">{{ order.id }}</dd>
            </div>
            <div class="flex justify-between gap-2">
              <dt class="text-fg-muted">No. Antrian</dt>
              <dd class="text-right font-mono text-xs font-bold text-primary">{{ order.queueNumber || '—' }}</dd>
            </div>
            <div class="flex justify-between gap-2">
              <dt class="text-fg-muted">Klinik / Dokter Pengirim</dt>
              <dd class="text-right text-fg">{{ order.clinic || '—' }} · {{ order.doctor || '—' }}</dd>
            </div>
            <div v-if="order.pharmacistName" class="flex justify-between gap-2">
              <dt class="text-fg-muted">Apoteker / Asisten</dt>
              <dd class="text-right text-fg">
                {{ order.pharmacistName }}
                <template v-if="order.assistantPharmacistName"> · {{ order.assistantPharmacistName }}</template>
              </dd>
            </div>
            <div class="flex justify-between gap-2">
              <dt class="text-fg-muted">Waktu Admisi</dt>
              <dd class="text-right text-xs text-fg">
                {{ formatIndonesianDateLong(order.admissionDate) }} {{ formatTimeHMS(order.admissionTime) }}
              </dd>
            </div>
            <div class="flex justify-between gap-2">
              <dt class="text-fg-muted">Waktu Order</dt>
              <dd class="text-right text-xs text-fg">
                {{ formatIndonesianDateLong(order.orderDate) }} {{ formatTimeHMS(order.orderTime) }}
              </dd>
            </div>
            <div class="flex items-center justify-between gap-2">
              <dt class="text-fg-muted">Status Resep / Penyerahan</dt>
              <dd class="flex flex-wrap items-center justify-end gap-1.5">
                <span
                  class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
                  :class="getPharmacyBadgeClass(getPharmacyStatusTone(order.prescriptionStatus))"
                >
                  {{ order.prescriptionStatus }}
                </span>
                <span class="text-xs text-fg-muted">· {{ order.dispensingStatus }}</span>
              </dd>
            </div>
          </dl>
        </div>
      </div>

      <div v-if="order.visitNote" class="rounded-lg border border-line bg-surface px-4 py-3 text-sm">
        <span class="block text-xs font-semibold text-fg-muted">Catatan Klinis Dokter</span>
        <p class="mt-1 text-fg">{{ order.visitNote }}</p>
      </div>

      <div class="space-y-2">
        <h3 class="text-sm font-semibold text-fg">Daftar Obat Resep (Simulasi)</h3>
        <BaseDataTable
          :columns="prescriptionColumns"
          :rows="prescriptionItems"
          :caption="`Daftar item obat pada order ${order.id}`"
        >
          <template #cell-no="{ index }">
            <span class="text-xs text-fg-muted tabular-nums">{{ index + 1 }}</span>
          </template>
          <template #cell-medicineName="{ row }">
            <div class="font-medium text-fg">{{ row.medicineName }}</div>
            <div v-if="row.route" class="text-xs text-fg-muted">Rute: {{ row.route }}</div>
          </template>
          <template #cell-qty="{ row }">
            <span class="tabular-nums">{{ row.qty }} {{ row.unit }}</span>
          </template>
          <template #cell-signa="{ row }">
            <div>{{ row.signa || '—' }}</div>
            <div v-if="row.usageRule" class="text-xs text-fg-muted">{{ row.usageRule }}</div>
          </template>
          <template #cell-subtotal="{ row }">
            <span class="font-mono text-xs tabular-nums">
              {{ formatRupiah(computeItemSubtotal(row.qty, row.price)) }}
            </span>
          </template>
          <template #cell-notes="{ value }">
            <span class="text-xs text-fg-muted">{{ value || '—' }}</span>
          </template>
          <template #empty>
            <div class="px-4 py-6 text-center text-xs text-fg-muted">
              Tidak ada item obat satuan pada resep simulasi ini.
            </div>
          </template>
        </BaseDataTable>
      </div>

      <div v-if="compoundItems.length > 0" class="space-y-2">
        <h3 class="text-sm font-semibold text-fg">Daftar Obat Racikan (Simulasi)</h3>
        <div class="space-y-2">
          <div
            v-for="cmp in compoundItems"
            :key="cmp.id"
            class="rounded-lg border border-line bg-canvas/50 p-3 text-sm"
          >
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div>
                <div class="font-semibold text-fg">{{ cmp.name }}</div>
                <div class="text-xs text-fg-muted">
                  {{ cmp.qty }} · {{ cmp.signa || '—' }}
                  <template v-if="cmp.usageRule"> ({{ cmp.usageRule }})</template>
                </div>
              </div>
              <span class="font-mono text-xs font-semibold text-fg">
                {{ formatRupiah(computeCompoundPriceFromIngredients(cmp.ingredients)) }}
              </span>
            </div>
            <ul v-if="cmp.ingredients?.length" class="mt-2 space-y-1 border-t border-line/70 pt-2 text-xs text-fg-muted">
              <li v-for="ing in cmp.ingredients" :key="ing.id" class="flex justify-between gap-2">
                <span>{{ ing.name }} ({{ ing.qty }} {{ ing.unit }})</span>
                <span class="font-mono">{{ formatRupiah(computeItemSubtotal(ing.qty, ing.price)) }}</span>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </div>

    <template #footer>
      <BaseButton variant="secondary" class="btn-close-detail-modal" @click="emit('close')">
        Tutup
      </BaseButton>
    </template>
  </BaseModal>
</template>
