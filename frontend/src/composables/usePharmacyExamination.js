import { computed, reactive, ref } from 'vue'
import {
  mockPharmacyMedicines,
  mockPharmacySignas,
  mockPharmacyStaff,
  mockPharmacyWarehouses,
} from '@/mocks/pharmacy'
import {
  clonePharmacyData,
  computeCompoundPriceFromIngredients,
  computeItemSubtotal,
  computeOrderTotalState,
  groupItemsByOrderDate,
  isValidQuantityInput,
  PHARMACY_STATUS,
  PHARMACY_USAGE_RULES,
  sanitizeQuantity,
} from '@/composables/pharmacy/pharmacy.helpers'
import {
  findPharmacyOrderById,
  savePharmacyOrderExamination,
} from '@/composables/pharmacy/pharmacy.store'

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

/**
 * Composable manajemen formulir pemeriksaan resep Farmasi (`/farmasi/:orderId/pemeriksaan`).
 * Mengelola draf terisolasi, kalkulasi harga live, CRUD obat satuan & racikan, validasi,
 * serta penyimpanan ke store simulasi bersama.
 */
export function usePharmacyExamination(options = {}) {
  const findOrder =
    typeof options.findOrder === 'function' ? options.findOrder : findPharmacyOrderById
  const saveOrder =
    typeof options.saveOrder === 'function' ? options.saveOrder : savePharmacyOrderExamination

  const loading = ref(false)
  const notFound = ref(false)
  const loadError = ref('')
  const saving = ref(false)
  const saveError = ref('')

  const sourceOrder = ref(null)
  const savedSnapshot = ref('')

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
    items: '',
    racikan: '',
    form: '',
  })

  // Search obat satuan (Section E)
  const defaultWarehouse =
    mockPharmacyWarehouses.find((w) => w.name === 'Gudang Utama') || mockPharmacyWarehouses[0]
  const searchQuery = ref('')
  const searchWarehouseId = ref(defaultWarehouse?.id || 'GD-UTAMA')
  const searchUnit = ref('')
  const pendingMedicineStockId = ref('')
  const selectedItemIds = ref([])

  // Form racikan (Section F)
  const racikanForm = reactive(emptyRacikanForm())
  const editingCompoundId = ref(null)
  const selectedCompoundId = ref(null)
  const racikanSearchQuery = ref('')
  const racikanWarehouseId = ref(defaultWarehouse?.id || 'GD-UTAMA')

  const isReadOnly = computed(
    () => sourceOrder.value?.prescriptionStatus === PHARMACY_STATUS.SELESAI,
  )

  const selectedCompound = computed(() => {
    if (!Array.isArray(draft.compounds) || draft.compounds.length === 0) return null
    return (
      draft.compounds.find((c) => c.id === selectedCompoundId.value) || draft.compounds[0] || null
    )
  })

  function selectCompoundForPreview(compoundId) {
    selectedCompoundId.value = compoundId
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

  function hydrateDraftFromOrder(order) {
    const cloned = clonePharmacyData(order)
    draft.doctorId = cloned.doctorId || ''
    draft.doctor = cloned.doctor || ''
    draft.pharmacistId = cloned.pharmacistId || ''
    draft.pharmacistName = cloned.pharmacistName || ''
    draft.assistantPharmacistId = cloned.assistantPharmacistId || ''
    draft.assistantPharmacistName = cloned.assistantPharmacistName || ''
    draft.items = (Array.isArray(cloned.prescriptions) ? cloned.prescriptions : []).map((it, idx) => ({
      ...it,
      id: it.id || `ITM-${cloned.id}-${idx + 1}`,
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
    }))
    draft.compounds = (Array.isArray(cloned.compounds) ? cloned.compounds : []).map((cmp, idx) => ({
      ...cmp,
      id: cmp.id || `RCK-${cloned.id}-${idx + 1}`,
      qty: sanitizeQuantity(cmp.qty) || 1,
      usageRule: cmp.usageRule || PHARMACY_USAGE_RULES[1],
      notes: cmp.notes ?? '',
      warehouseId: cmp.warehouseId || cmp.ingredients?.[0]?.warehouseId || 'GD-UTAMA',
      warehouseName: cmp.warehouseName || cmp.ingredients?.[0]?.warehouseName || 'Gudang Utama',
      ingredients: (Array.isArray(cmp.ingredients) ? cmp.ingredients : []).map((ing, iIdx) => ({
        ...ing,
        id: ing.id || `ING-${cloned.id}-${idx + 1}-${iIdx + 1}`,
        qty: sanitizeQuantity(ing.qty),
        price: ing.price === null || ing.price === undefined || ing.price === '' ? null : Number(ing.price),
      })),
    }))

    selectedItemIds.value = []
    Object.assign(racikanForm, emptyRacikanForm())
    editingCompoundId.value = null
    selectedCompoundId.value =
      cloned.prescriptionStatus === PHARMACY_STATUS.SELESAI && draft.compounds.length > 0
        ? draft.compounds[0].id
        : null
    searchQuery.value = ''
    pendingMedicineStockId.value = ''
    searchUnit.value = ''
    racikanSearchQuery.value = ''
    saveError.value = ''
    fieldErrors.doctorId = ''
    fieldErrors.pharmacistId = ''
    fieldErrors.items = ''
    fieldErrors.racikan = ''
    fieldErrors.form = ''

    savedSnapshot.value = serializeState()
  }

  function loadOrder(orderId) {
    loading.value = true
    notFound.value = false
    loadError.value = ''
    sourceOrder.value = null

    try {
      const found = findOrder(orderId)
      if (!found) {
        notFound.value = true
        return { ok: false, notFound: true }
      }
      sourceOrder.value = found
      hydrateDraftFromOrder(found)
      return { ok: true, order: found }
    } catch (err) {
      loadError.value = err?.message || 'Gagal memuat data pemeriksaan resep.'
      return { ok: false, error: loadError.value }
    } finally {
      loading.value = false
    }
  }

  // Staff dropdown setters
  function setDoctorById(doctorId) {
    if (isReadOnly.value) return
    const found = mockPharmacyStaff.doctors.find((d) => String(d.id) === String(doctorId))
    draft.doctorId = found ? found.id : ''
    draft.doctor = found ? found.name : ''
    fieldErrors.doctorId = ''
  }

  function setPharmacistById(pharmacistId) {
    if (isReadOnly.value) return
    const found = mockPharmacyStaff.pharmacists.find((p) => String(p.id) === String(pharmacistId))
    draft.pharmacistId = found ? found.id : ''
    draft.pharmacistName = found ? found.name : ''
    fieldErrors.pharmacistId = ''
  }

  function setAssistantPharmacistById(assistantId) {
    if (isReadOnly.value) return
    if (!assistantId) {
      draft.assistantPharmacistId = ''
      draft.assistantPharmacistName = ''
      return
    }
    const found = mockPharmacyStaff.assistantPharmacists.find(
      (a) => String(a.id) === String(assistantId),
    )
    draft.assistantPharmacistId = found ? found.id : ''
    draft.assistantPharmacistName = found ? found.name : ''
  }

  // Medicine catalog filtering (Section E & F)
  const filteredCatalogMedicines = computed(() => {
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

  const pendingMedicine = computed(
    () =>
      mockPharmacyMedicines.find((med) => med.id === pendingMedicineStockId.value) || null,
  )

  const availableUnitsForSearch = computed(() => {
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
    // Jangan mengubah item yang sudah ada di draf! Hanya reset kandidat pilihan pencarian.
    if (pendingMedicine.value && pendingMedicine.value.warehouseId !== whId) {
      pendingMedicineStockId.value = ''
      searchUnit.value = ''
    }
  }

  function selectSearchMedicine(medicine) {
    if (!medicine || isReadOnly.value) return
    pendingMedicineStockId.value = medicine.id
    searchUnit.value = medicine.unit
    fieldErrors.items = ''
  }

  function addSelectedMedicine() {
    if (isReadOnly.value || !sourceOrder.value) return false
    const chosen = pendingMedicine.value
    if (!chosen) {
      fieldErrors.items = 'Cari dan pilih obat terlebih dahulu sebelum menekan Tambah.'
      return false
    }

    draft.items.push({
      id: createSeqId('ITM'),
      code: chosen.code,
      medicineId: chosen.medicineId,
      medicineName: chosen.name,
      strength: chosen.strength || '',
      unit: searchUnit.value || chosen.unit,
      warehouseId: chosen.warehouseId,
      warehouseName: chosen.warehouseName,
      signa: '',
      qty: 1,
      price: Number(chosen.price) || 0,
      usageRule: PHARMACY_USAGE_RULES[1],
      route: 'Oral',
      notes: '',
      orderDate: sourceOrder.value.orderDate,
      isBpjs: Boolean(chosen.isBpjs),
      isCancelled: false,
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
  }

  function removeItem(itemId) {
    if (isReadOnly.value) return
    draft.items = draft.items.filter((it) => it.id !== itemId)
    selectedItemIds.value = selectedItemIds.value.filter((id) => id !== itemId)
  }

  // Row selection checkboxes (never modify totals or trigger actions)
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
    const existing = racikanForm.ingredients.find(
      (ing) => ing.medicineId === medicine.medicineId && ing.warehouseId === medicine.warehouseId,
    )
    if (existing) {
      existing.qty = sanitizeQuantity(existing.qty) + 1
    } else {
      racikanForm.ingredients.push({
        id: createSeqId('ING'),
        medicineId: medicine.medicineId,
        code: medicine.code,
        name: medicine.name,
        unit: medicine.unit,
        warehouseId: medicine.warehouseId,
        warehouseName: medicine.warehouseName,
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
  }

  function removeRacikanIngredient(ingId) {
    if (isReadOnly.value) return
    racikanForm.ingredients = racikanForm.ingredients.filter((ing) => ing.id !== ingId)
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
    const selectedWh = mockPharmacyWarehouses.find((w) => w.id === racikanWarehouseId.value)
    const nextCompound = {
      id: editingCompoundId.value || createSeqId('RCK'),
      name: racikanForm.name.trim(),
      signa: racikanForm.signa || '',
      qty: compoundQty,
      totalPrice: computeCompoundPriceFromIngredients(racikanForm.ingredients),
      usageRule: racikanForm.usageRule || PHARMACY_USAGE_RULES[1],
      notes: racikanForm.notes.trim(),
      warehouseId: racikanForm.ingredients[0]?.warehouseId || selectedWh?.id || 'GD-UTAMA',
      warehouseName: racikanForm.ingredients[0]?.warehouseName || selectedWh?.name || 'Gudang Utama',
      ingredients: clonePharmacyData(racikanForm.ingredients),
    }

    if (editingCompoundId.value) {
      const idx = draft.compounds.findIndex((c) => c.id === editingCompoundId.value)
      if (idx !== -1) {
        draft.compounds.splice(idx, 1, nextCompound)
      } else {
        draft.compounds.push(nextCompound)
      }
    } else {
      draft.compounds.push(nextCompound)
    }

    cancelEditCompound()
    fieldErrors.form = ''
    return true
  }

  function removeCompound(compoundId) {
    if (isReadOnly.value) return
    draft.compounds = draft.compounds.filter((c) => c.id !== compoundId)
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

    if (!draft.doctorId || !draft.doctor) {
      fieldErrors.doctorId = 'Dokter Pengirim wajib dipilih.'
      valid = false
    }
    if (!draft.pharmacistId || !draft.pharmacistName) {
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
      fieldErrors.form = 'Lengkapi Dokter Pengirim dan Apoteker yang wajib diisi.'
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

  async function saveDraft() {
    if (isReadOnly.value || saving.value || !sourceOrder.value) {
      return { ok: false, blocked: true }
    }
    saveError.value = ''
    fieldErrors.form = ''

    if (!validateHeaderFields()) {
      return { ok: false, validationError: 'Lengkapi Dokter Pengirim dan Apoteker yang wajib diisi.' }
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
      const updated = await Promise.resolve(
        saveOrder(sourceOrder.value.id, buildSavePayload(), { markCompleted: false }),
      )
      sourceOrder.value = updated
      hydrateDraftFromOrder(updated)
      return { ok: true, order: updated }
    } catch (err) {
      saveError.value = err?.message || 'Gagal menyimpan draf pemeriksaan resep di simulasi.'
      return { ok: false, error: saveError.value }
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
    try {
      const updated = await Promise.resolve(
        saveOrder(sourceOrder.value.id, buildSavePayload(), { markCompleted: true }),
      )
      sourceOrder.value = updated
      hydrateDraftFromOrder(updated)
      return { ok: true, order: updated }
    } catch (err) {
      saveError.value = err?.message || 'Gagal menyelesaikan pemeriksaan resep di simulasi.'
      return { ok: false, error: saveError.value }
    } finally {
      saving.value = false
    }
  }

  return {
    loading,
    notFound,
    loadError,
    saving,
    saveError,
    sourceOrder,
    draft,
    fieldErrors,
    isReadOnly,
    isDirty,
    hasUnsavedRacikanInput,
    // Search & single medicine
    warehouses: mockPharmacyWarehouses,
    staff: mockPharmacyStaff,
    signaOptions: mockPharmacySignas,
    usageRuleOptions: PHARMACY_USAGE_RULES,
    searchQuery,
    searchWarehouseId,
    searchUnit,
    pendingMedicineStockId,
    pendingMedicine,
    filteredCatalogMedicines,
    availableUnitsForSearch,
    selectedItemIds,
    allItemsSelected,
    someItemsSelected,
    groupedItems,
    // Racikan
    racikanForm,
    editingCompoundId,
    selectedCompoundId,
    selectedCompound,
    racikanSearchQuery,
    racikanWarehouseId,
    filteredRacikanMedicines,
    racikanComputedPrice,
    // Totals
    grandTotal,
    isTotalCalculable,
    totalActiveCount,
    // Actions
    loadOrder,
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
