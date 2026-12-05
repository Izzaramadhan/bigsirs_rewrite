import { ref, reactive } from 'vue';
import tariffTypeService from '@/services/tariffType';

export function useTariffTypes() {
  const tariffTypes = ref([]);
  const totalItems = ref(0);
  const currentPage = ref(1);
  const perPage = ref(15);

  const pagination = reactive({
    current_page: 1,
    last_page: 1,
    per_page: 15,
    total: 0
  });
  const filters = reactive({
    search: '',
    is_active: ''
  });
  const sort = reactive({
    column: 'name',
    direction: 'asc'
  });

  const loading = ref(false);
  const submitting = ref(false);
  const error = ref(null);
  let latestRequest = 0;

  const fetchTariffTypes = async (overrideParams = {}) => {
    const requestId = ++latestRequest;
    loading.value = true;
    error.value = null;

    try {
      const params = {
        page: pagination.current_page,
        per_page: pagination.per_page,
        sort: sort.column,
        direction: sort.direction,
        ...overrideParams
      };

      if (params.search === undefined && filters.search) {
        params.search = filters.search;
      }
      if (params.is_active === undefined && filters.is_active !== '' && filters.is_active !== null && filters.is_active !== undefined) {
        params.is_active = filters.is_active;
      }

      const response = await tariffTypeService.getTariffTypes(params);
      if (requestId !== latestRequest) return;

      const list = response.data?.data || [];
      tariffTypes.value = list;

      if (response.data?.meta) {
        pagination.current_page = response.data.meta.current_page;
        pagination.last_page = response.data.meta.last_page;
        pagination.per_page = response.data.meta.per_page;
        pagination.total = response.data.meta.total;

        totalItems.value = response.data.meta.total;
        currentPage.value = response.data.meta.current_page;
        perPage.value = response.data.meta.per_page;
      } else {
        totalItems.value = list.length;
      }
    } catch (err) {
      if (requestId === latestRequest) {
        error.value = err.response?.data?.message || err.message || 'Gagal mengambil data jenis tarif';
        console.error('Error fetching tariff types:', err);
      }
    } finally {
      if (requestId === latestRequest) {
        loading.value = false;
      }
    }
  };

  const createTariffType = async (data) => {
    submitting.value = true;
    error.value = null;
    try {
      const response = await tariffTypeService.createTariffType(data);
      return response.data;
    } catch (err) {
      error.value = err.response?.data?.message || err.message || 'Gagal menyimpan jenis tarif';
      throw err;
    } finally {
      submitting.value = false;
    }
  };

  const updateTariffType = async (id, data) => {
    submitting.value = true;
    error.value = null;
    try {
      const response = await tariffTypeService.updateTariffType(id, data);
      return response.data;
    } catch (err) {
      error.value = err.response?.data?.message || err.message || 'Gagal memperbarui jenis tarif';
      throw err;
    } finally {
      submitting.value = false;
    }
  };

  const toggleStatus = async (id, isActive) => {
    try {
      const response = await tariffTypeService.updateTariffTypeStatus(id, isActive);
      return { success: true, data: response.data?.data || response.data };
    } catch (err) {
      return { success: false, error: err };
    }
  };

  const deleteTariffType = async (id) => {
    submitting.value = true;
    error.value = null;
    try {
      await tariffTypeService.deleteTariffType(id);
    } catch (err) {
      if (err.response?.status === 409 || err.response?.status === 422) {
        error.value = err.response?.data?.message || 'Jenis tarif tidak dapat dihapus karena masih digunakan.';
      } else {
        error.value = err.response?.data?.message || err.message || 'Gagal menghapus jenis tarif';
      }
      throw err;
    } finally {
      submitting.value = false;
    }
  };

  const setPage = (page) => {
    if (page >= 1 && page <= pagination.last_page) {
      pagination.current_page = page;
      currentPage.value = page;
      fetchTariffTypes();
    }
  };

  const setSort = ({ column, direction }) => {
    sort.column = column;
    sort.direction = direction;
    pagination.current_page = 1;
    currentPage.value = 1;
    fetchTariffTypes();
  };

  return {
    tariffTypes,
    totalItems,
    currentPage,
    perPage,
    pagination,
    filters,
    sort,
    loading,
    submitting,
    error,
    fetchTariffTypes,
    createTariffType,
    updateTariffType,
    toggleStatus,
    deleteTariffType,
    setPage,
    setSort
  };
}
