<script setup>
import { computed, ref, watch } from 'vue'
import lookupService from '@/services/lookup.service'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseField from '@/components/ui/BaseField.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import { fieldControlClass } from '@/components/ui/fieldControlClass'
import { formatRupiah } from '@/composables/billing/billing.helpers'

const props = defineProps({
  isOpen: {
    type: Boolean,
    default: false,
  },
  editingItem: {
    type: Object,
    default: null,
  },
  submitting: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['close', 'save'])

const jenis = ref('ADM')
const useProcedureCatalog = ref(false)
const procedureSearch = ref('')
const procedureOptions = ref([])
const loadingProcedures = ref(false)
const selectedProcedureId = ref('')
const code = ref('')
const name = ref('')
const price = ref(0)
const qty = ref(1)
const discount = ref(0)
const reason = ref('')

const isEditMode = computed(() => Boolean(props.editingItem))

async function loadProcedureOptions() {
  loadingProcedures.value = true
  try {
    const list = await lookupService.getProcedures({
      is_active: true,
      search: procedureSearch.value.trim() || undefined,
      per_page: 25,
    })
    procedureOptions.value = Array.isArray(list) ? list : []
  } catch {
    procedureOptions.value = []
  } finally {
    loadingProcedures.value = false
  }
}

watch(
  () => [props.isOpen, props.editingItem],
  ([open, item]) => {
    if (!open) return
    if (item) {
      jenis.value = item.jenis || 'TDK'
      useProcedureCatalog.value = false
      selectedProcedureId.value = ''
      code.value = item.code || ''
      name.value = item.name || ''
      price.value = Number(item.price ?? 0)
      qty.value = Math.max(1, Number(item.qty ?? 1))
      discount.value = Math.max(0, Number(item.discount ?? 0))
      reason.value = ''
    } else {
      jenis.value = 'ADM'
      useProcedureCatalog.value = false
      selectedProcedureId.value = ''
      procedureSearch.value = ''
      code.value = ''
      name.value = ''
      price.value = 0
      qty.value = 1
      discount.value = 0
      reason.value = ''
    }
  },
  { immediate: true },
)

watch([jenis, useProcedureCatalog], ([nextJenis, useCat]) => {
  if (!isEditMode.value && nextJenis === 'TDK' && useCat && procedureOptions.value.length === 0) {
    loadProcedureOptions()
  }
})

watch(selectedProcedureId, (idVal) => {
  if (!idVal) return
  const picked = procedureOptions.value.find((p) => String(p.id) === String(idVal))
  if (picked) {
    code.value = picked.kode || picked.code || ''
    name.value = picked.nama || picked.name || ''
    price.value = Number(picked.harga ?? picked.price ?? 0)
  }
})

const grossPreview = computed(() => Math.max(0, (Number(price.value) || 0) * Math.max(1, Number(qty.value) || 1)))
const subtotalPreview = computed(() => Math.max(0, grossPreview.value - Math.max(0, Number(discount.value) || 0)))

const validationError = computed(() => {
  if (!isEditMode.value) {
    if (jenis.value === 'TDK' && useProcedureCatalog.value && !selectedProcedureId.value) {
      return 'Pilih tarif tindakan referensi dari master data.'
    }
    if (!useProcedureCatalog.value && !name.value.trim()) {
      return 'Nama komponen biaya wajib diisi.'
    }
  }
  const p = Number(price.value)
  const q = Number(qty.value)
  const d = Number(discount.value)
  if (!Number.isInteger(q) || q < 1 || q > 1000) return 'Jumlah item harus antara 1 sampai 1.000.'
  if (!Number.isInteger(p) || p < 0 || p > 16000000) return 'Tarif satuan harus Rp 0 sampai Rp 16.000.000.'
  if (!Number.isInteger(d) || d < 0 || d > grossPreview.value) return 'Diskon item tidak boleh melebihi subtotal kotor item.'
  if (reason.value.trim().length < 3) return 'Alasan perubahan/penambahan wajib diisi minimal 3 karakter.'
  return ''
})

function handleSave() {
  if (props.submitting || validationError.value) return
  if (isEditMode.value) {
    emit('save', {
      mode: 'edit',
      detailId: props.editingItem.billing_detail_id,
      payload: {
        qty: Math.round(Number(qty.value)),
        price: Math.round(Number(price.value)),
        discount: Math.round(Number(discount.value)),
        reason: reason.value.trim(),
      },
    })
    return
  }

  emit('save', {
    mode: 'add',
    payload: {
      jenis: jenis.value,
      procedure_id: jenis.value === 'TDK' && useProcedureCatalog.value ? Number(selectedProcedureId.value) : null,
      code: code.value.trim(),
      name: name.value.trim(),
      price: Math.round(Number(price.value)),
      qty: Math.round(Number(qty.value)),
      discount: Math.round(Number(discount.value)),
      reason: reason.value.trim(),
    },
  })
}
</script>

<template>
  <BaseModal
    :open="isOpen"
    :title="isEditMode ? 'Koreksi Komponen Tagihan' : 'Tambah Komponen Biaya Tagihan'"
    :description="isEditMode ? editingItem?.name : 'Tambahkan biaya administrasi, ambulance, atau tindakan referensi yang disetujui.'"
    size="md"
    :persistent="submitting"
    @close="emit('close')"
  >
    <div class="space-y-4 text-sm">
      <div v-if="!isEditMode" class="space-y-3">
        <div>
          <label for="charge-jenis" class="mb-1.5 block text-xs font-semibold text-fg">Jenis Biaya</label>
          <select id="charge-jenis" v-model="jenis" :disabled="submitting" :class="fieldControlClass()">
            <option value="ADM">Administrasi / Biaya Tambahan Disetujui (ADM)</option>
            <option value="AMB">Ambulance (AMB)</option>
            <option value="TDK">Tindakan Layanan (TDK)</option>
          </select>
        </div>

        <label v-if="jenis === 'TDK'" class="flex items-center gap-2 text-xs text-fg">
          <input v-model="useProcedureCatalog" type="checkbox" :disabled="submitting" />
          <span>Ambil tarif resmi dari katalog Tindakan SIMRS</span>
        </label>

        <div v-if="jenis === 'TDK' && useProcedureCatalog" class="space-y-2 rounded-lg border border-line bg-canvas p-3">
          <div class="flex gap-2">
            <BaseInput
              v-model="procedureSearch"
              type="text"
              placeholder="Cari nama / kode tindakan..."
              :disabled="submitting"
              @keyup.enter="loadProcedureOptions"
            />
            <BaseButton size="sm" variant="secondary" :loading="loadingProcedures" @click="loadProcedureOptions">
              Cari
            </BaseButton>
          </div>
          <select
            v-model="selectedProcedureId"
            aria-label="Pilih Tindakan Referensi"
            :disabled="submitting"
            :class="fieldControlClass()"
          >
            <option value="">-- Pilih tindakan --</option>
            <option v-for="proc in procedureOptions" :key="proc.id" :value="proc.id">
              {{ proc.kode || proc.code || '-' }} - {{ proc.nama || proc.name }} ({{ formatRupiah(proc.harga ?? proc.price ?? 0) }})
            </option>
          </select>
        </div>
      </div>

      <BaseField
        v-if="isEditMode || !(jenis === 'TDK' && useProcedureCatalog)"
        id="charge-name"
        v-slot="field"
        label="Uraian Layanan / Biaya"
      >
        <BaseInput
          v-bind="field"
          v-model="name"
          type="text"
          :disabled="submitting || isEditMode"
          placeholder="Mis. Biaya Administrasi Rawat Jalan"
        />
      </BaseField>

      <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <BaseField id="charge-qty" v-slot="field" label="Jumlah">
          <BaseInput v-bind="field" v-model.number="qty" type="number" min="1" max="1000" :disabled="submitting" />
        </BaseField>
        <BaseField id="charge-price" v-slot="field" label="Harga Satuan (Rp)">
          <BaseInput
            v-bind="field"
            v-model.number="price"
            type="number"
            min="0"
            max="16000000"
            :disabled="submitting || (!isEditMode && jenis === 'TDK' && useProcedureCatalog)"
          />
        </BaseField>
        <BaseField id="charge-discount" v-slot="field" label="Diskon Item (Rp)">
          <BaseInput v-bind="field" v-model.number="discount" type="number" min="0" :disabled="submitting" />
        </BaseField>
      </div>

      <div class="flex items-center justify-between rounded-lg border border-line bg-canvas px-4 py-2.5 text-xs">
        <span class="text-fg-muted">Perkiraan Subtotal Bersih Item:</span>
        <strong class="font-mono text-sm text-fg">{{ formatRupiah(subtotalPreview) }}</strong>
      </div>

      <BaseField id="charge-reason" v-slot="field" label="Alasan Penambahan / Koreksi (Wajib)">
        <textarea
          v-bind="field"
          v-model="reason"
          rows="2"
          :disabled="submitting"
          placeholder="Catatan alasan untuk audit log..."
          class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-sm text-fg focus:border-primary focus:outline-none"
        />
      </BaseField>

      <p v-if="validationError" class="text-xs text-danger-strong">{{ validationError }}</p>
    </div>

    <template #footer>
      <BaseButton variant="secondary" :disabled="submitting" @click="emit('close')">Batal</BaseButton>
      <BaseButton variant="primary" :loading="submitting" :disabled="Boolean(validationError)" @click="handleSave">
        {{ isEditMode ? 'Simpan Koreksi' : 'Tambahkan Biaya' }}
      </BaseButton>
    </template>
  </BaseModal>
</template>
