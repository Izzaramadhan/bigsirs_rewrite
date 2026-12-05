import { ref, reactive } from 'vue'
import ProcedurePackageService from '@/services/master-data/procedure-packages.service';

export function useProcedurePackages() {
    const packages = ref([]);

    const pagination = reactive({
      current_page: 1,
      last_page: 1,
      per_page: 10,
      total: 0,
      from: 0,
      to: 0
    });

    const loading = ref(false);
    const error = ref(null);
    let latestFetchId = 0;

    const fetchPackages = async (params = {}) => {
        const requestId = ++latestFetchId;
        loading.value = true;
        error.value = null;
        try {
            const cleanParams = {
                page: pagination.current_page,
                per_page: pagination.per_page
            };
            Object.keys(params).forEach((key) => {
                if (params[key] !== null && params[key] !== undefined && params[key] !== '') {
                    cleanParams[key] = params[key];
                }
            });
            const response = await ProcedurePackageService.getPackages(cleanParams);
            if (requestId !== latestFetchId) return;

            packages.value = response.data.data || [];
            if (response.data.meta) {
              pagination.current_page = response.data.meta.current_page;
              pagination.last_page = response.data.meta.last_page;
              pagination.per_page = response.data.meta.per_page;
              pagination.total = response.data.meta.total;
              pagination.from = response.data.meta.from ?? 0;
              pagination.to = response.data.meta.to ?? 0;
            }
        } catch (err) {
            if (requestId !== latestFetchId) return;
            error.value = err.response?.data?.message || err.message || 'Gagal mengambil data paket tindakan';
            console.error('Error fetching packages:', err);
        } finally {
            if (requestId === latestFetchId) {
                loading.value = false;
            }
        }
    };

    const getPackage = async (id) => {
        error.value = null;
        try {
            const response = await ProcedurePackageService.getPackage(id);
            return response.data.data;
        } catch (err) {
            error.value = err.response?.data?.message || err.message || 'Gagal mengambil rincian paket tindakan';
            throw err;
        }
    };

    const createPackage = async (data) => {
        error.value = null;
        loading.value = true;
        try {
            const response = await ProcedurePackageService.createPackage(data);
            return response.data;
        } catch (err) {
            error.value = err.response?.data?.message || err.message || 'Gagal menyimpan paket tindakan';
            throw err;
        } finally {
            loading.value = false;
        }
    };

    const updatePackage = async (id, data) => {
        error.value = null;
        loading.value = true;
        try {
            const response = await ProcedurePackageService.updatePackage(id, data);
            return response.data;
        } catch (err) {
            error.value = err.response?.data?.message || err.message || 'Gagal memperbarui paket tindakan';
            throw err;
        } finally {
            loading.value = false;
        }
    };

    const updatePackageStatus = async (id, isActive) => {
        error.value = null;
        try {
            const response = await ProcedurePackageService.updateStatus(id, isActive);
            return response.data;
        } catch (err) {
            error.value = err.response?.data?.message || err.message || 'Gagal memperbarui status paket tindakan';
            throw err;
        }
    };

    const deletePackage = async (id) => {
        error.value = null;
        loading.value = true;
        try {
            await ProcedurePackageService.deletePackage(id);
        } catch (err) {
            error.value = err.response?.data?.message || err.message || 'Gagal menghapus paket tindakan';
            throw err;
        } finally {
            loading.value = false;
        }
    };

    return {
        packages,
        pagination,
        loading,
        error,
        fetchPackages,
        getPackage,
        createPackage,
        updatePackage,
        updatePackageStatus,
        deletePackage
    };
}
