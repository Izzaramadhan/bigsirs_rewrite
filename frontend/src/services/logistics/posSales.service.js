import axios from '@/utils/axios';

class PosSalesService {
  /**
   * Get paginated POS OTC sales with filters
   */
  async getPosSales(params = {}) {
    const response = await axios.get('/logistics/pos-sales', { params });
    return response.data;
  }

  /**
   * Get POS sales summary metrics
   */
  async getSummary(params = {}) {
    const response = await axios.get('/logistics/pos-sales/summary', { params });
    return response.data;
  }

  /**
   * Get form reference options (locations, payment methods, OTC medicines)
   */
  async getFormOptions() {
    const response = await axios.get('/logistics/pos-sales/form-options');
    return response.data;
  }

  /**
   * Get single POS sale detail
   */
  async getPosSale(id) {
    const response = await axios.get(`/logistics/pos-sales/${id}`);
    return response.data;
  }

  /**
   * Create a draft POS sale
   */
  async createPosSale(payload) {
    const response = await axios.post('/logistics/pos-sales', payload);
    return response.data;
  }

  /**
   * Update draft POS sale
   */
  async updatePosSale(id, payload) {
    const response = await axios.put(`/logistics/pos-sales/${id}`, payload);
    return response.data;
  }

  async finalizePosSale(id, paymentInput) {
    const isString = typeof paymentInput === 'string';
    const paymentMethod = isString ? paymentInput : (paymentInput?.payment_method ?? paymentInput?.paymentMethod ?? '');
    const paidAmount = isString ? undefined : (paymentInput?.paid_amount ?? paymentInput?.paidAmount);
    const body = { payment_method: paymentMethod };
    if (paidAmount !== undefined && paidAmount !== null && paidAmount !== '') {
      body.paid_amount = Number(paidAmount);
    }
    const response = await axios.post(`/logistics/pos-sales/${id}/finalize`, body);
    return response.data;
  }

  /**
   * Cancel (void) POS sale with reason
   */
  async cancelPosSale(id, reason) {
    const response = await axios.post(`/logistics/pos-sales/${id}/cancel`, { reason });
    return response.data;
  }

  /**
   * Delete draft POS sale
   */
  async deletePosSale(id) {
    const response = await axios.delete(`/logistics/pos-sales/${id}`);
    return response.data;
  }

  /**
   * Fetch active warehouses lookup
   */
  async getWarehousesLookup(params = {}) {
    const response = await axios.get('/lookups/warehouses', { params });
    return response.data;
  }

  /**
   * Fetch active employees lookup
   */
  async getEmployeesLookup(params = {}) {
    const response = await axios.get('/lookups/employees', { params });
    return response.data;
  }

  /**
   * Get available stocks for a specific warehouse
   */
  async getAvailableStocks(warehouseId, params = {}, config = {}) {
    const response = await axios.get(`/logistics/warehouses/${warehouseId}/available-stocks`, {
      params,
      ...config
    });
    return response.data;
  }

  /**
   * Get paginated warehouse stocks
   */
  async getWarehouseStocks(params = {}, config = {}) {
    const response = await axios.get('/logistics/warehouse-stocks', {
      params: { per_page: 15, ...params },
      ...config
    });
    return response.data;
  }

  /**
   * Add single item to sale detail
   */
  async addItem(posSaleId, payload) {
    const response = await axios.post(`/logistics/pos-sales/${posSaleId}/items`, payload);
    return response.data;
  }

  /**
   * Update single item in sale detail
   */
  async updateItem(posSaleId, itemId, payload) {
    const response = await axios.put(`/logistics/pos-sales/${posSaleId}/items/${itemId}`, payload);
    return response.data;
  }

  /**
   * Delete single item from sale detail
   */
  async deleteItem(posSaleId, itemId) {
    const response = await axios.delete(`/logistics/pos-sales/${posSaleId}/items/${itemId}`);
    return response.data;
  }

  /**
   * Export filtered POS sales as CSV blob
   */
  async exportCsv(params = {}) {
    const response = await axios.get('/logistics/pos-sales/export', {
      params,
      responseType: 'blob'
    });
    return response.data;
  }
}

export const posSalesService = new PosSalesService();
export default posSalesService;

