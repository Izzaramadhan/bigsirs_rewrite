<script setup>
import { computed, ref } from 'vue';
import BaseAlert from '@/components/ui/BaseAlert.vue';
import BaseButton from '@/components/ui/BaseButton.vue';
import BaseModal from '@/components/ui/BaseModal.vue';

const props = defineProps({
  mode: { type: String, required: true },
  record: { type: Object, default: null },
  loading: { type: Boolean, default: false },
  saving: { type: Boolean, default: false },
  error: { type: String, default: '' },
  errors: { type: Object, default: () => ({}) },
  reload: { type: Boolean, default: false }
});

const emit = defineEmits(['close', 'save', 'reload']);
const MAX_QUANTITY = 2147483647;
const editable = computed(() => props.mode !== 'detail');
const title = computed(() => ({
  create: 'Catat Opname',
  edit: 'Edit Draf Opname',
  detail: 'Detail Opname'
})[props.mode]);
const systemQuantity = computed(() => {
  if (props.mode === 'edit') return props.record?.current_quantity;
  return props.record?.system_quantity ?? props.record?.stock;
});
const needsRecount = props.mode === 'edit' && props.record?.system_quantity !== props.record?.current_quantity;
const quantity = ref(needsRecount ? '' : (props.record?.counted_quantity ?? ''));
const notes = ref(props.record?.notes ?? '');
const difference = computed(() => quantity.value === '' || systemQuantity.value == null
  ? null
  : Number(quantity.value) - systemQuantity.value);

function submit() {
  if (props.saving || props.reload || systemQuantity.value == null) return;
  const countedQuantity = Number(quantity.value);
  if (quantity.value === '' || !Number.isInteger(countedQuantity) || countedQuantity < 0 || countedQuantity > MAX_QUANTITY || !notes.value.trim()) return;
  emit('save', { system_quantity: systemQuantity.value, counted_quantity: countedQuantity, notes: notes.value.trim() });
}

const formatDate = (date) => date ? new Date(date).toLocaleString('id-ID') : '—';
</script>

<template>
  <BaseModal :open="true" :title="title" :persistent="saving" @close="emit('close')">
    <p v-if="loading" role="status" class="text-sm text-fg-muted">Memuat data opname...</p>
    <div v-else class="grid gap-4">
      <BaseAlert v-if="error" tone="danger">
        {{ error }}
      </BaseAlert>
      <BaseButton v-if="reload" size="sm" variant="secondary" class="w-fit" @click="emit('reload')">
        Muat Ulang
      </BaseButton>
      <template v-if="record">
        <div class="rounded-lg border border-line bg-canvas p-3 text-sm text-fg">
          <p class="font-semibold">{{ record.medicine_name || record.medicine?.name || 'Sediaan' }}</p>
          <p class="mt-1 text-fg-muted">{{ record.warehouse_name || record.warehouse?.name || '—' }} · Batch {{ record.batch_number || '—' }}</p>
        </div>
        <dl class="grid grid-cols-2 gap-3 text-sm">
          <div>
            <dt class="text-fg-muted">Saldo sistem</dt>
            <dd class="font-semibold">{{ systemQuantity ?? '—' }} {{ record.unit_name }}</dd>
          </div>
          <div>
            <dt class="text-fg-muted">Selisih</dt>
            <dd class="font-semibold">{{ difference > 0 ? '+' : '' }}{{ difference ?? '—' }} {{ record.unit_name }}</dd>
          </div>
        </dl>
        <form v-if="editable" id="stock-opname-count-form" class="grid gap-3" @submit.prevent="submit">
          <BaseAlert v-if="systemQuantity == null" tone="danger">Batch stok sudah tidak aktif.</BaseAlert>
          <p v-else-if="needsRecount" class="text-sm text-fg-muted">
            Saldo berubah dari {{ record.system_quantity }} menjadi {{ systemQuantity }}. Hitung ulang stok fisik.
          </p>
          <p v-if="errors.stock_id" role="alert" class="text-sm text-danger">{{ errors.stock_id[0] }}</p>
          <div>
            <label for="opname-counted-quantity" class="form-label">Stok fisik</label>
            <input
              id="opname-counted-quantity"
              v-model="quantity"
              type="number"
              class="form-input"
              min="0"
              :max="MAX_QUANTITY"
              step="1"
              required
              :disabled="saving || reload || systemQuantity == null"
              :aria-invalid="Boolean(errors.counted_quantity)"
            />
            <p v-if="errors.counted_quantity" role="alert" class="mt-1 text-sm text-danger">{{ errors.counted_quantity[0] }}</p>
          </div>
          <div>
            <label for="opname-count-notes" class="form-label">Catatan</label>
            <textarea
              id="opname-count-notes"
              v-model.trim="notes"
              class="form-input"
              rows="3"
              maxlength="255"
              required
              :disabled="saving || reload || systemQuantity == null"
              :aria-invalid="Boolean(errors.notes)"
            />
            <p v-if="errors.notes" role="alert" class="mt-1 text-sm text-danger">{{ errors.notes[0] }}</p>
          </div>
        </form>
        <dl v-else class="grid grid-cols-2 gap-3 break-words text-sm">
          <div><dt class="text-fg-muted">Stok fisik</dt><dd>{{ record.counted_quantity }} {{ record.unit_name }}</dd></div>
          <div><dt class="text-fg-muted">Status</dt><dd>{{ record.status === 'applied' ? 'Diterapkan' : 'Draf' }}</dd></div>
          <div><dt class="text-fg-muted">Pencatat</dt><dd>{{ record.recorder_name || (record.status !== 'applied' && record.version === 1 ? (record.editor_name || 'Tidak diketahui') : 'Tidak diketahui') }}</dd></div>
          <div><dt class="text-fg-muted">Diterapkan oleh</dt><dd>{{ record.applied_by_name || '—' }}</dd></div>
          <div><dt class="text-fg-muted">Diterapkan pada</dt><dd>{{ formatDate(record.applied_at) }}</dd></div>
          <div class="col-span-2"><dt class="text-fg-muted">Catatan</dt><dd class="whitespace-pre-wrap">{{ record.notes }}</dd></div>
        </dl>
      </template>
    </div>
    <template #footer>
      <BaseButton variant="secondary" :disabled="saving" @click="emit('close')">{{ editable ? 'Batal' : 'Tutup' }}</BaseButton>
      <BaseButton
        v-if="editable && record && !loading"
        type="submit"
        form="stock-opname-count-form"
        :loading="saving"
        :disabled="reload || systemQuantity == null"
      >
        Simpan Draf
      </BaseButton>
    </template>
  </BaseModal>
</template>
