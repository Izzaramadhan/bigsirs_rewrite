import { ref, reactive } from 'vue';
import { positionsService } from '../services/master-data/positions.service';

export function usePositions() {
  const items = ref([]);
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

  const fetchPositions = async () => {
    const requestId = ++latestRequest;
    loading.value = true;
    error.value = null;

    try {
      const params = {
        page: pagination.current_page,
        per_page: pagination.per_page,
        sort: sort.column,
        direction: sort.direction
      };

      if (filters.search) params.search = filters.search;
      if (filters.is_active !== '' && filters.is_active !== null) params.is_active = filters.is_active;

      const response = await positionsService.getPositions(params);
      if (requestId !== latestRequest) return;

      items.value = response.data || [];
      if (response.meta) {
        pagination.current_page = response.meta.current_page;
        pagination.last_page = response.meta.last_page;
        pagination.per_page = response.meta.per_page;
        pagination.total = response.meta.total;
      }
    } catch (err) {
      if (requestId === latestRequest) {
        error.value = err.response?.data?.message || 'Gagal memuat data jabatan.';
        console.error('Error fetching positions:', err);
      }
    } finally {
      if (requestId === latestRequest) {
        loading.value = false;
      }
    }
  };

  const createPosition = async (payload) => {
    submitting.value = true;
    try {
      await positionsService.createPosition(payload);
      return { success: true };
    } catch (err) {
      return { success: false, error: err };
    } finally {
      submitting.value = false;
    }
  };

  const updatePosition = async (id, payload) => {
    submitting.value = true;
    try {
      await positionsService.updatePosition(id, payload);
      return { success: true };
    } catch (err) {
      return { success: false, error: err };
    } finally {
      submitting.value = false;
    }
  };

  const toggleStatus = async (id, isActive) => {
    try {
      const response = await positionsService.updateStatus(id, isActive);
      return { success: true, data: response.data || response };
    } catch (err) {
      return { success: false, error: err };
    }
  };

  const deletePosition = async (id) => {
    submitting.value = true;
    try {
      await positionsService.deletePosition(id);
      return { success: true };
    } catch (err) {
      return {
        success: false,
        error: err
      };
    } finally {
      submitting.value = false;
    }
  };

  const setPage = (page) => {
    if (page >= 1 && page <= pagination.last_page) {
      pagination.current_page = page;
      fetchPositions();
    }
  };

  const setSort = ({ column, direction }) => {
    sort.column = column;
    sort.direction = direction;
    pagination.current_page = 1;
    fetchPositions();
  };

  return {
    items,
    pagination,
    filters,
    sort,
    loading,
    submitting,
    error,
    fetchPositions,
    createPosition,
    updatePosition,
    toggleStatus,
    deletePosition,
    setPage,
    setSort
  };
}
