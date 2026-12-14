import { ref, reactive, computed, onMounted, watch } from 'vue';
import { invoicesService } from '@/services/logistics/invoices.service';

const SORT_FIELD_MAP = {
  invoiceDate: 'invoice_date',
  invoiceNumber: 'invoice_number',
  dueDate: 'due_date',
  totalAmount: 'total_amount',
  status: 'status',
  id: 'id',
};

const emptySummary = () => ({
  totalCount: 0,
  totalAmount: 0,
  paidCount: 0,
  paidAmount: 0,
  overpaymentAmount: 0,
  paidPercentage: '0',
  unpaidCount: 0,
  unpaidAmount: 0,
  unpaidPercentage: '0',
  overdueCount: 0,
});

export function normalizeInvoiceItem(item) {
  return {
    id: item.id,
    medicineId: item.medicine_id ?? item.medicineId ?? null,
    medicineCode: item.medicine_code ?? item.medicineCode ?? null,
    medicineName: item.medicine_name ?? item.medicineName ?? '-',
    unit: item.unit ?? '-',
    quantity: Number(item.quantity ?? 0),
    qtySend: item.qty_send != null ? Number(item.qty_send) : null,
    price: Number(item.price ?? 0),
    discountType: item.discount_type ?? item.discountType ?? 'nominal',
    discount: Number(item.discount ?? 0),
    discountAmount: Number(item.discount_amount ?? item.discountAmount ?? 0),
    subtotal: Number(item.subtotal ?? 0),
    isRepack: Boolean(item.is_repack ?? item.isRepack),
    margin: item.margin != null ? Number(item.margin) : null,
    sellingPrice: item.selling_price != null ? Number(item.selling_price) : null,
    warehouseId: item.warehouse_id ?? item.warehouseId ?? null,
    warehouseName: item.warehouse_name ?? item.warehouseName ?? null,
    batchNumber: item.batch_number ?? item.batchNumber ?? '-',
    expiredDate: item.expired_date ?? item.expiredDate ?? null,
  };
}

export function normalizeInvoice(inv) {
  const rawItems = Array.isArray(inv.items) ? inv.items : [];

  return {
    id: inv.id,
    invoiceNumber: inv.invoice_number ?? inv.invoiceNumber ?? '-',
    invoiceDate: inv.invoice_date ?? inv.invoiceDate ?? null,
    dueDate: inv.due_date ?? inv.dueDate ?? null,
    supplierId: inv.supplier_id ?? inv.supplierId ?? null,
    supplierName: inv.supplier_name ?? inv.supplierName ?? '-',
    supplierPhone: inv.supplier_phone ?? inv.supplierPhone ?? null,
    supplierAddress: inv.supplier_address ?? inv.supplierAddress ?? null,
    warehouseId: inv.warehouse_id ?? inv.warehouseId ?? null,
    warehouseName: inv.warehouse_name ?? inv.warehouseName ?? null,
    status: inv.status ?? 'Belum Lunas',
    taxType: inv.tax_type ?? inv.taxType ?? 'non_tax',
    taxRate: Number(inv.tax_rate ?? inv.taxRate ?? 0),
    subtotalAmount: Number(inv.subtotal_amount ?? inv.subtotalAmount ?? 0),
    discountAmount: Number(inv.discount_amount ?? inv.discountAmount ?? 0),
    taxAmount: Number(inv.tax_amount ?? inv.taxAmount ?? 0),
    totalAmount: Number(inv.total_amount ?? inv.totalAmount ?? 0),
    paidAmount: Number(inv.paid_amount ?? inv.paidAmount ?? 0),
    remainingAmount: Number(
      inv.remaining_amount ??
        inv.remainingAmount ??
        Math.max(0, Number(inv.total_amount ?? inv.totalAmount ?? 0) - Number(inv.paid_amount ?? inv.paidAmount ?? 0))
    ),
    overpaymentAmount: Number(
      inv.overpayment_amount ??
        inv.overpaymentAmount ??
        Math.max(0, Number(inv.paid_amount ?? inv.paidAmount ?? 0) - Math.max(0, Number(inv.total_amount ?? inv.totalAmount ?? 0)))
    ),
    paidAt: inv.paid_at ?? inv.paidAt ?? null,
    notes: inv.notes ?? null,
    items: rawItems.map(normalizeInvoiceItem),
  };
}

export function normalizeSummary(data) {
  if (!data) {
    return emptySummary();
  }

  return {
    totalCount: Number(data.total_count ?? data.totalCount ?? 0),
    totalAmount: Number(data.total_amount ?? data.totalAmount ?? 0),
    paidCount: Number(data.paid_count ?? data.paidCount ?? 0),
    paidAmount: Number(data.paid_amount ?? data.paidAmount ?? 0),
    overpaymentAmount: Number(data.overpayment_amount ?? data.overpaymentAmount ?? 0),
    paidPercentage: String(data.paid_percentage ?? data.paidPercentage ?? '0'),
    unpaidCount: Number(data.unpaid_count ?? data.unpaidCount ?? 0),
    unpaidAmount: Number(data.unpaid_amount ?? data.unpaidAmount ?? 0),
    unpaidPercentage: String(data.unpaid_percentage ?? data.unpaidPercentage ?? '0'),
    overdueCount: Number(data.overdue_count ?? data.overdueCount ?? 0),
  };
}

export function mapInvoiceCreatePayload(payload) {
  return {
    invoice_number: (payload.invoiceNumber ?? '').trim(),
    invoice_date: payload.invoiceDate,
    due_date: payload.status === 'Lunas' ? null : (payload.dueDate || null),
    supplier_id: payload.supplierId ? Number(payload.supplierId) : null,
    warehouse_id: payload.warehouseId ? Number(payload.warehouseId) : null,
    status: payload.status || 'Belum Lunas',
    tax_type: payload.taxType || 'non_tax',
    notes: payload.notes ? String(payload.notes).trim() : null,
    items: Array.isArray(payload.items)
      ? payload.items.map((item) => ({
          medicine_id: Number(item.medicineId),
          quantity: Number(item.quantity),
          price: Number(item.price),
          discount_type: item.discountType === 'nominal' ? 'nominal' : 'percentage',
          discount: item.discount !== undefined && item.discount !== null && item.discount !== ''
            ? Number(item.discount)
            : 0,
          is_repack: Boolean(item.isRepack),
          margin: item.margin !== undefined && item.margin !== null && item.margin !== ''
            ? Number(item.margin)
            : 0,
          batch_number: (item.batchNumber ?? '').trim(),
          expired_date: item.expiredDate,
        }))
      : [],
  };
}

export function useInvoices(options = {}) {
  const { autoFetch = true } = options;

  const invoices = ref([]);
  const summary = ref(emptySummary());
  const warehouses = ref([]);
  const warehousesLoading = ref(false);
  const warehousesError = ref('');

  const loading = ref(false);
  const summaryLoading = ref(false);
  const submitting = ref(false);
  const exporting = ref(false);
  const error = ref('');
  const exportError = ref('');

  const detailLoading = ref(false);
  const detailError = ref('');

  let latestListRequestId = 0;
  let latestSummaryRequestId = 0;
  let latestDetailRequestId = 0;

  const appliedFilters = reactive({
    search: '',
    supplierId: '',
    warehouseId: '',
    status: '',
    invoiceDateStart: '',
    invoiceDateEnd: '',
    dueDateStart: '',
    dueDateEnd: '',
  });

  const filters = reactive({
    supplierId: '',
    warehouseId: '',
    status: '',
    invoiceDateStart: '',
    invoiceDateEnd: '',
    dueDateStart: '',
    dueDateEnd: '',
  });

  const searchQuery = ref('');
  const sort = reactive({
    column: 'invoiceDate',
    direction: 'desc',
  });

  const pagination = reactive({
    page: 1,
    perPage: 10,
    total: 0,
    lastPage: 1,
    from: 0,
    to: 0,
  });

  const paginationInfo = computed(() => ({
    current_page: pagination.page,
    per_page: pagination.perPage,
    last_page: pagination.lastPage,
    total: pagination.total,
    from: pagination.from,
    to: pagination.to,
  }));

  const hasActiveFilters = computed(() => Boolean(
    appliedFilters.search
    || appliedFilters.supplierId
    || appliedFilters.warehouseId
    || appliedFilters.status
    || appliedFilters.invoiceDateStart
    || appliedFilters.invoiceDateEnd
    || appliedFilters.dueDateStart
    || appliedFilters.dueDateEnd
  ));

  const buildFilterParams = () => {
    const params = {};
    if (appliedFilters.search) params.search = appliedFilters.search;
    if (appliedFilters.supplierId) params.supplier_id = appliedFilters.supplierId;
    if (appliedFilters.warehouseId) params.warehouse_id = appliedFilters.warehouseId;
    if (appliedFilters.status) params.status = appliedFilters.status;
    if (appliedFilters.invoiceDateStart) params.invoice_date_start = appliedFilters.invoiceDateStart;
    if (appliedFilters.invoiceDateEnd) params.invoice_date_end = appliedFilters.invoiceDateEnd;
    if (appliedFilters.dueDateStart) params.due_date_start = appliedFilters.dueDateStart;
    if (appliedFilters.dueDateEnd) params.due_date_end = appliedFilters.dueDateEnd;
    return params;
  };

  const fetchInvoices = async () => {
    const requestId = ++latestListRequestId;
    loading.value = true;
    error.value = '';

    try {
      const params = {
        ...buildFilterParams(),
        page: pagination.page,
        per_page: pagination.perPage,
        sort: SORT_FIELD_MAP[sort.column] || 'invoice_date',
        direction: sort.direction === 'asc' ? 'asc' : 'desc',
      };

      const res = await invoicesService.getInvoices(params);
      if (requestId !== latestListRequestId) {
        return;
      }

      const items = Array.isArray(res?.data) ? res.data : [];
      invoices.value = items.map(normalizeInvoice);

      const meta = res?.meta || {};
      pagination.page = Number(meta.current_page ?? pagination.page);
      pagination.perPage = Number(meta.per_page ?? pagination.perPage);
      pagination.total = Number(meta.total ?? items.length);
      pagination.lastPage = Number(meta.last_page ?? 1);
      pagination.from = Number(meta.from ?? (items.length > 0 ? 1 : 0));
      pagination.to = Number(meta.to ?? items.length);
    } catch (err) {
      if (requestId !== latestListRequestId) {
        return;
      }
      invoices.value = [];
      pagination.total = 0;
      pagination.lastPage = 1;
      pagination.from = 0;
      pagination.to = 0;
      error.value = err?.response?.data?.message || 'Gagal memuat daftar faktur dari server.';
    } finally {
      if (requestId === latestListRequestId) {
        loading.value = false;
      }
    }
  };

  const fetchSummary = async () => {
    const requestId = ++latestSummaryRequestId;
    summaryLoading.value = true;

    try {
      const res = await invoicesService.getSummary(buildFilterParams());
      if (requestId !== latestSummaryRequestId) {
        return;
      }
      summary.value = normalizeSummary(res);
    } catch {
      if (requestId === latestSummaryRequestId) {
        summary.value = emptySummary();
      }
    } finally {
      if (requestId === latestSummaryRequestId) {
        summaryLoading.value = false;
      }
    }
  };

  const fetchWarehouses = async () => {
    warehousesLoading.value = true;
    warehousesError.value = '';

    try {
      const res = await invoicesService.getWarehousesLookup();
      const raw = Array.isArray(res?.data) ? res.data : (Array.isArray(res) ? res : []);
      warehouses.value = raw.map((wh) => ({
        id: wh.id,
        code: wh.code ?? null,
        name: wh.name ?? wh.nama ?? '-',
      }));
    } catch (err) {
      warehouses.value = [];
      warehousesError.value = err?.response?.data?.message || 'Gagal memuat daftar gudang.';
    } finally {
      warehousesLoading.value = false;
    }
  };

  const fetchAll = async () => {
    await Promise.all([fetchInvoices(), fetchSummary()]);
  };

  let searchTimer = null;
  watch(searchQuery, (val) => {
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      appliedFilters.search = String(val || '').trim();
      pagination.page = 1;
      fetchAll();
    }, 300);
  });

  const applyFilters = () => {
    appliedFilters.supplierId = filters.supplierId;
    appliedFilters.warehouseId = filters.warehouseId;
    appliedFilters.status = filters.status;
    appliedFilters.invoiceDateStart = filters.invoiceDateStart;
    appliedFilters.invoiceDateEnd = filters.invoiceDateEnd;
    appliedFilters.dueDateStart = filters.dueDateStart;
    appliedFilters.dueDateEnd = filters.dueDateEnd;
    pagination.page = 1;
    return fetchAll();
  };

  const resetFilters = () => {
    filters.supplierId = '';
    filters.warehouseId = '';
    filters.status = '';
    filters.invoiceDateStart = '';
    filters.invoiceDateEnd = '';
    filters.dueDateStart = '';
    filters.dueDateEnd = '';
    searchQuery.value = '';

    appliedFilters.search = '';
    appliedFilters.supplierId = '';
    appliedFilters.warehouseId = '';
    appliedFilters.status = '';
    appliedFilters.invoiceDateStart = '';
    appliedFilters.invoiceDateEnd = '';
    appliedFilters.dueDateStart = '';
    appliedFilters.dueDateEnd = '';

    pagination.page = 1;
    return fetchAll();
  };

  const toggleSort = (col) => {
    if (sort.column === col) {
      sort.direction = sort.direction === 'asc' ? 'desc' : 'asc';
    } else {
      sort.column = col;
      sort.direction = 'asc';
    }
    pagination.page = 1;
    return fetchInvoices();
  };

  const setPage = (pageNum) => {
    if (pageNum < 1 || pageNum > pagination.lastPage) return;
    pagination.page = pageNum;
    return fetchInvoices();
  };

  const setPerPage = (limit) => {
    pagination.perPage = Number(limit);
    pagination.page = 1;
    return fetchInvoices();
  };

  const fetchInvoiceDetail = async (id) => {
    const requestId = ++latestDetailRequestId;
    detailLoading.value = true;
    detailError.value = '';

    try {
      const data = await invoicesService.getInvoice(id);
      if (requestId !== latestDetailRequestId) {
        return null;
      }
      return normalizeInvoice(data);
    } catch (err) {
      if (requestId === latestDetailRequestId) {
        detailError.value = err?.response?.data?.message || 'Gagal memuat detail faktur.';
      }
      return null;
    } finally {
      if (requestId === latestDetailRequestId) {
        detailLoading.value = false;
      }
    }
  };

  const addInvoice = async (payload) => {
    submitting.value = true;

    try {
      const apiPayload = mapInvoiceCreatePayload(payload);
      const data = await invoicesService.createInvoice(apiPayload);
      await fetchAll();
      return { success: true, data: normalizeInvoice(data) };
    } catch (err) {
      const responseData = err?.response?.data || {};
      return {
        success: false,
        errors: responseData.errors || {},
        message: responseData.message || 'Gagal menyimpan faktur.',
      };
    } finally {
      submitting.value = false;
    }
  };

  const updateInvoice = async (id, payload) => {
    submitting.value = true;

    try {
      const apiPayload = mapInvoiceCreatePayload(payload);
      const data = await invoicesService.updateInvoice(id, apiPayload);
      await fetchAll();
      return { success: true, data: normalizeInvoice(data) };
    } catch (err) {
      const responseData = err?.response?.data || {};
      return {
        success: false,
        errors: responseData.errors || {},
        message: responseData.message || 'Gagal memperbarui faktur.',
      };
    } finally {
      submitting.value = false;
    }
  };

  const updateInvoicePayment = async (id, paymentPayload) => {
    submitting.value = true;

    try {
      const data = await invoicesService.updateInvoicePayment(id, {
        status: paymentPayload.status,
        paid_amount: Number(paymentPayload.paidAmount ?? paymentPayload.paid_amount ?? 0),
        paid_at: paymentPayload.status === 'Lunas' ? (paymentPayload.paidAt ?? paymentPayload.paid_at) : null,
        due_date: paymentPayload.status === 'Belum Lunas' ? (paymentPayload.dueDate ?? paymentPayload.due_date ?? null) : null,
        notes: paymentPayload.notes ?? null,
      });
      await fetchAll();
      return { success: true, data: normalizeInvoice(data) };
    } catch (err) {
      const responseData = err?.response?.data || {};
      return {
        success: false,
        errors: responseData.errors || {},
        message: responseData.message || 'Gagal memperbarui status pembayaran faktur.',
      };
    } finally {
      submitting.value = false;
    }
  };

  const deleteInvoice = async (id) => {
    submitting.value = true;

    try {
      await invoicesService.deleteInvoice(id);
      await fetchAll();
      return { success: true };
    } catch (err) {
      const responseData = err?.response?.data || {};
      return {
        success: false,
        errors: responseData.errors || {},
        message: responseData.message || 'Gagal menghapus faktur.',
      };
    } finally {
      submitting.value = false;
    }
  };

  const exportInvoicesCsv = async () => {
    exporting.value = true;
    exportError.value = '';

    try {
      const blob = await invoicesService.exportCsv(buildFilterParams());
      const url = URL.createObjectURL(blob);
      const link = document.createElement('a');
      link.href = url;
      link.setAttribute('download', `Data_Faktur_${new Date().toISOString().split('T')[0]}.csv`);
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
      URL.revokeObjectURL(url);
      return { success: true };
    } catch (err) {
      const msg = err?.response?.data?.message || 'Gagal mengekspor data faktur ke CSV.';
      exportError.value = msg;
      return { success: false, message: msg };
    } finally {
      exporting.value = false;
    }
  };

  const formatRupiah = (amount) => {
    const num = Number(amount) || 0;
    return `Rp ${new Intl.NumberFormat('id-ID').format(Math.round(num))}`;
  };

  const formatDateIndo = (dateStr) => {
    if (!dateStr) return '-';
    const d = new Date(dateStr);
    if (Number.isNaN(d.getTime())) return dateStr;
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return `${String(d.getDate()).padStart(2, '0')} ${months[d.getMonth()]} ${d.getFullYear()}`;
  };

  const isOverdue = (dueDateStr, status) => {
    if (status === 'Lunas' || !dueDateStr) return false;
    const due = new Date(dueDateStr);
    due.setHours(0, 0, 0, 0);
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    return due < today;
  };

  const getDueStatusText = (invoice) => {
    if (invoice.status === 'Lunas') {
      return invoice.paidAt ? `Dibayar ${formatDateIndo(invoice.paidAt)}` : '(Lunas)';
    }
    if (!invoice.dueDate) return '';

    const due = new Date(invoice.dueDate);
    due.setHours(0, 0, 0, 0);
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const diffDays = Math.ceil((due - today) / (1000 * 60 * 60 * 24));

    if (diffDays < 0) return `(Lewat ${Math.abs(diffDays)} hari)`;
    if (diffDays === 0) return '(Jatuh tempo hari ini)';
    return `(Sisa ${diffDays} hari)`;
  };

  if (autoFetch) {
    onMounted(() => {
      fetchAll();
      fetchWarehouses();
    });
  }

  return {
    invoices,
    warehouses,
    warehousesLoading,
    warehousesError,
    loading,
    summaryLoading,
    submitting,
    exporting,
    error,
    exportError,
    detailLoading,
    detailError,
    filters,
    appliedFilters,
    searchQuery,
    sort,
    pagination,
    paginationInfo,
    summary,
    hasActiveFilters,
    fetchInvoices,
    fetchSummary,
    fetchWarehouses,
    fetchAll,
    fetchInvoiceDetail,
    applyFilters,
    resetFilters,
    toggleSort,
    setPage,
    setPerPage,
    addInvoice,
    updateInvoice,
    updateInvoicePayment,
    deleteInvoice,
    exportInvoicesCsv,
    formatRupiah,
    formatDateIndo,
    isOverdue,
    getDueStatusText,
  };
}
