import { computed, getCurrentScope, onScopeDispose, reactive, ref, watch } from 'vue'
import {
  mockPharmacyMedicines,
  mockPharmacySignas,
  mockPharmacyStaff,
  mockPharmacyWarehouses,
} from '@/mocks/pharmacy'
import {
  buildPharmacyExaminationApiPayload,
  classifyPharmacyMutationError,
  clonePharmacyData,
  computeCompoundPriceFromIngredients,
  computeItemSubtotal,
  computeOrderTotalState,
  groupItemsByOrderDate,
  isValidQuantityInput,
  normalizePharmacyExaminationData,
  normalizePharmacyHistoryEntry,
  normalizeWarehouseStockOption,
  PHARMACY_STATUS,
  PHARMACY_USAGE_RULES,
  sanitizeQuantity,
  todayIsoDate,
} from '@/composables/pharmacy/pharmacy.helpers'
import { isAbortOrCancelError } from '@/composables/registration/patient.helpers'
import {
  findPharmacyOrderById,
  savePharmacyOrderExamination,
} from '@/composables/pharmacy/pharmacy.store'
import { pharmacyService } from '@/services/pharmacy/pharmacy.service'
import lookupService from '@/services/lookup.service'

function createSeqId(prefix) {
  return `${prefix}-${Date.now()}-${Math.random().toString(36).slice(2, 7)}`
}

function emptyRacikanForm() {
  return {
    name: '',
    signa: '',
    qty: 1,
    usageRule: PHARMACY_USAGE_RULES[1],
    notes: '',
    ingredients: [],
  }
}

function extractRows(payload) {
  if (Array.isArray(payload)) return payload
  if (Array.isArray(payload?.data)) return payload.data
  if (Array.isArray(payload?.data?.data)) return payload.data.data
  return []
}

/**
 * Composable manajemen formulir pemeriksaan resep Farmasi (`/farmasi/:orderId/pemeriksaan`).
 * Mode default (`api`) terhubung ke endpoint Laravel dan lookup resmi tanpa fallback ke mock.
 * Mode `mock` hanya dipakai secara eksplisit oleh tes/simulasi tahap awal.
 */
export function usePharmacyExamination(options = {}) {
  const isMockMode =
    options.mode === 'mock' ||
    (options.mode !== 'api' &&
      (typeof options.findOrder === 'function' || typeof options.saveOrder === 'function'))

  const findOrderMock =
    typeof options.findOrder === 'function' ? options.findOrder : findPharmacyOrderById
  const saveOrderMock =
    typeof options.saveOrder === 'function' ? options.saveOrder : savePharmacyOrderExamination

  const loading = ref(false)
  const notFound = ref(false)
  const loadError = ref('')
  const saving = ref(false)
  const saveError = ref('')
  const conflictError = ref('')
  const latestServerVersion = ref(null)
  const lookupsError = ref('')

  const sourceOrder = ref(null)
  const currentVersion = ref(1)
  const savedSnapshot = ref('')

  // Katalog & staf mode API (kosong secara default, tidak pernah diisi mock)
  const apiWarehouses = ref([])
  const apiDoctors = ref([])
  const apiPharmacists = ref([])
  const apiAssistants = ref([])
  const apiSignas = ref([])
  const apiUnits = ref([])
  const apiCatalogStocks = ref([])
  const apiRacikanStocks = ref([])
  const catalogLoading = ref(false)
  const racikanCatalogLoading = ref(false)

  // Riwayat resep pasien (lazy load / terpaginasi pada mode API)
  const historyItems = ref([])
  const historyLoading = ref(false)
  const historyError = ref('')
  const historyLoaded = ref(false)
  const historyMeta = reactive({
    page: 1,
    lastPage: 1,
    total: 0,
  })

  const draft = reactive({
    doctorId: '',
    doctor: '',
    pharmacistId: '',
    pharmacistName: '',
    assistantPharmacistId: '',
    assistantPharmacistName: '',
    items: [],
    compounds: [],
  })

  const fieldErrors = reactive({
    doctorId: '',
    pharmacistId: '',
    assistantPharmacistId: '',
    items: '',
    racikan: '',
    form: '',
  })

  const rowErrors = reactive({
    items: {},
    compounds: {},
    ingredients: {},
  })

  // Search obat satuan (Section E)
  const mockDefaultWarehouse =
    mockPharmacyWarehouses.find((w) => w.name === 'Gudang Utama') || mockPharmacyWarehouses[0]
  const searchQuery = ref('')
  const searchWarehouseId = ref(isMockMode ? mockDefaultWarehouse?.id || 'GD-UTAMA' : '')
  const searchUnit = ref('')
  const pendingMedicineStockId = ref('')
  const selectedItemIds = ref([])

  // Form racikan (Section F)
  const racikanForm = reactive(emptyRacikanForm())
  const editingCompoundId = ref(null)
  const selectedCompoundId = ref(null)
  const racikanSearchQuery = ref('')
  const racikanWarehouseId = ref(isMockMode ? mockDefaultWarehouse?.id || 'GD-UTAMA' : '')

  let loadAbortController = null
  let loadSeq = 0
  let stockSearchSeq = 0
  let racikanSearchSeq = 0
  let pendingIdempotencyKey = ''
  let pendingIdempotencyAction = ''

  if (getCurrentScope()) {
    onScopeDispose(() => {
      if (loadAbortController) {
        loadAbortController.abort()
        loadAbortController = null
      }
    })
  }

  const isSimulationMode = computed(() => isMockMode)

  const warehouses = computed(() =>
    isMockMode ? mockPharmacyWarehouses : apiWarehouses.value,
  )

  const staff = computed(() =>
    isMockMode
      ? mockPharmacyStaff
      : {
          doctors: apiDoctors.value,
          pharmacists: apiPharmacists.value,
          assistantPharmacists: apiAssistants.value,
          dispensingStaff: [],
        },
  )

  const signaOptions = computed(() =>
    isMockMode ? mockPharmacySignas : apiSignas.value,
  )

  const usageRuleOptions = computed(() =>
    isMockMode
      ? PHARMACY_USAGE_RULES
      : sourceOrder.value?.usageRuleOptions || PHARMACY_USAGE_RULES,
  )

  const isReadOnly = computed(() => {
    if (!sourceOrder.value) return false
    if (!isMockMode) {
      return Boolean(sourceOrder.value.isReadOnly) || !sourceOrder.value.canEdit
    }
    return sourceOrder.value.prescriptionStatus === PHARMACY_STATUS.SELESAI
  })

  const canEditDoctor = computed(() => {
    if (!sourceOrder.value) return false
    if (isReadOnly.value) return false
    if (isMockMode) return true
    return Boolean(sourceOrder.value.canEditDoctor)
  })

  const selectedCompound = computed(() => {
    if (!Array.isArray(draft.compounds) || draft.compounds.length === 0) return null
    return (
      draft.compounds.find((c) => c.id === selectedCompoundId.value) || draft.compounds[0] || null
    )
  })

  function selectCompoundForPreview(compoundId) {
    selectedCompoundId.value = compoundId
  }

  function clearRowErrors() {
    rowErrors.items = {}
    rowErrors.compounds = {}
    rowErrors.ingredients = {}
  }

  function resetIdempotency() {
    pendingIdempotencyKey = ''
    pendingIdempotencyAction = ''
  }

  function ensureIdempotencyKey(action) {
    if (pendingIdempotencyKey && pendingIdempotencyAction === action) {
      return pendingIdempotencyKey
    }
    pendingIdempotencyAction = action
    pendingIdempotencyKey =
      typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function'
        ? crypto.randomUUID()
        : `phm-${action}-${Date.now()}-${Math.random().toString(36).slice(2, 10)}`
    return pendingIdempotencyKey
  }

  function serializeState() {
    return JSON.stringify({
      doctorId: draft.doctorId,
      pharmacistId: draft.pharmacistId,
      assistantPharmacistId: draft.assistantPharmacistId,
      items: draft.items,
      compounds: draft.compounds,
    })
  }

  const hasUnsavedRacikanInput = computed(
    () =>
      editingCompoundId.value !== null ||
      racikanForm.name.trim() !== '' ||
      racikanForm.ingredients.length > 0 ||
      racikanForm.notes.trim() !== '',
  )

  const isDirty = computed(() => {
    if (isReadOnly.value || !sourceOrder.value) return false
    return serializeState() !== savedSnapshot.value || hasUnsavedRacikanInput.value
  })

  watch(
    () => serializeState(),
    () => {
      resetIdempotency()
    },
  )

  function hydrateDraftFromOrder(order) {
    const cloned = clonePharmacyData(order)
    currentVersion.value = Number(cloned.version ?? 1) || 1
    draft.doctorId = cloned.doctorId ? String(cloned.doctorId) : ''
    draft.doctor = cloned.doctor || ''
    draft.pharmacistId = cloned.pharmacistId ? String(cloned.pharmacistId) : ''
    draft.pharmacistName = cloned.pharmacistName || ''
    draft.assistantPharmacistId = cloned.assistantPharmacistId
      ? String(cloned.assistantPharmacistId)
      : ''
    draft.assistantPharmacistName = cloned.assistantPharmacistName || ''
    draft.items = (Array.isArray(cloned.prescriptions) ? cloned.prescriptions : []).map((it, idx) => ({
      ...it,
      id: it.id !== undefined && it.id !== null ? it.id : `ITM-${cloned.id}-${idx + 1}`,
      orderDate: it.orderDate || cloned.orderDate,
      qty: sanitizeQuantity(it.qty),
      price: it.price === null || it.price === undefined || it.price === '' ? null : Number(it.price),
      subtotal:
        it.subtotal !== undefined && it.subtotal !== null && it.subtotal !== ''
          ? Number(it.subtotal)
          : undefined,
      signa: it.signa ?? '',
      usageRule: it.usageRule || PHARMACY_USAGE_RULES[1],
      notes: it.notes ?? '',
      isBpjs: Boolean(it.isBpjs),
      isCancelled: Boolean(it.isCancelled),
      canDelete: it.canDelete !== false,
    }))
    draft.compounds = (Array.isArray(cloned.compounds) ? cloned.compounds : []).map((cmp, idx) => ({
      ...cmp,
      id: cmp.id !== undefined && cmp.id !== null ? cmp.id : `RCK-${cloned.id}-${idx + 1}`,
      qty: sanitizeQuantity(cmp.qty) || 1,
      usageRule: cmp.usageRule || PHARMACY_USAGE_RULES[1],
      notes: cmp.notes ?? '',
      warehouseId: cmp.warehouseId || cmp.ingredients?.[0]?.warehouseId || '',
      warehouseName: cmp.warehouseName || cmp.ingredients?.[0]?.warehouseName || 'Gudang Utama',
      canDelete: cmp.canDelete !== false,
      ingredients: (Array.isArray(cmp.ingredients) ? cmp.ingredients : []).map((ing, iIdx) => ({
        ...ing,
        id: ing.id !== undefined && ing.id !== null ? ing.id : `ING-${cloned.id}-${idx + 1}-${iIdx + 1}`,
        qty: sanitizeQuantity(ing.qty),
        price: ing.price === null || ing.price === undefined || ing.price === '' ? null : Number(ing.price),
      })),
    }))

    selectedItemIds.value = []
    Object.assign(racikanForm, emptyRacikanForm())
    editingCompoundId.value = null
    selectedCompoundId.value =
      isReadOnly.value && draft.compounds.length > 0 ? draft.compounds[0].id : null
    searchQuery.value = ''
    pendingMedicineStockId.value = ''
    searchUnit.value = ''
    racikanSearchQuery.value = ''
    saveError.value = ''
    conflictError.value = ''
    latestServerVersion.value = null
    fieldErrors.doctorId = ''
    fieldErrors.pharmacistId = ''
    fieldErrors.assistantPharmacistId = ''
    fieldErrors.items = ''
    fieldErrors.racikan = ''
    fieldErrors.form = ''
    clearRowErrors()
    resetIdempotency()

    savedSnapshot.value = serializeState()
  }

  async function loadApiLookups(orderData) {
    lookupsError.value = ''

    const requests = [
      lookupService.getWarehouses({ per_page: 100 }),
      lookupService.getEmployees({ is_active: true, role: 'pharmacist', per_page: 100 }),
      lookupService.getEmployees({ is_active: true, role: 'assistant_pharmacist', per_page: 100 }),
      lookupService.getMedicationSignas({ is_active: true, per_page: 100 }),
      lookupService.getMedicineUnits({ is_active: true, per_page: 100 }),
    ]

    if (orderData?.canEditDoctor) {
      requests.push(lookupService.getDoctors({ is_active: true, per_page: 100 }))
    }

    const results = await Promise.allSettled(requests)
    const [whRes, pharmRes, asstRes, signaRes, unitRes, docRes] = results

    if (whRes.status === 'fulfilled') {
      apiWarehouses.value = extractRows(whRes.value).map((w) => ({
        id: String(w.id),
        code: String(w.code ?? ''),
        name: String(w.name ?? w.nama ?? `Gudang #${w.id}`),
      }))
    } else {
      lookupsError.value = 'Sebagian referensi gudang gagal dimuat.'
    }

    if (pharmRes.status === 'fulfilled') {
      apiPharmacists.value = extractRows(pharmRes.value).map((emp) => ({
        id: String(emp.id),
        name: String(emp.name ?? `Pegawai #${emp.id}`),
        license: String(emp.code ?? emp.profession ?? 'Apoteker'),
      }))
    }

    if (asstRes.status === 'fulfilled') {
      apiAssistants.value = extractRows(asstRes.value).map((emp) => ({
        id: String(emp.id),
        name: String(emp.name ?? `Pegawai #${emp.id}`),
        license: String(emp.code ?? emp.profession ?? 'Asisten Apoteker'),
      }))
    }

    if (signaRes.status === 'fulfilled') {
      apiSignas.value = extractRows(signaRes.value)
        .map((s) => (typeof s === 'string' ? s : String(s?.name ?? '').trim()))
        .filter(Boolean)
    }

    if (unitRes.status === 'fulfilled') {
      apiUnits.value = extractRows(unitRes.value)
        .map((u) => ({
          id: Number(u.id),
          name: String(u.name ?? '').trim(),
        }))
        .filter((u) => u.id > 0 && u.name !== '')
    }

    if (docRes && docRes.status === 'fulfilled') {
      apiDoctors.value = extractRows(docRes.value).map((doc) => ({
        id: String(doc.id),
        name: String(doc.name ?? `Dokter #${doc.id}`),
        specialization: String(doc.specialization ?? ''),
      }))
    }

    // Set default warehouse filter dari daftar gudang aktif / item order
    const firstWhId = apiWarehouses.value[0]?.id || ''
    if (!searchWarehouseId.value || !apiWarehouses.value.some((w) => w.id === searchWarehouseId.value)) {
      searchWarehouseId.value = firstWhId
    }
    if (!racikanWarehouseId.value || !apiWarehouses.value.some((w) => w.id === racikanWarehouseId.value)) {
      racikanWarehouseId.value = firstWhId
    }

    if (searchWarehouseId.value && !orderData?.isReadOnly) {
      await fetchCatalogStocks()
      await fetchRacikanCatalogStocks()
    }
  }

  async function fetchCatalogStocks(customQuery = searchQuery.value) {
    if (isMockMode || !searchWarehouseId.value) return []
    const seq = ++stockSearchSeq
    catalogLoading.value = true
    try {
      const rows = await lookupService.getWarehouseStocks({
        warehouse_id: Number(searchWarehouseId.value) || searchWarehouseId.value,
        search: String(customQuery ?? '').trim() || undefined,
        issue_date: todayIsoDate(),
        per_page: 25,
      })
      if (seq !== stockSearchSeq) return apiCatalogStocks.value
      apiCatalogStocks.value = extractRows(rows).map(normalizeWarehouseStockOption)
      return apiCatalogStocks.value
    } catch {
      if (seq !== stockSearchSeq) return apiCatalogStocks.value
      apiCatalogStocks.value = []
      return []
    } finally {
      if (seq === stockSearchSeq) {
        catalogLoading.value = false
      }
    }
  }

  async function fetchRacikanCatalogStocks(customQuery = racikanSearchQuery.value) {
    if (isMockMode || !racikanWarehouseId.value) return []
    const seq = ++racikanSearchSeq
    racikanCatalogLoading.value = true
    try {
      const rows = await lookupService.getWarehouseStocks({
        warehouse_id: Number(racikanWarehouseId.value) || racikanWarehouseId.value,
        search: String(customQuery ?? '').trim() || undefined,
        issue_date: todayIsoDate(),
        per_page: 25,
      })
      if (seq !== racikanSearchSeq) return apiRacikanStocks.value
      apiRacikanStocks.value = extractRows(rows).map(normalizeWarehouseStockOption)
      return apiRacikanStocks.value
    } catch {
      if (seq !== racikanSearchSeq) return apiRacikanStocks.value
      apiRacikanStocks.value = []
      return []
    } finally {
      if (seq === racikanSearchSeq) {
        racikanCatalogLoading.value = false
      }
    }
  }

  if (!isMockMode) {
    watch(searchQuery, (val) => {
      if (sourceOrder.value && !isReadOnly.value && searchWarehouseId.value) {
        fetchCatalogStocks(val)
      }
    })
    watch(racikanSearchQuery, (val) => {
      if (sourceOrder.value && !isReadOnly.value && racikanWarehouseId.value) {
        fetchRacikanCatalogStocks(val)
      }
    })
    watch(racikanWarehouseId, () => {
      if (sourceOrder.value && !isReadOnly.value && racikanWarehouseId.value) {
        fetchRacikanCatalogStocks()
      }
    })
  }

  async function loadHistory(nextPage = 1) {
    if (!sourceOrder.value) return []
    if (isMockMode) {
      historyItems.value = Array.isArray(sourceOrder.value.history) ? sourceOrder.value.history : []
      historyLoaded.value = true
      return historyItems.value
    }

    historyLoading.value = true
    historyError.value = ''
    try {
      const response = await pharmacyService.getHistory(sourceOrder.value.id, {
        page: nextPage,
        per_page: 10,
      })
      const rows = extractRows(response)
      historyItems.value = rows.map(normalizePharmacyHistoryEntry)
      const meta = response?.meta ?? {}
      historyMeta.page = Number(meta.current_page ?? nextPage) || 1
      historyMeta.lastPage = Math.max(1, Number(meta.last_page ?? 1) || 1)
      historyMeta.total = Number(meta.total ?? historyItems.value.length) || 0
      historyLoaded.value = true
      return historyItems.value
    } catch (err) {
      const classified = classifyPharmacyMutationError(err)
      historyError.value = classified.message
      return []
    } finally {
      historyLoading.value = false
    }
  }

  async function loadOrder(orderId) {
    loading.value = true
    notFound.value = false
    loadError.value = ''
    sourceOrder.value = null
    historyItems.value = []
    historyLoaded.value = false
    historyError.value = ''

    if (isMockMode) {
      try {
        const found = await Promise.resolve(findOrderMock(orderId))
        if (!found) {
          notFound.value = true
          return { ok: false, notFound: true }
        }
        sourceOrder.value = found
        historyItems.value = Array.isArray(found.history) ? found.history : []
        historyLoaded.value = true
        hydrateDraftFromOrder(found)
        return { ok: true, order: found }
      } catch (err) {
        loadError.value = err?.message || 'Gagal memuat data pemeriksaan resep.'
        return { ok: false, error: loadError.value }
      } finally {
        loading.value = false
      }
    }

    if (loadAbortController) {
      loadAbortController.abort()
    }
    const controller = new AbortController()
    loadAbortController = controller
    const seq = ++loadSeq

    try {
      const response = await pharmacyService.getExamination(orderId, { signal: controller.signal })
      if (seq !== loadSeq) return { ok: false, stale: true }

      const normalized = normalizePharmacyExaminationData(response)
      sourceOrder.value = normalized
      hydrateDraftFromOrder(normalized)
      await loadApiLookups(normalized)

      return { ok: true, order: normalized }
    } catch (err) {
      if (isAbortOrCancelError(err) || seq !== loadSeq) {
        return { ok: false, cancelled: true }
      }
      if (err?.response?.status === 404) {
        notFound.value = true
        return { ok: false, notFound: true }
      }
      const classified = classifyPharmacyMutationError(err)
      loadError.value = classified.message
      return { ok: false, error: loadError.value }
    } finally {
      if (seq === loadSeq) {
        loading.value = false
      }
      if (loadAbortController === controller) {
        loadAbortController = null
      }
    }
  }

  // Staff dropdown setters
  function setDoctorById(doctorId) {
    if (isReadOnly.value || !canEditDoctor.value) return
    const list = isMockMode ? mockPharmacyStaff.doctors : apiDoctors.value
    const found = list.find((d) => String(d.id) === String(doctorId))
    draft.doctorId = found ? String(found.id) : ''
    draft.doctor = found ? found.name : ''
    fieldErrors.doctorId = ''
  }

  function setPharmacistById(pharmacistId) {
    if (isReadOnly.value) return
    const list = isMockMode ? mockPharmacyStaff.pharmacists : apiPharmacists.value
    const found = list.find((p) => String(p.id) === String(pharmacistId))
    draft.pharmacistId = found ? String(found.id) : ''
    draft.pharmacistName = found ? found.name : ''
    fieldErrors.pharmacistId = ''
  }

  function setAssistantPharmacistById(assistantId) {
    if (isReadOnly.value) return
    if (!assistantId) {
      draft.assistantPharmacistId = ''
      draft.assistantPharmacistName = ''
      fieldErrors.assistantPharmacistId = ''
      return
    }
    const list = isMockMode ? mockPharmacyStaff.assistantPharmacists : apiAssistants.value
    const found = list.find((a) => String(a.id) === String(assistantId))
    draft.assistantPharmacistId = found ? String(found.id) : ''
    draft.assistantPharmacistName = found ? found.name : ''
    fieldErrors.assistantPharmacistId = ''
  }

  // Medicine catalog filtering (Section E & F)
  const filteredCatalogMedicines = computed(() => {
    if (!isMockMode) {
      const unitFilter = searchUnit.value
      if (!unitFilter) return apiCatalogStocks.value
      return apiCatalogStocks.value.filter((med) => med.unit === unitFilter)
    }

    const q = searchQuery.value.trim().toLowerCase()
    const whId = searchWarehouseId.value
    const unitFilter = searchUnit.value

    return mockPharmacyMedicines.filter((med) => {
      if (whId && med.warehouseId !== whId) return false
      if (unitFilter && med.unit !== unitFilter) return false
      if (!q) return true
      return (
        med.name.toLowerCase().includes(q) ||
        med.code.toLowerCase().includes(q)
      )
    })
  })

  const pendingMedicine = computed(() => {
    const list = isMockMode ? mockPharmacyMedicines : apiCatalogStocks.value
    return list.find((med) => String(med.id) === String(pendingMedicineStockId.value)) || null
  })

  const availableUnitsForSearch = computed(() => {
    if (!isMockMode) {
      const set = new Set()
      if (pendingMedicine.value?.unit) {
        set.add(pendingMedicine.value.unit)
      }
      for (const item of apiCatalogStocks.value) {
        if (item.unit) set.add(item.unit)
      }
      for (const u of apiUnits.value) {
        if (u.name) set.add(u.name)
      }
      return Array.from(set)
    }

    const base = pendingMedicine.value
      ? mockPharmacyMedicines.filter(
          (med) =>
            med.medicineId === pendingMedicine.value.medicineId &&
            med.warehouseId === searchWarehouseId.value,
        )
      : mockPharmacyMedicines.filter(
          (med) => !searchWarehouseId.value || med.warehouseId === searchWarehouseId.value,
        )
    return Array.from(new Set(base.map((m) => m.unit).filter(Boolean)))
  })

  function setSearchWarehouse(whId) {
    if (isReadOnly.value) return
    searchWarehouseId.value = whId
    if (pendingMedicine.value && String(pendingMedicine.value.warehouseId) !== String(whId)) {
      pendingMedicineStockId.value = ''
      searchUnit.value = ''
    }
    if (!isMockMode && sourceOrder.value) {
      fetchCatalogStocks()
    }
  }

  function selectSearchMedicine(medicine) {
    if (!medicine || isReadOnly.value) return
    pendingMedicineStockId.value = medicine.id
    searchUnit.value = medicine.unit
    fieldErrors.items = ''
  }

  function resolveSelectedUnitId(unitName) {
    if (isMockMode || !unitName) return null
    const matched = apiUnits.value.find(
      (u) => u.name.toLowerCase() === String(unitName).trim().toLowerCase(),
    )
    return matched ? matched.id : null
  }

  function addSelectedMedicine() {
    if (isReadOnly.value || !sourceOrder.value) return false
    const chosen = pendingMedicine.value
    if (!chosen) {
      fieldErrors.items = 'Cari dan pilih obat terlebih dahulu sebelum menekan Tambah.'
      return false
    }

    const chosenUnit = searchUnit.value || chosen.unit
    draft.items.push({
      id: createSeqId('ITM'),
      serverId: null,
      stockLogId: chosen.stockLogId ?? Number(chosen.id),
      code: chosen.code,
      medicineId: chosen.medicineId,
      medicineName: chosen.name,
      strength: chosen.strength || '',
      unitId: resolveSelectedUnitId(chosenUnit),
      unit: chosenUnit,
      warehouseId: chosen.warehouseId,
      warehouseName: chosen.warehouseName,
      availableStock: chosen.stock ?? null,
      doctorQty: 0,
      pharmacyQty: 1,
      signa: '',
      qty: 1,
      price: Number(chosen.price) || 0,
      usageRule: PHARMACY_USAGE_RULES[1],
      route: 'Oral',
      notes: '',
      orderDate: sourceOrder.value.orderDate,
      isBpjs: Boolean(chosen.isBpjs),
      isCancelled: false,
      canDelete: true,
    })

    pendingMedicineStockId.value = ''
    searchQuery.value = ''
    searchUnit.value = ''
    fieldErrors.items = ''
    fieldErrors.form = ''
    return true
  }

  function updateItemQuantity(itemId, rawValue) {
    if (isReadOnly.value) return
    const target = draft.items.find((it) => it.id === itemId)
    if (!target) return
    if (!isValidQuantityInput(rawValue)) {
      target.qty = 0
    } else {
      target.qty = sanitizeQuantity(rawValue)
    }
    if (target.price !== null && target.price !== undefined) {
      target.subtotal = computeItemSubtotal(target.qty, target.price)
    }
    delete rowErrors.items[String(itemId)]
  }

  function removeItem(itemId) {
    if (isReadOnly.value) return
    const target = draft.items.find((it) => it.id === itemId)
    if (target && target.canDelete === false) {
      fieldErrors.items = 'Item resep ini sudah masuk Billing/integrasi dan tidak dapat dihapus.'
      return
    }
    draft.items = draft.items.filter((it) => it.id !== itemId)
    selectedItemIds.value = selectedItemIds.value.filter((id) => id !== itemId)
    delete rowErrors.items[String(itemId)]
  }

  const allItemsSelected = computed(
    () => draft.items.length > 0 && selectedItemIds.value.length === draft.items.length,
  )

  const someItemsSelected = computed(
    () =>
      selectedItemIds.value.length > 0 && selectedItemIds.value.length < draft.items.length,
  )

  function toggleSelectAll() {
    if (allItemsSelected.value) {
      selectedItemIds.value = []
    } else {
      selectedItemIds.value = draft.items.map((it) => it.id)
    }
  }

  function toggleSelectItem(itemId) {
    if (selectedItemIds.value.includes(itemId)) {
      selectedItemIds.value = selectedItemIds.value.filter((id) => id !== itemId)
    } else {
      selectedItemIds.value = [...selectedItemIds.value, itemId]
    }
  }

  const groupedItems = computed(() =>
    groupItemsByOrderDate(draft.items, sourceOrder.value?.orderDate || ''),
  )

  // Compound form (Section F)
  const filteredRacikanMedicines = computed(() => {
    if (!isMockMode) {
      return apiRacikanStocks.value
    }

    const q = racikanSearchQuery.value.trim().toLowerCase()
    const whId = racikanWarehouseId.value

    return mockPharmacyMedicines.filter((med) => {
      if (whId && med.warehouseId !== whId) return false
      if (!q) return true
      return (
        med.name.toLowerCase().includes(q) ||
        med.code.toLowerCase().includes(q)
      )
    })
  })

  const racikanComputedPrice = computed(() =>
    computeCompoundPriceFromIngredients(racikanForm.ingredients),
  )

  function addRacikanIngredient(medicine) {
    if (isReadOnly.value || !medicine) return
    const stockLogId = medicine.stockLogId ?? medicine.id
    const existing = racikanForm.ingredients.find(
      (ing) =>
        (ing.stockLogId && stockLogId && String(ing.stockLogId) === String(stockLogId)) ||
        (ing.medicineId === medicine.medicineId && String(ing.warehouseId) === String(medicine.warehouseId)),
    )
    if (existing) {
      existing.qty = sanitizeQuantity(existing.qty) + 1
    } else {
      racikanForm.ingredients.push({
        id: createSeqId('ING'),
        serverId: null,
        stockLogId: medicine.stockLogId ?? null,
        medicineId: medicine.medicineId,
        code: medicine.code,
        name: medicine.name,
        unit: medicine.unit,
        warehouseId: medicine.warehouseId,
        warehouseName: medicine.warehouseName,
        availableStock: medicine.stock ?? null,
        qty: 1,
        price: Number(medicine.price) || 0,
      })
    }
    racikanSearchQuery.value = ''
    fieldErrors.racikan = ''
  }

  function updateIngredientQuantity(ingId, rawValue) {
    if (isReadOnly.value) return
    const target = racikanForm.ingredients.find((ing) => ing.id === ingId)
    if (!target) return
    target.qty = isValidQuantityInput(rawValue) ? sanitizeQuantity(rawValue) : 0
    delete rowErrors.ingredients[String(ingId)]
  }

  function removeRacikanIngredient(ingId) {
    if (isReadOnly.value) return
    racikanForm.ingredients = racikanForm.ingredients.filter((ing) => ing.id !== ingId)
    delete rowErrors.ingredients[String(ingId)]
  }

  function startEditCompound(compound) {
    if (isReadOnly.value || !compound) return
    editingCompoundId.value = compound.id
    Object.assign(racikanForm, {
      name: compound.name || '',
      signa: compound.signa || '',
      qty: sanitizeQuantity(compound.qty) || 1,
      usageRule: compound.usageRule || PHARMACY_USAGE_RULES[1],
      notes: compound.notes || '',
      ingredients: clonePharmacyData(compound.ingredients || []),
    })
    fieldErrors.racikan = ''
  }

  function cancelEditCompound() {
    editingCompoundId.value = null
    Object.assign(racikanForm, emptyRacikanForm())
    fieldErrors.racikan = ''
  }

  function submitRacikanForm() {
    if (isReadOnly.value) return false
    if (!racikanForm.name.trim()) {
      fieldErrors.racikan = 'Nama racikan wajib diisi.'
      return false
    }
    if (racikanForm.ingredients.length === 0) {
      fieldErrors.racikan = 'Tambahkan minimal 1 bahan obat pada tabel komposisi racikan.'
      return false
    }
    const compoundQty = sanitizeQuantity(racikanForm.qty)
    if (compoundQty <= 0) {
      fieldErrors.racikan = 'Jumlah hasil racikan minimal 1.'
      return false
    }
    for (const ing of racikanForm.ingredients) {
      if (sanitizeQuantity(ing.qty) <= 0) {
        fieldErrors.racikan = `Jumlah bahan ${ing.name} harus lebih dari 0.`
        return false
      }
    }

    fieldErrors.racikan = ''
    const existingCmp = editingCompoundId.value
      ? draft.compounds.find((c) => c.id === editingCompoundId.value)
      : null
    const selectedWh = warehouses.value.find((w) => String(w.id) === String(racikanWarehouseId.value))
    const nextCompound = {
      id: existingCmp ? existingCmp.id : createSeqId('RCK'),
      serverId: existingCmp?.serverId ?? null,
      name: racikanForm.name.trim(),
      signa: racikanForm.signa || '',
      qty: compoundQty,
      totalPrice: computeCompoundPriceFromIngredients(racikanForm.ingredients),
      usageRule: racikanForm.usageRule || PHARMACY_USAGE_RULES[1],
      notes: racikanForm.notes.trim(),
      warehouseId: racikanForm.ingredients[0]?.warehouseId || selectedWh?.id || '',
      warehouseName: racikanForm.ingredients[0]?.warehouseName || selectedWh?.name || 'Gudang Utama',
      canDelete: existingCmp ? existingCmp.canDelete !== false : true,
      ingredients: clonePharmacyData(racikanForm.ingredients),
    }

    if (editingCompoundId.value) {
      const idx = draft.compounds.findIndex((c) => c.id === editingCompoundId.value)
      if (idx !== -1) {
        draft.compounds.splice(idx, 1, nextCompound)
      } else {
        draft.compounds.push(nextCompound)
      }
      delete rowErrors.compounds[String(editingCompoundId.value)]
    } else {
      draft.compounds.push(nextCompound)
    }

    cancelEditCompound()
    fieldErrors.form = ''
    return true
  }

  function removeCompound(compoundId) {
    if (isReadOnly.value) return
    const target = draft.compounds.find((c) => c.id === compoundId)
    if (target && target.canDelete === false) {
      fieldErrors.racikan = 'Racikan ini sudah masuk ke rincian Billing/integrasi dan tidak dapat dihapus.'
      return
    }
    draft.compounds = draft.compounds.filter((c) => c.id !== compoundId)
    delete rowErrors.compounds[String(compoundId)]
    if (editingCompoundId.value === compoundId) {
      cancelEditCompound()
    }
  }

  const totalState = computed(() =>
    computeOrderTotalState(
      draft.items,
      draft.compounds,
      sourceOrder.value?.totalAmount ?? null,
    ),
  )
  const isTotalCalculable = computed(() => totalState.value.calculable)
  const grandTotal = computed(() => totalState.value.total)
  const totalActiveCount = computed(() => draft.items.length + draft.compounds.length)

  function validateHeaderFields() {
    let valid = true
    fieldErrors.doctorId = ''
    fieldErrors.pharmacistId = ''

    if (canEditDoctor.value && (!draft.doctorId || !draft.doctor)) {
      fieldErrors.doctorId = 'Dokter Pengirim wajib dipilih.'
      valid = false
    } else if (!canEditDoctor.value && isMockMode && (!draft.doctorId || !draft.doctor)) {
      fieldErrors.doctorId = 'Dokter Pengirim wajib dipilih.'
      valid = false
    }
    if (!draft.pharmacistId || (!draft.pharmacistName && isMockMode)) {
      fieldErrors.pharmacistId = 'Apoteker wajib dipilih.'
      valid = false
    }
    return valid
  }

  function validateQuantitiesNonNegative() {
    for (const item of draft.items) {
      const n = Number(item.qty)
      if (!Number.isFinite(n) || n < 0) {
        fieldErrors.form = `Jumlah pada ${item.medicineName} tidak valid.`
        return false
      }
    }
    for (const cmp of draft.compounds) {
      const n = Number(cmp.qty)
      if (!Number.isFinite(n) || n < 0) {
        fieldErrors.form = `Jumlah racikan ${cmp.name} tidak valid.`
        return false
      }
    }
    return true
  }

  function validateBeforeComplete() {
    fieldErrors.form = ''
    if (!validateHeaderFields()) {
      fieldErrors.form = canEditDoctor.value
        ? 'Lengkapi Dokter Pengirim dan Apoteker yang wajib diisi.'
        : 'Pilih Apoteker yang wajib diisi.'
      return false
    }
    if (hasUnsavedRacikanInput.value) {
      fieldErrors.racikan =
        'Form racikan masih berisi perubahan yang belum dimasukkan ke draf. Klik Tambah Racikan / Simpan Perubahan atau Batal Edit.'
      fieldErrors.form = fieldErrors.racikan
      return false
    }
    if (totalActiveCount.value === 0) {
      fieldErrors.form = 'Tambahkan minimal 1 obat satuan atau racikan sebelum menyelesaikan pemeriksaan.'
      return false
    }
    for (const item of draft.items) {
      if (sanitizeQuantity(item.qty) <= 0) {
        fieldErrors.form = `Jumlah obat ${item.medicineName} harus lebih besar dari 0 sebelum Selesai.`
        return false
      }
      if (!String(item.signa || '').trim()) {
        fieldErrors.form = `Pilih signa untuk obat ${item.medicineName} sebelum Selesai.`
        return false
      }
    }
    for (const cmp of draft.compounds) {
      if (!String(cmp.name || '').trim() || !Array.isArray(cmp.ingredients) || cmp.ingredients.length === 0) {
        fieldErrors.form = `Racikan ${cmp.name || ''} belum memiliki komposisi bahan yang lengkap.`
        return false
      }
      if (sanitizeQuantity(cmp.qty) <= 0) {
        fieldErrors.form = `Jumlah hasil racikan ${cmp.name} harus lebih dari 0.`
        return false
      }
      if (!String(cmp.signa || '').trim()) {
        fieldErrors.form = `Pilih signa untuk racikan ${cmp.name} sebelum Selesai.`
        return false
      }
      for (const ing of cmp.ingredients) {
        if (sanitizeQuantity(ing.qty) <= 0) {
          fieldErrors.form = `Jumlah bahan ${ing.name} pada racikan ${cmp.name} harus lebih dari 0.`
          return false
        }
      }
    }
    return true
  }

  function buildSavePayload() {
    if (!isMockMode) {
      return buildPharmacyExaminationApiPayload({
        draft,
        version: currentVersion.value,
        idempotencyKey: pendingIdempotencyKey,
      })
    }

    return {
      doctorId: draft.doctorId,
      doctor: draft.doctor,
      pharmacistId: draft.pharmacistId,
      pharmacistName: draft.pharmacistName,
      assistantPharmacistId: draft.assistantPharmacistId,
      assistantPharmacistName: draft.assistantPharmacistName,
      prescriptions: clonePharmacyData(
        draft.items.map((it) => ({
          ...it,
          subtotal: computeItemSubtotal(it.qty, it.price),
        })),
      ),
      compounds: clonePharmacyData(
        draft.compounds.map((cmp) => ({
          ...cmp,
          totalPrice: computeCompoundPriceFromIngredients(cmp.ingredients),
        })),
      ),
    }
  }

  function applyMutationFailure(err) {
    const classified = classifyPharmacyMutationError(err, draft)
    if (classified.isConflict) {
      conflictError.value = classified.message
      latestServerVersion.value = classified.currentVersion
      saveError.value = classified.message
      return { ok: false, conflict: true, error: classified.message }
    }

    if (classified.headerErrors.doctorId) fieldErrors.doctorId = classified.headerErrors.doctorId
    if (classified.headerErrors.pharmacistId) fieldErrors.pharmacistId = classified.headerErrors.pharmacistId
    if (classified.headerErrors.assistantPharmacistId) {
      fieldErrors.assistantPharmacistId = classified.headerErrors.assistantPharmacistId
    }
    rowErrors.items = classified.itemRowErrors
    rowErrors.compounds = classified.compoundErrors
    rowErrors.ingredients = classified.ingredientErrors
    saveError.value = classified.message
    return { ok: false, error: classified.message }
  }

  async function saveDraft() {
    if (isReadOnly.value || saving.value || !sourceOrder.value) {
      return { ok: false, blocked: true }
    }
    saveError.value = ''
    conflictError.value = ''
    fieldErrors.form = ''
    clearRowErrors()

    if (!validateHeaderFields()) {
      const msg = canEditDoctor.value
        ? 'Lengkapi Dokter Pengirim dan Apoteker yang wajib diisi.'
        : 'Pilih Apoteker yang wajib diisi.'
      return { ok: false, validationError: msg }
    }
    if (hasUnsavedRacikanInput.value) {
      fieldErrors.racikan =
        'Form racikan masih berisi isian yang belum dimasukkan ke draf. Tambahkan atau kosongkan terlebih dahulu sebelum menyimpan.'
      return { ok: false, reason: 'unsaved_racikan', validationError: fieldErrors.racikan }
    }
    if (!validateQuantitiesNonNegative()) {
      return { ok: false, validationError: fieldErrors.form }
    }

    saving.value = true
    try {
      if (isMockMode) {
        const updated = await Promise.resolve(
          saveOrderMock(sourceOrder.value.id, buildSavePayload(), { markCompleted: false }),
        )
        sourceOrder.value = updated
        hydrateDraftFromOrder(updated)
        return { ok: true, order: updated }
      }

      const idempotencyKey = ensureIdempotencyKey('save')
      const response = await pharmacyService.updateExamination(
        sourceOrder.value.id,
        buildPharmacyExaminationApiPayload({
          draft,
          version: currentVersion.value,
          idempotencyKey,
        }),
      )
      const normalized = normalizePharmacyExaminationData(response)
      sourceOrder.value = normalized
      hydrateDraftFromOrder(normalized)
      return { ok: true, order: normalized }
    } catch (err) {
      if (isMockMode) {
        saveError.value = err?.message || 'Gagal menyimpan draf pemeriksaan resep di simulasi.'
        return { ok: false, error: saveError.value }
      }
      return applyMutationFailure(err)
    } finally {
      saving.value = false
    }
  }

  function prepareComplete() {
    if (isReadOnly.value || saving.value || !sourceOrder.value) {
      return { ok: false, blocked: true }
    }
    saveError.value = ''
    if (!validateBeforeComplete()) {
      return { ok: false, validationError: fieldErrors.form }
    }
    return {
      ok: true,
      summary: {
        orderId: sourceOrder.value.id,
        itemCount: totalActiveCount.value,
        grandTotal: grandTotal.value,
      },
    }
  }

  async function confirmComplete() {
    if (isReadOnly.value || saving.value || !sourceOrder.value) {
      return { ok: false, blocked: true }
    }
    if (!validateBeforeComplete()) {
      return { ok: false, validationError: fieldErrors.form }
    }

    saving.value = true
    saveError.value = ''
    conflictError.value = ''
    clearRowErrors()

    try {
      if (isMockMode) {
        const updated = await Promise.resolve(
          saveOrderMock(sourceOrder.value.id, buildSavePayload(), { markCompleted: true }),
        )
        sourceOrder.value = updated
        hydrateDraftFromOrder(updated)
        return { ok: true, order: updated }
      }

      const idempotencyKey = ensureIdempotencyKey('complete')
      const response = await pharmacyService.completeExamination(
        sourceOrder.value.id,
        buildPharmacyExaminationApiPayload({
          draft,
          version: currentVersion.value,
          idempotencyKey,
        }),
      )
      const normalized = normalizePharmacyExaminationData(response)
      sourceOrder.value = normalized
      hydrateDraftFromOrder(normalized)
      return { ok: true, order: normalized }
    } catch (err) {
      if (isMockMode) {
        saveError.value = err?.message || 'Gagal menyelesaikan pemeriksaan resep di simulasi.'
        return { ok: false, error: saveError.value }
      }
      return applyMutationFailure(err)
    } finally {
      saving.value = false
    }
  }

  async function reloadLatestOrder() {
    if (!sourceOrder.value) return { ok: false }
    return loadOrder(sourceOrder.value.id)
  }

  return {
    loading,
    notFound,
    loadError,
    lookupsError,
    saving,
    saveError,
    conflictError,
    latestServerVersion,
    sourceOrder,
    draft,
    fieldErrors,
    rowErrors,
    isSimulationMode,
    isReadOnly,
    canEditDoctor,
    isDirty,
    hasUnsavedRacikanInput,
    // Lookups & stock catalogs
    warehouses,
    staff,
    signaOptions,
    usageRuleOptions,
    searchQuery,
    searchWarehouseId,
    searchUnit,
    pendingMedicineStockId,
    pendingMedicine,
    catalogLoading,
    filteredCatalogMedicines,
    availableUnitsForSearch,
    selectedItemIds,
    allItemsSelected,
    someItemsSelected,
    groupedItems,
    // History
    historyItems,
    historyLoading,
    historyError,
    historyLoaded,
    historyMeta,
    loadHistory,
    // Racikan
    racikanForm,
    editingCompoundId,
    selectedCompoundId,
    selectedCompound,
    racikanSearchQuery,
    racikanWarehouseId,
    racikanCatalogLoading,
    filteredRacikanMedicines,
    racikanComputedPrice,
    // Totals
    grandTotal,
    isTotalCalculable,
    totalActiveCount,
    // Actions
    loadOrder,
    reloadLatestOrder,
    fetchCatalogStocks,
    fetchRacikanCatalogStocks,
    setDoctorById,
    setPharmacistById,
    setAssistantPharmacistById,
    setSearchWarehouse,
    selectSearchMedicine,
    addSelectedMedicine,
    updateItemQuantity,
    removeItem,
    toggleSelectAll,
    toggleSelectItem,
    addRacikanIngredient,
    updateIngredientQuantity,
    removeRacikanIngredient,
    startEditCompound,
    cancelEditCompound,
    submitRacikanForm,
    removeCompound,
    selectCompoundForPreview,
    saveDraft,
    prepareComplete,
    confirmComplete,
  }
}
