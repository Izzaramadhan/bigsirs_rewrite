import { describe, it, expect, vi, beforeEach } from 'vitest';
import posSalesService from '../posSales.service';
import axios from '@/utils/axios';

vi.mock('@/utils/axios', () => ({
  default: {
    get: vi.fn(),
    post: vi.fn(),
    put: vi.fn(),
    delete: vi.fn()
  }
}));

describe('PosSalesService', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('calls getPosSales with correct endpoint and parameters', async () => {
    const mockData = { data: [{ id: 1, transaction_number: 'POS-20261209-0001' }] };
    axios.get.mockResolvedValueOnce({ data: mockData });

    const params = { page: 1, per_page: 10, search: 'Budi' };
    const result = await posSalesService.getPosSales(params);

    expect(axios.get).toHaveBeenCalledWith('/logistics/pos-sales', { params });
    expect(result).toEqual(mockData);
  });

  it('calls getSummary endpoint with optional parameters', async () => {
    const mockSummary = { data: { total_transactions: 3, total_sales: 15000 } };
    axios.get.mockResolvedValueOnce({ data: mockSummary });

    const result = await posSalesService.getSummary({ warehouse_id: 2 });

    expect(axios.get).toHaveBeenCalledWith('/logistics/pos-sales/summary', { params: { warehouse_id: 2 } });
    expect(result).toEqual(mockSummary);
  });

  it('calls getPosSale by ID', async () => {
    const mockSale = { data: { id: 10, transaction_number: 'POS-20261209-0010' } };
    axios.get.mockResolvedValueOnce({ data: mockSale });

    const result = await posSalesService.getPosSale(10);

    expect(axios.get).toHaveBeenCalledWith('/logistics/pos-sales/10');
    expect(result).toEqual(mockSale);
  });

  it('calls getWarehousesLookup endpoint', async () => {
    const mockWarehouses = { data: [{ id: 1, name: 'Apotek Pusat' }] };
    axios.get.mockResolvedValueOnce({ data: mockWarehouses });

    const result = await posSalesService.getWarehousesLookup({ per_page: 100 });

    expect(axios.get).toHaveBeenCalledWith('/lookups/warehouses', { params: { per_page: 100 } });
    expect(result).toEqual(mockWarehouses);
  });

  it('calls getEmployeesLookup endpoint', async () => {
    const mockEmployees = { data: [{ id: 2, name: 'Apt. Kasir' }] };
    axios.get.mockResolvedValueOnce({ data: mockEmployees });

    const result = await posSalesService.getEmployeesLookup({ search: 'Kasir' });

    expect(axios.get).toHaveBeenCalledWith('/lookups/employees', { params: { search: 'Kasir' } });
    expect(result).toEqual(mockEmployees);
  });

  it('calls getWarehouseStocks endpoint with default per_page 15', async () => {
    const mockStocks = { data: [{ id: 87, item_name: 'Amoxicilin' }] };
    axios.get.mockResolvedValueOnce({ data: mockStocks });

    const result = await posSalesService.getWarehouseStocks({ warehouse_id: 1, search: 'amo' });

    expect(axios.get).toHaveBeenCalledWith('/logistics/warehouse-stocks', {
      params: { per_page: 15, warehouse_id: 1, search: 'amo' }
    });
    expect(result).toEqual(mockStocks);
  });

  it('calls exportCsv endpoint with blob responseType', async () => {
    const blob = new Blob(['test'], { type: 'text/csv' });
    axios.get.mockResolvedValueOnce({ data: blob });

    const result = await posSalesService.exportCsv({ start_date: '2026-12-01' });

    expect(axios.get).toHaveBeenCalledWith('/logistics/pos-sales/export', {
      params: { start_date: '2026-12-01' },
      responseType: 'blob'
    });
    expect(result).toEqual(blob);
  });
});
