import { ref, reactive, computed } from 'vue';
import posSalesService from '@/services/logistics/posSales.service';

export function usePosSales() {
  const sales = ref([]);
  const warehouses = ref([]);
  const customers = ref([]);

  const loading = ref(false);
  const submitting = ref(false);
  const exporting = ref(false);
  const tableState = ref('normal'); // 'normal' | 'skeleton' | 'empty' | 'error'
  const errorMessage = ref('');
  const formOptionsError = ref(null);
  let latestFetchSeq = 0;

  const defaultFilters = () => ({
    search: '',
    transactionNumber: '',
    customerName: '',
    startDate: '',
    endDate: '',
    warehouseId: ''
  });

  const filters = reactive(defaultFilters());
  const appliedFilters = reactive(defaultFilters());

  const pagination = reactive({
    current_page: 1,
    per_page: 10,
    total: 0,
    last_page: 1,
    from: 0,
    to: 0
  });

  const summaryData = ref({
    totalTransactions: 0,
    todayTransactions: 0,
    totalItemsSold: 0,
    totalSales: 0,
    formattedTotalSales: 'Rp 0',
    averageTransactionValue: 0
  });

  const summary = computed(() => summaryData.value);
  const filteredSales = computed(() => sales.value);
  const paginatedSales = computed(() => (tableState.value === 'empty' ? [] : sales.value));

  const paginationInfo = computed(() => ({
    current_page: pagination.current_page,
    per_page: pagination.per_page,
    last_page: pagination.last_page,
    total: pagination.total,
    from: pagination.from,
    to: pagination.to
  }));

  const buildQueryParams = (customParams = {}) => {
    const searchVal =
      customParams.search !== undefined
        ? customParams.search
        : appliedFilters.search || appliedFilters.transactionNumber || undefined;

    const params = {
      search: searchVal || undefined
    };

    const startDate = customParams.start_date ?? customParams.startDate ?? appliedFilters.startDate;
    if (startDate) {
      params.start_date = startDate;
    }

    const endDate = customParams.end_date ?? customParams.endDate ?? appliedFilters.endDate;
    if (endDate) {
      params.end_date = endDate;
    }

    const buyerName = customParams.buyer_name ?? customParams.customerName ?? appliedFilters.customerName;
    if (buyerName && String(buyerName).trim() !== '') {
      params.buyer_name = String(buyerName).trim();
    }

    const warehouseId = customParams.warehouse_id ?? customParams.warehouseId ?? appliedFilters.warehouseId;
    if (warehouseId) {
      params.warehouse_id = warehouseId;
    }

    return params;
  };

  // Fetch sales from Backend API
  const fetchSales = async (customParams = {}) => {
    const reqSeq = ++latestFetchSeq;
    loading.value = true;
    errorMessage.value = '';
    tableState.value = 'normal';

    try {
      const params = {
        ...buildQueryParams(customParams),
        page: customParams.page ?? pagination.current_page,
        per_page: customParams.per_page ?? pagination.per_page
      };

      const res = await posSalesService.getPosSales(params);
      if (reqSeq !== latestFetchSeq) return;

      const items = Array.isArray(res?.data) ? res.data : [];
      sales.value = items;

      if (res?.meta) {
        pagination.current_page = Number(res.meta.current_page ?? 1);
        pagination.per_page = Number(res.meta.per_page ?? pagination.per_page);
        pagination.total = Number(res.meta.total ?? items.length);
        pagination.last_page = Number(res.meta.last_page ?? 1);
        pagination.from = Number(res.meta.from ?? (items.length > 0 ? 1 : 0));
        pagination.to = Number(res.meta.to ?? items.length);
      } else {
        pagination.total = items.length;
        pagination.last_page = 1;
        pagination.from = items.length > 0 ? 1 : 0;
        pagination.to = items.length;
      }

      tableState.value = items.length === 0 ? 'empty' : 'normal';
    } catch (err) {
      if (reqSeq !== latestFetchSeq) return;

      sales.value = [];
      tableState.value = 'error';
      errorMessage.value =
        err?.response?.data?.message || err?.message || 'Gagal memuat data penjualan bebas.';
    } finally {
      if (reqSeq === latestFetchSeq) {
        loading.value = false;
      }
    }
  };

  // Fetch Summary metrics from API
  const fetchSummary = async (customParams = {}) => {
    try {
      const res = await posSalesService.getSummary(buildQueryParams(customParams));
      const data = res?.data;
      if (data) {
        summaryData.value = {
          totalTransactions: data.total_transactions ?? 0,
          todayTransactions: data.today_transactions ?? 0,
          totalItemsSold: data.total_items_sold ?? 0,
          totalSales: data.total_sales ?? 0,
          formattedTotalSales: data.formatted_total_sales ?? 'Rp 0',
          averageTransactionValue: data.average_transaction_value ?? 0
        };
      }
    } catch {
      // Leave current summary unchanged
    }
  };

  // Fetch warehouse lookup for detail form
  const fetchFormOptions = async () => {
    formOptionsError.value = null;
    try {
      const res = await posSalesService.getWarehousesLookup({ per_page: 100 });
      warehouses.value = Array.isArray(res?.data) ? res.data : Array.isArray(res) ? res : [];
    } catch (err) {
      formOptionsError.value =
        err?.response?.data?.message || err?.message || 'Gagal memuat daftar gudang.';
    }
  };

  // Search active employee buyer options
  const fetchCustomers = async (search = '') => {
    try {
      const res = await posSalesService.getEmployeesLookup({
        search: search || undefined,
        is_active: 1,
        per_page: 50
      });
      const list = Array.isArray(res?.data) ? res.data : Array.isArray(res) ? res : [];
      customers.value = list;
      return list;
    } catch {
      customers.value = [];
      return [];
    }
  };

  // Fetch available stocks for warehouse (paginated)
  const fetchAvailableStocks = async (warehouseId, search = '') => {
    if (!warehouseId) return [];
    try {
      const res = await posSalesService.getWarehouseStocks({
        warehouse_id: Number(warehouseId),
        search: search || undefined,
        per_page: 15
      });
      return Array.isArray(res?.data) ? res.data : [];
    } catch {
      return [];
    }
  };

  // Load single POS sale detail
  const getPosSale = async (id) => {
    try {
      const res = await posSalesService.getPosSale(id);
      return { success: true, data: res?.data || res };
    } catch (err) {
      return {
        success: false,
        message: err?.response?.data?.message || 'Gagal memuat detail data penjualan bebas.'
      };
    }
  };

  const writeSale = async (request, fallbackMessage) => {
    submitting.value = true;
    try {
      const response = await request();
      return { success: true, data: response?.data ?? response };
    } catch (err) {
      return {
        success: false,
        errors: err?.response?.data?.errors || {},
        message: err?.response?.data?.message || fallbackMessage
      };
    } finally {
      submitting.value = false;
    }
  };

  const createSale = (payload) => writeSale(
    () => posSalesService.createPosSale(payload),
    'Gagal membuat draf penjualan bebas.'
  );
  const updateSale = (id, payload) => writeSale(
    () => posSalesService.updatePosSale(id, payload),
    'Gagal memperbarui data penjualan bebas.'
  );
  const addItem = (id, payload) => writeSale(
    () => posSalesService.addItem(id, payload),
    'Gagal menambahkan sediaan ke transaksi.'
  );
  const updateItem = (id, itemId, payload) => writeSale(
    () => posSalesService.updateItem(id, itemId, payload),
    'Gagal memperbarui sediaan.'
  );
  const deleteItem = (id, itemId) => writeSale(
    () => posSalesService.deleteItem(id, itemId),
    'Gagal menghapus sediaan dari transaksi.'
  );
  const finalizeSale = (id, paymentMethod) => writeSale(
    () => posSalesService.finalizePosSale(id, paymentMethod),
    'Gagal menyelesaikan penjualan.'
  );
  const voidSale = (id, reason) => writeSale(
    () => posSalesService.cancelPosSale(id, reason),
    'Gagal membatalkan transaksi.'
  );
  const deleteSale = (id) => writeSale(
    () => posSalesService.deletePosSale(id),
    'Gagal menghapus draf penjualan.'
  );

  const formatDateIndo = (val) => {
    if (!val) return '-';
    if (/^\d{2}-\d{2}-\d{4}$/.test(val)) return val;
    const match = String(val).match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (match) {
      return `${match[3]}-${match[2]}-${match[1]}`;
    }
    try {
      const d = new Date(val);
      if (isNaN(d.getTime())) return String(val);
      const day = String(d.getUTCDate()).padStart(2, '0');
      const month = String(d.getUTCMonth() + 1).padStart(2, '0');
      const year = d.getUTCFullYear();
      return `${day}-${month}-${year}`;
    } catch {
      return String(val);
    }
  };

  const formatRupiah = (val) => {
    if (val == null) return 'Rp 0';
    return 'Rp ' + Number(val).toLocaleString('id-ID');
  };

  const applyFilters = (newFilters) => {
    if (newFilters) {
      Object.assign(appliedFilters, newFilters);
    } else {
      Object.assign(appliedFilters, filters);
    }
    pagination.current_page = 1;
    return fetchSales();
  };

  const resetFilters = () => {
    Object.assign(filters, defaultFilters());
    Object.assign(appliedFilters, defaultFilters());
    pagination.current_page = 1;
    return fetchSales();
  };

  const setPage = (page) => {
    if (page >= 1 && page <= paginationInfo.value.last_page) {
      pagination.current_page = page;
      return fetchSales();
    }
    return Promise.resolve();
  };

  const setPerPage = (count) => {
    pagination.per_page = Number(count);
    pagination.current_page = 1;
    return fetchSales();
  };

  const setTableState = (state) => {
    tableState.value = state;
    if (state === 'error') {
      errorMessage.value = 'Gagal memuat data penjualan bebas. Silakan periksa koneksi atau coba lagi.';
    } else {
      errorMessage.value = '';
    }
  };

  // Export CSV via backend endpoint (no fake client-side CSV fallback)
  const exportSalesCsv = async (customParams = {}) => {
    exporting.value = true;
    try {
      const blob = await posSalesService.exportCsv(buildQueryParams(customParams));
      const url = window.URL.createObjectURL(new Blob([blob], { type: 'text/csv;charset=utf-8;' }));
      const link = document.createElement('a');
      link.href = url;
      link.setAttribute('download', `penjualan-bebas-${new Date().toISOString().slice(0, 10)}.csv`);
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
      window.URL.revokeObjectURL(url);
      return { success: true };
    } catch (err) {
      return {
        success: false,
        message: err?.response?.data?.message || 'Gagal mengekspor data Penjualan Bebas.'
      };
    } finally {
      exporting.value = false;
    }
  };

  return {
    sales,
    warehouses,
    customers,
    loading,
    submitting,
    exporting,
    tableState,
    errorMessage,
    formOptionsError,
    filters,
    appliedFilters,
    pagination,
    summary,
    filteredSales,
    paginatedSales,
    paginationInfo,
    fetchSales,
    fetchCustomers,
    fetchAvailableStocks,
    getPosSale,
    fetchSummary,
    fetchFormOptions,
    applyFilters,
    resetFilters,
    setPage,
    setPerPage,
    setTableState,
    createSale,
    updateSale,
    addItem,
    updateItem,
    deleteItem,
    finalizeSale,
    voidSale,
    deleteSale,
    exportSalesCsv,
    formatDateIndo,
    formatRupiah
  };
}
