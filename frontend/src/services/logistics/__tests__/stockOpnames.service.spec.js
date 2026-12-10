import { describe, it, expect, vi, beforeEach } from 'vitest';
import stockOpnamesService from '../stockOpnames.service';
import axios from '@/utils/axios';

vi.mock('@/utils/axios', () => ({
  default: {
    get: vi.fn(),
    post: vi.fn(),
    put: vi.fn(),
    delete: vi.fn()
  }
}));

describe('StockOpnamesService', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('calls getStockOpnames with correct endpoint and parameters', async () => {
    const mockData = { data: [{ id: 1, medicine: { name: 'Alprazolam' }, stock: 500 }] };
    axios.get.mockResolvedValueOnce({ data: mockData });

    const params = { page: 1, per_page: 10, warehouse_id: 1, hide_zero_stock: 1 };
    const result = await stockOpnamesService.getStockOpnames(params);

    expect(axios.get).toHaveBeenCalledWith('/logistics/stock-opnames', { params });
    expect(result).toEqual(mockData);
  });

  it('calls getStockOpname by ID and unwraps nested data envelope', async () => {
    const mockDetail = { id: 5, medicine: { name: 'Meloxicam' }, stock: 55 };
    axios.get.mockResolvedValueOnce({ data: { data: mockDetail } });

    const result = await stockOpnamesService.getStockOpname(5);

    expect(axios.get).toHaveBeenCalledWith('/logistics/stock-opnames/5');
    expect(result).toEqual(mockDetail);
  });

  it('uses count routes for CRUD and applies only the selected version', async () => {
    const base = '/logistics/stock-opnames/counts';
    const payload = { system_quantity: 500, counted_quantity: 450, notes: 'Hasil hitung' };
    const draft = { id: 5, ...payload, version: 1 };
    axios.get.mockResolvedValueOnce({ data: { data: [draft] } }).mockResolvedValueOnce({ data: { data: draft } });
    axios.post.mockResolvedValue({ data: { data: draft } });
    axios.put.mockResolvedValue({ data: { data: draft } });

    expect(await stockOpnamesService.getCounts({ page: 2 })).toEqual({ data: [draft] });
    expect(await stockOpnamesService.getCount(5)).toEqual(draft);
    await stockOpnamesService.createCount({ stock_id: 9, ...payload });
    await stockOpnamesService.updateCount(5, { ...payload, version: 1 });
    await stockOpnamesService.applyCount(5, 2);
    await stockOpnamesService.deleteCount(5);

    expect(axios.get).toHaveBeenCalledWith(base, { params: { page: 2 } });
    expect(axios.get).toHaveBeenCalledWith(base + '/5');
    expect(axios.post).toHaveBeenCalledWith(base, { stock_id: 9, ...payload });
    expect(axios.put).toHaveBeenCalledWith(base + '/5', { ...payload, version: 1 });
    expect(axios.post).toHaveBeenCalledWith(base + '/5/apply', { version: 2 });
    expect(axios.delete).toHaveBeenCalledWith(base + '/5');
  });

  it('calls getWarehousesLookup', async () => {
    const mockWarehouses = [{ id: 1, name: 'Gudang Utama' }];
    axios.get.mockResolvedValueOnce({ data: mockWarehouses });

    const result = await stockOpnamesService.getWarehousesLookup();

    expect(axios.get).toHaveBeenCalledWith('/lookups/warehouses', { params: {} });
    expect(result).toEqual(mockWarehouses);
  });

  it('calls exportCsv endpoint', async () => {
    const mockBlob = new Blob(['csv content'], { type: 'text/csv' });
    axios.get.mockResolvedValueOnce({ data: mockBlob });

    const params = { warehouse_id: 1 };
    const result = await stockOpnamesService.exportCsv(params);

    expect(axios.get).toHaveBeenCalledWith('/logistics/stock-opnames/export', {
      params,
      responseType: 'blob'
    });
    expect(result).toEqual(mockBlob);
  });
});
