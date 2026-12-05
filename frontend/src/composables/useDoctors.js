import { ref, reactive } from 'vue';
import doctorService from '../services/master-data/doctors.service';

export function useDoctors() {
  const items = ref([]);
  const pagination = reactive({
    current_page: 1,
    last_page: 1,
    per_page: 15,
    total: 0
  });
  const filters = reactive({
    search: '',
    specialization_id: '',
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

  const fetchDoctors = async () => {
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
      if (filters.specialization_id) params.specialization_id = filters.specialization_id;
      if (filters.is_active !== '' && filters.is_active !== null) params.is_active = filters.is_active;

      const response = await doctorService.getDoctors(params);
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
        error.value = err.response?.data?.message || 'Data Dokter gagal dimuat.';
      }
    } finally {
      if (requestId === latestRequest) {
        loading.value = false;
      }
    }
  };

  const createDoctor = async (payload) => {
    submitting.value = true;
    try {
      await doctorService.createDoctor(payload);
      return { success: true };
    } catch (err) {
      return { success: false, error: err };
    } finally {
      submitting.value = false;
    }
  };

  const updateDoctor = async (id, payload) => {
    submitting.value = true;
    try {
      await doctorService.updateDoctor(id, payload);
      return { success: true };
    } catch (err) {
      return { success: false, error: err };
    } finally {
      submitting.value = false;
    }
  };

  const toggleStatus = async (id, isActive) => {
    try {
      const response = await doctorService.updateStatus(id, isActive);
      return { success: true, data: response.data || response };
    } catch (err) {
      return { success: false, error: err };
    }
  };

  const deleteDoctor = async (id) => {
    try {
      await doctorService.deleteDoctor(id);
      return { success: true };
    } catch (err) {
      return { success: false, error: err };
    }
  };

  const setPage = (page) => {
    if (page >= 1 && page <= pagination.last_page) {
      pagination.current_page = page;
      fetchDoctors();
    }
  };

  const setSort = (column) => {
    if (sort.column === column) {
      sort.direction = sort.direction === 'asc' ? 'desc' : 'asc';
    } else {
      sort.column = column;
      sort.direction = 'asc';
    }
    fetchDoctors();
  };

  return {
    items,
    pagination,
    filters,
    sort,
    loading,
    submitting,
    error,
    fetchDoctors,
    createDoctor,
    updateDoctor,
    toggleStatus,
    deleteDoctor,
    setPage,
    setSort
  };
}
