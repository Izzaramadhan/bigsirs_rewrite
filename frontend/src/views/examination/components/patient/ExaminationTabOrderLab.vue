<script setup>
import { ref, computed, watch } from 'vue'
import ClinicalSelect from './ClinicalSelect.vue'

const props = defineProps({
  labOrders: {
    type: Array,
    default: () => [],
  },
  labCatalog: {
    type: Array,
    default: () => [],
  },
  doctors: {
    type: Array,
    default: () => [],
  },
  employees: {
    type: Array,
    default: () => [],
  },
  labHistory: {
    type: Array,
    default: () => [],
  },
  defaultDoctorId: {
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

const emit = defineEmits(['save-lab-order', 'cancel-lab-order'])

const selectedGroupIds = ref([])
const editingLabId = ref(null)
const doctorId = ref('')
const labDpjpId = ref('')
const labStaffId = ref('')
const notes = ref('')
const localErr = ref('')

const doctorSelectOptions = computed(() =>
  (Array.isArray(props.doctors) ? props.doctors : [])
    .filter((d) => d && d.id)
    .map((d) => ({
      value: String(d.id),
      label: d.name || `Dokter #${d.id}`,
    })),
)

const laboranSelectOptions = computed(() => {
  const list = (Array.isArray(props.employees) ? props.employees : []).filter((e) => e && e.id)
  const labRoles = list.filter((e) => {
    const pos = String(e.position_name || '').toLowerCase()
    return pos.includes('lab') || pos.includes('analis')
  })
  const source = labRoles.length > 0 ? labRoles : list
  return source.map((e) => ({
    value: String(e.id),
    label: e.position_name ? `${e.name} (${e.position_name})` : e.name,
  }))
})

watch(
  [() => props.defaultDoctorId, doctorSelectOptions, laboranSelectOptions],
  ([defDocId, docOpts, staffOpts]) => {
    if (!doctorId.value && defDocId && docOpts.some((o) => o.value === String(defDocId))) {
      doctorId.value = String(defDocId)
    } else if (!doctorId.value && docOpts.length > 0) {
      doctorId.value = docOpts[0].value
    }
    if (!labDpjpId.value && docOpts.length > 0) {
      labDpjpId.value = docOpts[0].value
    }
    if (!labStaffId.value && staffOpts.length > 0) {
      labStaffId.value = staffOpts[0].value
    }
  },
  { immediate: true },
)

const activeGroups = computed(() =>
  (Array.isArray(props.labCatalog) ? props.labCatalog : []).filter(
    (g) => g && g.id && (g.is_active === undefined || g.is_active),
  ),
)

const groupedCategories = computed(() => {
  const buckets = new Map()
  activeGroups.value.forEach((group) => {
    const catName = group.category_name || 'Lainnya'
    if (!buckets.has(catName)) {
      buckets.set(catName, {
        id: `CAT-${catName}`,
        category: catName,
        items: [],
      })
    }
    buckets.get(catName).items.push({
      groupId: Number(group.id),
      name: group.name,
      price: Number(group.price) || 0,
      itemsCount: Array.isArray(group.items) ? group.items.length : 0,
    })
  })
  return Array.from(buckets.values())
})

const leftCategories = computed(() =>
  groupedCategories.value.filter((_, idx) => idx % 2 === 0),
)

const rightCategories = computed(() =>
  groupedCategories.value.filter((_, idx) => idx % 2 === 1),
)

const groupMetaMap = computed(() => {
  const map = new Map()
  activeGroups.value.forEach((group) => {
    map.set(Number(group.id), {
      groupId: Number(group.id),
      name: group.name,
      category: group.category_name || 'Lainnya',
      price: Number(group.price) || 0,
    })
  })
  return map
})

const selectedRows = computed(() =>
  selectedGroupIds.value.map((id) => groupMetaMap.value.get(Number(id))).filter(Boolean),
)

const formatCurrency = (val) =>
  new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
  }).format(Number(val) || 0)

const isCategoryAllChecked = (cat) => {
  const ids = cat.items.map((it) => it.groupId)
  return ids.length > 0 && ids.every((id) => selectedGroupIds.value.includes(id))
}

const isCategoryIndeterminate = (cat) => {
  const ids = cat.items.map((it) => it.groupId)
  const count = ids.filter((id) => selectedGroupIds.value.includes(id)).length
  return count > 0 && count < ids.length
}

const toggleCategory = (cat) => {
  if (props.disabled || props.saving) return
  localErr.value = ''
  const ids = cat.items.map((it) => it.groupId)
  if (isCategoryAllChecked(cat)) {
    selectedGroupIds.value = selectedGroupIds.value.filter((id) => !ids.includes(id))
  } else {
    const next = new Set(selectedGroupIds.value)
    ids.forEach((id) => next.add(id))
    selectedGroupIds.value = Array.from(next)
  }
}

const toggleGroup = (groupId) => {
  if (props.disabled || props.saving) return
  localErr.value = ''
  const numId = Number(groupId)
  if (selectedGroupIds.value.includes(numId)) {
    selectedGroupIds.value = selectedGroupIds.value.filter((id) => id !== numId)
  } else {
    selectedGroupIds.value = [...selectedGroupIds.value, numId]
  }
}

const handleRemoveDraftRow = (groupId) => {
  selectedGroupIds.value = selectedGroupIds.value.filter((id) => id !== Number(groupId))
}

const resetDraft = () => {
  editingLabId.value = null
  selectedGroupIds.value = []
  notes.value = ''
  localErr.value = ''
}

const loadOrderIntoDraft = (order) => {
  if (props.disabled || props.saving || !order?.can_edit) return
  resetDraft()
  editingLabId.value = order.id
  notes.value = order.notes || ''
  if (order.doctor_id) doctorId.value = String(order.doctor_id)
  if (order.lab_doctor_id) labDpjpId.value = String(order.lab_doctor_id)
  if (order.laboran_id) labStaffId.value = String(order.laboran_id)
  const uniqueGroupIds = Array.from(
    new Set((Array.isArray(order.items) ? order.items : []).map((it) => Number(it.group_id)).filter(Boolean)),
  )
  selectedGroupIds.value = uniqueGroupIds
}

const uniqueOrderGroupsSummary = (order) => {
  const seen = new Map()
  ;(Array.isArray(order.items) ? order.items : []).forEach((it) => {
    const key = it.group_id || it.group_name || it.id
    if (!seen.has(key)) {
      seen.set(key, {
        key,
        groupName: it.group_name || it.item_name || '-',
        price: Number(it.price) || 0,
        items: [],
      })
    }
    if (it.item_name) {
      seen.get(key).items.push({
        name: it.item_name,
        result: it.result,
        unit: it.unit,
        status: it.status_pemeriksaan,
      })
    }
  })
  return Array.from(seen.values())
}

const handleSaveLab = () => {
  if (props.disabled || props.saving) return
  if (selectedRows.value.length === 0) {
    localErr.value = 'Pilih minimal 1 grup pemeriksaan pada daftar ORDER LABORATORIUM.'
    return
  }
  if (!doctorId.value) {
    localErr.value = 'Dokter pengirim wajib dipilih.'
    return
  }
  if (!labDpjpId.value) {
    localErr.value = 'DPJP Laboratorium wajib dipilih.'
    return
  }
  if (!labStaffId.value) {
    localErr.value = 'Staf Laboratorium Klinis wajib dipilih.'
    return
  }

  localErr.value = ''
  emit('save-lab-order', {
    labId: editingLabId.value,
    payload: {
      doctor_id: Number(doctorId.value),
      lab_doctor_id: Number(labDpjpId.value),
      laboran_id: Number(labStaffId.value),
      notes: notes.value.trim(),
      items: selectedRows.value.map((row) => ({
        group_id: row.groupId,
        note: '',
      })),
    },
    onSuccess: resetDraft,
  })
}
</script>

<template>
  <div class="clinical-workspace-panel lab-page-wrap">
    <!-- Section 1: RIWAYAT LABORATORIUM -->
    <div class="lab-card">
      <div class="lab-card-header">
        <span class="lab-card-title">RIWAYAT LABORATORIUM</span>
      </div>
      <div class="lab-history-body">
        <div v-if="labHistory.length === 0" class="lab-history-empty">
          Belum ada riwayat pemeriksaan laboratorium.
        </div>
        <div v-else class="lab-history-list">
          <div v-for="hist in labHistory" :key="hist.id" class="lab-hist-entry">
            <span class="font-mono font-semibold">{{ hist.date }}</span>
            <span>&mdash; {{ hist.unit }} ({{ hist.items.join(', ') }})</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Saved Lab Orders for Current Visit -->
    <div v-if="labOrders.length > 0" class="lab-card">
      <div class="lab-card-header">
        <span class="lab-card-title">ORDER LABORATORIUM TERSIMPAN ({{ labOrders.length }})</span>
      </div>
      <div class="lab-history-body">
        <div v-for="ord in labOrders" :key="ord.id" class="saved-lab-box">
          <div class="saved-lab-head">
            <div class="saved-lab-meta">
              <span class="font-mono font-bold">#{{ ord.id }}</span>
              <span class="cw-pill cw-pill--primary">{{ ord.status_pemeriksaan }}</span>
              <span class="font-mono font-bold">Estimasi: {{ formatCurrency(ord.estimated_total) }}</span>
            </div>
            <div class="saved-lab-actions">
              <button
                type="button"
                class="cw-btn-secondary"
                :disabled="disabled || saving || !ord.can_edit"
                @click="loadOrderIntoDraft(ord)"
              >
                Ubah
              </button>
              <button
                type="button"
                class="cw-btn-danger-icon"
                :disabled="disabled || saving || !ord.can_cancel"
                @click="emit('cancel-lab-order', ord.id)"
              >
                Batalkan
              </button>
            </div>
          </div>
          <ul class="saved-lab-items">
            <li v-for="grp in uniqueOrderGroupsSummary(ord)" :key="grp.key">
              <strong>{{ grp.groupName }}</strong>
              <span class="font-mono"> ({{ formatCurrency(grp.price) }})</span>
              <span v-if="grp.items.length">
                &mdash;
                <span v-for="(it, idx) in grp.items" :key="idx">
                  {{ it.name }}<template v-if="it.result"> [Hasil: {{ it.result }} {{ it.unit }}]</template><template v-if="idx < grp.items.length - 1">, </template>
                </span>
              </span>
            </li>
          </ul>
          <p v-if="!ord.can_edit" class="lab-history-empty" style="margin: 0.35rem 0 0;">
            Order laboratorium sudah diproses/memiliki hasil atau terintegrasi dan tidak dapat diubah/dibatalkan.
          </p>
        </div>
      </div>
    </div>

    <!-- Section 2: Selected Order Summary Table (No | Grup | Kategori | Estimasi Harga | Aksi) -->
    <div class="cw-table-wrap lab-summary-wrap">
      <table class="cw-table lab-summary-table">
        <thead>
          <tr>
            <th class="col-no">No</th>
            <th>Grup</th>
            <th>Kategori</th>
            <th>Tarif</th>
            <th class="col-aksi">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="selectedRows.length === 0">
            <td colspan="5" class="lab-empty-cell">Data Tidak Ada</td>
          </tr>
          <tr v-for="(row, idx) in selectedRows" v-else :key="row.groupId">
            <td class="font-mono col-no">{{ idx + 1 }}</td>
            <td class="font-semibold">{{ row.name }}</td>
            <td>{{ row.category }}</td>
            <td class="font-mono">{{ formatCurrency(row.price) }}</td>
            <td class="col-aksi">
              <button
                type="button"
                class="cw-btn-danger-icon"
                :disabled="disabled || saving"
                @click="handleRemoveDraftRow(row.groupId)"
              >
                Hapus
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Section 3: ORDER LABORATORIUM -->
    <div class="lab-card">
      <div class="lab-card-header lab-card-header--order">
        <span class="lab-card-title">
          {{ editingLabId ? `UBAH ORDER LABORATORIUM #${editingLabId}` : 'ORDER LABORATORIUM BARU' }}
        </span>
        <div style="display: flex; align-items: center; gap: 0.5rem;">
          <span v-if="selectedRows.length > 0" class="cw-pill cw-pill--primary font-mono">
            {{ selectedRows.length }} Dipilih
          </span>
          <button
            v-if="editingLabId"
            type="button"
            class="cw-btn-secondary"
            :disabled="saving"
            @click="resetDraft"
          >
            Batal Edit
          </button>
        </div>
      </div>

      <div class="lab-card-body">
        <div v-if="groupedCategories.length === 0" class="lab-history-empty" style="padding: 1rem 0;">
          Belum ada grup laboratorium aktif pada Master Data.
        </div>
        <div v-else class="lab-columns-grid">
          <div class="lab-masonry-col">
            <div
              v-for="cat in leftCategories"
              :key="cat.id"
              class="lab-cat-card"
            >
              <label class="lab-check-row lab-check-row--master">
                <input
                  type="checkbox"
                  class="lab-checkbox"
                  :checked="isCategoryAllChecked(cat)"
                  :indeterminate.prop="isCategoryIndeterminate(cat)"
                  :disabled="disabled || saving"
                  @change="toggleCategory(cat)"
                />
                <span class="lab-cat-title">{{ cat.category }}</span>
              </label>

              <div v-if="cat.items.length > 0" class="lab-children-list">
                <label
                  v-for="item in cat.items"
                  :key="item.groupId"
                  class="lab-check-row lab-check-row--child"
                >
                  <input
                    type="checkbox"
                    class="lab-checkbox"
                    :value="item.groupId"
                    :checked="selectedGroupIds.includes(item.groupId)"
                    :disabled="disabled || saving"
                    @change="toggleGroup(item.groupId)"
                  />
                  <span class="lab-item-label">
                    {{ item.name }}
                    <span class="font-mono" style="font-size: 0.78rem; color: #64748b;">({{ formatCurrency(item.price) }})</span>
                  </span>
                </label>
              </div>
            </div>
          </div>

          <div class="lab-masonry-col">
            <div
              v-for="cat in rightCategories"
              :key="cat.id"
              class="lab-cat-card"
            >
              <label class="lab-check-row lab-check-row--master">
                <input
                  type="checkbox"
                  class="lab-checkbox"
                  :checked="isCategoryAllChecked(cat)"
                  :indeterminate.prop="isCategoryIndeterminate(cat)"
                  :disabled="disabled || saving"
                  @change="toggleCategory(cat)"
                />
                <span class="lab-cat-title">{{ cat.category }}</span>
              </label>

              <div v-if="cat.items.length > 0" class="lab-children-list">
                <label
                  v-for="item in cat.items"
                  :key="item.groupId"
                  class="lab-check-row lab-check-row--child"
                >
                  <input
                    type="checkbox"
                    class="lab-checkbox"
                    :value="item.groupId"
                    :checked="selectedGroupIds.includes(item.groupId)"
                    :disabled="disabled || saving"
                    @change="toggleGroup(item.groupId)"
                  />
                  <span class="lab-item-label">
                    {{ item.name }}
                    <span class="font-mono" style="font-size: 0.78rem; color: #64748b;">({{ formatCurrency(item.price) }})</span>
                  </span>
                </label>
              </div>
            </div>
          </div>
        </div>

        <!-- Bottom Required Metadata Selects -->
        <div class="lab-meta-footer">
          <div class="lab-meta-row">
            <div class="lab-meta-field">
              <label class="lab-meta-label" for="lab-doctor-select">
                Dokter <span class="cw-req">*</span>
              </label>
              <div class="lab-meta-control">
                <ClinicalSelect
                  id="lab-doctor-select"
                  v-model="doctorId"
                  :options="doctorSelectOptions"
                  placeholder="-- Pilih Dokter --"
                />
              </div>
            </div>
          </div>

          <div class="lab-meta-row lab-meta-row--two">
            <div class="lab-meta-field">
              <label class="lab-meta-label" for="lab-dpjp-select">
                DPJP Laboratorium <span class="cw-req">*</span>
              </label>
              <div class="lab-meta-control">
                <ClinicalSelect
                  id="lab-dpjp-select"
                  v-model="labDpjpId"
                  :options="doctorSelectOptions"
                  placeholder="-- Pilih DPJP Laboratorium --"
                />
              </div>
            </div>

            <div class="lab-meta-field">
              <label class="lab-meta-label" for="lab-staff-select">
                Staf Laboratorium Klinis <span class="cw-req">*</span>
              </label>
              <div class="lab-meta-control">
                <ClinicalSelect
                  id="lab-staff-select"
                  v-model="labStaffId"
                  :options="laboranSelectOptions"
                  placeholder="-- Pilih Staf Laboratorium Klinis --"
                />
              </div>
            </div>
          </div>

          <p v-if="localErr" class="lab-err-text">{{ localErr }}</p>
        </div>
      </div>
    </div>

    <!-- Centered Save Button -->
    <div class="lab-submit-footer">
      <button
        type="button"
        class="cw-btn-primary btn-save-lab"
        :disabled="disabled || saving"
        @click="handleSaveLab"
      >
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
          <polyline points="17 21 17 13 7 13 7 21"></polyline>
          <polyline points="7 3 7 8 15 8"></polyline>
        </svg>
        <span>{{ saving ? 'Menyimpan...' : editingLabId ? 'Perbarui Order Lab' : 'Simpan Order Lab' }}</span>
      </button>
    </div>
  </div>
</template>

<style scoped>
.lab-page-wrap {
  display: flex;
  flex-direction: column;
  gap: 1.05rem;
}

.lab-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  overflow: visible;
}

.lab-card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  background: #f8fafc;
  border-bottom: 1px solid #e2e8f0;
  padding: 0.8rem 1.25rem;
  border-radius: 8px 8px 0 0;
}

.lab-card-title {
  font-size: 0.85rem;
  font-weight: 700;
  color: #334155;
  letter-spacing: 0.03em;
  text-transform: uppercase;
}

.lab-history-body {
  padding: 0.9rem 1.25rem;
}

.lab-history-empty {
  color: #94a3b8;
  font-size: 0.85rem;
}

.lab-history-list {
  display: flex;
  flex-direction: column;
  gap: 0.45rem;
  font-size: 0.85rem;
  color: #334155;
}

.lab-summary-wrap {
  border-radius: 8px;
}

.lab-summary-table th {
  font-size: 0.82rem;
  font-weight: 700;
  color: #334155;
  background: #f1f5f9;
}

.lab-summary-table td {
  font-size: 0.85rem;
  color: #334155;
  vertical-align: middle;
}

.col-no {
  width: 64px;
  text-align: center;
}

.col-aksi {
  width: 110px;
  text-align: center;
}

.lab-empty-cell {
  text-align: center;
  color: #94a3b8;
  padding: 0.9rem 1rem !important;
  font-size: 0.85rem;
}

.lab-card-body {
  padding: 1.25rem;
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.lab-columns-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1.15rem;
  align-items: start;
}

.lab-masonry-col {
  display: flex;
  flex-direction: column;
  gap: 0.95rem;
}

.lab-cat-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  padding: 0.9rem 1.15rem;
  transition: border-color 0.15s ease;
}

.lab-cat-card:hover {
  border-color: #cbd5e1;
}

.lab-check-row {
  display: inline-flex;
  align-items: center;
  gap: 0.55rem;
  cursor: pointer;
  user-select: none;
  line-height: 1.35;
}

.lab-check-row--master {
  width: 100%;
}

.lab-cat-title {
  font-size: 0.875rem;
  font-weight: 700;
  color: #1e293b;
}

.lab-children-list {
  display: flex;
  flex-direction: column;
  gap: 0.42rem;
  padding-left: 1.55rem;
  margin-top: 0.5rem;
}

.lab-item-label {
  font-size: 0.84rem;
  font-weight: 400;
  color: #334155;
}

.lab-checkbox {
  width: 15px;
  height: 15px;
  margin: 0;
  flex-shrink: 0;
  accent-color: #0d9488;
  cursor: pointer;
  border-radius: 3px;
}

.lab-meta-footer {
  border-top: 1px solid #e2e8f0;
  padding-top: 1.25rem;
  display: flex;
  flex-direction: column;
  gap: 0.95rem;
}

.lab-meta-row {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1.5rem;
  align-items: center;
}

.lab-meta-field {
  display: grid;
  grid-template-columns: 185px minmax(0, 1fr);
  gap: 0.75rem;
  align-items: center;
}

.lab-meta-label {
  font-size: 0.85rem;
  font-weight: 600;
  color: #334155;
  line-height: 1.35;
}

.lab-meta-control {
  min-width: 0;
}

.lab-err-text {
  color: #dc2626;
  font-size: 0.83rem;
  font-weight: 600;
  margin: 0;
}

.lab-submit-footer {
  display: flex;
  justify-content: center;
  padding-top: 0.35rem;
}

.btn-save-lab {
  min-width: 120px;
  height: 40px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.45rem;
  padding: 0 1.4rem;
  font-size: 0.875rem;
  font-weight: 600;
}

.btn-save-lab svg {
  width: 16px;
  height: 16px;
}

@media (max-width: 960px) {
  .lab-columns-grid,
  .lab-meta-row {
    grid-template-columns: minmax(0, 1fr);
    gap: 0.95rem;
  }

  .lab-meta-field {
    grid-template-columns: minmax(0, 1fr);
    gap: 0.35rem;
  }
}

.saved-lab-box {
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  padding: 0.85rem 1rem;
  margin-bottom: 0.75rem;
  background: #f8fafc;
}

.saved-lab-box:last-child {
  margin-bottom: 0;
}

.saved-lab-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  flex-wrap: wrap;
  margin-bottom: 0.45rem;
}

.saved-lab-meta {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  flex-wrap: wrap;
  font-size: 0.85rem;
}

.saved-lab-actions {
  display: flex;
  align-items: center;
  gap: 0.45rem;
}

.saved-lab-items {
  margin: 0.25rem 0 0 1.1rem;
  padding: 0;
  font-size: 0.84rem;
  color: #334155;
}
</style>
