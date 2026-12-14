import axios from '@/utils/axios';

const BASE_URL = '/logistics/invoices';

export const invoicesService = {
  /**
   * Mengambil daftar faktur terpaginasi dari server.
   */
  async getInvoices(params = {}) {
    const response = await axios.get(BASE_URL, { params });
    return response.data;
  },

  /**
   * Mengambil statistik ringkasan faktur dari server sesuai filter aktif.
   */
  async getSummary(params = {}) {
    const response = await axios.get(`${BASE_URL}/summary`, { params });
    return response.data?.data ?? response.data;
  },

  /**
   * Mengambil detail satu faktur beserta seluruh baris item dan batch stok.
   */
  async getInvoice(id) {
    const response = await axios.get(`${BASE_URL}/${id}`);
    return response.data?.data ?? response.data;
  },

  /**
   * Menyimpan faktur baru ke server beserta lgs_faktur_detail dan lgs_log_stok.
   */
  async createInvoice(payload) {
    const response = await axios.post(BASE_URL, payload);
    return response.data?.data ?? response.data;
  },

  /**
   * Memperbarui data / rincian faktur pada server.
   */
  async updateInvoice(id, payload) {
    const response = await axios.put(`${BASE_URL}/${id}`, payload);
    return response.data?.data ?? response.data;
  },

  /**
   * Memperbarui status pelunasan / nominal pembayaran faktur.
   */
  async updateInvoicePayment(id, payload) {
    const response = await axios.patch(`${BASE_URL}/${id}/payment`, payload);
    return response.data?.data ?? response.data;
  },

  /**
   * Menghapus / membatalkan faktur yang stoknya belum dipakai.
   */
  async deleteInvoice(id) {
    await axios.delete(`${BASE_URL}/${id}`);
  },

  /**
   * Mengunduh ekspor CSV faktur terfilter dari server.
   */
  async exportCsv(params = {}) {
    const response = await axios.get(`${BASE_URL}/export`, {
      params,
      responseType: 'blob',
    });
    return response.data;
  },

  /**
   * Lookup supplier terpaginasi dengan pencarian server.
   */
  async getSuppliersLookup(params = {}) {
    const response = await axios.get('/lookups/suppliers', {
      params: { is_active: true, per_page: 20, ...params },
    });
    return response.data;
  },

  /**
   * Lookup obat terpaginasi dengan pencarian server.
   */
  async getMedicinesLookup(params = {}) {
    const response = await axios.get('/lookups/medicines', {
      params: { is_active: true, per_page: 20, ...params },
    });
    return response.data;
  },

  /**
   * Lookup gudang aktif untuk tujuan penerimaan stok faktur.
   */
  async getWarehousesLookup(params = {}) {
    const response = await axios.get('/lookups/warehouses', { params });
    return response.data;
  },
};

export default invoicesService;
