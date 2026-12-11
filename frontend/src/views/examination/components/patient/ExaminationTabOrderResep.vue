<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue'
import ClinicalSelect from './ClinicalSelect.vue'

const props = defineProps({
  prescriptions: {
    type: Array,
    default: () => [],
  },
  stockCatalog: {
    type: Array,
    default: () => [],
  },
  packageCatalog: {
    type: Array,
    default: () => [],
  },
  warehouses: {
    type: Array,
    default: () => [],
  },
  signaCatalog: {
    type: Array,
    default: () => [],
  },
  prescriptionHistory: {
    type: Array,
    default: () => [],
  },
  defaultDoctorId: {
    type: [Number, String],
    default: null,
  },
  searching: {
    type: Boolean,
    default: false,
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

const emit = defineEmits(['search-pharmacy', 'save-prescription', 'cancel-prescription'])

const fallbackSignas = ['3 x 1', '2 x 1', '1 x 1', '3 x 1/2', 'Prn']
const modeOptions = ['Satuan', 'Paket']
const usageRuleOptions = [
  'Sesudah makan',
  'Sebelum makan',
  'Saat makan',
  'Pagi hari',
  'Malam sebelum tidur',
  'Pemakaian luar',
]

const showHistory = ref(false)
const resepSearch = ref('')
const resepWarehouseId = ref('')
const resepMode = ref('Satuan')
const showResepSuggestions = ref(false)
const resepSearchRef = ref(null)
const draftErr = ref('')
const editingPrescriptionId = ref(null)
const orderNotes = ref('')

const draftItems = ref([])
const draftRacikans = ref([])

const racikanErr = ref('')
const racikanSearch = ref('')
const racikanWarehouseId = ref('')
const showRacikanSuggestions = ref(false)
const racikanSearchRef = ref(null)

const racikanDraft = ref({
  name: '',
  signa: '',
  qty: '',
  usage_rule: '',
  note: '',
  ingredients: [],
})

const warehouseSelectOptions = computed(() =>
  (Array.isArray(props.warehouses) ? props.warehouses : [])
    .filter((w) => w && w.id)
    .map((w) => ({
      value: String(w.id),
      label: w.name || `Gudang #${w.id}`,
    })),
)

const signaOptions = computed(() => {
  const fromCatalog = (Array.isArray(props.signaCatalog) ? props.signaCatalog : [])
    .map((s) => (typeof s === 'string' ? s : s?.name || s?.label || ''))
    .filter(Boolean)
  const merged = new Set([...fromCatalog, ...fallbackSignas])
  return Array.from(merged)
})

watch(
  warehouseSelectOptions,
  (opts) => {
    if (opts.length > 0) {
      if (!resepWarehouseId.value || !opts.some((o) => o.value === resepWarehouseId.value)) {
        resepWarehouseId.value = opts[0].value
      }
      if (!racikanWarehouseId.value || !opts.some((o) => o.value === racikanWarehouseId.value)) {
        racikanWarehouseId.value = opts[0].value
      }
    }
  },
  { immediate: true },
)

const formatCurrency = (val) => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
  }).format(Number(val) || 0)
}

const triggerPharmacySearch = (mode, query, warehouseId) => {
  emit('search-pharmacy', {
    mode,
    search: query,
    warehouseId: warehouseId ? Number(warehouseId) : null,
  })
}

watch([resepMode, resepWarehouseId], ([mode, whId]) => {
  triggerPharmacySearch(mode, resepSearch.value, whId)
})

watch(racikanWarehouseId, (whId) => {
  triggerPharmacySearch('Satuan', racikanSearch.value, whId)
})

const filteredResepItems = computed(() => {
  const q = resepSearch.value.trim().toLowerCase()
  if (resepMode.value === 'Paket') {
    const pkgs = Array.isArray(props.packageCatalog) ? props.packageCatalog : []
    return pkgs
      .filter((pkg) => !q || String(pkg.name || '').toLowerCase().includes(q))
      .map((pkg) => ({
        key: `PKG-${pkg.id}`,
        type: 'paket',
        package_id: pkg.id,
        code: `PKT-${pkg.id}`,
        name: pkg.name,
        unit: 'Paket',
        price: Number(pkg.price) || 0,
        items: Array.isArray(pkg.items) ? pkg.items : [],
      }))
  }

  const stocks = Array.isArray(props.stockCatalog) ? props.stockCatalog : []
  const whId = resepWarehouseId.value ? Number(resepWarehouseId.value) : null
  return stocks
    .filter((s) => {
      if (whId && Number(s.warehouse_id) !== whId) return false
      if (!q) return true
      return (
        String(s.medicine_name || '').toLowerCase().includes(q) ||
        String(s.medicine_code || '').toLowerCase().includes(q) ||
        String(s.batch_number || '').toLowerCase().includes(q)
      )
    })
    .map((s) => ({
      key: `STK-${s.id}`,
      type: 'satuan',
      stock_log_id: s.id,
      medicine_id: s.medicine_id,
      warehouse_id: s.warehouse_id,
      warehouse_name: s.warehouse_name || '',
      code: s.medicine_code || `OBT-${s.medicine_id}`,
      name: s.medicine_name || '-',
      unit: s.unit || 'Tablet',
      available_stock: Number(s.available_stock) || 0,
      batch_number: s.batch_number || '',
      price: Number(s.selling_price) || 0,
    }))
})

const filteredRacikanMeds = computed(() => {
  const q = racikanSearch.value.trim().toLowerCase()
  const stocks = Array.isArray(props.stockCatalog) ? props.stockCatalog : []
  const whId = racikanWarehouseId.value ? Number(racikanWarehouseId.value) : null
  return stocks
    .filter((s) => {
      if (whId && Number(s.warehouse_id) !== whId) return false
      if (!q) return true
      return (
        String(s.medicine_name || '').toLowerCase().includes(q) ||
        String(s.medicine_code || '').toLowerCase().includes(q)
      )
    })
    .map((s) => ({
      stock_log_id: s.id,
      medicine_id: s.medicine_id,
      warehouse_id: s.warehouse_id,
      warehouse_name: s.warehouse_name || '',
      code: s.medicine_code || `OBT-${s.medicine_id}`,
      name: s.medicine_name || '-',
      unit: s.unit || 'Tablet',
      available_stock: Number(s.available_stock) || 0,
      price: Number(s.selling_price) || 0,
    }))
})

const racikanComputedPrice = computed(() => {
  const ingSum = racikanDraft.value.ingredients.reduce(
    (sum, item) => sum + (Number(item.qty) || 0) * (Number(item.price) || 0),
    0,
  )
  if (ingSum <= 0) return ''
  return formatCurrency(ingSum)
})

const pickResepItem = (item) => {
  if (props.disabled || props.saving) return
  draftErr.value = ''

  if (item.type === 'paket') {
    draftItems.value.push({
      id: `DRF-${Date.now()}-${Math.random().toString(36).slice(2, 6)}`,
      type: 'paket',
      package_id: item.package_id,
      stock_log_id: null,
      medicine_id: null,
      warehouse_id: resepWarehouseId.value ? Number(resepWarehouseId.value) : null,
      warehouse_name:
        warehouseSelectOptions.value.find((w) => w.value === resepWarehouseId.value)?.label || 'Gudang',
      code: item.code,
      name: item.name,
      signa: signaOptions.value[0] || '3 x 1',
      qty: 1,
      unit: 'Paket',
      available_stock: null,
      usage_rule: 'Sesudah makan',
      note: '',
      mode: 'Paket',
      price: item.price,
    })
  } else {
    draftItems.value.push({
      id: `DRF-${Date.now()}-${Math.random().toString(36).slice(2, 6)}`,
      type: 'satuan',
      stock_log_id: item.stock_log_id,
      medicine_id: item.medicine_id,
      warehouse_id: item.warehouse_id,
      warehouse_name: item.warehouse_name || 'Gudang',
      code: item.code,
      name: item.name,
      signa: signaOptions.value[0] || '3 x 1',
      qty: 1,
      unit: item.unit || 'Tablet',
      available_stock: item.available_stock,
      usage_rule: 'Sesudah makan',
      note: '',
      mode: 'Satuan',
      price: item.price,
    })
  }

  resepSearch.value = ''
  showResepSuggestions.value = false
}

const handleSearchResep = () => {
  if (resepSearch.value.trim() && filteredResepItems.value.length > 0 && showResepSuggestions.value) {
    pickResepItem(filteredResepItems.value[0])
    return
  }
  showResepSuggestions.value = true
  triggerPharmacySearch(resepMode.value, resepSearch.value, resepWarehouseId.value)
}

const handleSearchInputResep = () => {
  showResepSuggestions.value = true
  triggerPharmacySearch(resepMode.value, resepSearch.value, resepWarehouseId.value)
}

const pickRacikanIngredient = (item) => {
  if (props.disabled || props.saving) return
  const existing = racikanDraft.value.ingredients.find(
    (i) => i.stock_log_id === item.stock_log_id && i.medicine_id === item.medicine_id,
  )
  if (existing) {
    existing.qty = (Number(existing.qty) || 1) + 1
  } else {
    racikanDraft.value.ingredients.push({
      id: `ING-${Date.now()}-${Math.random().toString(36).slice(2, 6)}`,
      stock_log_id: item.stock_log_id,
      medicine_id: item.medicine_id,
      warehouse_id: item.warehouse_id,
      warehouse_name: item.warehouse_name,
      code: item.code,
      name: item.name,
      qty: 1,
      unit: item.unit || 'Tablet',
      available_stock: item.available_stock,
      price: item.price,
    })
  }
  racikanSearch.value = ''
  showRacikanSuggestions.value = false
}

const handleSearchRacikan = () => {
  if (racikanSearch.value.trim() && filteredRacikanMeds.value.length > 0 && showRacikanSuggestions.value) {
    pickRacikanIngredient(filteredRacikanMeds.value[0])
    return
  }
  showRacikanSuggestions.value = true
  triggerPharmacySearch('Satuan', racikanSearch.value, racikanWarehouseId.value)
}

const handleSearchInputRacikan = () => {
  showRacikanSuggestions.value = true
  triggerPharmacySearch('Satuan', racikanSearch.value, racikanWarehouseId.value)
}

const removeRacikanIngredient = (id) => {
  racikanDraft.value.ingredients = racikanDraft.value.ingredients.filter((i) => i.id !== id)
}

const removeDraftItem = (id) => {
  draftItems.value = draftItems.value.filter((i) => i.id !== id)
}

const removeDraftRacikan = (id) => {
  draftRacikans.value = draftRacikans.value.filter((r) => r.id !== id)
}

const handleAddRacikanOrder = () => {
  if (props.disabled || props.saving) return
  if (!racikanDraft.value.name.trim()) {
    racikanErr.value = 'Nama racikan wajib diisi sebelum menambahkan ke list order racikan.'
    return
  }
  if (racikanDraft.value.ingredients.length === 0) {
    racikanErr.value = 'Pilih minimal 1 obat komposisi racikan pada tabel di sebelah kanan.'
    return
  }
  racikanErr.value = ''

  const totalIngredientCost = racikanDraft.value.ingredients.reduce(
    (sum, item) => sum + (Number(item.qty) || 0) * (Number(item.price) || 0),
    0,
  )

  draftRacikans.value.push({
    id: `RCK-${Date.now()}-${Math.random().toString(36).slice(2, 5)}`,
    name: racikanDraft.value.name.trim(),
    signa: racikanDraft.value.signa || signaOptions.value[0] || '3 x 1',
    qty: Math.max(1, Number(racikanDraft.value.qty) || 1),
    usage_rule: racikanDraft.value.usage_rule || 'Sesudah makan',
    note: racikanDraft.value.note.trim(),
    total_price: totalIngredientCost,
    ingredients: racikanDraft.value.ingredients.map((i) => ({ ...i })),
  })

  racikanDraft.value = {
    name: '',
    signa: '',
    qty: '',
    usage_rule: '',
    note: '',
    ingredients: [],
  }
}

const copyHistoryToResep = (hist) => {
  if (props.disabled || props.saving) return
  draftErr.value = ''
  const stocks = Array.isArray(props.stockCatalog) ? props.stockCatalog : []
  const items = Array.isArray(hist.items) ? hist.items : []
  const missing = []

  items.forEach((item) => {
    const matched = stocks.find(
      (s) =>
        (item.medicine_id && Number(s.medicine_id) === Number(item.medicine_id)) ||
        (item.code && String(s.medicine_code || '').toLowerCase() === String(item.code).toLowerCase()) ||
        (item.name && String(s.medicine_name || '').toLowerCase() === String(item.name).toLowerCase()),
    )
    if (!matched) {
      missing.push(item.name || item.code || 'Obat')
      return
    }
    draftItems.value.push({
      id: `DRF-${Date.now()}-${Math.random().toString(36).slice(2, 6)}`,
      type: 'satuan',
      stock_log_id: matched.id,
      medicine_id: matched.medicine_id,
      warehouse_id: matched.warehouse_id,
      warehouse_name: matched.warehouse_name || 'Gudang',
      code: matched.medicine_code || item.code || '',
      name: matched.medicine_name || item.name,
      signa: item.signa || signaOptions.value[0] || '3 x 1',
      qty: Math.max(1, Number(item.qty) || 1),
      unit: matched.unit || item.unit || 'Tablet',
      available_stock: Number(matched.available_stock) || 0,
      usage_rule: item.usageRule || 'Sesudah makan',
      note: `Salinan riwayat (${hist.date})`,
      mode: 'Satuan',
      price: Number(matched.selling_price) || 0,
    })
  })

  if (missing.length > 0) {
    draftErr.value = `Sebagian obat riwayat tidak memiliki stok aktif saat ini: ${missing.join(', ')}.`
  }
}

const resetDraftForm = () => {
  editingPrescriptionId.value = null
  orderNotes.value = ''
  draftItems.value = []
  draftRacikans.value = []
  draftErr.value = ''
  racikanErr.value = ''
}

const loadOrderIntoDraft = (rxOrder) => {
  if (props.disabled || props.saving || !rxOrder?.can_edit) return
  resetDraftForm()
  editingPrescriptionId.value = rxOrder.id
  orderNotes.value = rxOrder.notes || ''

  draftItems.value = (Array.isArray(rxOrder.items) ? rxOrder.items : []).map((it) => ({
    id: `EDIT-${it.id}`,
    type: 'satuan',
    stock_log_id: it.stock_log_id,
    medicine_id: it.medicine_id,
    warehouse_id: it.warehouse_id,
    warehouse_name: it.warehouse_name || 'Gudang',
    code: it.code || '',
    name: it.name || '-',
    signa: it.signa || signaOptions.value[0] || '3 x 1',
    qty: Math.max(1, Number(it.qty) || 1),
    unit: it.unit || 'Tablet',
    available_stock: null,
    usage_rule: it.usage_rule || 'Sesudah makan',
    note: it.note || '',
    mode: it.type === 'paket' ? 'Paket' : 'Satuan',
    price: Number(it.price) || 0,
  }))

  draftRacikans.value = (Array.isArray(rxOrder.compounds) ? rxOrder.compounds : []).map((cmp) => ({
    id: `EDIT-RCK-${cmp.compound_id}`,
    name: cmp.name || '',
    signa: cmp.signa || signaOptions.value[0] || '3 x 1',
    qty: Math.max(1, Number(cmp.qty) || 1),
    usage_rule: cmp.usage_rule || 'Sesudah makan',
    note: cmp.note || '',
    total_price: (cmp.ingredients || []).reduce((s, ing) => s + (Number(ing.subtotal) || 0), 0),
    ingredients: (cmp.ingredients || []).map((ing) => ({
      id: `EDIT-ING-${ing.id}`,
      stock_log_id: ing.stock_log_id,
      medicine_id: ing.medicine_id,
      warehouse_id: ing.warehouse_id,
      warehouse_name: ing.warehouse_name || '',
      code: ing.code || '',
      name: ing.name || '-',
      qty: Math.max(1, Number(ing.qty) || 1),
      unit: ing.unit || 'Unit',
      available_stock: null,
      price: Number(ing.price) || 0,
    })),
  }))
}

const handleSaveResep = () => {
  if (props.disabled || props.saving) return
  if (draftItems.value.length === 0 && draftRacikans.value.length === 0) {
    draftErr.value = 'Tambahkan minimal 1 item obat atau racikan sebelum menyimpan order resep.'
    return
  }

  for (const item of draftItems.value) {
    const qty = Number(item.qty) || 0
    if (qty < 1) {
      draftErr.value = `Jumlah obat ${item.name} minimal 1.`
      return
    }
    if (item.available_stock !== null && item.available_stock !== undefined && qty > item.available_stock) {
      draftErr.value = `Stok ${item.name} tidak mencukupi (tersedia ${item.available_stock} ${item.unit}).`
      return
    }
  }

  draftErr.value = ''
  const payloadItems = [
    ...draftItems.value.map((item) =>
      item.type === 'paket'
        ? {
            type: 'paket',
            package_id: item.package_id,
            warehouse_id: item.warehouse_id || (resepWarehouseId.value ? Number(resepWarehouseId.value) : null),
            qty: Math.max(1, Number(item.qty) || 1),
            signa: item.signa || '',
            usage_rule: item.usage_rule || '',
            note: item.note || '',
          }
        : {
            type: 'satuan',
            stock_log_id: item.stock_log_id,
            medicine_id: item.medicine_id,
            warehouse_id: item.warehouse_id || (resepWarehouseId.value ? Number(resepWarehouseId.value) : null),
            qty: Math.max(1, Number(item.qty) || 1),
            signa: item.signa || '',
            usage_rule: item.usage_rule || '',
            note: item.note || '',
          },
    ),
    ...draftRacikans.value.map((rck) => ({
      type: 'racikan',
      name: rck.name,
      qty: Math.max(1, Number(rck.qty) || 1),
      signa: rck.signa || '',
      usage_rule: rck.usage_rule || '',
      note: rck.note || '',
      ingredients: rck.ingredients.map((ing) => ({
        stock_log_id: ing.stock_log_id,
        medicine_id: ing.medicine_id,
        warehouse_id: ing.warehouse_id || (racikanWarehouseId.value ? Number(racikanWarehouseId.value) : null),
        qty: Math.max(1, Number(ing.qty) || 1),
        note: ing.note || '',
      })),
    })),
  ]

  emit('save-prescription', {
    prescriptionId: editingPrescriptionId.value,
    payload: {
      doctor_id: props.defaultDoctorId ? Number(props.defaultDoctorId) : null,
      warehouse_id: resepWarehouseId.value ? Number(resepWarehouseId.value) : null,
      notes: orderNotes.value.trim(),
      items: payloadItems,
    },
    onSuccess: resetDraftForm,
  })
}

const handleDocumentClick = (e) => {
  if (resepSearchRef.value && !resepSearchRef.value.contains(e.target)) {
    showResepSuggestions.value = false
  }
  if (racikanSearchRef.value && !racikanSearchRef.value.contains(e.target)) {
    showRacikanSuggestions.value = false
  }
}

onMounted(() => {
  document.addEventListener('click', handleDocumentClick)
  triggerPharmacySearch(resepMode.value, '', resepWarehouseId.value)
})

onBeforeUnmount(() => {
  document.removeEventListener('click', handleDocumentClick)
})
</script>

<template>
  <div class="clinical-workspace-panel resep-page-wrap">
    <!-- Top History Toggle Strip -->
    <div class="history-action-strip">
      <div class="history-btns-row">
        <button
          type="button"
          class="btn-history-show"
          @click="showHistory = true"
        >
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="8" y1="6" x2="21" y2="6"></line>
            <line x1="8" y1="12" x2="21" y2="12"></line>
            <line x1="8" y1="18" x2="21" y2="18"></line>
            <line x1="3" y1="6" x2="3.01" y2="6"></line>
            <line x1="3" y1="12" x2="3.01" y2="12"></line>
            <line x1="3" y1="18" x2="3.01" y2="18"></line>
          </svg>
          <span>Tampilkan Riwayat</span>
        </button>

        <button
          type="button"
          class="btn-history-hide"
          @click="showHistory = false"
        >
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
            <circle cx="12" cy="12" r="3"></circle>
          </svg>
          <span>Sembunyikan Riwayat</span>
        </button>
      </div>

      <div v-if="showHistory" class="rx-history-drawer">
        <div v-if="prescriptionHistory.length === 0" class="cw-empty-state">
          Belum ada riwayat order resep terdahulu untuk pasien ini.
        </div>
        <div v-else class="rx-history-cards">
          <div v-for="hist in prescriptionHistory" :key="hist.id" class="rx-hist-item">
            <div class="rx-hist-head">
              <div>
                <span class="font-mono rx-hist-date">{{ hist.date }}</span>
                <span class="rx-hist-unit">({{ hist.unit }})</span>
                <span class="rx-hist-doc">&bull; {{ hist.doctor }}</span>
              </div>
              <button
                v-if="hist.items?.length"
                type="button"
                class="cw-btn-secondary btn-copy-history"
                :disabled="disabled || saving"
                @click="copyHistoryToResep(hist)"
              >
                Salin ke Resep
              </button>
            </div>
            <ul class="rx-hist-list">
              <template v-if="hist.items?.length">
                <li v-for="(it, idx) in hist.items" :key="idx">
                  <strong>{{ it.name }}</strong> &mdash; {{ it.qty }} {{ it.unit }} ({{ it.signa }}, {{ it.usageRule }})
                </li>
              </template>
              <template v-else>
                <li v-for="(line, idx) in (hist.prescriptions || [])" :key="idx">
                  {{ line }}
                </li>
              </template>
            </ul>
          </div>
        </div>
      </div>
    </div>

    <!-- Saved Prescription Orders for Current Visit -->
    <div v-if="prescriptions.length > 0" class="resep-card saved-rx-card">
      <div class="resep-card-header">
        <span class="resep-card-title">ORDER RESEP TERSIMPAN ({{ prescriptions.length }})</span>
      </div>
      <div class="resep-card-body">
        <div v-for="rxOrder in prescriptions" :key="rxOrder.id" class="saved-order-box">
          <div class="saved-order-head">
            <div class="saved-order-meta">
              <span class="font-mono font-bold">#{{ rxOrder.id }}</span>
              <span class="cw-pill cw-pill--primary">{{ rxOrder.status_resep }}</span>
              <span class="rx-sub-meta">Penyerahan: {{ rxOrder.penyerahan_obat }}</span>
              <span class="font-mono font-bold">Estimasi: {{ formatCurrency(rxOrder.estimated_total) }}</span>
            </div>
            <div class="saved-order-actions">
              <button
                type="button"
                class="cw-btn-secondary"
                :disabled="disabled || saving || !rxOrder.can_edit"
                @click="loadOrderIntoDraft(rxOrder)"
              >
                Ubah
              </button>
              <button
                type="button"
                class="cw-btn-danger-icon"
                :disabled="disabled || saving || !rxOrder.can_cancel"
                @click="emit('cancel-prescription', rxOrder.id)"
              >
                Batalkan Order
              </button>
            </div>
          </div>
          <ul v-if="rxOrder.items?.length" class="saved-order-list">
            <li v-for="it in rxOrder.items" :key="it.id">
              <strong>{{ it.name }}</strong> &mdash; {{ it.qty }} {{ it.unit }} ({{ it.signa || '-' }} / {{ it.usage_rule || '-' }})
              <span class="font-mono"> &bull; {{ formatCurrency(it.subtotal) }}</span>
            </li>
          </ul>
          <ul v-if="rxOrder.compounds?.length" class="saved-order-list">
            <li v-for="cmp in rxOrder.compounds" :key="cmp.compound_id">
              <strong>Racikan: {{ cmp.name }}</strong> &times; {{ cmp.qty }} ({{ cmp.signa || '-' }})
              <span v-if="cmp.ingredients?.length">
                [{{ cmp.ingredients.map((i) => `${i.name} ${i.qty} ${i.unit}`).join(', ') }}]
              </span>
            </li>
          </ul>
          <p v-if="!rxOrder.can_edit" class="rx-sub-meta" style="margin-top: 0.35rem;">
            Order sudah diproses/diserahkan oleh farmasi atau terintegrasi dan tidak dapat diubah/dibatalkan.
          </p>
        </div>
      </div>
    </div>

    <!-- Panel 1: RESEP -->
    <div class="resep-card">
      <div class="resep-card-header">
        <span class="resep-card-title">
          {{ editingPrescriptionId ? `UBAH ORDER RESEP #${editingPrescriptionId}` : 'RESEP BARU' }}
        </span>
        <button
          v-if="editingPrescriptionId"
          type="button"
          class="cw-btn-secondary"
          :disabled="saving"
          @click="resetDraftForm"
        >
          Batal Edit
        </button>
      </div>

      <div class="resep-card-body">
        <!-- Toolbar Row: Cari Obat + Gudang + Satuan/Paket -->
        <div class="resep-toolbar-row">
          <div ref="resepSearchRef" class="obat-search-box">
            <div class="obat-input-group">
              <input
                id="cari-obat-resep"
                v-model="resepSearch"
                type="text"
                class="cw-input obat-search-input"
                :placeholder="resepMode === 'Paket' ? 'Cari Paket Obat...' : 'Cari Obat / Batch...'"
                autocomplete="off"
                :disabled="disabled || saving"
                @focus="handleSearchInputResep"
                @input="handleSearchInputResep"
                @keydown.enter.prevent="handleSearchResep"
              />
              <button
                type="button"
                class="btn-obat-search btn-search-resep"
                aria-label="Cari Obat Resep"
                :disabled="disabled || saving"
                @click="handleSearchResep"
              >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="11" cy="11" r="8"></circle>
                  <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
              </button>
            </div>

            <div v-if="showResepSuggestions" class="obat-suggestion-menu">
              <div v-if="searching" class="obat-suggestion-empty">
                Memuat stok farmasi...
              </div>
              <div v-else-if="filteredResepItems.length === 0" class="obat-suggestion-empty">
                Obat / Paket tidak ditemukan atau stok gudang kosong.
              </div>
              <button
                v-for="item in filteredResepItems"
                :key="item.key"
                type="button"
                class="obat-suggestion-item resep-suggestion-item"
                @click="pickResepItem(item)"
              >
                <span class="obat-code-badge font-mono">{{ item.code }}</span>
                <span class="obat-name-text">
                  {{ item.name }}
                  <small v-if="item.type === 'satuan'"> (Stok: {{ item.available_stock }} {{ item.unit }})</small>
                </span>
                <span class="obat-price-hint font-mono">{{ formatCurrency(item.price) }}</span>
              </button>
            </div>
          </div>

          <div class="toolbar-select-col">
            <ClinicalSelect
              id="resep-warehouse-select"
              v-model="resepWarehouseId"
              :options="warehouseSelectOptions"
              placeholder="Pilih Gudang..."
            />
          </div>

          <div class="toolbar-select-col toolbar-select-col--mode">
            <ClinicalSelect
              id="resep-mode-select"
              v-model="resepMode"
              :options="modeOptions"
            />
          </div>
        </div>

        <!-- 7-Column Resep Table -->
        <div class="cw-table-wrap">
          <table class="cw-table resep-table">
            <thead>
              <tr>
                <th>Nama Obat</th>
                <th>Signa</th>
                <th>Jumlah</th>
                <th>Satuan</th>
                <th>Aturan Pakai</th>
                <th>Catatan</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="draftItems.length === 0">
                <td colspan="7" class="resep-empty-cell">Data Tidak Ada</td>
              </tr>
              <tr v-for="rx in draftItems" v-else :key="rx.id">
                <td>
                  <div class="rx-name-cell">
                    <span class="font-semibold">{{ rx.name }}</span>
                    <span class="rx-sub-meta">
                      {{ rx.warehouse_name || 'Gudang' }} &bull; {{ rx.mode || 'Satuan' }}
                      <template v-if="rx.available_stock !== null"> &bull; Stok: {{ rx.available_stock }}</template>
                    </span>
                  </div>
                </td>
                <td>
                  <select v-model="rx.signa" class="cw-select table-inline-ctrl" aria-label="Signa" :disabled="disabled || saving">
                    <option v-for="sg in signaOptions" :key="sg" :value="sg">{{ sg }}</option>
                  </select>
                </td>
                <td>
                  <input
                    v-model.number="rx.qty"
                    type="number"
                    min="1"
                    class="cw-input font-mono table-inline-qty"
                    aria-label="Jumlah Obat"
                    :disabled="disabled || saving"
                  />
                </td>
                <td>{{ rx.unit }}</td>
                <td>
                  <select v-model="rx.usage_rule" class="cw-select table-inline-ctrl" aria-label="Aturan Pakai" :disabled="disabled || saving">
                    <option v-for="ur in usageRuleOptions" :key="ur" :value="ur">{{ ur }}</option>
                  </select>
                </td>
                <td>
                  <input
                    v-model="rx.note"
                    type="text"
                    class="cw-input table-inline-ctrl"
                    placeholder="Catatan..."
                    aria-label="Catatan Obat"
                    :disabled="disabled || saving"
                  />
                </td>
                <td>
                  <button
                    type="button"
                    class="cw-btn-danger-icon"
                    :disabled="disabled || saving"
                    @click="removeDraftItem(rx.id)"
                  >
                    Hapus
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Section 2: List Order Racikan Strip -->
    <div class="resep-card">
      <div class="racikan-strip-header">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <rect x="3" y="3" width="7" height="7"></rect>
          <rect x="14" y="3" width="7" height="7"></rect>
          <rect x="14" y="14" width="7" height="7"></rect>
          <rect x="3" y="14" width="7" height="7"></rect>
        </svg>
        <span class="racikan-strip-title">List Order Racikan (Draft)</span>
        <span v-if="draftRacikans.length" class="cw-pill cw-pill--primary">
          {{ draftRacikans.length }} Racikan
        </span>
      </div>

      <div v-if="draftRacikans.length > 0" class="resep-card-body">
        <div class="cw-table-wrap">
          <table class="cw-table racikan-list-table">
            <thead>
              <tr>
                <th>Nama Racikan</th>
                <th>Signa</th>
                <th>Jumlah</th>
                <th>Aturan Pakai</th>
                <th>Komposisi Obat</th>
                <th>Estimasi Harga</th>
                <th>Catatan</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="rck in draftRacikans" :key="rck.id">
                <td class="font-semibold">{{ rck.name }}</td>
                <td>{{ rck.signa }}</td>
                <td class="font-mono">{{ rck.qty }}</td>
                <td>{{ rck.usage_rule }}</td>
                <td>
                  <div class="racikan-ing-summary">
                    <span v-for="ing in rck.ingredients" :key="ing.id">
                      {{ ing.name }} ({{ ing.qty }} {{ ing.unit }})
                    </span>
                  </div>
                </td>
                <td class="font-mono font-bold">{{ formatCurrency(rck.total_price) }}</td>
                <td>{{ rck.note || '-' }}</td>
                <td>
                  <button
                    type="button"
                    class="cw-btn-danger-icon"
                    :disabled="disabled || saving"
                    @click="removeDraftRacikan(rck.id)"
                  >
                    Hapus
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Add Racikan Action Button -->
    <div class="racikan-add-bar">
      <button
        type="button"
        class="btn-add-racikan"
        :disabled="disabled || saving"
        @click="handleAddRacikanOrder"
      >
        Tambah Racikan ke Draft
      </button>
      <span v-if="racikanErr" class="racikan-err-text">{{ racikanErr }}</span>
    </div>

    <!-- Section 3: FORM RACIKAN -->
    <div class="resep-card">
      <div class="resep-card-header racikan-form-header">
        <div class="header-title-with-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="3" y="3" width="7" height="7"></rect>
            <rect x="14" y="3" width="7" height="7"></rect>
            <rect x="14" y="14" width="7" height="7"></rect>
            <rect x="3" y="14" width="7" height="7"></rect>
          </svg>
          <span class="resep-card-title">FORM RACIKAN</span>
        </div>
      </div>

      <div class="resep-card-body">
        <div class="racikan-2col-grid">
          <div class="racikan-left-col">
            <div class="rck-h-row">
              <label class="cw-label" for="racikan-name">Nama</label>
              <input
                id="racikan-name"
                v-model="racikanDraft.name"
                type="text"
                class="cw-input"
                placeholder="Nama Racikan"
                :disabled="disabled || saving"
              />
            </div>

            <div class="rck-h-row">
              <label class="cw-label" for="racikan-signa">Signa</label>
              <select id="racikan-signa" v-model="racikanDraft.signa" class="cw-select" :disabled="disabled || saving">
                <option value="">-- pilih --</option>
                <option v-for="sg in signaOptions" :key="sg" :value="sg">{{ sg }}</option>
              </select>
            </div>

            <div class="rck-h-row">
              <label class="cw-label" for="racikan-qty">Jumlah</label>
              <input
                id="racikan-qty"
                v-model="racikanDraft.qty"
                type="number"
                min="1"
                class="cw-input font-mono"
                placeholder="Jumlah"
                :disabled="disabled || saving"
              />
            </div>

            <div class="rck-h-row">
              <label class="cw-label" for="racikan-price">Estimasi Harga</label>
              <input
                id="racikan-price"
                :value="racikanComputedPrice"
                type="text"
                readonly
                class="cw-input font-mono readonly-price-input"
                placeholder="Otomatis dari komposisi"
              />
            </div>

            <div class="rck-h-row">
              <label class="cw-label" for="racikan-usage">Aturan Pakai</label>
              <select id="racikan-usage" v-model="racikanDraft.usage_rule" class="cw-select" :disabled="disabled || saving">
                <option value="">---- Silahkan Pilih ----</option>
                <option v-for="ur in usageRuleOptions" :key="ur" :value="ur">{{ ur }}</option>
              </select>
            </div>

            <div class="rck-h-row rck-h-row--top">
              <label class="cw-label" for="racikan-note">Catatan</label>
              <textarea
                id="racikan-note"
                v-model="racikanDraft.note"
                rows="2"
                class="cw-textarea"
                placeholder="Catatan"
                :disabled="disabled || saving"
              ></textarea>
            </div>
          </div>

          <div class="racikan-right-col">
            <div class="racikan-med-toolbar">
              <div ref="racikanSearchRef" class="obat-search-box">
                <div class="obat-input-group">
                  <input
                    id="cari-obat-racikan"
                    v-model="racikanSearch"
                    type="text"
                    class="cw-input obat-search-input"
                    placeholder="Cari Obat Komposisi..."
                    autocomplete="off"
                    :disabled="disabled || saving"
                    @focus="handleSearchInputRacikan"
                    @input="handleSearchInputRacikan"
                    @keydown.enter.prevent="handleSearchRacikan"
                  />
                  <button
                    type="button"
                    class="btn-obat-search btn-search-racikan"
                    aria-label="Cari Obat Racikan"
                    :disabled="disabled || saving"
                    @click="handleSearchRacikan"
                  >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <circle cx="11" cy="11" r="8"></circle>
                      <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                  </button>
                </div>

                <div v-if="showRacikanSuggestions" class="obat-suggestion-menu">
                  <div v-if="filteredRacikanMeds.length === 0" class="obat-suggestion-empty">
                    Obat komposisi tidak ditemukan di gudang terpilih.
                  </div>
                  <button
                    v-for="item in filteredRacikanMeds"
                    :key="item.stock_log_id"
                    type="button"
                    class="obat-suggestion-item racikan-suggestion-item"
                    @click="pickRacikanIngredient(item)"
                  >
                    <span class="obat-code-badge font-mono">{{ item.code }}</span>
                    <span class="obat-name-text">{{ item.name }} (Stok: {{ item.available_stock }})</span>
                    <span class="obat-price-hint font-mono">{{ formatCurrency(item.price) }}</span>
                  </button>
                </div>
              </div>

              <div class="toolbar-select-col">
                <ClinicalSelect
                  id="racikan-warehouse-select"
                  v-model="racikanWarehouseId"
                  :options="warehouseSelectOptions"
                  placeholder="Pilih Gudang..."
                />
              </div>
            </div>

            <div class="cw-table-wrap">
              <table class="cw-table racikan-comp-table">
                <thead>
                  <tr>
                    <th>OBAT</th>
                    <th>JUMLAH</th>
                    <th>SUB TOTAL</th>
                    <th class="col-hash">#</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-if="racikanDraft.ingredients.length === 0">
                    <td colspan="4" class="resep-empty-cell">Belum ada obat komposisi racikan dipilih.</td>
                  </tr>
                  <tr v-for="ing in racikanDraft.ingredients" v-else :key="ing.id">
                    <td>
                      <div class="rx-name-cell">
                        <span class="font-semibold">{{ ing.name }}</span>
                        <span class="rx-sub-meta font-mono">{{ formatCurrency(ing.price) }} / {{ ing.unit }}</span>
                      </div>
                    </td>
                    <td>
                      <input
                        v-model.number="ing.qty"
                        type="number"
                        min="1"
                        class="cw-input font-mono table-inline-qty"
                        aria-label="Jumlah Komposisi Obat"
                        :disabled="disabled || saving"
                      />
                    </td>
                    <td class="font-mono font-bold">
                      {{ formatCurrency((Number(ing.qty) || 0) * (Number(ing.price) || 0)) }}
                    </td>
                    <td class="col-hash">
                      <button
                        type="button"
                        class="cw-btn-danger-icon"
                        :disabled="disabled || saving"
                        @click="removeRacikanIngredient(ing.id)"
                      >
                        &minus;
                      </button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>

    <p v-if="draftErr" class="racikan-err-text">{{ draftErr }}</p>

    <!-- Centered Save Footer Button -->
    <div class="resep-submit-footer">
      <button
        type="button"
        class="cw-btn-primary btn-save-resep"
        :disabled="disabled || saving"
        @click="handleSaveResep"
      >
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
          <polyline points="17 21 17 13 7 13 7 21"></polyline>
          <polyline points="7 3 7 8 15 8"></polyline>
        </svg>
        <span>{{ saving ? 'Menyimpan...' : editingPrescriptionId ? 'Perbarui Resep' : 'Simpan Resep' }}</span>
      </button>
    </div>
  </div>
</template>

<style scoped>
.resep-page-wrap {
  display: flex;
  flex-direction: column;
  gap: 1.05rem;
}

/* Top History Toggle Strip */
.history-action-strip {
  background: #ffffff;
  border: 1px solid var(--color-border-soft);
  border-radius: 10px;
  padding: 0.85rem 1.15rem;
}

.history-btns-row {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  flex-wrap: wrap;
}

.btn-history-show,
.btn-history-hide {
  height: 38px;
  padding: 0 1rem;
  border: none;
  border-radius: 8px;
  font-size: 0.85rem;
  font-weight: 600;
  color: #ffffff;
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  cursor: pointer;
  font-family: inherit;
  transition: opacity 0.15s ease, transform 0.12s ease;
}

.btn-history-show {
  background: #2563eb;
}

.btn-history-hide {
  background: #f59e0b;
}

.btn-history-show:hover,
.btn-history-hide:hover {
  opacity: 0.92;
  transform: translateY(-1px);
}

.btn-history-show svg,
.btn-history-hide svg {
  width: 15px;
  height: 15px;
  flex-shrink: 0;
}

.rx-history-drawer {
  margin-top: 0.95rem;
  padding-top: 0.9rem;
  border-top: 1px solid var(--color-border-soft);
}

.rx-history-cards {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.rx-hist-item {
  background: #f8fafc;
  border: 1px solid var(--color-border-soft);
  border-radius: 8px;
  padding: 0.8rem 1rem;
}

.rx-hist-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  margin-bottom: 0.45rem;
  flex-wrap: wrap;
}

.rx-hist-date {
  font-size: 0.84rem;
  font-weight: 700;
  color: #0284c7;
}

.rx-hist-unit,
.rx-hist-doc {
  font-size: 0.82rem;
  color: var(--color-text-secondary);
  margin-left: 0.35rem;
}

.btn-copy-history {
  height: 32px !important;
  font-size: 0.8rem !important;
  padding: 0 0.75rem !important;
}

.rx-hist-list {
  margin: 0;
  padding-left: 1.25rem;
  font-size: 0.84rem;
  color: var(--color-text-navy);
  line-height: 1.5;
}

/* Shared Resep / Racikan Card */
.resep-card {
  background: #ffffff;
  border: 1px solid var(--color-border-soft);
  border-radius: 10px;
  overflow: visible;
}

.resep-card-header,
.racikan-strip-header {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  padding: 0.78rem 1.25rem;
  background: #f8fafc;
  border-bottom: 1px solid var(--color-border-soft);
  border-radius: 10px 10px 0 0;
}

.racikan-strip-header {
  border-radius: 10px;
  border-bottom: none;
}

.resep-card:has(.resep-card-body) .racikan-strip-header {
  border-radius: 10px 10px 0 0;
  border-bottom: 1px solid var(--color-border-soft);
}

.racikan-strip-header svg,
.header-title-with-icon svg {
  width: 16px;
  height: 16px;
  color: var(--color-text-secondary);
  flex-shrink: 0;
}

.header-title-with-icon {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
}

.resep-card-title,
.racikan-strip-title {
  font-size: 0.95rem;
  font-weight: 700;
  color: var(--color-text-navy);
  letter-spacing: 0.015em;
}

.racikan-strip-title {
  font-size: 0.88rem;
  font-weight: 600;
}

.resep-card-body {
  padding: 1.15rem 1.25rem;
  border-radius: 0 0 10px 10px;
}

/* Toolbars */
.resep-toolbar-row,
.racikan-med-toolbar {
  display: flex;
  align-items: center;
  gap: 0.85rem;
  margin-bottom: 1rem;
  flex-wrap: wrap;
}

.obat-search-box {
  position: relative;
  flex: 1 1 290px;
}

.obat-input-group {
  display: flex;
  align-items: stretch;
}

.obat-search-input {
  border-top-right-radius: 0 !important;
  border-bottom-right-radius: 0 !important;
}

.btn-obat-search {
  width: 42px;
  height: 40px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: #f8fafc;
  color: var(--color-text-navy);
  border: 1px solid var(--color-border-soft);
  border-left: none;
  border-radius: 0 8px 8px 0;
  cursor: pointer;
  flex-shrink: 0;
  transition: background-color 0.15s ease;
}

.btn-obat-search:hover {
  background: #f1f5f9;
}

.btn-obat-search svg {
  width: 15px;
  height: 15px;
}

.obat-suggestion-menu {
  position: absolute;
  top: calc(100% + 4px);
  left: 0;
  right: 0;
  min-width: 320px;
  max-height: 220px;
  overflow-y: auto;
  background: #ffffff;
  border: 1px solid var(--color-border-soft);
  border-radius: 9px;
  box-shadow: 0 10px 24px rgba(15, 23, 42, 0.12);
  padding: 0.35rem;
  z-index: 45;
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
}

.obat-suggestion-empty {
  padding: 0.65rem 0.75rem;
  font-size: 0.84rem;
  color: var(--color-text-secondary);
}

.obat-suggestion-item {
  width: 100%;
  text-align: left;
  background: transparent;
  border: none;
  border-radius: 7px;
  padding: 0.55rem 0.7rem;
  display: flex;
  align-items: center;
  gap: 0.55rem;
  cursor: pointer;
  font-family: inherit;
  transition: background-color 0.12s ease;
}

.obat-suggestion-item:hover {
  background: var(--color-primary-light);
}

.obat-code-badge {
  font-size: 0.78rem;
  font-weight: 700;
  color: var(--color-primary-dark);
  background: var(--color-primary-light);
  padding: 0.08rem 0.42rem;
  border-radius: 4px;
  flex-shrink: 0;
}

.obat-name-text {
  flex: 1;
  font-size: 0.84rem;
  color: var(--color-text-navy);
}

.obat-price-hint {
  font-size: 0.8rem;
  color: var(--color-text-secondary);
  white-space: nowrap;
}

.toolbar-select-col {
  width: 220px;
  flex-shrink: 0;
}

.toolbar-select-col--mode {
  width: 160px;
}

/* Tables */
.resep-empty-cell {
  text-align: center;
  color: var(--color-text-secondary);
  padding: 0.95rem !important;
}

.rx-name-cell {
  display: flex;
  flex-direction: column;
  gap: 0.18rem;
}

.rx-sub-meta {
  font-size: 0.78rem;
  color: var(--color-text-secondary);
}

.table-inline-ctrl {
  height: 34px !important;
  font-size: 0.82rem !important;
  min-width: 120px;
}

.table-inline-qty {
  height: 34px !important;
  font-size: 0.82rem !important;
  width: 72px;
  text-align: center;
}

.racikan-ing-summary {
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
  font-size: 0.82rem;
}

/* Add Racikan Bar */
.racikan-add-bar {
  display: flex;
  align-items: center;
  gap: 0.85rem;
  flex-wrap: wrap;
}

.btn-add-racikan {
  height: 38px;
  padding: 0 1.15rem;
  background: #10b981;
  color: #ffffff;
  border: 1px solid #059669;
  border-radius: 8px;
  font-size: 0.86rem;
  font-weight: 600;
  cursor: pointer;
  font-family: inherit;
  transition: background-color 0.15s ease, transform 0.12s ease;
}

.btn-add-racikan:hover {
  background: #059669;
  transform: translateY(-1px);
}

.racikan-err-text {
  font-size: 0.82rem;
  font-weight: 500;
  color: var(--color-danger);
}

/* Form Racikan 2-Column Layout */
.racikan-2col-grid {
  display: grid;
  grid-template-columns: minmax(280px, 37%) 1fr;
  gap: 1.5rem;
  align-items: start;
}

.racikan-left-col {
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
}

.rck-h-row {
  display: grid;
  grid-template-columns: 95px 1fr;
  gap: 0.75rem;
  align-items: center;
}

.rck-h-row--top {
  align-items: start;
}

.rck-h-row--top .cw-label {
  padding-top: 0.55rem;
}

.readonly-price-input {
  background-color: #f1f5f9 !important;
  color: var(--color-text-secondary) !important;
  cursor: default;
}

.col-hash {
  width: 50px;
  text-align: center;
}

.resep-submit-footer {
  display: flex;
  justify-content: center;
  padding-top: 0.2rem;
}

.btn-save-resep {
  min-width: 124px;
}

.btn-save-resep svg {
  width: 15px;
  height: 15px;
  flex-shrink: 0;
}

@media (max-width: 992px) {
  .racikan-2col-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 640px) {
  .obat-search-box,
  .toolbar-select-col,
  .toolbar-select-col--mode {
    width: 100%;
    max-width: none;
  }

  .rck-h-row {
    grid-template-columns: 1fr;
    gap: 0.35rem;
  }
}

.saved-order-box {
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  padding: 0.85rem 1rem;
  margin-bottom: 0.75rem;
  background: #f8fafc;
}

.saved-order-box:last-child {
  margin-bottom: 0;
}

.saved-order-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  flex-wrap: wrap;
  margin-bottom: 0.5rem;
}

.saved-order-meta {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  flex-wrap: wrap;
  font-size: 0.85rem;
}

.saved-order-actions {
  display: flex;
  align-items: center;
  gap: 0.45rem;
}

.saved-order-list {
  margin: 0.25rem 0 0 1.1rem;
  padding: 0;
  font-size: 0.84rem;
  color: #334155;
}
</style>

