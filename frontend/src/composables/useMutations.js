import { ref, reactive, computed } from 'vue';
import mutationsService from '@/services/logistics/mutations.service';

export function formatIndonesianDate(dateStr) {
  if (!dateStr) return '-';
  const dateOnly = String(dateStr).slice(0, 10);
  const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(dateOnly);
  if (match) {
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const monthIndex = Number(match[2]) - 1;
    return `${match[3]} ${months[monthIndex] ?? match[2]} ${match[1]}`;
  }
  return String(dateStr);
}

export function normalizeMutationItem(item) {
  const qty = Number(item.quantity ?? 0);
  const unitPrice = Number(item.unit_price ?? item.unitPrice ?? 0);

  return {
    id: item.id,
    fakturDetailId: item.faktur_detail_id ?? item.fakturDetailId ?? null,
    medicineId: item.medicine_id ?? item.medicineId ?? null,
    medicineCode: item.medicine_code ?? item.medicineCode ?? null,
    medicineName: item.medicine_name ?? item.medicineName ?? '-',
    unit: item.unit ?? 'Unit',
    batchNumber: item.batch_number ?? item.batchNumber ?? null,
    expiredDate: item.expired_date ?? item.expiredDate ?? null,
    quantity: qty,
    unitPrice,
    subtotal: Number(item.subtotal ?? qty * unitPrice),
  };
}

export function normalizeMutation(mut) {
  const rawItems = Array.isArray(mut.items) ? mut.items : [];
  const mutationDate = mut.mutation_date ?? mut.mutationDate ?? null;

  return {
    id: mut.id,
    mutationNumber: mut.mutation_number ?? mut.mutationNumber ?? '-',
    mutationDate,
    dateDisplay: mut.dateDisplay ?? formatIndonesianDate(mutationDate),
    sourceWarehouseId: mut.source_warehouse_id ?? mut.sourceWarehouseId ?? null,
    sourceWarehouse: mut.source_warehouse ?? mut.sourceWarehouse ?? '-',
    targetWarehouseId: mut.target_warehouse_id ?? mut.targetWarehouseId ?? null,
    targetWarehouse: mut.target_warehouse ?? mut.targetWarehouse ?? '-',
    notes: mut.notes ?? null,
    itemCount: mut.item_count ?? mut.itemCount ?? rawItems.length,
    totalQuantity: mut.total_quantity ?? mut.totalQuantity ?? rawItems.reduce((s, i) => s + Number(i.quantity || 0), 0),
    totalValue: mut.total_value ?? mut.totalValue ?? null,
    createdBy: mut.created_by ?? mut.createdBy ?? null,
    status: mut.status ?? 1,
    workflowStatus: mut.workflow_status ?? mut.workflowStatus ?? 'historical',
    statusLabel: mut.status_label ?? mut.statusLabel ?? 'Historis',
    submittedAt: mut.submitted_at ?? mut.submittedAt ?? null,
    submittedByName: mut.submitted_by_name ?? mut.submittedByName ?? null,
    approvedAt: mut.approved_at ?? mut.approvedAt ?? null,
    approvedByName: mut.approved_by_name ?? mut.approvedByName ?? null,
    shippedAt: mut.shipped_at ?? mut.shippedAt ?? null,
    shippedByName: mut.shipped_by_name ?? mut.shippedByName ?? null,
    receivedAt: mut.received_at ?? mut.receivedAt ?? null,
    receivedByName: mut.received_by_name ?? mut.receivedByName ?? null,
    rejectedAt: mut.rejected_at ?? mut.rejectedAt ?? null,
    rejectedByName: mut.rejected_by_name ?? mut.rejectedByName ?? null,
    rejectReason: mut.reject_reason ?? mut.rejectReason ?? null,
    cancelledAt: mut.cancelled_at ?? mut.cancelledAt ?? null,
    cancelledByName: mut.cancelled_by_name ?? mut.cancelledByName ?? null,
    cancelReason: mut.cancel_reason ?? mut.cancelReason ?? null,
    reversedMutationId: mut.reversed_mutation_id ?? mut.reversedMutationId ?? null,
    reversalMutationId: mut.reversal_mutation_id ?? mut.reversalMutationId ?? null,
    reversalReason: mut.reversal_reason ?? mut.reversalReason ?? null,
    statusLogs: Array.isArray(mut.status_logs)
      ? mut.status_logs
      : Array.isArray(mut.statusLogs)
        ? mut.statusLogs
        : [],
    items: rawItems.map(normalizeMutationItem),
  };
}

export function normalizeSummary(res) {
  if (!res) {
    return {
      totalTransactions: '0 Transaksi',
      totalCount: 0,
      estimatedValue: 'Rp0',
      topSource: '-',
      topSourceCount: 0,
      topSourceSubtitle: 'Belum ada mutasi keluar',
      topTarget: '-',
      topTargetCount: 0,
      topTargetSubtitle: 'Belum ada mutasi masuk',
      integrity: '100%',
      integrityBadge: 'Tersinkronisasi',
      integritySubtitle: 'Saldo lot stok valid tanpa kuantitas negatif',
    };
  }

  const totalCount = Number(res.total_count ?? res.totalCount ?? 0);

  return {
    totalTransactions: res.total_transactions ?? res.totalTransactions ?? `${totalCount} Transaksi`,
    totalCount,
    estimatedValue: res.formatted_estimated_value ?? res.estimatedValue ?? 'Rp0',
    topSource: res.top_source ?? res.topSource ?? '-',
    topSourceCount: Number(res.top_source_count ?? res.topSourceCount ?? 0),
    topSourceSubtitle: res.top_source_subtitle ?? res.topSourceSubtitle ?? 'Belum ada mutasi keluar',
    topTarget: res.top_target ?? res.topTarget ?? '-',
    topTargetCount: Number(res.top_target_count ?? res.topTargetCount ?? 0),
    topTargetSubtitle: res.top_target_subtitle ?? res.topTargetSubtitle ?? 'Belum ada mutasi masuk',
    integrity: res.integrity ?? '100%',
    integrityBadge: res.integrity_badge ?? res.integrityBadge ?? 'Tersinkronisasi',
    integritySubtitle: res.integrity_subtitle ?? res.integritySubtitle ?? 'Saldo lot stok valid tanpa kuantitas negatif',
  };
}

export function useMutations() {
  const mutations = ref([]);
  const warehouses = ref([]);
  const warehousesError = ref(null);

  const loading = ref(false);
  const submitting = ref(false);
  const exporting = ref(false);
  const error = ref(null);
  const detailLoading = ref(false);
  const detailError = ref(null);

  let latestListReq = 0;
  let latestSummaryReq = 0;
  let latestDetailReq = 0;

  const defaultFilters = () => ({
    startDate: '',
    endDate: '',
    sourceWarehouseId: '',
    targetWarehouseId: '',
    workflowStatus: '',
    keyword: '',
  });

  const filters = reactive(defaultFilters());
  const appliedFilters = reactive(defaultFilters());

  const pagination = reactive({
    current_page: 1,
    per_page: 10,
    total: 0,
    last_page: 1,
    from: 0,
    to: 0,
  });

  const summary = ref(normalizeSummary(null));

  const paginationInfo = computed(() => ({
    current_page: pagination.current_page,
    per_page: pagination.per_page,
    last_page: pagination.last_page,
    total: pagination.total,
    from: pagination.from,
    to: pagination.to,
  }));

  const paginatedMutations = computed(() => mutations.value);
  const filteredMutations = computed(() => mutations.value);

  const buildFilterParams = () => ({
    search: appliedFilters.keyword || undefined,
    start_date: appliedFilters.startDate || undefined,
    end_date: appliedFilters.endDate || undefined,
    source_warehouse_id: appliedFilters.sourceWarehouseId || undefined,
    target_warehouse_id: appliedFilters.targetWarehouseId || undefined,
    workflow_status: appliedFilters.workflowStatus || undefined,
  });

  const fetchWarehouses = async () => {
    warehousesError.value = null;
    try {
      const res = await mutationsService.getWarehousesLookup();
      warehouses.value = res.data || res || [];
    } catch (err) {
      warehouses.value = [];
      warehousesError.value = err?.response?.data?.message || err?.message || 'Gagal memuat daftar gudang.';
    }
  };

  const fetchSummary = async () => {
    const reqId = ++latestSummaryReq;
    try {
      const res = await mutationsService.getSummary(buildFilterParams());
      if (reqId !== latestSummaryReq) return;
      summary.value = normalizeSummary(res);
    } catch {
      if (reqId !== latestSummaryReq) return;
      summary.value = normalizeSummary(null);
    }
  };

  const fetchMutations = async () => {
    const reqId = ++latestListReq;
    loading.value = true;
    error.value = null;
    try {
      const params = {
        page: pagination.current_page,
        per_page: pagination.per_page,
        ...buildFilterParams(),
      };

      const res = await mutationsService.getMutations(params);
      if (reqId !== latestListReq) return;

      const rawList = Array.isArray(res?.data) ? res.data : [];
      mutations.value = rawList.map(normalizeMutation);

      if (res?.meta) {
        pagination.current_page = Number(res.meta.current_page ?? pagination.current_page);
        pagination.per_page = Number(res.meta.per_page ?? pagination.per_page);
        pagination.last_page = Number(res.meta.last_page ?? 1);
        pagination.total = Number(res.meta.total ?? mutations.value.length);
        pagination.from = Number(res.meta.from ?? 0);
        pagination.to = Number(res.meta.to ?? 0);
      } else {
        pagination.total = mutations.value.length;
        pagination.from = mutations.value.length > 0 ? 1 : 0;
        pagination.to = mutations.value.length;
        pagination.last_page = 1;
      }
    } catch (err) {
      if (reqId !== latestListReq) return;
      error.value = err?.response?.data?.message || err?.message || 'Gagal memuat data mutasi';
      mutations.value = [];
    } finally {
      if (reqId === latestListReq) {
        loading.value = false;
      }
    }
  };

  const setPage = (page) => {
    if (page >= 1 && page <= pagination.last_page) {
      pagination.current_page = page;
      fetchMutations();
    }
  };

  const setPerPage = (perPage) => {
    pagination.per_page = Number(perPage);
    pagination.current_page = 1;
    fetchMutations();
  };

  const applyFilters = (newFilters) => {
    if (newFilters) {
      Object.assign(filters, newFilters);
      Object.assign(appliedFilters, newFilters);
    } else {
      Object.assign(appliedFilters, filters);
    }
    pagination.current_page = 1;
    return Promise.all([fetchMutations(), fetchSummary()]);
  };

  const resetFilters = () => {
    Object.assign(filters, defaultFilters());
    Object.assign(appliedFilters, defaultFilters());
    pagination.current_page = 1;
    return Promise.all([fetchMutations(), fetchSummary()]);
  };

  const addMutation = async (payload) => {
    submitting.value = true;
    try {
      const formattedPayload = {
        mutation_date: String(payload.date || payload.mutationDate || '').slice(0, 10),
        source_warehouse_id: Number(payload.sourceWarehouseId),
        target_warehouse_id: Number(payload.targetWarehouseId),
        notes: payload.notes ? String(payload.notes).trim() : null,
        items: (payload.items || []).map((it) => ({
          warehouse_stock_id: it.warehouseStockId ? Number(it.warehouseStockId) : null,
          medicine_id: Number(it.medicineId),
          quantity: Number(it.quantity),
        })),
      };

      const res = payload.idempotencyKey
        ? await mutationsService.createMutation(formattedPayload, payload.idempotencyKey)
        : await mutationsService.createMutation(formattedPayload);
      await Promise.all([fetchMutations(), fetchSummary()]);

      return { success: true, data: normalizeMutation(res?.data ?? res) };
    } catch (err) {
      const validationErrors = err.response?.data?.errors || null;
      const message = err.response?.data?.message || err.message || 'Gagal menyimpan mutasi barang.';
      return { success: false, error: err, errors: validationErrors, message };
    } finally {
      submitting.value = false;
    }
  };

  const runWorkflowAction = async (actionFn, fallbackMessage) => {
    submitting.value = true;
    try {
      const res = await actionFn();
      await Promise.all([fetchMutations(), fetchSummary()]);
      return { success: true, data: res ? normalizeMutation(res?.data ?? res) : null };
    } catch (err) {
      const validationErrors = err.response?.data?.errors || null;
      const message = err.response?.data?.message || err.message || fallbackMessage;
      return { success: false, error: err, errors: validationErrors, message };
    } finally {
      submitting.value = false;
    }
  };

  const deleteMutation = (id) => runWorkflowAction(
    () => mutationsService.deleteMutation(id),
    'Gagal menghapus draf mutasi.'
  );

  const submitMutation = (id) => runWorkflowAction(
    () => mutationsService.submitMutation(id),
    'Gagal mengajukan persetujuan mutasi.'
  );

  const approveMutation = (id) => runWorkflowAction(
    () => mutationsService.approveMutation(id),
    'Gagal menyetujui mutasi.'
  );

  const rejectMutation = (id, reason) => runWorkflowAction(
    () => mutationsService.rejectMutation(id, reason),
    'Gagal menolak mutasi.'
  );

  const shipMutation = (id) => runWorkflowAction(
    () => mutationsService.shipMutation(id),
    'Gagal mengirim barang mutasi.'
  );

  const receiveMutation = (id) => runWorkflowAction(
    () => mutationsService.receiveMutation(id),
    'Gagal mengonfirmasi penerimaan mutasi.'
  );

  const cancelMutation = (id, reason) => runWorkflowAction(
    () => mutationsService.cancelMutation(id, reason),
    'Gagal membatalkan mutasi.'
  );

  const reverseMutation = (id, reason) => runWorkflowAction(
    () => mutationsService.reverseMutation(id, reason),
    'Gagal membuat transaksi pembalik mutasi.'
  );

  const getMutationDetail = async (id) => {
    const reqId = ++latestDetailReq;
    detailLoading.value = true;
    detailError.value = null;
    try {
      const res = await mutationsService.getMutation(id);
      if (reqId !== latestDetailReq) return null;
      return normalizeMutation(res?.data ?? res);
    } catch (err) {
      if (reqId === latestDetailReq) {
        detailError.value = err?.response?.data?.message || err?.message || 'Gagal memuat detail mutasi.';
      }
      throw err;
    } finally {
      if (reqId === latestDetailReq) {
        detailLoading.value = false;
      }
    }
  };

  const exportMutationsCsv = async () => {
    exporting.value = true;
    try {
      const blob = await mutationsService.exportCsv(buildFilterParams());
      const url = window.URL.createObjectURL(new Blob([blob], { type: 'text/csv' }));
      const link = document.createElement('a');
      link.href = url;
      link.setAttribute('download', `Daftar_Mutasi_Barang_${new Date().toISOString().split('T')[0]}.csv`);
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
      window.URL.revokeObjectURL(url);
      return true;
    } finally {
      exporting.value = false;
    }
  };

  const fetchInitialData = async () => {
    loading.value = true;
    try {
      await Promise.all([
        fetchWarehouses(),
        fetchSummary(),
        fetchMutations(),
      ]);
    } finally {
      loading.value = false;
    }
  };

  return {
    mutations,
    warehouses,
    warehousesError,
    filters,
    appliedFilters,
    pagination,
    paginationInfo,
    loading,
    submitting,
    exporting,
    error,
    detailLoading,
    detailError,
    summary,
    filteredMutations,
    paginatedMutations,
    fetchWarehouses,
    fetchSummary,
    fetchMutations,
    fetchInitialData,
    setPage,
    setPerPage,
    applyFilters,
    resetFilters,
    addMutation,
    deleteMutation,
    submitMutation,
    approveMutation,
    rejectMutation,
    shipMutation,
    receiveMutation,
    cancelMutation,
    reverseMutation,
    getMutationDetail,
    exportMutationsCsv,
  };
}

export default useMutations;
