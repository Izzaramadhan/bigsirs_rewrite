<script setup>
import { ref, computed } from 'vue'
import ClinicalSelect from './ClinicalSelect.vue'

const props = defineProps({
  vkLogs: {
    type: Array,
    default: () => [],
  },
  procedures: {
    type: Array,
    default: () => [],
  },
  saving: {
    type: Boolean,
    default: false,
  },
  disabled: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['save-vk-log', 'delete-vk-log'])

const editingId = ref(null)
const draft = ref({
  procedureOrderId: '',
  qty: 1,
  time: '08:00',
  responseTime: '08:15',
  morningQty: 0,
  morningTime: '00:00',
  morningResponse: '',
  afternoonQty: 0,
  afternoonTime: '00:00',
  afternoonResponse: '',
  nightQty: 0,
  nightTime: '00:00',
  nightResponse: '',
})
const localErr = ref('')

const procedureOptions = computed(() =>
  (Array.isArray(props.procedures) ? props.procedures : [])
    .filter((p) => p && p.id)
    .map((p) => ({
      value: String(p.id),
      label: `${p.code || 'TDK'} - ${p.name} (Qty: ${p.qty ?? 1})`,
    })),
)

const resetDraft = () => {
  editingId.value = null
  draft.value = {
    procedureOrderId: '',
    qty: 1,
    time: '08:00',
    responseTime: '08:15',
    morningQty: 0,
    morningTime: '00:00',
    morningResponse: '',
    afternoonQty: 0,
    afternoonTime: '00:00',
    afternoonResponse: '',
    nightQty: 0,
    nightTime: '00:00',
    nightResponse: '',
  }
  localErr.value = ''
}

const loadIntoDraft = (row) => {
  if (props.disabled || props.saving) return
  editingId.value = row.id
  draft.value = {
    procedureOrderId: String(row.procedure_order_id),
    qty: Number(row.qty) || 1,
    time: String(row.time || '08:00').slice(0, 5),
    responseTime: String(row.response_time || '00:00').slice(0, 5),
    morningQty: Number(row.morning_qty) || 0,
    morningTime: String(row.morning_time || '00:00').slice(0, 5),
    morningResponse: row.morning_response || '',
    afternoonQty: Number(row.afternoon_qty) || 0,
    afternoonTime: String(row.afternoon_time || '00:00').slice(0, 5),
    afternoonResponse: row.afternoon_response || '',
    nightQty: Number(row.night_qty) || 0,
    nightTime: String(row.night_time || '00:00').slice(0, 5),
    nightResponse: row.night_response || '',
  }
}

const handleSave = () => {
  if (props.disabled || props.saving) return
  if (!draft.value.procedureOrderId) {
    localErr.value = 'Pilih tindakan kunjungan terlebih dahulu sebelum mencatat waktu penatalaksanaan VK.'
    return
  }
  if ((Number(draft.value.qty) || 0) < 1) {
    localErr.value = 'Jumlah tindakan VK minimal 1.'
    return
  }
  if (!draft.value.time) {
    localErr.value = 'Jam tindakan VK wajib diisi.'
    return
  }

  localErr.value = ''
  emit('save-vk-log', {
    vkLogId: editingId.value,
    payload: {
      procedure_order_id: Number(draft.value.procedureOrderId),
      qty: Number(draft.value.qty) || 1,
      time: draft.value.time,
      response_time: draft.value.responseTime || '00:00',
      morning_qty: Number(draft.value.morningQty) || 0,
      morning_time: draft.value.morningTime || '00:00',
      morning_response: draft.value.morningResponse.trim(),
      afternoon_qty: Number(draft.value.afternoonQty) || 0,
      afternoon_time: draft.value.afternoonTime || '00:00',
      afternoon_response: draft.value.afternoonResponse.trim(),
      night_qty: Number(draft.value.nightQty) || 0,
      night_time: draft.value.nightTime || '00:00',
      night_response: draft.value.nightResponse.trim(),
    },
    onSuccess: resetDraft,
  })
}
</script>

<template>
  <div class="clinical-workspace-panel vk-page-wrap">
    <div class="vk-card">
      <div class="vk-card-header">
        <span class="vk-card-title">
          {{ editingId ? `UBAH PENATALAKSANAAN VK #${editingId}` : 'WAKTU & PENATALAKSANAAN VK' }}
        </span>
        <button v-if="editingId" type="button" class="cw-btn-secondary" :disabled="saving" @click="resetDraft">
          Batal Edit
        </button>
      </div>

      <div class="vk-card-body">
        <p v-if="procedureOptions.length === 0" class="vk-info-note">
          Belum ada tindakan medis tercatat pada kunjungan ini. Tambahkan tindakan di tab <strong>TINDAKAN</strong> terlebih dahulu.
        </p>

        <div class="vk-form-grid">
          <div class="vk-field">
            <label class="cw-label" for="vk-procedure">Tindakan Kunjungan <span class="cw-req">*</span></label>
            <ClinicalSelect
              id="vk-procedure"
              v-model="draft.procedureOrderId"
              :options="procedureOptions"
              placeholder="-- pilih tindakan kunjungan --"
            />
          </div>

          <div class="vk-field">
            <label class="cw-label" for="vk-qty">Jumlah <span class="cw-req">*</span></label>
            <input id="vk-qty" v-model.number="draft.qty" type="number" min="1" class="cw-input font-mono" :disabled="disabled || saving" />
          </div>

          <div class="vk-field">
            <label class="cw-label" for="vk-time">Jam Pelaksanaan <span class="cw-req">*</span></label>
            <input id="vk-time" v-model="draft.time" type="time" class="cw-input font-mono" :disabled="disabled || saving" />
          </div>

          <div class="vk-field">
            <label class="cw-label" for="vk-response">Jam Respon</label>
            <input id="vk-response" v-model="draft.responseTime" type="time" class="cw-input font-mono" :disabled="disabled || saving" />
          </div>
        </div>

        <div class="vk-shift-grid">
          <div class="vk-shift-box">
            <span class="vk-shift-title">Shift Pagi</span>
            <input v-model.number="draft.morningQty" type="number" min="0" class="cw-input font-mono" placeholder="Jml" :disabled="disabled || saving" />
            <input v-model="draft.morningTime" type="time" class="cw-input font-mono" :disabled="disabled || saving" />
            <input v-model="draft.morningResponse" type="text" class="cw-input" placeholder="Respon pagi..." :disabled="disabled || saving" />
          </div>
          <div class="vk-shift-box">
            <span class="vk-shift-title">Shift Siang</span>
            <input v-model.number="draft.afternoonQty" type="number" min="0" class="cw-input font-mono" placeholder="Jml" :disabled="disabled || saving" />
            <input v-model="draft.afternoonTime" type="time" class="cw-input font-mono" :disabled="disabled || saving" />
            <input v-model="draft.afternoonResponse" type="text" class="cw-input" placeholder="Respon siang..." :disabled="disabled || saving" />
          </div>
          <div class="vk-shift-box">
            <span class="vk-shift-title">Shift Malam</span>
            <input v-model.number="draft.nightQty" type="number" min="0" class="cw-input font-mono" placeholder="Jml" :disabled="disabled || saving" />
            <input v-model="draft.nightTime" type="time" class="cw-input font-mono" :disabled="disabled || saving" />
            <input v-model="draft.nightResponse" type="text" class="cw-input" placeholder="Respon malam..." :disabled="disabled || saving" />
          </div>
        </div>

        <p v-if="localErr" class="vk-err-text">{{ localErr }}</p>

        <div class="vk-submit-row">
          <button type="button" class="cw-btn-primary btn-save-vk" :disabled="disabled || saving" @click="handleSave">
            <span>{{ saving ? 'Menyimpan...' : editingId ? 'Perbarui Log VK' : 'Simpan Log VK' }}</span>
          </button>
        </div>

        <div class="cw-table-wrap">
          <table class="cw-table vk-table">
            <thead>
              <tr>
                <th>Tindakan</th>
                <th>Jumlah</th>
                <th>Jam / Respon</th>
                <th>Catatan Shift</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="vkLogs.length === 0">
                <td colspan="5" class="vk-empty-cell">Belum ada catatan waktu penatalaksanaan VK.</td>
              </tr>
              <tr v-for="row in vkLogs" v-else :key="row.id">
                <td>
                  <strong>{{ row.procedure_name || '-' }}</strong>
                  <div class="font-mono" style="font-size: 0.78rem; color: #64748b;">{{ row.procedure_code }}</div>
                </td>
                <td class="font-mono">{{ row.qty }}</td>
                <td class="font-mono">{{ row.time }} / {{ row.response_time }}</td>
                <td style="font-size: 0.82rem;">
                  <div>Pagi: {{ row.morning_qty }} ({{ row.morning_response || '-' }})</div>
                  <div>Siang: {{ row.afternoon_qty }} ({{ row.afternoon_response || '-' }})</div>
                  <div>Malam: {{ row.night_qty }} ({{ row.night_response || '-' }})</div>
                </td>
                <td>
                  <div style="display: flex; gap: 0.4rem;">
                    <button type="button" class="cw-btn-secondary" :disabled="disabled || saving" @click="loadIntoDraft(row)">
                      Ubah
                    </button>
                    <button type="button" class="cw-btn-danger-icon" :disabled="disabled || saving" @click="emit('delete-vk-log', row.id)">
                      Hapus
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.vk-page-wrap {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}
.vk-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
}
.vk-card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  background: #f8fafc;
  border-bottom: 1px solid #e2e8f0;
  padding: 0.85rem 1.25rem;
}
.vk-card-title {
  font-size: 0.85rem;
  font-weight: 700;
  color: #334155;
  text-transform: uppercase;
}
.vk-card-body {
  padding: 1.25rem;
  display: flex;
  flex-direction: column;
  gap: 1rem;
}
.vk-info-note {
  margin: 0;
  padding: 0.75rem 1rem;
  border-radius: 6px;
  background: #fffbeb;
  border: 1px solid #fde68a;
  color: #92400e;
  font-size: 0.84rem;
}
.vk-form-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 0.85rem;
}
.vk-field {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}
.vk-shift-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.85rem;
}
.vk-shift-box {
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  padding: 0.75rem;
  display: flex;
  flex-direction: column;
  gap: 0.45rem;
  background: #f8fafc;
}
.vk-shift-title {
  font-size: 0.8rem;
  font-weight: 700;
  color: #475569;
}
.vk-err-text {
  color: #dc2626;
  font-size: 0.84rem;
  font-weight: 600;
  margin: 0;
}
.vk-submit-row {
  display: flex;
  justify-content: center;
}
.vk-empty-cell {
  text-align: center;
  color: #94a3b8;
  padding: 1.2rem;
}
@media (max-width: 900px) {
  .vk-form-grid,
  .vk-shift-grid {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
