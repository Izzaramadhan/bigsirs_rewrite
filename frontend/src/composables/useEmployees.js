import { ref, reactive } from 'vue';
import employeeService from '../services/employee.service';

export function useEmployees() {
  const items = ref([]);
  const pagination = reactive({
    current_page: 1,
    last_page: 1,
    per_page: 15,
    total: 0
  });
  const filters = reactive({
    search: '',
    position_id: '',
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

  const fetchEmployees = async () => {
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
      if (filters.position_id) params.position_id = filters.position_id;
      if (filters.is_active !== '' && filters.is_active !== null) params.is_active = filters.is_active;

      const response = await employeeService.getEmployees(params);
      if (requestId !== latestRequest) return;

      items.value = response.data || [];

      const meta = response.meta || response;
      if (meta) {
        pagination.current_page = meta.current_page ?? pagination.current_page;
        pagination.last_page = meta.last_page ?? pagination.last_page;
        pagination.per_page = meta.per_page ?? pagination.per_page;
        pagination.total = meta.total ?? pagination.total;
      }
    } catch (err) {
      if (requestId === latestRequest) {
        error.value = err.response?.data?.message || 'Data Pegawai gagal dimuat.';
      }
    } finally {
      if (requestId === latestRequest) {
        loading.value = false;
      }
    }
  };

  const createEmployee = async (payload) => {
    submitting.value = true;
    try {
      await employeeService.createEmployee(payload);
      return { success: true };
    } catch (err) {
      return { success: false, error: err };
    } finally {
      submitting.value = false;
    }
  };

  const updateEmployee = async (id, payload) => {
    submitting.value = true;
    try {
      await employeeService.updateEmployee(id, payload);
      return { success: true };
    } catch (err) {
      return { success: false, error: err };
    } finally {
      submitting.value = false;
    }
  };

  const toggleStatus = async (id, isActive) => {
    try {
      const response = await employeeService.updateStatus(id, isActive);
      return { success: true, data: response.data || response };
    } catch (err) {
      return { success: false, error: err };
    }
  };

  const deleteEmployee = async (id) => {
    try {
      await employeeService.deleteEmployee(id);
      return { success: true };
    } catch (err) {
      return { success: false, error: err };
    }
  };

  const setPage = (page) => {
    if (page >= 1 && page <= pagination.last_page) {
      pagination.current_page = page;
      fetchEmployees();
    }
  };

  const setSort = ({ column, direction }) => {
    sort.column = column;
    sort.direction = direction;
    pagination.current_page = 1;
    fetchEmployees();
  };

  return {
    items,
    pagination,
    filters,
    sort,
    loading,
    submitting,
    error,
    fetchEmployees,
    createEmployee,
    updateEmployee,
    toggleStatus,
    deleteEmployee,
    setPage,
    setSort
  };
}
