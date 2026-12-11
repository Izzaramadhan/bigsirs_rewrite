<script setup>
import { ref, computed, watch } from 'vue'
import ClinicalSelect from './ClinicalSelect.vue'

const props = defineProps({
  schedules: {
    type: Array,
    default: () => [],
  },
  specializations: {
    type: Array,
    default: () => [],
  },
  beds: {
    type: Array,
    default: () => [],
  },
  defaultPolyclinicId: {
    type: [Number, String],
    default: null,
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

const emit = defineEmits(['save-schedule', 'cancel-schedule'])

const pad2 = (n) => String(n).padStart(2, '0')
const formatNowLocalDatetime = () => {
  const now = new Date()
  return `${now.getFullYear()}-${pad2(now.getMonth() + 1)}-${pad2(now.getDate())}T${pad2(now.getHours())}:${pad2(now.getMinutes())}`
}

const editingId = ref(null)
const draft = ref({
  scheduledAt: formatNowLocalDatetime(),
  specializationId: '',
  procedureType: '',
  roomClassId: '',
  roomId: '',
  bedId: '',
})

const localErr = ref('')
const searchQuery = ref('')

const specialtyOptions = computed(() =>
  (Array.isArray(props.specializations) ? props.specializations : [])
    .filter((s) => s && s.id && (s.is_active === undefined || s.is_active))
    .map((s) => ({
      value: String(s.id),
      label: s.name || s.nama_spesialisasi || `Spesialisasi #${s.id}`,
    })),
)

const activeBeds = computed(() =>
  (Array.isArray(props.beds) ? props.beds : []).filter(
    (b) => b && b.id && (b.is_active === undefined || b.is_active) && b.availability !== 'terpakai',
  ),
)

const classOptions = computed(() => {
  const map = new Map()
  activeBeds.value.forEach((b) => {
    const rc = b.room?.room_class
    if (rc?.id && !map.has(String(rc.id))) {
      map.set(String(rc.id), { value: String(rc.id), label: rc.name })
    }
  })
  return Array.from(map.values())
})

const roomOptions = computed(() => {
  const map = new Map()
  activeBeds.value.forEach((b) => {
    if (!b.room?.id) return
    if (draft.value.roomClassId && String(b.room.room_class_id) !== draft.value.roomClassId) return
    const key = String(b.room.id)
    if (!map.has(key)) {
      const label = b.room?.ward?.name ? `${b.room.name} (${b.room.ward.name})` : b.room.name
      map.set(key, { value: key, label })
    }
  })
  return Array.from(map.values())
})

const bedOptions = computed(() =>
  activeBeds.value
    .filter((b) => {
      if (draft.value.roomId) return String(b.room_id) === draft.value.roomId
      if (draft.value.roomClassId) return String(b.room?.room_class_id) === draft.value.roomClassId
      return true
    })
    .map((b) => ({
      value: String(b.id),
      label: b.display_name || b.name || `Bed #${b.id}`,
    })),
)

watch(
  () => draft.value.roomClassId,
  () => {
    if (draft.value.roomId && !roomOptions.value.some((r) => r.value === draft.value.roomId)) {
      draft.value.roomId = ''
    }
    if (draft.value.bedId && !bedOptions.value.some((b) => b.value === draft.value.bedId)) {
      draft.value.bedId = ''
    }
  },
)

watch(
  () => draft.value.roomId,
  () => {
    if (draft.value.bedId && !bedOptions.value.some((b) => b.value === draft.value.bedId)) {
      draft.value.bedId = ''
    }
  },
)

const filteredRows = computed(() => {
  const rows = Array.isArray(props.schedules) ? props.schedules : []
  const q = searchQuery.value.trim().toLowerCase()
  if (!q) return rows
  return rows.filter((row) =>
    [
      row.booking_code,
      row.scheduled_at,
      row.room_name,
      row.bed_name,
      row.room_class_name,
      row.specialization_name,
      row.procedure_type,
    ].some((v) => String(v || '').toLowerCase().includes(q)),
  )
})

const resetDraft = () => {
  editingId.value = null
  draft.value = {
    scheduledAt: formatNowLocalDatetime(),
    specializationId: '',
    procedureType: '',
    roomClassId: '',
    roomId: '',
    bedId: '',
  }
  localErr.value = ''
}

const loadScheduleIntoDraft = (row) => {
  if (props.disabled || props.saving || !row?.can_edit) return
  resetDraft()
  editingId.value = row.id
  draft.value = {
    scheduledAt: row.scheduled_at ? row.scheduled_at.replace(' ', 'T').slice(0, 16) : formatNowLocalDatetime(),
    specializationId: row.specialization_id ? String(row.specialization_id) : '',
    procedureType: row.procedure_type || '',
    roomClassId: row.room_class_id ? String(row.room_class_id) : '',
    roomId: row.room_id ? String(row.room_id) : '',
    bedId: row.bed_id ? String(row.bed_id) : '',
  }
}

const handleSave = () => {
  if (props.disabled || props.saving) return
  if (!draft.value.scheduledAt) {
    localErr.value = 'Jadwal operasi wajib diisi.'
    return
  }
  if (!draft.value.specializationId) {
    localErr.value = 'Spesialisasi operasi wajib dipilih.'
    return
  }
  if (!draft.value.procedureType.trim()) {
    localErr.value = 'Jenis tindakan operasi wajib diisi.'
    return
  }
  if (!draft.value.bedId) {
    localErr.value = 'Bed ruang operasi wajib dipilih.'
    return
  }

  localErr.value = ''
  const normalizedDatetime =
    draft.value.scheduledAt.length === 16
      ? `${draft.value.scheduledAt.replace('T', ' ')}:00`
      : draft.value.scheduledAt.replace('T', ' ')

  emit('save-schedule', {
    scheduleId: editingId.value,
    payload: {
      bed_id: Number(draft.value.bedId),
      specialization_id: Number(draft.value.specializationId),
      polyclinic_id: props.defaultPolyclinicId ? Number(props.defaultPolyclinicId) : null,
      scheduled_at: normalizedDatetime,
      procedure_type: draft.value.procedureType.trim(),
    },
    onSuccess: resetDraft,
  })
}
</script>

<template>
  <div class="clinical-workspace-panel ops-page-wrap">
    <div class="ops-card">
      <div class="ops-card-header">
        <span class="ops-card-title">
          {{ editingId ? `UBAH JADWAL OPERASI IBS #${editingId}` : 'JADWAL OPERASI IBS' }}
        </span>
        <button
          v-if="editingId"
          type="button"
          class="cw-btn-secondary"
          :disabled="saving"
          @click="resetDraft"
        >
          Batal Edit
        </button>
      </div>

      <div class="ops-card-body">
        <div class="ops-form-grid">
          <div class="ops-form-col">
            <div class="ops-field-row">
              <label class="ops-label" for="ibs-schedule">
                Waktu Operasi <span class="cw-req">*</span>
              </label>
              <input
                id="ibs-schedule"
                v-model="draft.scheduledAt"
                type="datetime-local"
                class="cw-input font-mono"
                :disabled="disabled || saving"
              />
            </div>

            <div class="ops-field-row">
              <label class="ops-label" for="ibs-spesialisasi">
                Pilih Spesialisasi <span class="cw-req">*</span>
              </label>
              <ClinicalSelect
                id="ibs-spesialisasi"
                v-model="draft.specializationId"
                :options="specialtyOptions"
                placeholder="-- pilih spesialisasi --"
              />
            </div>

            <div class="ops-field-row ops-field-row--top">
              <label class="ops-label" for="ibs-tindakan">
                Jenis Tindakan <span class="cw-req">*</span>
              </label>
              <textarea
                id="ibs-tindakan"
                v-model="draft.procedureType"
                rows="2"
                class="cw-textarea ops-textarea"
                placeholder="Masukkan jenis tindakan operasi IBS..."
                :disabled="disabled || saving"
              ></textarea>
            </div>
          </div>

          <div class="ops-form-col">
            <div class="ops-field-row">
              <label class="ops-label" for="ibs-kelas">Filter Kelas</label>
              <ClinicalSelect
                id="ibs-kelas"
                v-model="draft.roomClassId"
                :options="classOptions"
                placeholder="-- semua kelas --"
              />
            </div>

            <div class="ops-field-row">
              <label class="ops-label" for="ibs-kamar">Filter Kamar</label>
              <ClinicalSelect
                id="ibs-kamar"
                v-model="draft.roomId"
                :options="roomOptions"
                placeholder="-- semua kamar --"
              />
            </div>

            <div class="ops-field-row">
              <label class="ops-label" for="ibs-bed">
                Pilih Bed <span class="cw-req">*</span>
              </label>
              <ClinicalSelect
                id="ibs-bed"
                v-model="draft.bedId"
                :options="bedOptions"
                placeholder="-- pilih bed tersedia --"
              />
            </div>
          </div>
        </div>

        <p v-if="localErr" class="ops-err-text">{{ localErr }}</p>

        <div class="ops-submit-row">
          <button
            type="button"
            class="cw-btn-primary btn-save-ops btn-save-ibs"
            :disabled="disabled || saving"
            @click="handleSave"
          >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
              <polyline points="17 21 17 13 7 13 7 21"></polyline>
              <polyline points="7 3 7 8 15 8"></polyline>
            </svg>
            <span>{{ saving ? 'Menyimpan...' : editingId ? 'Perbarui Jadwal IBS' : 'Simpan Jadwal IBS' }}</span>
          </button>
        </div>

        <hr class="ops-divider" />

        <div class="ops-table-toolbar">
          <div class="ops-records-ctrl">
            <span>Total jadwal kunjungan: <strong>{{ filteredRows.length }}</strong></span>
          </div>

          <div class="ops-search-ctrl">
            <label for="ibs-search">Search:</label>
            <input
              id="ibs-search"
              v-model="searchQuery"
              type="search"
              class="cw-input ops-search-input"
              autocomplete="off"
            />
          </div>
        </div>

        <div class="cw-table-wrap">
          <table class="cw-table ops-table ibs-table">
            <thead>
              <tr>
                <th class="col-no">No.</th>
                <th>Kode Booking</th>
                <th>Jadwal Operasi</th>
                <th>Kamar / Bed</th>
                <th>Spesialisasi</th>
                <th>Jenis Tindakan</th>
                <th>Status</th>
                <th class="col-aksi">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="filteredRows.length === 0">
                <td colspan="8" class="ops-empty-cell">Belum ada jadwal operasi IBS pada kunjungan ini.</td>
              </tr>
              <tr v-for="(row, idx) in filteredRows" v-else :key="row.id">
                <td class="font-mono col-no">{{ idx + 1 }}</td>
                <td class="font-mono">{{ row.booking_code }}</td>
                <td class="font-mono">{{ row.scheduled_at }}</td>
                <td>
                  <div class="ops-room-cell">
                    <span class="font-semibold">{{ row.room_name || '-' }}</span>
                    <span class="ops-room-sub">{{ row.bed_name }} &bull; {{ row.room_class_name }}</span>
                  </div>
                </td>
                <td>{{ row.specialization_name || '-' }}</td>
                <td>{{ row.procedure_type }}</td>
                <td>
                  <span class="cw-pill cw-pill--primary">
                    {{ row.is_performed ? 'Terlaksana' : 'Terjadwal' }}
                  </span>
                </td>
                <td class="col-aksi">
                  <div style="display: flex; gap: 0.4rem; justify-content: center;">
                    <button
                      type="button"
                      class="cw-btn-secondary"
                      :disabled="disabled || saving || !row.can_edit"
                      @click="loadScheduleIntoDraft(row)"
                    >
                      Ubah
                    </button>
                    <button
                      type="button"
                      class="cw-btn-danger-icon"
                      :disabled="disabled || saving || !row.can_cancel"
                      @click="emit('cancel-schedule', row.id)"
                    >
                      Batalkan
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
.ops-page-wrap {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.ops-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  overflow: visible;
}

.ops-card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  background: #f8fafc;
  border-bottom: 1px solid #e2e8f0;
  padding: 0.85rem 1.25rem;
  border-radius: 8px 8px 0 0;
}

.ops-card-title {
  font-size: 0.85rem;
  font-weight: 700;
  color: #334155;
  letter-spacing: 0.03em;
  text-transform: uppercase;
}

.ops-card-body {
  padding: 1.5rem 1.75rem 1.35rem;
  display: flex;
  flex-direction: column;
  gap: 1.15rem;
}

.ops-form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 2.25rem;
  align-items: start;
}

.ops-form-col {
  display: flex;
  flex-direction: column;
  gap: 0.95rem;
}

.ops-field-row {
  display: grid;
  grid-template-columns: 165px minmax(0, 1fr);
  gap: 0.85rem;
  align-items: center;
}

.ops-field-row--top {
  align-items: flex-start;
}

.ops-field-row--top .ops-label {
  padding-top: 0.55rem;
}

.ops-label {
  font-size: 0.85rem;
  font-weight: 600;
  color: #334155;
  text-align: right;
  line-height: 1.35;
}

.ops-textarea {
  min-height: 58px;
  resize: vertical;
}

.ops-err-text {
  color: #dc2626;
  font-size: 0.83rem;
  font-weight: 600;
  text-align: center;
  margin: 0;
}

.ops-submit-row {
  display: flex;
  justify-content: center;
  padding-top: 0.25rem;
}

.btn-save-ops {
  min-width: 118px;
  height: 40px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.45rem;
  padding: 0 1.4rem;
  font-size: 0.875rem;
  font-weight: 600;
}

.btn-save-ops svg {
  width: 16px;
  height: 16px;
}

.ops-divider {
  border: none;
  border-top: 1px solid #e2e8f0;
  margin: 0.35rem 0 0.15rem;
}

.ops-table-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  flex-wrap: wrap;
}

.ops-records-ctrl {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.84rem;
  color: #475569;
  font-weight: 500;
}

.ops-per-page-select {
  width: auto;
  min-width: 68px;
  height: 36px;
  padding: 0.25rem 0.65rem;
  font-size: 0.84rem;
}

.ops-search-ctrl {
  display: inline-flex;
  align-items: center;
  gap: 0.55rem;
  font-size: 0.84rem;
  color: #475569;
  font-weight: 500;
}

.ops-search-input {
  width: 210px;
  height: 36px;
  font-size: 0.84rem;
}

.ops-table th {
  font-size: 0.82rem;
  font-weight: 700;
  color: #334155;
  background: #f8fafc;
  white-space: nowrap;
}

.ops-table td {
  font-size: 0.84rem;
  color: #334155;
  vertical-align: middle;
}

.sortable-th {
  cursor: pointer;
  user-select: none;
}

.sortable-th:hover {
  background: #f1f5f9 !important;
}

.sort-icon {
  margin-left: 0.35rem;
  color: #94a3b8;
  font-size: 0.78rem;
}

.col-no {
  width: 64px;
  text-align: center;
}

.col-aksi {
  width: 96px;
  text-align: center;
}

.ops-empty-cell {
  text-align: center;
  color: #64748b;
  padding: 1rem !important;
  font-size: 0.85rem;
}

.ops-room-cell {
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
}

.ops-room-sub {
  font-size: 0.76rem;
  color: #64748b;
}

.ops-table-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  flex-wrap: wrap;
}

.ops-entries-info {
  font-size: 0.82rem;
  color: #64748b;
}

.ops-pager {
  display: inline-flex;
  gap: 0.5rem;
}

.ops-page-btn {
  height: 32px;
  padding: 0 0.75rem;
  font-size: 0.8rem;
}

@media (max-width: 960px) {
  .ops-form-grid {
    grid-template-columns: minmax(0, 1fr);
    gap: 1rem;
  }

  .ops-field-row {
    grid-template-columns: minmax(0, 1fr);
    gap: 0.35rem;
  }

  .ops-label {
    text-align: left;
  }
}
</style>

