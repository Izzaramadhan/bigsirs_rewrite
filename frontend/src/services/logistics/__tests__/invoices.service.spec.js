import { describe, it, expect, vi, beforeEach } from 'vitest';
import invoicesService from '../invoices.service';
import axios from '@/utils/axios';

vi.mock('@/utils/axios', () => ({
  default: {
    get: vi.fn(),
    post: vi.fn(),
  }
}));

describe('InvoicesService', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('calls getInvoices with server pagination and filter parameters', async () => {
    const mockData = {
      data: [{ id: 1, invoice_number: 'FKT-001' }],
      meta: { current_page: 1, per_page: 10, last_page: 1, total: 1 }
    };
    axios.get.mockResolvedValueOnce({ data: mockData });

    const params = { page: 1, per_page: 10, search: 'KF' };
    const result = await invoicesService.getInvoices(params);

    expect(axios.get).toHaveBeenCalledWith('/logistics/invoices', { params });
    expect(result).toEqual(mockData);
  });

  it('calls getSummary endpoint with optional filters', async () => {
    const mockSummary = { total_count: 10, total_amount: 5000000 };
    axios.get.mockResolvedValueOnce({ data: { data: mockSummary } });

    const params = { warehouse_id: 2 };
    const result = await invoicesService.getSummary(params);

    expect(axios.get).toHaveBeenCalledWith('/logistics/invoices/summary', { params });
    expect(result).toEqual(mockSummary);
  });

  it('calls getInvoice by ID', async () => {
    const mockInvoice = { id: 5, invoice_number: 'FKT-005' };
    axios.get.mockResolvedValueOnce({ data: { data: mockInvoice } });

    const result = await invoicesService.getInvoice(5);

    expect(axios.get).toHaveBeenCalledWith('/logistics/invoices/5');
    expect(result).toEqual(mockInvoice);
  });

  it('calls createInvoice with snake_case payload', async () => {
    const payload = { invoice_number: 'FKT-NEW', warehouse_id: 1 };
    axios.post.mockResolvedValueOnce({ data: { data: { id: 99, ...payload } } });

    const result = await invoicesService.createInvoice(payload);

    expect(axios.post).toHaveBeenCalledWith('/logistics/invoices', payload);
    expect(result.id).toBe(99);
  });

  it('calls exportCsv with active filters and blob responseType', async () => {
    const mockBlob = new Blob(['csv']);
    axios.get.mockResolvedValueOnce({ data: mockBlob });

    const params = { status: 'Belum Lunas' };
    const result = await invoicesService.exportCsv(params);

    expect(axios.get).toHaveBeenCalledWith('/logistics/invoices/export', {
      params,
      responseType: 'blob'
    });
    expect(result).toBe(mockBlob);
  });

  it('calls getSuppliersLookup with paginated active query params instead of all=1', async () => {
    const mockSuppliers = { data: [{ id: 1, name: 'PT Supplier' }], meta: { current_page: 1, last_page: 2 } };
    axios.get.mockResolvedValueOnce({ data: mockSuppliers });

    const result = await invoicesService.getSuppliersLookup({ search: 'Kimia', page: 2 });

    expect(axios.get).toHaveBeenCalledWith('/lookups/suppliers', {
      params: { is_active: true, per_page: 20, search: 'Kimia', page: 2 }
    });
    expect(result).toEqual(mockSuppliers);
  });

  it('calls getMedicinesLookup with paginated active query params instead of all=1', async () => {
    const mockMedicines = { data: [{ id: 1, name: 'Paracetamol' }], meta: { current_page: 1, last_page: 1 } };
    axios.get.mockResolvedValueOnce({ data: mockMedicines });

    const result = await invoicesService.getMedicinesLookup({ search: 'Para' });

    expect(axios.get).toHaveBeenCalledWith('/lookups/medicines', {
      params: { is_active: true, per_page: 20, search: 'Para' }
    });
    expect(result).toEqual(mockMedicines);
  });

  it('calls getWarehousesLookup endpoint', async () => {
    const mockWarehouses = { data: [{ id: 1, name: 'Gudang Utama' }] };
    axios.get.mockResolvedValueOnce({ data: mockWarehouses });

    const result = await invoicesService.getWarehousesLookup();

    expect(axios.get).toHaveBeenCalledWith('/lookups/warehouses', { params: {} });
    expect(result).toEqual(mockWarehouses);
  });
});
