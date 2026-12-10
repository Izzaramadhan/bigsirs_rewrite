import axios from '@/utils/axios';

const COUNTS_URL = '/logistics/stock-opnames/counts';

class StockOpnameService {
  /**
   * Get paginated direct warehouse stocks with filters
   * @param {Object} params - Query params (warehouse_id, hide_zero_stock, search, page, per_page, sort, direction)
   */
  async getStockOpnames(params = {}) {
    const response = await axios.get('/logistics/stock-opnames', { params });
    return response.data;
  }

  /**
   * Get single warehouse stock detail by ID
   * @param {number|string} id - Stock ID
   */
  async getStockOpname(id) {
    const response = await axios.get(`/logistics/stock-opnames/${id}`);
    return response.data?.data ?? response.data;
  }

  async getCounts(params = {}) {
    const response = await axios.get(COUNTS_URL, { params });
    return response.data;
  }

  async getCount(id) {
    const response = await axios.get(COUNTS_URL + '/' + id);
    return response.data.data;
  }

  async createCount(payload) {
    const response = await axios.post(COUNTS_URL, payload);
    return response.data.data;
  }

  async updateCount(id, payload) {
    const response = await axios.put(COUNTS_URL + '/' + id, payload);
    return response.data.data;
  }

  async applyCount(id, version) {
    const response = await axios.post(COUNTS_URL + '/' + id + '/apply', { version });
    return response.data.data;
  }

  async deleteCount(id) {
    await axios.delete(COUNTS_URL + '/' + id);
  }

  /**
   * Fetch active warehouses for dropdown filters
   */
  async getWarehousesLookup(params = {}) {
    const response = await axios.get('/lookups/warehouses', { params });
    return response.data;
  }

  /**
   * Export stock opnames as CSV blob
   */
  async exportCsv(params = {}) {
    const response = await axios.get('/logistics/stock-opnames/export', {
      params,
      responseType: 'blob'
    });
    return response.data;
  }
}

export const stockOpnamesService = new StockOpnameService();
export default stockOpnamesService;
