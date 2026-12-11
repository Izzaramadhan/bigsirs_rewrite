<script setup>
import { ref, computed } from 'vue'

const props = defineProps({
  radiologyOrders: {
    type: Array,
    default: () => [],
  },
  radiologyCatalog: {
    type: Array,
    default: () => [],
  },
  radiologyHistory: {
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

const emit = defineEmits(['save-radiology-order', 'cancel-radiology-order'])

const selectedGroupIds = ref([])
const editingRadiologyId = ref(null)
const notes = ref('')
const sectionErrors = ref({ umum: '', koas: '' })

const activeGroups = computed(() =>
  (Array.isArray(props.radiologyCatalog) ? props.radiologyCatalog : []).filter(
    (g) => g && g.id && (g.is_active === undefined || g.is_active),
  ),
)

const sectionsConfig = computed(() => {
  const buildGrouped = (items) => {
    const map = new Map()
    items.forEach((group) => {
      const catName = group.category?.name || 'Radiologi'
      if (!map.has(catName)) {
        map.set(catName, {
          id: `RAD-CAT-${catName}`,
          category: catName,
          items: [],
        })
      }
      map.get(catName).items.push({
        groupId: Number(group.id),
        name: group.name,
        typeName: group.type?.name || 'Umum/Residen',
        price: (Number(group.price) || 0) + (Number(group.interpretation_price) || 0),
      })
    })
    return Array.from(map.values())
  }

  const koasItems = activeGroups.value.filter((g) =>
    String(g.type?.name || '').toLowerCase().includes('koas'),
  )
  const umumItems = activeGroups.value.filter(
    (g) => !String(g.type?.name || '').toLowerCase().includes('koas'),
  )

  const list = [
    {
      key: 'umum',
      title: 'ORDER ITEM RADIOLOGI UMUM/RESIDEN',
      keterangan: 'Umum/Residen',
      btnClass: 'btn-save-rad-umum',
      categories: buildGrouped(umumItems),
    },
  ]
  if (koasItems.length > 0) {
    list.push({
      key: 'koas',
      title: 'ORDER ITEM RADIOLOGI KOAS',
      keterangan: 'Koas',
      btnClass: 'btn-save-rad-koas',
      categories: buildGrouped(koasItems),
    })
  }
  return list
})

const groupMetaMap = computed(() => {
  const map = new Map()
  sectionsConfig.value.forEach((sec) => {
    sec.categories.forEach((cat) => {
      cat.items.forEach((it) => {
        map.set(it.groupId, {
          groupId: it.groupId,
          name: it.name,
          category: cat.category,
          section: sec.key,
          keterangan: it.typeName || sec.keterangan,
          price: it.price,
        })
      })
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

const countSelectedBySection = (sectionKey) =>
  selectedRows.value.filter((row) => row.section === sectionKey).length

const toggleGroup = (groupId, sectionKey) => {
  if (props.disabled || props.saving) return
  sectionErrors.value = { ...sectionErrors.value, [sectionKey]: '' }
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
  editingRadiologyId.value = null
  selectedGroupIds.value = []
  notes.value = ''
  sectionErrors.value = { umum: '', koas: '' }
}

const loadOrderIntoDraft = (order) => {
  if (props.disabled || props.saving || !order?.can_edit) return
  resetDraft()
  editingRadiologyId.value = order.id
  notes.value = order.notes || ''
  selectedGroupIds.value = Array.from(
    new Set((Array.isArray(order.items) ? order.items : []).map((it) => Number(it.group_id)).filter(Boolean)),
  )
}

const handleSaveSection = (sec) => {
  if (props.disabled || props.saving) return
  const sectionRows = selectedRows.value.filter((row) => row.section === sec.key)
  if (sectionRows.length === 0) {
    sectionErrors.value = {
      ...sectionErrors.value,
      [sec.key]: `Pilih minimal 1 pemeriksaan pada ${sec.title}.`,
    }
    return
  }

  sectionErrors.value = { ...sectionErrors.value, [sec.key]: '' }
  emit('save-radiology-order', {
    radiologyId: editingRadiologyId.value,
    payload: {
      doctor_id: props.defaultDoctorId ? Number(props.defaultDoctorId) : null,
      notes: notes.value.trim() || sec.keterangan,
      items: sectionRows.map((row) => ({
        group_id: row.groupId,
        note: sec.keterangan,
      })),
    },
    onSuccess: resetDraft,
  })
}
</script>

<template>
  <div class="clinical-workspace-panel rad-page-wrap">
    <!-- Section 1: RIWAYAT RADIOLOGI -->
    <div class="rad-card">
      <div class="rad-card-header">
        <span class="rad-card-title">RIWAYAT RADIOLOGI</span>
      </div>
      <div class="rad-history-body">
        <div v-if="radiologyHistory.length === 0" class="rad-history-empty">
          Belum ada riwayat pemeriksaan radiologi.
        </div>
        <div v-else class="rad-history-list">
          <div v-for="hist in radiologyHistory" :key="hist.id" class="rad-hist-entry">
            <span class="font-mono font-semibold">{{ hist.date }}</span>
            <span>&mdash; {{ hist.unit }} ({{ hist.items.join(', ') }})</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Saved Radiology Orders for Current Visit -->
    <div v-if="radiologyOrders.length > 0" class="rad-card">
      <div class="rad-card-header">
        <span class="rad-card-title">ORDER RADIOLOGI TERSIMPAN ({{ radiologyOrders.length }})</span>
      </div>
      <div class="rad-history-body">
        <div v-for="ord in radiologyOrders" :key="ord.id" class="saved-rad-box">
          <div class="saved-rad-head">
            <div class="saved-rad-meta">
              <span class="font-mono font-bold">#{{ ord.id }}</span>
              <span class="cw-pill cw-pill--primary">{{ ord.status_pemeriksaan }}</span>
              <span class="font-mono font-bold">Estimasi: {{ formatCurrency(ord.estimated_total) }}</span>
            </div>
            <div class="saved-rad-actions">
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
                @click="emit('cancel-radiology-order', ord.id)"
              >
                Batalkan
              </button>
            </div>
          </div>
          <ul class="saved-rad-items">
            <li v-for="it in ord.items" :key="it.id">
              <strong>{{ it.group_name }}</strong>
              <span v-if="it.category_name"> ({{ it.category_name }})</span>
              <span class="font-mono"> &bull; {{ formatCurrency(it.price) }}</span>
              <span v-if="it.interpretasi === 1" class="cw-pill cw-pill--primary">Sudah Diinterpretasi</span>
            </li>
          </ul>
          <p v-if="!ord.can_edit" class="rad-history-empty" style="margin: 0.35rem 0 0;">
            Order radiologi sudah diperiksa/diinterpretasi atau terintegrasi dan tidak dapat diubah/dibatalkan.
          </p>
        </div>
      </div>
    </div>

    <!-- Section 2: 5-Column Summary Table (No | Grup | Kategori | Keterangan | Aksi) -->
    <div class="cw-table-wrap rad-summary-wrap">
      <table class="cw-table rad-summary-table">
        <thead>
          <tr>
            <th class="col-no">No</th>
            <th>Grup</th>
            <th>Kategori</th>
            <th>Keterangan</th>
            <th>Tarif</th>
            <th class="col-aksi">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="selectedRows.length === 0">
            <td colspan="6" class="rad-empty-cell">Data Tidak Ada</td>
          </tr>
          <tr v-for="(row, idx) in selectedRows" v-else :key="row.groupId">
            <td class="font-mono col-no">{{ idx + 1 }}</td>
            <td class="font-semibold">{{ row.name }}</td>
            <td>{{ row.category }}</td>
            <td>
              <span
                class="rad-ket-badge"
                :class="row.section === 'koas' ? 'rad-ket-badge--koas' : 'rad-ket-badge--umum'"
              >
                {{ row.keterangan }}
              </span>
            </td>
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

    <!-- Section 3 & 4: ORDER ITEM RADIOLOGI -->
    <div v-if="editingRadiologyId" class="rad-card">
      <div class="rad-card-header">
        <span class="rad-card-title">MODE UBAH ORDER RADIOLOGI #{{ editingRadiologyId }}</span>
        <button type="button" class="cw-btn-secondary" :disabled="saving" @click="resetDraft">
          Batal Edit
        </button>
      </div>
    </div>

    <div
      v-for="sec in sectionsConfig"
      :key="sec.key"
      class="rad-card"
      :data-section="sec.key"
    >
      <div class="rad-card-header">
        <span class="rad-card-title">{{ sec.title }}</span>
        <span v-if="countSelectedBySection(sec.key) > 0" class="cw-pill cw-pill--primary font-mono">
          {{ countSelectedBySection(sec.key) }} Dipilih
        </span>
      </div>

      <div class="rad-card-body">
        <div v-if="sec.categories.length === 0" class="rad-history-empty" style="padding: 1rem 0;">
          Belum ada grup radiologi aktif pada Master Data.
        </div>
        <div v-else class="rad-categories-grid">
          <div
            v-for="cat in sec.categories"
            :key="cat.id"
            class="rad-cat-card"
          >
            <div class="rad-cat-heading">{{ cat.category }}</div>

            <div class="rad-items-list">
              <label
                v-for="item in cat.items"
                :key="item.groupId"
                class="rad-check-row"
              >
                <input
                  type="checkbox"
                  class="rad-checkbox"
                  :value="item.groupId"
                  :checked="selectedGroupIds.includes(item.groupId)"
                  :disabled="disabled || saving"
                  @change="toggleGroup(item.groupId, sec.key)"
                />
                <span class="rad-item-label">
                  {{ item.name }}
                  <span class="font-mono" style="font-size: 0.78rem; color: #64748b;">({{ formatCurrency(item.price) }})</span>
                </span>
              </label>
            </div>
          </div>
        </div>

        <p v-if="sectionErrors[sec.key]" class="rad-err-text">{{ sectionErrors[sec.key] }}</p>

        <div class="rad-section-footer">
          <button
            type="button"
            class="cw-btn-primary btn-save-rad"
            :class="sec.btnClass"
            :disabled="disabled || saving"
            @click="handleSaveSection(sec)"
          >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
              <polyline points="17 21 17 13 7 13 7 21"></polyline>
              <polyline points="7 3 7 8 15 8"></polyline>
            </svg>
            <span>{{ saving ? 'Menyimpan...' : editingRadiologyId ? 'Perbarui Order Rad' : 'Simpan' }}</span>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.rad-page-wrap {
  display: flex;
  flex-direction: column;
  gap: 1.05rem;
}

.rad-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  overflow: visible;
}

.rad-card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  background: #f8fafc;
  border-bottom: 1px solid #e2e8f0;
  padding: 0.8rem 1.25rem;
  border-radius: 8px 8px 0 0;
}

.rad-card-title {
  font-size: 0.85rem;
  font-weight: 700;
  color: #334155;
  letter-spacing: 0.03em;
  text-transform: uppercase;
}

.rad-history-body {
  padding: 0.9rem 1.25rem;
}

.rad-history-empty {
  color: #94a3b8;
  font-size: 0.85rem;
}

.rad-history-list {
  display: flex;
  flex-direction: column;
  gap: 0.45rem;
  font-size: 0.85rem;
  color: #334155;
}

.rad-summary-wrap {
  border-radius: 8px;
}

.rad-summary-table th {
  font-size: 0.82rem;
  font-weight: 700;
  color: #334155;
  background: #f1f5f9;
}

.rad-summary-table td {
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

.rad-empty-cell {
  text-align: center;
  color: #94a3b8;
  padding: 0.9rem 1rem !important;
  font-size: 0.85rem;
}

.rad-ket-badge {
  display: inline-flex;
  align-items: center;
  padding: 0.2rem 0.6rem;
  border-radius: 9999px;
  font-size: 0.78rem;
  font-weight: 600;
}

.rad-ket-badge--umum {
  background: #f0fdfa;
  color: #0f766e;
  border: 1px solid #99f6e4;
}

.rad-ket-badge--koas {
  background: #eff6ff;
  color: #1d4ed8;
  border: 1px solid #bfdbfe;
}

.rad-card-body {
  padding: 1.25rem;
  display: flex;
  flex-direction: column;
  gap: 1.15rem;
}

.rad-categories-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1.15rem;
  align-items: stretch;
}

.rad-cat-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  padding: 1rem 1.25rem;
  transition: border-color 0.15s ease;
}

.rad-cat-card:hover {
  border-color: #cbd5e1;
}

.rad-cat-heading {
  font-size: 0.85rem;
  font-weight: 700;
  color: #1e293b;
  letter-spacing: 0.015em;
  margin-bottom: 0.65rem;
}

.rad-items-list {
  display: flex;
  flex-direction: column;
  gap: 0.45rem;
  padding-left: 1.1rem;
}

.rad-check-row {
  display: inline-flex;
  align-items: center;
  gap: 0.55rem;
  cursor: pointer;
  user-select: none;
  line-height: 1.35;
}

.rad-checkbox {
  width: 15px;
  height: 15px;
  margin: 0;
  flex-shrink: 0;
  accent-color: #0d9488;
  cursor: pointer;
  border-radius: 3px;
}

.rad-item-label {
  font-size: 0.85rem;
  font-weight: 400;
  color: #334155;
}

.rad-err-text {
  color: #dc2626;
  font-size: 0.83rem;
  font-weight: 600;
  margin: 0;
}

.rad-section-footer {
  border-top: 1px solid #f1f5f9;
  padding-top: 1rem;
  display: flex;
  justify-content: center;
}

.btn-save-rad {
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

.btn-save-rad svg {
  width: 16px;
  height: 16px;
}

@media (max-width: 900px) {
  .rad-categories-grid {
    grid-template-columns: minmax(0, 1fr);
    gap: 0.95rem;
  }
}

.saved-rad-box {
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  padding: 0.85rem 1rem;
  margin-bottom: 0.75rem;
  background: #f8fafc;
}

.saved-rad-box:last-child {
  margin-bottom: 0;
}

.saved-rad-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  flex-wrap: wrap;
  margin-bottom: 0.45rem;
}

.saved-rad-meta {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  flex-wrap: wrap;
  font-size: 0.85rem;
}

.saved-rad-actions {
  display: flex;
  align-items: center;
  gap: 0.45rem;
}

.saved-rad-items {
  margin: 0.25rem 0 0 1.1rem;
  padding: 0;
  font-size: 0.84rem;
  color: #334155;
}
</style>

