import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { mount, flushPromises, enableAutoUnmount } from '@vue/test-utils';
import StockOpnameView from '../StockOpnameView.vue';
import StockOpnameFilters from '../components/StockOpnameFilters.vue';
import StockOpnameTable from '../components/StockOpnameTable.vue';
import StockOpnameCountModal from '../components/StockOpnameCountModal.vue';
import StockOpnameRowDetailModal from '../components/StockOpnameRowDetailModal.vue';
import stockOpnamesService from '@/services/logistics/stockOpnames.service';

enableAutoUnmount(afterEach);

vi.mock('@/services/logistics/stockOpnames.service', () => ({
  default: {
    getStockOpnames: vi.fn(),
    getStockOpname: vi.fn(),
    getCounts: vi.fn(),
    getCount: vi.fn(),
    createCount: vi.fn(),
    updateCount: vi.fn(),
    deleteCount: vi.fn(),
    applyCount: vi.fn(),
    getWarehousesLookup: vi.fn(),
    exportCsv: vi.fn()
  }
}));

describe('Stock Opname Direct Logistics Tests', () => {
  const mockStocksList = [
    {
      id: 1,
      warehouse_id: 1,
      warehouse: { id: 1, code: 'GDF', name: 'Gudang Utama' },
      medicine_id: 10,
      medicine: { id: 10, code: 'ALP-01', name: 'Alprazolam 0' },
      unit: { id: 1, name: 'Tablet' },
      batch_number: '0987654321',
      expiration_date: '2022-10-20',
      expiration_date_display: '20/10/2022',
      selling_price: 1000,
      formatted_selling_price: 'Rp1.000',
      stock: 500,
      is_expired: true,
      is_expiring_soon: false
    },
    {
      id: 2,
      warehouse_id: 1,
      warehouse: { id: 1, code: 'GDF', name: 'Gudang Utama' },
      medicine_id: 20,
      medicine: { id: 20, code: 'MLX-01', name: 'Meloxicam 7' },
      unit: { id: 1, name: 'Tablet' },
      batch_number: '00011122200',
      expiration_date: '2020-02-20',
      expiration_date_display: '20/02/2020',
      selling_price: 250,
      formatted_selling_price: 'Rp250',
      stock: 55,
      is_expired: true,
      is_expiring_soon: false
    }
  ];

  const mockWarehouses = [
    { id: 1, name: 'Gudang Utama' },
    { id: 2, name: 'Apotek Rajal' }
  ];

  beforeEach(() => {
    vi.clearAllMocks();
    stockOpnamesService.getWarehousesLookup.mockResolvedValue({ data: mockWarehouses });
    stockOpnamesService.getStockOpname.mockResolvedValue(mockStocksList[0]);
    stockOpnamesService.getStockOpnames.mockResolvedValue({
      data: mockStocksList,
      meta: {
        current_page: 1,
        per_page: 10,
        last_page: 1,
        total: 2,
        from: 1,
        to: 2
      }
    });
  });

  it('renders the stock view with a per-batch count action and history navigation', async () => {
    const wrapper = mount(StockOpnameView);
    await flushPromises();

    expect(wrapper.find('.page-title').text()).toBe('Stok Opname');
    expect(wrapper.find('.breadcrumbs').text()).toContain('Logistik Farmasi');
    expect(wrapper.text()).toContain('Catat Opname');
    expect(wrapper.text()).toContain('Riwayat Opname');
  });

  it('fetches real warehouse stocks and warehouses on mount', async () => {
    mount(StockOpnameView);
    await flushPromises();

    expect(stockOpnamesService.getWarehousesLookup).toHaveBeenCalledTimes(1);
    expect(stockOpnamesService.getStockOpnames).toHaveBeenCalledWith({
      page: 1,
      per_page: 10,
      hide_zero_stock: 1
    });
  });

  it('table has exactly the 9 required columns in the exact order', async () => {
    const wrapper = mount(StockOpnameTable, {
      props: {
        items: mockStocksList,
        paginationInfo: {
          current_page: 1,
          per_page: 10,
          last_page: 1,
          total: 2,
          from: 1,
          to: 2
        },
        loading: false,
        hasActiveFilters: false
      }
    });

    const headers = wrapper.findAll('thead th').map((th) => th.text().trim());
    expect(headers).toEqual([
      'No',
      'Gudang',
      'Nama Sediaan',
      'Satuan',
      'No. Batch',
      'Tgl. Kadaluarsa',
      'Harga Jual',
      'Stok',
      'Aksi'
    ]);
  });

  it('table renders data rows and formats correctly', async () => {
    const wrapper = mount(StockOpnameTable, {
      props: {
        items: mockStocksList,
        paginationInfo: {
          current_page: 1,
          per_page: 10,
          total: 2
        },
        loading: false
      }
    });

    const rows = wrapper.findAll('tbody tr');
    expect(rows.length).toBe(2);

    // Row 1
    const cols = rows[0].findAll('td');
    expect(cols[0].text()).toBe('1'); // No
    expect(cols[1].text()).toBe('Gudang Utama'); // Gudang
    expect(cols[2].text()).toContain('Alprazolam 0'); // Nama Sediaan
    expect(cols[3].text()).toBe('Tablet'); // Satuan
    expect(cols[4].text()).toBe('0987654321'); // No. Batch
    expect(cols[5].text()).toBe('20/10/2022'); // Tgl. Kadaluarsa
    expect(cols[6].text()).toBe('Rp1.000'); // Harga Jual
    expect(cols[7].text()).toBe('500'); // Stok
    expect(cols[8].find('.btn-view-action').exists()).toBe(true); // Aksi
    expect(cols[8].find('.btn-edit-action').exists()).toBe(false); // Read-only mode
  });

  it('applies warehouse filter and calls backend endpoint', async () => {
    const wrapper = mount(StockOpnameView);
    await flushPromises();

    const filtersComp = wrapper.findComponent(StockOpnameFilters);
    await filtersComp.find('#filter-warehouse').setValue('1');
    await flushPromises();

    expect(stockOpnamesService.getStockOpnames).toHaveBeenCalledWith(
      expect.objectContaining({
        warehouse_id: 1,
        page: 1
      })
    );
  });

  it('toggles hide zero stock filter', async () => {
    const wrapper = mount(StockOpnameView);
    await flushPromises();

    const filtersComp = wrapper.findComponent(StockOpnameFilters);
    await filtersComp.find('#filter-hide-zero').setValue(false);
    await flushPromises();

    expect(stockOpnamesService.getStockOpnames).toHaveBeenCalledWith(
      expect.objectContaining({
        hide_zero_stock: 0,
        page: 1
      })
    );
  });

  it('filters by search keyword', async () => {
    const wrapper = mount(StockOpnameView);
    await flushPromises();

    const filtersComp = wrapper.findComponent(StockOpnameFilters);
    await filtersComp.find('#filter-search').setValue('Alprazolam');
    await filtersComp.find('form').trigger('submit.prevent');
    await flushPromises();

    expect(stockOpnamesService.getStockOpnames).toHaveBeenCalledWith(
      expect.objectContaining({
        search: 'Alprazolam',
        page: 1
      })
    );
  });

  it('creates, reads, updates, applies and removes count drafts through the page', async () => {
    const draft = {
      id: 9, stock_id: 1, medicine_name: 'Alprazolam 0', batch_number: '0987654321',
      status: 'draft', current_quantity: 500, system_quantity: 500, counted_quantity: 0,
      difference: -500, notes: 'Hitung fisik', version: 1
    };
    const list = (data) => ({ data, meta: { current_page: 1, last_page: 1, per_page: 15, total: data.length } });
    stockOpnamesService.getCounts.mockResolvedValue(list([draft]));
    stockOpnamesService.getCount.mockResolvedValue(draft);
    stockOpnamesService.createCount.mockResolvedValue(draft);

    const wrapper = mount(StockOpnameView, { global: { stubs: { Teleport: true } } });
    const button = (label) => wrapper.findAll('button').find((entry) => entry.text() === label);
    await flushPromises();

    await button('Catat Opname').trigger('click');
    await flushPromises();
    await wrapper.get('#opname-counted-quantity').setValue(0);
    await wrapper.get('#opname-count-notes').setValue('Hitung fisik');
    await wrapper.get('#stock-opname-count-form').trigger('submit');
    await flushPromises();
    expect(stockOpnamesService.createCount).toHaveBeenCalledWith({
      stock_id: 1, system_quantity: 500, counted_quantity: 0, notes: 'Hitung fisik'
    });
    expect(stockOpnamesService.applyCount).not.toHaveBeenCalled();
    expect(wrapper.text()).toContain('Draf Tersimpan');

    await button('Detail').trigger('click');
    await flushPromises();
    expect(wrapper.get('[role="dialog"]').text()).toContain('Hitung fisik');
    await wrapper.get('[role="dialog"] [aria-label="Tutup"]').trigger('click');

    await button('Edit').trigger('click');
    await flushPromises();
    await wrapper.get('#opname-counted-quantity').setValue(42);
    const edited = { ...draft, counted_quantity: 42, difference: -458, version: 2 };
    stockOpnamesService.updateCount.mockResolvedValue(edited);
    stockOpnamesService.getCounts.mockResolvedValue(list([edited]));
    await wrapper.get('#stock-opname-count-form').trigger('submit');
    await flushPromises();
    expect(stockOpnamesService.updateCount).toHaveBeenCalledWith(9, expect.objectContaining({
      counted_quantity: 42, version: 1
    }));

    await button('Terapkan').trigger('click');
    expect(wrapper.get('[role="dialog"]').text()).toContain('dari 500 menjadi 42');
    stockOpnamesService.applyCount.mockResolvedValue({ ...edited, status: 'applied' });
    stockOpnamesService.getCounts.mockResolvedValue(list([{ ...edited, status: 'applied' }, { ...draft, id: 10 }]));
    await button('Terapkan Opname').trigger('click');
    await flushPromises();
    expect(stockOpnamesService.applyCount).toHaveBeenCalledWith(9, 2);
    expect(stockOpnamesService.getStockOpnames).toHaveBeenCalledTimes(2);

    await button('Hapus').trigger('click');
    stockOpnamesService.deleteCount.mockResolvedValue(undefined);
    stockOpnamesService.getCounts.mockResolvedValue(list([{ ...edited, status: 'applied' }]));
    await button('Hapus Draf').trigger('click');
    await flushPromises();
    expect(stockOpnamesService.deleteCount).toHaveBeenCalledWith(10);
    expect(button('Edit')).toBeUndefined();
    expect(button('Hapus')).toBeUndefined();
  });

  it('fetches fresh server detail on Detail, exports CSV with active filters, and handles error/retry', async () => {
    const serverFreshRow = {
      ...mockStocksList[0],
      stock: 480,
      purchase_price: 750,
      editor_name: 'Admin Pengembangan',
      transaction_date: '2026-12-01'
    };
    stockOpnamesService.getStockOpname.mockResolvedValue(serverFreshRow);
    stockOpnamesService.exportCsv.mockResolvedValueOnce(new Blob(['csv'], { type: 'text/csv' }));
    window.URL.createObjectURL = vi.fn().mockReturnValue('blob:opname');
    window.URL.revokeObjectURL = vi.fn();

    const wrapper = mount(StockOpnameView);
    await flushPromises();

    // Detail action loads from backend GET /logistics/stock-opnames/1
    await wrapper.find('.btn-view-action').trigger('click');
    await flushPromises();
    expect(stockOpnamesService.getStockOpname).toHaveBeenCalledWith(1);
    const detailModal = wrapper.findComponent(StockOpnameRowDetailModal);
    expect(detailModal.props('isOpen')).toBe(true);
    expect(detailModal.props('item').purchase_price).toBe(750);

    detailModal.vm.$emit('close');
    await flushPromises();

    // Apply filter and export CSV with same filters
    await wrapper.findComponent(StockOpnameFilters).find('#filter-warehouse').setValue('1');
    await flushPromises();
    await wrapper.find('.btn-export').trigger('click');
    await flushPromises();
    expect(stockOpnamesService.exportCsv).toHaveBeenCalledWith({
      hide_zero_stock: 1,
      warehouse_id: 1
    });
  });

  it('rejects fractional counts and requires a recount when the system balance changes', async () => {
    const modal = mount(StockOpnameCountModal, {
      props: {
        mode: 'edit',
        record: { system_quantity: 500, current_quantity: 501, counted_quantity: 18, notes: 'Hitung' }
      },
      global: { stubs: { Teleport: true } }
    });

    expect(modal.text()).toContain('Hitung ulang stok fisik');
    expect(modal.get('#opname-counted-quantity').element.value).toBe('');
    await modal.get('#opname-counted-quantity').setValue(12.5);
    await modal.get('form').trigger('submit');
    expect(modal.emitted('save')).toBeFalsy();
  });

  it('renders separate recorder and applier identities on count detail modal', () => {
    const modal = mount(StockOpnameCountModal, {
      props: {
        mode: 'detail',
        record: {
          system_quantity: 500,
          counted_quantity: 495,
          unit_name: 'Tablet',
          status: 'applied',
          recorder_name: 'Petugas Pencatat 1',
          applied_by_name: 'Petugas Penerap 2',
          editor_name: 'Petugas Penerap 2',
          applied_at: '2026-12-14T10:00:00Z',
          notes: 'Audit dua petugas'
        }
      },
      global: { stubs: { Teleport: true } }
    });

    expect(modal.text()).toContain('Pencatat');
    expect(modal.text()).toContain('Petugas Pencatat 1');
    expect(modal.text()).toContain('Diterapkan oleh');
    expect(modal.text()).toContain('Petugas Penerap 2');

    // Legacy applied count without recorded creator must show "Tidak diketahui" instead of applier name
    const legacyModal = mount(StockOpnameCountModal, {
      props: {
        mode: 'detail',
        record: {
          system_quantity: 500,
          counted_quantity: 495,
          unit_name: 'Tablet',
          status: 'applied',
          recorder_id: null,
          recorder_name: null,
          applied_by_id: 102,
          applied_by_name: 'Petugas Penerap 102',
          editor_name: 'Petugas Penerap 102',
          applied_at: '2026-12-01T10:00:00Z',
          notes: 'Histori pra-migrasi'
        }
      },
      global: { stubs: { Teleport: true } }
    });
    expect(legacyModal.text()).toContain('Tidak diketahui');
    expect(legacyModal.text()).toContain('Petugas Penerap 102');

    // Legacy edited draft (version > 1) without created_by must also show "Tidak diketahui" instead of last editor
    const legacyEditedDraftModal = mount(StockOpnameCountModal, {
      props: {
        mode: 'detail',
        record: {
          system_quantity: 500,
          counted_quantity: 490,
          unit_name: 'Tablet',
          status: 'draft',
          version: 2,
          recorder_id: null,
          recorder_name: null,
          editor_name: 'Editor Terakhir',
          notes: 'Draf diedit pra-migrasi'
        }
      },
      global: { stubs: { Teleport: true } }
    });
    expect(legacyEditedDraftModal.text()).toContain('Tidak diketahui');
    expect(legacyEditedDraftModal.text()).not.toContain('Editor Terakhir');
  });

  it('renders error retry banner in table', async () => {
    const table = mount(StockOpnameTable, {
      props: {
        items: [],
        paginationInfo: { current_page: 1, per_page: 10, last_page: 1, total: 0 },
        loading: false,
        error: 'Gagal memuat saldo stok'
      }
    });
    expect(table.find('.table-error-banner').text()).toContain('Gagal memuat saldo stok');
    await table.find('.btn-retry-table').trigger('click');
    expect(table.emitted('retry')).toBeTruthy();
  });
});
