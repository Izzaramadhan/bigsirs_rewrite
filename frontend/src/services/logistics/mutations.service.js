import axios from '@/utils/axios';

class MutationService {
  /**
   * Get paginated mutations with filters
   */
  async getMutations(params = {}) {
    const response = await axios.get('/logistics/mutations', { params });
    return response.data;
  }

  /**
   * Get mutations statistical summary metrics matching active filters
   */
  async getSummary(params = {}) {
    const response = await axios.get('/logistics/mutations/summary', { params });
    return response.data?.data ?? response.data;
  }

  /**
   * Get single mutation detail by id
   */
  async getMutation(id) {
    const response = await axios.get(`/logistics/mutations/${id}`);
    return response.data?.data ?? response.data;
  }

  /**
   * Create a new stock mutation
   */
  async createMutation(payload, idempotencyKey = null) {
    const response = idempotencyKey
      ? await axios.post('/logistics/mutations', payload, {
        headers: {
          'Idempotency-Key': idempotencyKey,
        },
      })
      : await axios.post('/logistics/mutations', payload);
    return response.data?.data ?? response.data;
  }

  /**
   * Update draft mutation
   */
  async updateMutation(id, payload) {
    const response = await axios.put(`/logistics/mutations/${id}`, payload);
    return response.data?.data ?? response.data;
  }

  /**
   * Archive/delete draft mutation
   */
  async deleteMutation(id) {
    await axios.delete(`/logistics/mutations/${id}`);
  }

  /**
   * Submit draft mutation for approval
   */
  async submitMutation(id) {
    const response = await axios.post(`/logistics/mutations/${id}/submit`);
    return response.data?.data ?? response.data;
  }

  /**
   * Approve submitted mutation
   */
  async approveMutation(id) {
    const response = await axios.post(`/logistics/mutations/${id}/approve`);
    return response.data?.data ?? response.data;
  }

  /**
   * Reject submitted mutation with reason
   */
  async rejectMutation(id, reason) {
    const response = await axios.post(`/logistics/mutations/${id}/reject`, { reason });
    return response.data?.data ?? response.data;
  }

  /**
   * Ship approved mutation (deducts source warehouse stock)
   */
  async shipMutation(id) {
    const response = await axios.post(`/logistics/mutations/${id}/ship`);
    return response.data?.data ?? response.data;
  }

  /**
   * Confirm receipt at target warehouse (credits target warehouse stock)
   */
  async receiveMutation(id) {
    const response = await axios.post(`/logistics/mutations/${id}/receive`);
    return response.data?.data ?? response.data;
  }

  /**
   * Cancel active/shipped mutation with reason
   */
  async cancelMutation(id, reason) {
    const response = await axios.post(`/logistics/mutations/${id}/cancel`, { reason });
    return response.data?.data ?? response.data;
  }

  /**
   * Create a reversal mutation for a received mutation
   */
  async reverseMutation(id, reason) {
    const response = await axios.post(`/logistics/mutations/${id}/reverse`, { reason });
    return response.data?.data ?? response.data;
  }

  /**
   * Fetch paginated available stock lots for a specific warehouse
   */
  async getWarehouseStocks(params = {}) {
    const response = await axios.get('/logistics/warehouse-stocks', {
      params: { per_page: 15, ...params },
    });
    return response.data;
  }

  /**
   * Fetch active warehouses for lookup/select
   */
  async getWarehousesLookup(params = {}) {
    const response = await axios.get('/lookups/warehouses', { params });
    return response.data;
  }

  /**
   * Export filtered mutations as CSV download blob
   */
  async exportCsv(params = {}) {
    const response = await axios.get('/logistics/mutations/export', {
      params,
      responseType: 'blob',
    });
    return response.data;
  }
}

export const mutationsService = new MutationService();
export default mutationsService;
