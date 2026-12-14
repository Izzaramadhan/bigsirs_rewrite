<script setup>
import { reactive, ref, computed, watch } from 'vue';
import { invoicesService } from '@/services/logistics/invoices.service';

const props = defineProps({
  isOpen: {
    type: Boolean,
    default: false
  },
  invoiceToEdit: {
    type: Object,
    default: null
  },
  warehouses: {
    type: Array,
    default: () => []
  },
  warehousesLoading: {
    type: Boolean,
    default: false
  },
  warehousesError: {
    type: String,
    default: ''
  },
  suppliers: {
    type: Array,
    default: () => []
  },
  medicines: {
    type: Array,
    default: () => []
  },
  isSubmitting: {
    type: Boolean,
    default: false
  },
  serverErrors: {
    type: Object,
    default: () => ({})
  },
  submitErrorMessage: {
    type: String,
    default: ''
  },
  formatRupiah: {
    type: Function,
    required: true
  }
});

const emit = defineEmits(['close', 'submit', 'retry-warehouses']);

const standardMargins = [
  { label: '0%', value: 0 },
  { label: '10%', value: 0.1 },
  { label: '15%', value: 0.15 },
  { label: '20%', value: 0.2 },
  { label: '25%', value: 0.25 },
  { label: '28% (Standar)', value: 0.28 },
  { label: '30%', value: 0.3 },
  { label: '50%', value: 0.5 },
];

const formData = reactive({
  invoiceNumber: '',
  invoiceDate: new Date().toISOString().split('T')[0],
  dueDate: '',
  supplierId: '',
  warehouseId: '',
  status: 'Belum Lunas',
  taxType: 'non_tax',
  notes: '',
  items: []
});

const clientErrors = reactive({});
const isDirty = ref(false);
const isConfirmCloseOpen = ref(false);
const toastMessage = ref('');
let toastTimer = null;

// Supplier Lookup (Paginated Server Search)
const supplierSearchQuery = ref('');
const supplierDropdownOpen = ref(false);
const supplierResults = ref([]);
const supplierLoading = ref(false);
const supplierLoadingMore = ref(false);
const supplierError = ref('');
const supplierPage = ref(1);
const supplierLastPage = ref(1);
const selectedSupplierMeta = ref(null);
let supplierDebounce = null;
let latestSupplierReq = 0;

// Medicine Lookup (Paginated Server Search)
const medicineSearchQuery = ref('');
const medicineDropdownOpen = ref(false);
const medicineResults = ref([]);
const medicineLoading = ref(false);
const medicineLoadingMore = ref(false);
const medicineError = ref('');
const medicinePage = ref(1);
const medicineLastPage = ref(1);
let medicineDebounce = null;
let latestMedicineReq = 0;

const displayedSuppliers = computed(() => {
  if (supplierResults.value.length > 0 || supplierLoading.value || supplierError.value) {
    return supplierResults.value;
  }
  const q = supplierSearchQuery.value.trim().toLowerCase();
  return q
    ? props.suppliers.filter((s) => (s.name || '').toLowerCase().includes(q))
    : props.suppliers;
});

const displayedMedicines = computed(() => {
  if (medicineResults.value.length > 0 || medicineLoading.value || medicineError.value) {
    return medicineResults.value;
  }
  const q = medicineSearchQuery.value.trim().toLowerCase();
  return q
    ? props.medicines.filter((m) =>
        (m.name || '').toLowerCase().includes(q) || (m.code || '').toLowerCase().includes(q)
      )
    : props.medicines;
});

const selectedSupplier = computed(() => {
  if (selectedSupplierMeta.value && String(selectedSupplierMeta.value.id) === String(formData.supplierId)) {
    return selectedSupplierMeta.value;
  }
  return props.suppliers.find((s) => String(s.id) === String(formData.supplierId)) || null;
});

const supplierPhoneDisplay = computed(() => selectedSupplier.value?.phone || '-');
const supplierAddressDisplay = computed(() => selectedSupplier.value?.address || selectedSupplier.value?.city || '-');

const fieldError = (key) => {
  if (clientErrors[key]) return clientErrors[key];
  const srv = props.serverErrors?.[key];
  if (Array.isArray(srv) && srv.length > 0) return srv[0];
  if (typeof srv === 'string') return srv;
  return '';
};

const showToast = (msg) => {
  toastMessage.value = msg;
  if (toastTimer) clearTimeout(toastTimer);
  toastTimer = setTimeout(() => {
    toastMessage.value = '';
  }, 3200);
};

const clearAllErrors = () => {
  Object.keys(clientErrors).forEach((k) => delete clientErrors[k]);
};

const resetForm = () => {
  formData.invoiceNumber = '';
  formData.invoiceDate = new Date().toISOString().split('T')[0];
  formData.dueDate = '';
  formData.supplierId = '';
  formData.warehouseId = '';
  formData.status = 'Belum Lunas';
  formData.taxType = 'non_tax';
  formData.notes = '';
  formData.items = [];

  selectedSupplierMeta.value = null;
  supplierSearchQuery.value = '';
  supplierDropdownOpen.value = false;
  supplierResults.value = [];
  supplierError.value = '';

  medicineSearchQuery.value = '';
  medicineDropdownOpen.value = false;
  medicineResults.value = [];
  medicineError.value = '';

  clearAllErrors();
  isDirty.value = false;
};

const loadInvoiceForEdit = (inv) => {
  resetForm();
  if (!inv) return;

  formData.invoiceNumber = inv.invoiceNumber && inv.invoiceNumber !== '-' ? String(inv.invoiceNumber) : '';
  formData.invoiceDate = inv.invoiceDate ? String(inv.invoiceDate).slice(0, 10) : '';
  formData.dueDate = inv.dueDate ? String(inv.dueDate).slice(0, 10) : '';
  formData.supplierId = inv.supplierId ? String(inv.supplierId) : '';
  formData.warehouseId = inv.warehouseId ? String(inv.warehouseId) : '';
  formData.status = inv.status === 'Lunas' ? 'Lunas' : 'Belum Lunas';
  formData.taxType = inv.taxType === 'ppn_11' ? 'ppn_11' : 'non_tax';
  formData.notes = inv.notes ? String(inv.notes) : '';

  if (inv.supplierId) {
    selectedSupplierMeta.value = {
      id: inv.supplierId,
      name: inv.supplierName || '-',
      phone: inv.supplierPhone || '',
      address: inv.supplierAddress || '',
    };
    supplierSearchQuery.value = inv.supplierName || '';
  }

  formData.items = Array.isArray(inv.items)
    ? inv.items.map((item) => {
        const mapped = {
          medicineId: item.medicineId,
          medicineCode: item.medicineCode || '',
          medicineName: item.medicineName || '-',
          unit: item.unit || '-',
          quantity: Number(item.quantity) || 1,
          price: Number(item.price) || 0,
          discountType: item.discountType === 'nominal' ? 'nominal' : 'percentage',
          discount: Number(item.discount) || 0,
          isRepack: Boolean(item.isRepack),
          margin: item.margin != null ? Number(item.margin) : 0.28,
          batchNumber: item.batchNumber && item.batchNumber !== '-' ? String(item.batchNumber) : '',
          expiredDate: item.expiredDate ? String(item.expiredDate).slice(0, 10) : '',
          subtotal: Number(item.subtotal) || 0,
        };
        mapped.subtotal = calculateItemSubtotal(mapped);
        return mapped;
      })
    : [];
  isDirty.value = false;
};

watch(
  () => props.isOpen,
  (open) => {
    if (open) {
      if (props.invoiceToEdit) {
        loadInvoiceForEdit(props.invoiceToEdit);
      } else {
        resetForm();
      }
    }
  },
  { immediate: true }
);

watch(
  () => formData.status,
  (val) => {
    if (val === 'Lunas') {
      formData.dueDate = '';
      delete clientErrors.dueDate;
    }
  }
);

const fetchSuppliersPage = async (page = 1, append = false) => {
  const reqId = ++latestSupplierReq;
  if (append) supplierLoadingMore.value = true;
  else supplierLoading.value = true;
  supplierError.value = '';

  try {
    const res = await invoicesService.getSuppliersLookup({
      search: supplierSearchQuery.value.trim() || undefined,
      page,
      per_page: 15,
    });
    if (reqId !== latestSupplierReq) return;

    const list = Array.isArray(res?.data) ? res.data : [];
    const meta = res?.meta || {};
    supplierResults.value = append ? [...supplierResults.value, ...list] : list;
    supplierPage.value = Number(meta.current_page ?? page);
    supplierLastPage.value = Number(meta.last_page ?? 1);
  } catch {
    if (reqId !== latestSupplierReq) return;
    if (!props.suppliers.length) {
      supplierError.value = 'Gagal memuat supplier dari server.';
    }
  } finally {
    if (reqId === latestSupplierReq) {
      supplierLoading.value = false;
      supplierLoadingMore.value = false;
    }
  }
};

const handleSupplierFocus = () => {
  supplierDropdownOpen.value = true;
  if (supplierResults.value.length === 0) {
    fetchSuppliersPage(1, false);
  }
};

const handleSupplierInput = () => {
  isDirty.value = true;
  if (formData.supplierId && supplierSearchQuery.value !== selectedSupplierMeta.value?.name) {
    formData.supplierId = '';
    selectedSupplierMeta.value = null;
  }
  supplierDropdownOpen.value = true;
  if (supplierDebounce) clearTimeout(supplierDebounce);
  supplierDebounce = setTimeout(() => {
    fetchSuppliersPage(1, false);
  }, 250);
};

const selectSupplier = (sup) => {
  formData.supplierId = sup.id;
  selectedSupplierMeta.value = sup;
  supplierSearchQuery.value = sup.name;
  supplierDropdownOpen.value = false;
  delete clientErrors.supplier_id;
  isDirty.value = true;
};

const clearSupplier = () => {
  formData.supplierId = '';
  selectedSupplierMeta.value = null;
  supplierSearchQuery.value = '';
  supplierDropdownOpen.value = false;
  isDirty.value = true;
};

const fetchMedicinesPage = async (page = 1, append = false) => {
  const reqId = ++latestMedicineReq;
  if (append) medicineLoadingMore.value = true;
  else medicineLoading.value = true;
  medicineError.value = '';

  try {
    const res = await invoicesService.getMedicinesLookup({
      search: medicineSearchQuery.value.trim() || undefined,
      page,
      per_page: 15,
    });
    if (reqId !== latestMedicineReq) return;

    const list = Array.isArray(res?.data) ? res.data : [];
    const meta = res?.meta || {};
    medicineResults.value = append ? [...medicineResults.value, ...list] : list;
    medicinePage.value = Number(meta.current_page ?? page);
    medicineLastPage.value = Number(meta.last_page ?? 1);
  } catch {
    if (reqId !== latestMedicineReq) return;
    if (!props.medicines.length) {
      medicineError.value = 'Gagal memuat obat dari server.';
    }
  } finally {
    if (reqId === latestMedicineReq) {
      medicineLoading.value = false;
      medicineLoadingMore.value = false;
    }
  }
};

const handleMedicineFocus = () => {
  medicineDropdownOpen.value = true;
  if (medicineResults.value.length === 0) {
    fetchMedicinesPage(1, false);
  }
};

const handleMedicineInput = () => {
  medicineDropdownOpen.value = true;
  if (medicineDebounce) clearTimeout(medicineDebounce);
  medicineDebounce = setTimeout(() => {
    fetchMedicinesPage(1, false);
  }, 250);
};

function roundMoney(val) {
  const num = Number(val || 0);
  if (!Number.isFinite(num) || num === 0) return 0;
  const sign = num < 0 ? -1 : 1;
  const abs = Math.abs(num);
  if (abs < 0.001) return 0;
  if (abs >= 1e13) return sign * Math.round(abs);
  const [intPart, decPart = ''] = abs.toPrecision(15).split('.');
  const digits = (decPart + '000').slice(0, 3);
  const cents = Number(intPart) * 100 + Number(digits.slice(0, 2));
  return (sign * (Number(digits[2]) >= 5 ? cents + 1 : cents)) / 100;
}

const hasAtMostFourDecimals = (val) => {
  const num = Number(val);
  if (!Number.isFinite(num) || num < 0) return false;
  if (/^\d+(?:\.\d{1,4})?0*$/.test(String(val).trim())) return true;
  const rounded4 = Number(num.toFixed(4));
  return Math.abs(num - rounded4) <= 1e-13;
};

function calculateItemSubtotal(item) {
  const qty = Number(item.quantity) || 0;
  const price = roundMoney(item.price);
  const gross = roundMoney(qty * price);
  const disc = Number(item.discount) || 0;
  const discAmt = item.discountType === 'nominal'
    ? roundMoney(Math.min(gross, Math.max(0, disc)))
    : roundMoney(Math.min(gross, gross * (Math.min(100, Math.max(0, disc)) / 100)));
  return Math.max(0, roundMoney(gross - discAmt));
}

const recalculateItem = (item) => {
  item.subtotal = calculateItemSubtotal(item);
  isDirty.value = true;
};

const addMedicineItem = (med) => {
  isDirty.value = true;
  const existing = formData.items.find((i) => String(i.medicineId) === String(med.id));
  if (existing) {
    existing.quantity = Math.max(1, Math.trunc(Number(existing.quantity) || 0) + 1);
    recalculateItem(existing);
    medicineDropdownOpen.value = false;
    medicineSearchQuery.value = '';
    showToast(`${med.name} sudah ada di daftar. Kuantitas ditambahkan.`);
    return;
  }

  const newItem = {
    medicineId: med.id,
    medicineCode: med.code || '',
    medicineName: med.name,
    unit: med.unit || '-',
    quantity: 1,
    price: Number(med.price) || 0,
    discountType: 'percentage',
    discount: 0,
    isRepack: false,
    margin: 0.28,
    batchNumber: '',
    expiredDate: '',
    subtotal: Number(med.price) || 0,
  };
  formData.items.push(newItem);
  delete clientErrors.items;
  medicineDropdownOpen.value = false;
  medicineSearchQuery.value = '';
};

const removeMedicineItem = (index) => {
  formData.items.splice(index, 1);
  isDirty.value = true;
};

const summaryTotals = computed(() => {
  let subtotalGross = 0;
  let totalDiscount = 0;

  for (const item of formData.items) {
    const qty = Number(item.quantity) || 0;
    const price = roundMoney(item.price);
    const gross = roundMoney(qty * price);
    const disc = Number(item.discount) || 0;
    const discAmt = item.discountType === 'nominal'
      ? roundMoney(Math.min(gross, Math.max(0, disc)))
      : roundMoney(Math.min(gross, gross * (Math.min(100, Math.max(0, disc)) / 100)));

    subtotalGross += gross;
    totalDiscount += Math.min(gross, Math.max(0, discAmt));
  }

  subtotalGross = roundMoney(subtotalGross);
  totalDiscount = roundMoney(totalDiscount);
  const dpp = Math.max(0, roundMoney(subtotalGross - totalDiscount));
  const ppnAmount = formData.taxType === 'ppn_11' ? roundMoney(dpp * 0.11) : 0;
  const totalAmount = roundMoney(dpp + ppnAmount);
  const existingPaid = props.invoiceToEdit ? Number(props.invoiceToEdit.paidAmount ?? 0) : 0;
  const effectiveStatus = props.invoiceToEdit
    ? (existingPaid >= totalAmount ? 'Lunas' : 'Belum Lunas')
    : formData.status;
  const remainingBill = props.invoiceToEdit
    ? Math.max(0, roundMoney(totalAmount - existingPaid))
    : (effectiveStatus === 'Lunas' ? 0 : totalAmount);

  return {
    subtotalGross,
    totalDiscount,
    ppnAmount,
    totalAmount,
    remainingBill,
    effectiveStatus,
  };
});

const validateForm = () => {
  clearAllErrors();
  let valid = true;

  const invNum = formData.invoiceNumber.trim();
  if (!invNum) {
    clientErrors.invoice_number = 'Nomor faktur wajib diisi.';
    valid = false;
  } else if (invNum.length > 50) {
    clientErrors.invoice_number = 'Nomor faktur maksimal 50 karakter.';
    valid = false;
  }

  if (!formData.invoiceDate) {
    clientErrors.invoice_date = 'Tanggal faktur wajib diisi.';
    valid = false;
  }

  if (!formData.supplierId) {
    clientErrors.supplier_id = 'Supplier wajib dipilih.';
    valid = false;
  }

  if (!formData.warehouseId) {
    clientErrors.warehouse_id = 'Gudang penerima wajib dipilih.';
    valid = false;
  }

  const finalStatus = props.invoiceToEdit ? summaryTotals.value.effectiveStatus : formData.status;
  if (finalStatus === 'Lunas' && props.invoiceToEdit?.paidAt && formData.invoiceDate && formData.invoiceDate > String(props.invoiceToEdit.paidAt).slice(0, 10)) {
    clientErrors.invoice_date = 'Tanggal faktur tidak boleh melebihi tanggal pelunasan yang sudah tercatat.';
    valid = false;
  }

  if (finalStatus === 'Belum Lunas') {
    if (!props.invoiceToEdit && summaryTotals.value.totalAmount <= 0) {
      clientErrors.status = 'Gunakan status Lunas apabila total faktur bernilai Rp0.';
      valid = false;
    }
    if (!formData.dueDate) {
      clientErrors.due_date = 'Tanggal jatuh tempo wajib diisi saat status Belum Lunas.';
      valid = false;
    } else if (formData.invoiceDate && formData.dueDate < formData.invoiceDate) {
      clientErrors.due_date = 'Tanggal jatuh tempo tidak boleh lebih awal dari tanggal faktur.';
      valid = false;
    }
  }

  if (formData.items.length === 0) {
    clientErrors.items = 'Minimal harus ada 1 item obat dalam faktur.';
    valid = false;
  }

  formData.items.forEach((item, index) => {
    const qtyNum = Number(item.quantity);
    if (!Number.isInteger(qtyNum) || qtyNum < 1) {
      clientErrors[`items.${index}.quantity`] = 'Kuantitas harus bilangan bulat minimal 1.';
      valid = false;
    }

    const priceNum = Number(item.price);
    if (Number.isNaN(priceNum) || priceNum < 0) {
      clientErrors[`items.${index}.price`] = 'Harga beli tidak boleh negatif.';
      valid = false;
    } else if (!hasAtMostFourDecimals(item.price)) {
      clientErrors[`items.${index}.price`] = 'Harga beli maksimal 4 angka di belakang koma.';
      valid = false;
    }

    const batch = (item.batchNumber || '').trim();
    if (!batch) {
      clientErrors[`items.${index}.batch_number`] = 'Nomor batch wajib diisi.';
      valid = false;
    } else if (batch.length > 50) {
      clientErrors[`items.${index}.batch_number`] = 'Nomor batch maksimal 50 karakter.';
      valid = false;
    }

    if (!item.expiredDate) {
      clientErrors[`items.${index}.expired_date`] = 'Tanggal kedaluwarsa wajib diisi.';
      valid = false;
    }

    const roundedUnitPrice = Number.isNaN(priceNum) ? 0 : roundMoney(priceNum);
    const gross = roundMoney((Number.isInteger(qtyNum) ? qtyNum : 0) * roundedUnitPrice);
    const disc = Number(item.discount) || 0;
    if (disc < 0) {
      clientErrors[`items.${index}.discount`] = 'Diskon tidak boleh negatif.';
      valid = false;
    } else if (!hasAtMostFourDecimals(item.discount ?? 0)) {
      clientErrors[`items.${index}.discount`] = 'Diskon maksimal 4 angka di belakang koma.';
      valid = false;
    } else if (item.discountType === 'percentage' && disc > 100) {
      clientErrors[`items.${index}.discount`] = 'Diskon persentase maksimal 100%.';
      valid = false;
    } else if (item.discountType === 'nominal' && disc > gross) {
      clientErrors[`items.${index}.discount`] = 'Diskon nominal tidak boleh melebihi subtotal item.';
      valid = false;
    }
  });

  return valid;
};

const handleSubmit = () => {
  if (!validateForm()) return;
  const submittedStatus = props.invoiceToEdit ? summaryTotals.value.effectiveStatus : formData.status;

  emit('submit', {
    payload: {
      invoiceNumber: formData.invoiceNumber.trim(),
      invoiceDate: formData.invoiceDate,
      dueDate: submittedStatus === 'Lunas' ? null : (formData.dueDate || null),
      supplierId: formData.supplierId,
      warehouseId: formData.warehouseId,
      status: submittedStatus,
      taxType: formData.taxType,
      notes: formData.notes.trim() || null,
      items: formData.items.map((item) => ({
        medicineId: item.medicineId,
        quantity: Number(item.quantity),
        price: Number(item.price),
        discountType: item.discountType,
        discount: Number(item.discount) || 0,
        isRepack: Boolean(item.isRepack),
        margin: Number(item.margin) || 0,
        batchNumber: item.batchNumber.trim(),
        expiredDate: item.expiredDate,
        subtotal: calculateItemSubtotal(item),
      })),
    },
  });
};

const handleRequestClose = () => {
  if (props.isSubmitting) return;
  if (isDirty.value) {
    isConfirmCloseOpen.value = true;
  } else {
    emit('close');
  }
};

const handleConfirmDiscard = () => {
  isConfirmCloseOpen.value = false;
  emit('close');
};
</script>

<template>
  <Teleport to="body">
    <div v-if="isOpen" class="modal-overlay" @click.self="handleRequestClose">
      <div class="modal-container invoice-modal-container">
        <!-- Modal Header -->
        <div class="modal-header">
          <div class="header-content">
            <div class="header-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
                <line x1="12" y1="18" x2="12" y2="12"></line>
                <line x1="9" y1="15" x2="15" y2="15"></line>
              </svg>
            </div>
            <div>
              <h3>{{ invoiceToEdit ? 'Koreksi Faktur' : 'Tambah Faktur' }}</h3>
              <p class="header-subtitle">
                {{
                  invoiceToEdit
                    ? 'Perbarui data faktur pembelian dan batch stok jika stok belum terpakai'
                    : 'Catat penerimaan faktur supplier beserta batch stok masuk gudang'
                }}
              </p>
            </div>
          </div>

          <button
            type="button"
            class="btn-close-modal"
            aria-label="Tutup Modal"
            :disabled="isSubmitting"
            @click="handleRequestClose"
          >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <line x1="18" y1="6" x2="6" y2="18"></line>
              <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
          </button>
        </div>

        <!-- Modal Body -->
        <div class="modal-body">
          <div v-if="toastMessage" class="alert-info-toast" role="status">
            {{ toastMessage }}
          </div>

          <div v-if="submitErrorMessage" class="alert-error-banner" role="alert">
            {{ submitErrorMessage }}
          </div>

          <form id="invoice-form" @submit.prevent="handleSubmit" novalidate>
            <!-- SECTION 1: DATA FAKTUR HEADER -->
            <div class="form-section-card">
              <h4 class="section-title">Data Faktur</h4>

              <div class="form-grid-header">
                <!-- Nomor Faktur -->
                <div class="form-group">
                  <label class="form-label" for="form-invoice-number">
                    Nomor Faktur <span class="required-mark">*</span>
                  </label>
                  <input
                    id="form-invoice-number"
                    v-model="formData.invoiceNumber"
                    type="text"
                    maxlength="50"
                    class="form-input"
                    placeholder="Contoh: FKT-2026-001"
                    @input="isDirty = true; delete clientErrors.invoice_number"
                  />
                  <span v-if="fieldError('invoice_number')" class="error-message">{{ fieldError('invoice_number') }}</span>
                </div>

                <!-- Tanggal Faktur -->
                <div class="form-group">
                  <label class="form-label" for="form-invoice-date">
                    Tanggal Faktur <span class="required-mark">*</span>
                  </label>
                  <input
                    id="form-invoice-date"
                    v-model="formData.invoiceDate"
                    type="date"
                    class="form-input"
                    @input="isDirty = true; delete clientErrors.invoice_date"
                  />
                  <span v-if="fieldError('invoice_date')" class="error-message">{{ fieldError('invoice_date') }}</span>
                </div>

                <!-- Gudang Penerima -->
                <div class="form-group">
                  <label class="form-label" for="form-warehouse-id">
                    Gudang Penerima <span class="required-mark">*</span>
                  </label>
                  <select
                    id="form-warehouse-id"
                    v-model="formData.warehouseId"
                    class="form-select"
                    :disabled="warehousesLoading"
                    @change="isDirty = true; delete clientErrors.warehouse_id"
                  >
                    <option value="">-- Pilih Gudang --</option>
                    <option v-for="wh in warehouses" :key="wh.id" :value="wh.id">
                      {{ wh.code ? `${wh.code} - ${wh.name}` : wh.name }}
                    </option>
                  </select>
                  <span v-if="warehousesError" class="error-message">
                    {{ warehousesError }}
                    <button type="button" class="btn-inline-link" @click="emit('retry-warehouses')">Muat Ulang</button>
                  </span>
                  <span v-else-if="fieldError('warehouse_id')" class="error-message">{{ fieldError('warehouse_id') }}</span>
                </div>

                <!-- Supplier (Paginated Lookup) -->
                <div class="form-group">
                  <label class="form-label" for="supplier-search-input">
                    Supplier <span class="required-mark">*</span>
                  </label>
                  <div class="lookup-wrapper">
                    <input
                      id="supplier-search-input"
                      v-model="supplierSearchQuery"
                      type="text"
                      class="form-input"
                      placeholder="Cari dan pilih supplier..."
                      autocomplete="off"
                      @focus="handleSupplierFocus"
                      @input="handleSupplierInput"
                    />
                    <button
                      v-if="formData.supplierId || supplierSearchQuery"
                      type="button"
                      class="btn-clear-supplier"
                      aria-label="Hapus Supplier"
                      @click="clearSupplier"
                    >
                      &times;
                    </button>

                    <div v-if="supplierDropdownOpen" class="lookup-dropdown">
                      <div v-if="supplierLoading" class="lookup-status">Memuat supplier...</div>
                      <div v-else-if="supplierError" class="lookup-status text-danger">
                        {{ supplierError }}
                        <button type="button" class="btn-inline-link" @mousedown.prevent="fetchSuppliersPage(1, false)">
                          Coba Lagi
                        </button>
                      </div>
                      <template v-else>
                        <button
                          v-for="sup in displayedSuppliers"
                          :key="sup.id"
                          type="button"
                          class="dropdown-item"
                          @mousedown.prevent="selectSupplier(sup)"
                        >
                          <div class="dropdown-item-title">{{ sup.name }}</div>
                          <div v-if="sup.phone || sup.address" class="dropdown-item-sub">
                            {{ [sup.phone, sup.address].filter(Boolean).join(' • ') }}
                          </div>
                        </button>
                        <div v-if="displayedSuppliers.length === 0" class="lookup-status">
                          Supplier tidak ditemukan.
                        </div>
                        <button
                          v-if="supplierPage < supplierLastPage"
                          type="button"
                          class="btn-load-more"
                          :disabled="supplierLoadingMore"
                          @mousedown.prevent="fetchSuppliersPage(supplierPage + 1, true)"
                        >
                          {{ supplierLoadingMore ? 'Memuat...' : 'Muat lebih banyak supplier' }}
                        </button>
                      </template>
                      <button
                        type="button"
                        class="btn-close-dropdown"
                        @mousedown.prevent="supplierDropdownOpen = false"
                      >
                        Tutup
                      </button>
                    </div>
                  </div>
                  <span v-if="fieldError('supplier_id')" class="error-message">{{ fieldError('supplier_id') }}</span>
                </div>

                <!-- No Telp Supplier (Read-only) -->
                <div class="form-group">
                  <label class="form-label" for="form-supplier-phone">Telepon Supplier</label>
                  <input
                    id="form-supplier-phone"
                    :value="supplierPhoneDisplay"
                    type="text"
                    class="form-input is-readonly"
                    readonly
                  />
                </div>

                <!-- Alamat Supplier (Read-only) -->
                <div class="form-group">
                  <label class="form-label" for="form-supplier-address">Alamat Supplier</label>
                  <input
                    id="form-supplier-address"
                    :value="supplierAddressDisplay"
                    type="text"
                    class="form-input is-readonly"
                    readonly
                  />
                </div>

                <!-- Status Pembayaran -->
                <div class="form-group">
                  <label class="form-label">Status Pembayaran</label>
                  <template v-if="invoiceToEdit">
                    <div class="edit-payment-summary">
                      <span class="font-semibold">{{ summaryTotals.effectiveStatus }}</span>
                      <span class="text-xs text-muted">
                        Sudah dibayar: {{ formatRupiah(invoiceToEdit.paidAmount ?? 0) }} (diperbarui via menu Perbarui Pembayaran)
                      </span>
                    </div>
                  </template>
                  <div v-else class="radio-group-row">
                    <label class="radio-label">
                      <input v-model="formData.status" type="radio" name="invoice_status" value="Belum Lunas" />
                      <span>Belum Lunas</span>
                    </label>
                    <label class="radio-label">
                      <input v-model="formData.status" type="radio" name="invoice_status" value="Lunas" />
                      <span>Lunas</span>
                    </label>
                  </div>
                  <span v-if="fieldError('status')" class="error-message">{{ fieldError('status') }}</span>
                </div>

                <!-- Tanggal Jatuh Tempo -->
                <div v-if="(invoiceToEdit ? summaryTotals.effectiveStatus : formData.status) === 'Belum Lunas'" class="form-group">
                  <label class="form-label" for="form-due-date">
                    Jatuh Tempo <span class="required-mark">*</span>
                  </label>
                  <input
                    id="form-due-date"
                    v-model="formData.dueDate"
                    type="date"
                    class="form-input"
                    @input="isDirty = true; delete clientErrors.due_date"
                  />
                  <span v-if="fieldError('due_date')" class="error-message">{{ fieldError('due_date') }}</span>
                </div>

                <!-- Catatan -->
                <div class="form-group form-group-full">
                  <label class="form-label" for="form-notes">Catatan</label>
                  <textarea
                    id="form-notes"
                    v-model="formData.notes"
                    rows="2"
                    maxlength="2000"
                    class="form-input"
                    placeholder="Keterangan tambahan penerimaan faktur..."
                    @input="isDirty = true"
                  ></textarea>
                  <span v-if="fieldError('notes')" class="error-message">{{ fieldError('notes') }}</span>
                </div>
              </div>
            </div>

            <!-- SECTION 2: DETAIL DATA FAKTUR -->
            <div class="form-section-card mt-4">
              <div class="section-header-flex">
                <div>
                  <h4 class="section-title mb-0">Detail Data Faktur</h4>
                  <span class="section-desc">Cari obat dan lengkapi kuantitas bulat, no batch, expired date, harga, diskon, dan margin</span>
                </div>
              </div>

              <!-- Search Medicine Bar -->
              <div class="medicine-search-bar">
                <div class="lookup-wrapper">
                  <input
                    v-model="medicineSearchQuery"
                    type="text"
                    class="form-input search-medicine-input"
                    placeholder="Cari nama atau kode obat untuk ditambahkan ke faktur..."
                    autocomplete="off"
                    @focus="handleMedicineFocus"
                    @input="handleMedicineInput"
                  />

                  <div v-if="medicineDropdownOpen" class="lookup-dropdown">
                    <div v-if="medicineLoading" class="lookup-status">Mencari obat...</div>
                    <div v-else-if="medicineError" class="lookup-status text-danger">
                      {{ medicineError }}
                      <button type="button" class="btn-inline-link" @mousedown.prevent="fetchMedicinesPage(1, false)">
                        Coba Lagi
                      </button>
                    </div>
                    <template v-else>
                      <button
                        v-for="med in displayedMedicines"
                        :key="med.id"
                        type="button"
                        class="medicine-dropdown-item"
                        @mousedown.prevent="addMedicineItem(med)"
                      >
                        <div class="dropdown-item-title">
                          {{ med.name }}
                          <span v-if="med.code" class="code-pill">{{ med.code }}</span>
                        </div>
                        <div class="dropdown-item-sub">
                          Satuan: {{ med.unit || '-' }}
                        </div>
                      </button>
                      <div v-if="displayedMedicines.length === 0" class="lookup-status">
                        Obat tidak ditemukan.
                      </div>
                      <button
                        v-if="medicinePage < medicineLastPage"
                        type="button"
                        class="btn-load-more"
                        :disabled="medicineLoadingMore"
                        @mousedown.prevent="fetchMedicinesPage(medicinePage + 1, true)"
                      >
                        {{ medicineLoadingMore ? 'Memuat...' : 'Muat lebih banyak obat' }}
                      </button>
                    </template>
                    <button
                      type="button"
                      class="btn-close-dropdown"
                      @mousedown.prevent="medicineDropdownOpen = false"
                    >
                      Tutup
                    </button>
                  </div>
                </div>
                <span v-if="fieldError('items')" class="error-message">{{ fieldError('items') }}</span>
              </div>

              <!-- Item Rows List -->
              <div v-if="formData.items.length > 0" class="detail-rows-list">
                <div v-for="(item, index) in formData.items" :key="`${item.medicineId}-${index}`" class="detail-row-card">
                  <div class="detail-row-top">
                    <div class="item-identity">
                      <span class="row-num">#{{ index + 1 }}</span>
                      <div>
                        <div class="item-med-name">{{ item.medicineName }}</div>
                        <div class="item-med-meta">
                          {{ item.medicineCode || '-' }} • Satuan: {{ item.unit || '-' }}
                        </div>
                      </div>
                    </div>
                    <button
                      type="button"
                      class="btn-remove-item"
                      aria-label="Hapus Item"
                      @click="removeMedicineItem(index)"
                    >
                      Hapus
                    </button>
                  </div>

                  <div class="detail-subgrid">
                    <!-- Batch Number -->
                    <div class="form-group">
                      <label class="sub-label">No. Batch <span class="required-mark">*</span></label>
                      <input
                        v-model="item.batchNumber"
                        type="text"
                        maxlength="50"
                        class="form-input"
                        placeholder="No. Batch"
                        aria-label="Nomor Batch"
                        @input="isDirty = true; delete clientErrors[`items.${index}.batch_number`]"
                      />
                      <span v-if="fieldError(`items.${index}.batch_number`)" class="error-message">
                        {{ fieldError(`items.${index}.batch_number`) }}
                      </span>
                    </div>

                    <!-- Expired Date -->
                    <div class="form-group">
                      <label class="sub-label">Expired Date <span class="required-mark">*</span></label>
                      <input
                        v-model="item.expiredDate"
                        type="date"
                        class="form-input"
                        aria-label="Tanggal Kedaluwarsa"
                        @input="isDirty = true; delete clientErrors[`items.${index}.expired_date`]"
                      />
                      <span v-if="fieldError(`items.${index}.expired_date`)" class="error-message">
                        {{ fieldError(`items.${index}.expired_date`) }}
                      </span>
                    </div>

                    <!-- Qty (Strict Integer) -->
                    <div class="form-group">
                      <label class="sub-label">QTY <span class="required-mark">*</span></label>
                      <input
                        v-model.number="item.quantity"
                        type="number"
                        min="1"
                        step="1"
                        class="form-input"
                        aria-label="Jumlah Kuantitas"
                        @input="delete clientErrors[`items.${index}.quantity`]; recalculateItem(item)"
                      />
                      <span v-if="fieldError(`items.${index}.quantity`)" class="error-message">
                        {{ fieldError(`items.${index}.quantity`) }}
                      </span>
                    </div>

                    <!-- Repack -->
                    <div class="form-group">
                      <label class="sub-label">Repack</label>
                      <select
                        v-model="item.isRepack"
                        class="form-select"
                        aria-label="Pilihan Repack"
                        @change="isDirty = true"
                      >
                        <option :value="false">Tidak</option>
                        <option :value="true">Ya</option>
                      </select>
                    </div>

                    <!-- Harga Beli -->
                    <div class="form-group">
                      <label class="sub-label">Harga Beli/@ <span class="required-mark">*</span></label>
                      <div class="currency-input-group">
                        <span class="currency-prefix">Rp.</span>
                        <input
                          v-model.number="item.price"
                          type="number"
                          min="0"
                          step="0.0001"
                          class="form-input"
                          aria-label="Harga Beli Satuan"
                          @input="delete clientErrors[`items.${index}.price`]; recalculateItem(item)"
                        />
                      </div>
                      <span v-if="fieldError(`items.${index}.price`)" class="error-message">
                        {{ fieldError(`items.${index}.price`) }}
                      </span>
                    </div>

                    <!-- Diskon -->
                    <div class="form-group">
                      <label class="sub-label">Diskon</label>
                      <div class="discount-input-group">
                        <select
                          v-model="item.discountType"
                          class="form-select discount-type-select"
                          aria-label="Tipe Diskon"
                          @change="recalculateItem(item)"
                        >
                          <option value="percentage">%</option>
                          <option value="nominal">Rp</option>
                        </select>
                        <input
                          v-model.number="item.discount"
                          type="number"
                          min="0"
                          step="0.0001"
                          placeholder="0"
                          class="form-input"
                          aria-label="Diskon Item"
                          @input="delete clientErrors[`items.${index}.discount`]; recalculateItem(item)"
                        />
                      </div>
                      <span v-if="fieldError(`items.${index}.discount`)" class="error-message">
                        {{ fieldError(`items.${index}.discount`) }}
                      </span>
                    </div>

                    <!-- Subtotal Item -->
                    <div class="form-group">
                      <label class="sub-label">Sub Total</label>
                      <div class="currency-input-group is-readonly">
                        <span class="currency-prefix">Rp.</span>
                        <input
                          :value="Number(item.subtotal || 0).toLocaleString('id-ID')"
                          type="text"
                          class="form-input"
                          aria-label="Subtotal Item"
                          readonly
                        />
                      </div>
                    </div>

                    <!-- Margin -->
                    <div class="form-group">
                      <label class="sub-label">Margin Jual</label>
                      <select
                        v-model.number="item.margin"
                        class="form-select"
                        aria-label="Margin Keuntungan"
                        @change="isDirty = true"
                      >
                        <option v-for="m in standardMargins" :key="m.value" :value="m.value">
                          {{ m.label }}
                        </option>
                      </select>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Empty State Items -->
              <div v-else class="items-empty-box">
                <p class="empty-text">Belum ada obat yang ditambahkan ke detail faktur.</p>
                <p class="empty-subtext">Gunakan kolom pencarian di atas untuk menambahkan obat.</p>
              </div>

              <!-- Bottom Info + Tax / Totals Summary -->
              <div class="detail-summary-grid mt-4">
                <div class="info-alert-card">
                  <h5 class="info-alert-title">Petunjuk Pengisian Faktur</h5>
                  <ul class="info-alert-list">
                    <li>Pastikan nomor faktur, tanggal, supplier, dan gudang penerima sesuai dokumen penerimaan.</li>
                    <li>Kuantitas harus bilangan bulat &ge; 1 karena dicatat langsung sebagai saldo awal batch di log stok.</li>
                    <li>Nomor batch dan tanggal kedaluwarsa wajib diisi untuk setiap obat.</li>
                  </ul>
                </div>

                <div class="totals-calculation-card">
                  <div class="tax-radio-row">
                    <label class="tax-radio-label">
                      <input v-model="formData.taxType" type="radio" name="tax_type" value="non_tax" />
                      <span>NON PPN</span>
                    </label>
                    <label class="tax-radio-label">
                      <input v-model="formData.taxType" type="radio" name="tax_type" value="ppn_11" />
                      <span>PPN (11%)</span>
                    </label>
                  </div>

                  <div class="summary-key-values">
                    <div class="summary-row">
                      <span class="summary-label">SUB TOTAL :</span>
                      <div class="summary-value-box">
                        <span class="prefix">Rp.</span>
                        <span class="value">{{ summaryTotals.subtotalGross.toLocaleString('id-ID') }}</span>
                      </div>
                    </div>
                    <div class="summary-row">
                      <span class="summary-label">DISKON :</span>
                      <div class="summary-value-box">
                        <span class="prefix">Rp.</span>
                        <span class="value">{{ summaryTotals.totalDiscount.toLocaleString('id-ID') }}</span>
                      </div>
                    </div>
                    <div class="summary-row">
                      <span class="summary-label">PPN 11% :</span>
                      <div class="summary-value-box">
                        <span class="prefix">Rp.</span>
                        <span class="value">{{ summaryTotals.ppnAmount.toLocaleString('id-ID') }}</span>
                      </div>
                    </div>
                    <div class="summary-row highlight-total">
                      <span class="summary-label">TOTAL :</span>
                      <div class="summary-value-box">
                        <span class="prefix">Rp.</span>
                        <span class="value text-primary">{{ summaryTotals.totalAmount.toLocaleString('id-ID') }}</span>
                      </div>
                    </div>
                    <div class="summary-row sisa-tagihan-row">
                      <span class="summary-label">SISA TAGIHAN :</span>
                      <div class="summary-value-box">
                        <span class="prefix">Rp.</span>
                        <span class="value" :class="summaryTotals.remainingBill === 0 ? 'text-success' : 'text-danger'">
                          {{ summaryTotals.remainingBill.toLocaleString('id-ID') }}
                        </span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </form>
        </div>

        <!-- Sticky Modal Footer -->
        <div class="modal-footer">
          <button
            type="button"
            class="btn-cancel"
            :disabled="isSubmitting"
            @click="handleRequestClose"
          >
            Tutup
          </button>
          <button
            type="submit"
            form="invoice-form"
            class="btn-primary"
            :disabled="isSubmitting"
          >
            {{ isSubmitting ? 'Menyimpan...' : (invoiceToEdit ? 'Simpan Koreksi' : 'Simpan Faktur') }}
          </button>
        </div>
      </div>
    </div>

    <!-- Confirm Discard Unsaved Changes -->
    <div v-if="isConfirmCloseOpen" class="modal-overlay sub-modal-overlay">
      <div class="confirm-dialog-card">
        <h4>Perubahan Belum Disimpan</h4>
        <p class="confirm-text">
          Ada perubahan formulir faktur yang belum disimpan. Yakin ingin menutup dan membuang perubahan?
        </p>
        <div class="confirm-actions">
          <button type="button" class="btn-cancel" @click="isConfirmCloseOpen = false">
            Lanjutkan Mengisi
          </button>
          <button type="button" class="btn-danger-confirm" @click="handleConfirmDiscard">
            Tutup Tanpa Menyimpan
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<style scoped>
.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.6);
  backdrop-filter: blur(4px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1050;
  padding: 1rem;
}

.sub-modal-overlay {
  z-index: 1060;
}

.invoice-modal-container {
  max-width: 1180px;
  width: 100%;
  max-height: 92vh;
  background: var(--color-card-bg, #ffffff);
  border-radius: 14px;
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
  overflow: hidden;
  display: flex;
  flex-direction: column;
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-shrink: 0;
  padding: 1.25rem 1.5rem;
  border-bottom: 1px solid var(--color-border-soft, #e2e8f0);
}

.header-content {
  display: flex;
  align-items: center;
  gap: 0.85rem;
}

.header-icon {
  width: 40px;
  height: 40px;
  flex-shrink: 0;
  border-radius: 10px;
  background: #dff7f4;
  color: #087f78;
  display: flex;
  align-items: center;
  justify-content: center;
}

.header-icon svg {
  width: 20px;
  height: 20px;
}

.modal-header h3 {
  margin: 0;
  font-size: 1.15rem;
  font-weight: 700;
  color: #17243d;
}

.header-subtitle {
  margin: 0.15rem 0 0;
  font-size: 0.8rem;
  color: #64748b;
}

.btn-close-modal {
  border: none;
  background: transparent;
  width: 32px;
  height: 32px;
  flex-shrink: 0;
  cursor: pointer;
  color: #64748b;
}

.modal-body {
  padding: 1.25rem 1.5rem;
  overflow-y: auto;
  background: #f8fafc;
}

.form-section-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 1.15rem 1.25rem;
}

.section-title {
  margin: 0 0 0.85rem;
  font-size: 0.95rem;
  font-weight: 700;
  color: #17243d;
}

.section-desc {
  display: block;
  font-size: 0.78rem;
  color: #64748b;
  margin-bottom: 0.75rem;
}

.form-grid-header {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 0.95rem 1rem;
}

.form-group-full {
  grid-column: 1 / -1;
}

.form-label,
.sub-label {
  display: block;
  font-size: 0.78rem;
  font-weight: 600;
  color: #334155;
  margin-bottom: 0.35rem;
}

.required-mark {
  color: #dc2626;
}

.is-readonly {
  background: #f1f5f9;
  color: #64748b;
}

.error-message {
  display: block;
  margin-top: 0.25rem;
  font-size: 0.75rem;
  color: #dc2626;
  font-weight: 500;
}

.btn-inline-link {
  border: none;
  background: transparent;
  color: #087f78;
  text-decoration: underline;
  cursor: pointer;
  margin-left: 0.35rem;
  font-size: 0.75rem;
}

.lookup-wrapper {
  position: relative;
}

.btn-clear-supplier {
  position: absolute;
  right: 0.5rem;
  top: 50%;
  transform: translateY(-50%);
  border: none;
  background: transparent;
  color: #64748b;
  font-size: 1.1rem;
  cursor: pointer;
}

.lookup-dropdown {
  position: absolute;
  top: calc(100% + 4px);
  left: 0;
  right: 0;
  max-height: 240px;
  overflow-y: auto;
  background: #ffffff;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  box-shadow: 0 12px 24px rgba(15, 23, 42, 0.14);
  z-index: 45;
}

.dropdown-item,
.medicine-dropdown-item {
  width: 100%;
  text-align: left;
  padding: 0.55rem 0.75rem;
  border: none;
  border-bottom: 1px solid #f1f5f9;
  background: #ffffff;
  cursor: pointer;
}

.dropdown-item:hover,
.medicine-dropdown-item:hover {
  background: #f0fdfa;
}

.dropdown-item-title {
  font-size: 0.84rem;
  font-weight: 600;
  color: #0f172a;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.dropdown-item-sub {
  font-size: 0.74rem;
  color: #64748b;
}

.code-pill {
  font-size: 0.7rem;
  padding: 0.1rem 0.4rem;
  border-radius: 4px;
  background: #f1f5f9;
  color: #475569;
}

.lookup-status {
  padding: 0.65rem 0.75rem;
  font-size: 0.8rem;
  color: #64748b;
}

.btn-load-more,
.btn-close-dropdown {
  width: 100%;
  padding: 0.5rem 0.75rem;
  border: none;
  border-top: 1px solid #e2e8f0;
  background: #f8fafc;
  font-size: 0.78rem;
  font-weight: 600;
  color: #087f78;
  cursor: pointer;
}

.radio-group-row,
.tax-radio-row {
  display: flex;
  gap: 1.25rem;
  align-items: center;
  padding-top: 0.35rem;
}

.radio-label,
.tax-radio-label {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  font-size: 0.85rem;
  cursor: pointer;
}

.medicine-search-bar {
  margin-bottom: 1rem;
}

.detail-rows-list {
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
}

.detail-row-card {
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  padding: 0.9rem 1rem;
  background: #f8fafc;
}

.detail-row-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 0.75rem;
  padding-bottom: 0.5rem;
  border-bottom: 1px solid #e2e8f0;
}

.item-identity {
  display: flex;
  align-items: center;
  gap: 0.65rem;
}

.row-num {
  font-size: 0.75rem;
  font-weight: 700;
  color: #087f78;
  background: #dff7f4;
  padding: 0.2rem 0.5rem;
  border-radius: 6px;
}

.item-med-name {
  font-size: 0.88rem;
  font-weight: 700;
  color: #0f172a;
}

.item-med-meta {
  font-size: 0.75rem;
  color: #64748b;
}

.btn-remove-item {
  border: 1px solid #fecaca;
  background: #ffffff;
  color: #dc2626;
  padding: 0.25rem 0.65rem;
  border-radius: 6px;
  font-size: 0.76rem;
  font-weight: 600;
  cursor: pointer;
}

.detail-subgrid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 0.75rem;
}

.currency-input-group,
.discount-input-group {
  display: flex;
  align-items: stretch;
}

.currency-prefix {
  display: inline-flex;
  align-items: center;
  padding: 0 0.55rem;
  background: #f1f5f9;
  border: 1px solid #cbd5e1;
  border-right: none;
  border-radius: 6px 0 0 6px;
  font-size: 0.78rem;
  font-weight: 600;
  color: #475569;
}

.currency-input-group .form-input {
  border-radius: 0 6px 6px 0;
}

.discount-type-select {
  width: 68px;
  border-radius: 6px 0 0 6px;
  border-right: none;
}

.discount-input-group .form-input {
  border-radius: 0 6px 6px 0;
}

.items-empty-box {
  text-align: center;
  padding: 2rem 1rem;
  border: 1px dashed #cbd5e1;
  border-radius: 8px;
  background: #f8fafc;
}

.empty-text {
  margin: 0;
  font-weight: 600;
  color: #475569;
}

.empty-subtext {
  margin: 0.25rem 0 0;
  font-size: 0.8rem;
  color: #64748b;
}

.detail-summary-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1rem;
}

.info-alert-card,
.totals-calculation-card {
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  padding: 1rem;
  background: #f8fafc;
}

.info-alert-title {
  margin: 0 0 0.5rem;
  font-size: 0.85rem;
  font-weight: 700;
  color: #087f78;
}

.info-alert-list {
  margin: 0;
  padding-left: 1.15rem;
  font-size: 0.78rem;
  color: #475569;
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.summary-key-values {
  margin-top: 0.75rem;
  display: flex;
  flex-direction: column;
  gap: 0.45rem;
}

.summary-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 0.82rem;
}

.summary-label {
  font-weight: 600;
  color: #475569;
}

.summary-value-box {
  display: flex;
  gap: 0.35rem;
  font-weight: 700;
  color: #0f172a;
}

.highlight-total {
  padding-top: 0.4rem;
  border-top: 1px solid #cbd5e1;
  font-size: 0.95rem;
}

.alert-info-toast {
  margin-bottom: 0.85rem;
  padding: 0.65rem 0.95rem;
  border-radius: 8px;
  background: #e0f2fe;
  color: #0369a1;
  font-size: 0.82rem;
  font-weight: 600;
}

.alert-error-banner {
  margin-bottom: 0.85rem;
  padding: 0.65rem 0.95rem;
  border-radius: 8px;
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #b91c1c;
  font-size: 0.82rem;
  font-weight: 600;
}

.modal-footer {
  padding: 1rem 1.5rem;
  border-top: 1px solid var(--color-border-soft, #e2e8f0);
  display: flex;
  justify-content: flex-end;
  flex-wrap: wrap;
  flex-shrink: 0;
  gap: 0.75rem;
  background: #f8fafc;
}

.btn-cancel {
  padding: 0.55rem 1.15rem;
  border-radius: 8px;
  border: 1px solid #cbd5e1;
  background: #ffffff;
  color: #334155;
  font-weight: 600;
  cursor: pointer;
}

.confirm-dialog-card {
  width: 420px;
  max-width: 92vw;
  background: #ffffff;
  border-radius: 12px;
  padding: 1.35rem;
}

.confirm-dialog-card h4 {
  margin: 0 0 0.5rem;
  font-size: 1rem;
  color: #0f172a;
}

.confirm-text {
  margin: 0 0 1.25rem;
  font-size: 0.85rem;
  color: #475569;
}

.confirm-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.65rem;
}

.edit-payment-summary {
  display: flex;
  flex-direction: column;
  gap: 0.2rem;
  padding: 0.5rem 0.65rem;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
}

.btn-danger-confirm {
  padding: 0.5rem 1rem;
  border-radius: 8px;
  border: none;
  background: #dc2626;
  color: #ffffff;
  font-weight: 600;
  cursor: pointer;
}

@media (max-width: 900px) {
  .form-grid-header,
  .detail-subgrid,
  .detail-summary-grid {
    grid-template-columns: 1fr;
  }
}
</style>
