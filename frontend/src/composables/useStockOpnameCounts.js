import { ref } from 'vue';
import stockOpnamesService from '@/services/logistics/stockOpnames.service';

export function useStockOpnameCounts() {
  const counts = ref([]);
  const pagination = ref(null);
  const loading = ref(false);
  const error = ref('');
  const search = ref('');
  const saving = ref(false);
  let requestId = 0;

  async function fetchCounts(page = 1) {
    const id = ++requestId;
    loading.value = true;
    error.value = '';

    try {
      const result = await stockOpnamesService.getCounts({
        page,
        per_page: 15,
        search: search.value.trim() || undefined
      });
      if (id !== requestId) return;
      if (page > result.meta.last_page) {
        await fetchCounts(result.meta.last_page);
        return;
      }
      counts.value = result.data;
      pagination.value = result.meta;
    } catch (err) {
      if (id !== requestId) return;
      counts.value = [];
      pagination.value = null;
      error.value = err.response?.data?.message || 'Gagal memuat riwayat opname.';
    } finally {
      if (id === requestId) loading.value = false;
    }
  }

  async function mutate(operation) {
    saving.value = true;
    try {
      await operation();
      return { success: true };
    } catch (err) {
      return {
        success: false,
        message: err.response?.data?.message || 'Gagal menyimpan perubahan opname.',
        errors: err.response?.data?.errors || {},
        conflict: err.response?.status === 409
      };
    } finally {
      saving.value = false;
    }
  }

  return { counts, pagination, loading, error, search, saving, fetchCounts, mutate };
}
