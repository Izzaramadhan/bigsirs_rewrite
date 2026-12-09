import { describe, it, expect, beforeEach, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import PosSaleView from '../PosSaleView.vue';
import PosSaleTable from '../components/PosSaleTable.vue';
import PosSaleFormModal from '../components/PosSaleFormModal.vue';
import PosSaleSummaryCards from '../components/PosSaleSummaryCards.vue';
import PosSaleStatusBadge from '../components/PosSaleStatusBadge.vue';
import PosSaleFilters from '../components/PosSaleFilters.vue';
import PosSaleDetailView from '../PosSaleDetailView.vue';
import PosSaleStockSelect from '../components/PosSaleStockSelect.vue';
import posSalesService from '@/services/logistics/posSales.service';
import { usePosSales } from '@/composables/usePosSales';

vi.mock('@/services/logistics/posSales.service', () => ({
  default: {
    getPosSales: vi.fn(),
    getPosSale: vi.fn(),
    getSummary: vi.fn(),
    getWarehousesLookup: vi.fn(),
    getEmployeesLookup: vi.fn(),
    getWarehouseStocks: vi.fn(),
    createPosSale: vi.fn(),
    updatePosSale: vi.fn(),
    cancelPosSale: vi.fn(),
    deletePosSale: vi.fn(),
    addItem: vi.fn(),
    updateItem: vi.fn(),
    deleteItem: vi.fn(),
    exportCsv: vi.fn()
  }
}));

const mockPush = vi.fn();
vi.mock('vue-router', async (importOriginal) => {
  const actual = await importOriginal();
  return {
    ...actual,
    useRouter: () => ({
      push: mockPush
    }),
    useRoute: () => ({
      params: { id: '1' }
    }),
    RouterLink: {
      template: '<a><slot /></a>'
    }
  };
});

describe('Penjualan Bebas (OTC) Module Tests', () => {
  beforeEach(() => {
    vi.clearAllMocks();

    posSalesService.getPosSales.mockResolvedValue({
      data: [
        {
          id: 1,
          transaction_number: 'POS-20260902-0001',
          sale_date: '2026-09-02',
          formatted_date: '02-09-2026',
          buyer_name: 'Person 45655962',
          pembeli: 'Person 45655962',
          item_count: 1,
          total_amount: 1000
        },
        {
          id: 2,
          transaction_number: 'POS-20260915-0002',
          sale_date: '2026-09-15',
          formatted_date: '15-09-2026',
          buyer_name: 'Bpk. Rahmat Hidayat',
          pembeli: 'Bpk. Rahmat Hidayat',
          item_count: 2,
          total_amount: 25000
        }
      ],
      meta: {
        current_page: 1,
        per_page: 10,
        last_page: 1,
        total: 2,
        from: 1,
        to: 2
      }
    });

    posSalesService.getSummary.mockResolvedValue({
      data: {
        total_transactions: 2,
        today_transactions: 1,
        total_items_sold: 3,
        total_sales: 26000,
        formatted_total_sales: 'Rp 26.000',
        average_transaction_value: 13000
      }
    });

    posSalesService.getWarehousesLookup.mockResolvedValue({
      data: [
        { id: 1, name: 'Gudang Utama' },
        { id: 2, name: 'Apotek Rawat Jalan' }
      ]
    });

    posSalesService.getEmployeesLookup.mockResolvedValue({
      data: [
        { id: 70, name: 'Person 45655962', code: 'EMP070' },
        { id: 12, name: 'Bpk. Rahmat Hidayat', code: 'EMP012' }
      ]
    });

    posSalesService.getWarehouseStocks.mockResolvedValue({
      data: [
        {
          id: 87,
          stock_id: 87,
          item_id: 134,
          item_name: 'Amoxicilin syr kering 250 mg / 5ml',
          item_code: 'DRG000001984',
          batch_number: 'FFFF',
          expiry_date: '2026-11-11',
          available_stock: 500,
          selling_price: 1000,
          unit_name: 'Botol 60 ml'
        }
      ],
      meta: {
        current_page: 1,
        last_page: 1,
        per_page: 15,
        total: 1
      }
    });

    posSalesService.getPosSale.mockResolvedValue({
      data: {
        id: 1,
        transaction_number: 'POS-20261031-0001',
        sale_date: '2026-10-31',
        formatted_date: '31-10-2026',
        buyer_name: 'Person Test',
        pembeli: 'Person Test',
        items: [
          {
            id: 101,
            medicine_name: 'Amoxan Drop',
            unit: 'Botol 15 ml',
            unit_price: 2252,
            formatted_price: 'Rp 2.252',
            quantity: 1,
            subtotal: 2252,
            formatted_subtotal: 'Rp 2.252',
            warehouse_name: 'Gudang Utama'
          }
        ]
      }
    });
  });

  describe('usePosSales Composable', () => {
    let composable;

    beforeEach(() => {
      composable = usePosSales();
    });

    it('initializes with empty non-mock state and fetches real sales/summary from API', async () => {
      expect(composable.sales.value).toEqual([]);

      await Promise.all([composable.fetchSales(), composable.fetchSummary()]);

      expect(posSalesService.getPosSales).toHaveBeenCalled();
      expect(composable.sales.value.length).toBe(2);
      expect(composable.sales.value[0].buyer_name).toBe('Person 45655962');
      expect(composable.summary.value.totalTransactions).toBe(2);
    });

    it('sets error state when fetchSales fails instead of falling back to mock rows', async () => {
      posSalesService.getPosSales.mockRejectedValueOnce({
        response: { data: { message: 'Koneksi API gagal' } }
      });

      await composable.fetchSales();

      expect(composable.sales.value).toEqual([]);
      expect(composable.tableState.value).toBe('error');
      expect(composable.errorMessage.value).toBe('Koneksi API gagal');
    });

    it('returns error without faking local success when write routes are withheld (405/404)', async () => {
      await composable.fetchSales();
      const countBefore = composable.sales.value.length;

      posSalesService.createPosSale.mockRejectedValueOnce({ response: { status: 405 } });
      const resCreate = await composable.createSale({ pembeli: 'Pasien Baru' }, false);
      expect(resCreate.success).toBe(false);
      expect(resCreate.message).toContain('ditahan');
      expect(composable.sales.value.length).toBe(countBefore);

      posSalesService.cancelPosSale.mockRejectedValueOnce({ response: { status: 404 } });
      const resVoid = await composable.voidSale(1, 'Salah input');
      expect(resVoid.success).toBe(false);
    });

    it('returns failure when CSV export fails without falling back to client-side CSV', async () => {
      posSalesService.exportCsv.mockRejectedValueOnce(new Error('Network error'));

      const res = await composable.exportSalesCsv();
      expect(res.success).toBe(false);
    });
  });

  describe('PosSaleSummaryCards Component', () => {
    it('renders all four statistical summary cards properly', () => {
      const summary = {
        todayTransactions: '42',
        todayUnit: 'Nota',
        todayChange: '+12% vs kemarin',
        todayCashier: 'Shift 1 & 2 Aktif',
        productsSold: '158',
        productsUnit: 'Unit Sediaan',
        productsSubtitle: 'Obat OTC, Vitamin, BMHP',
        totalSalesCurrency: 'Rp',
        totalSalesValue: '4.875.000',
        totalSalesNet: '100% Kas Masuk Bersih',
        totalSalesAverage: 'Rp 116.071/nota',
        cancelledTransactions: '2',
        cancelledUnit: 'Void Kasir',
        cancelledTotal: 'Rp 142.000',
        cancelledNote: 'Stok dikembalikan'
      };

      const wrapper = mount(PosSaleSummaryCards, {
        props: { summary }
      });

      expect(wrapper.text()).toContain('TRANSAKSI HARI INI');
      expect(wrapper.text()).toContain('42');
      expect(wrapper.text()).toContain('PRODUK TERJUAL');
      expect(wrapper.text()).toContain('158');
      expect(wrapper.text()).toContain('TOTAL PENJUALAN');
      expect(wrapper.text()).toContain('4.875.000');
    });
  });

  describe('PosSaleStatusBadge Component', () => {
    it('renders proper status badges', () => {
      const paid = mount(PosSaleStatusBadge, { props: { value: 'Lunas', type: 'status' } });
      expect(paid.classes()).toContain('badge-paid');

      const draft = mount(PosSaleStatusBadge, { props: { value: 'Draft', type: 'status' } });
      expect(draft.classes()).toContain('badge-draft');

      const cancelled = mount(PosSaleStatusBadge, { props: { value: 'Dibatalkan', type: 'status' } });
      expect(cancelled.classes()).toContain('badge-cancelled');
    });
  });

  describe('PosSaleFilters Component', () => {
    it('renders filters component', () => {
      const wrapper = mount(PosSaleFilters, {
        props: {
          filters: {
            transactionNumber: '',
            customerName: '',
            startDate: '',
            endDate: '',
            location: 'Semua Lokasi',
            paymentMethod: 'Semua Metode',
            status: 'Semua Status'
          },
          locations: ['Semua Lokasi'],
          paymentMethods: ['Semua Metode'],
          statuses: ['Semua Status']
        }
      });
      expect(wrapper.exists()).toBe(true);
    });
  });

  describe('PosSaleTable Component (Simplified 4 Columns)', () => {
    it('renders table headers: No., Tanggal, Pembeli, Aksi', () => {
      const items = [
        {
          id: 1,
          sale_date: '2026-09-02',
          formatted_date: '02-09-2026',
          buyer_name: 'Person 45655962'
        },
        {
          id: 2,
          sale_date: '2026-09-15',
          formatted_date: '15-09-2026',
          buyer_name: 'Bpk. Rahmat Hidayat'
        }
      ];

      const wrapper = mount(PosSaleTable, {
        props: {
          items,
          paginationInfo: {
            current_page: 1,
            per_page: 10,
            last_page: 1,
            total: 2,
            from: 1,
            to: 2
          },
          loading: false
        }
      });

      const ths = wrapper.findAll('thead th');
      expect(ths.length).toBe(4);
      expect(wrapper.text()).toContain('No.');
      expect(wrapper.text()).toContain('Tanggal');
      expect(wrapper.text()).toContain('Pembeli');
      expect(wrapper.text()).toContain('Aksi');
      expect(wrapper.text()).toContain('02-09-2026');
      expect(wrapper.text()).toContain('Person 45655962');
      expect(wrapper.text()).toContain('15-09-2026');
      expect(wrapper.text()).toContain('Bpk. Rahmat Hidayat');
    });

    it('emits export event on Ekspor CSV click and retry event on error banner', async () => {
      const wrapper = mount(PosSaleTable, {
        props: {
          items: [],
          paginationInfo: { current_page: 1, per_page: 10, total: 0, last_page: 1 },
          loading: false,
          error: 'Gagal memuat data penjualan bebas'
        }
      });

      await wrapper.find('button.btn-export-csv').trigger('click');
      expect(wrapper.emitted('export')).toBeTruthy();

      expect(wrapper.text()).toContain('Gagal memuat data penjualan bebas');
      await wrapper.find('button.btn-retry-table').trigger('click');
      expect(wrapper.emitted('retry')).toBeTruthy();
    });

    it('renders Detail action button only (read-only) and emits view event', async () => {
      const items = [
        {
          id: 1,
          formatted_date: '02-09-2026',
          buyer_name: 'Person 45655962'
        }
      ];

      const wrapper = mount(PosSaleTable, {
        props: {
          items,
          paginationInfo: { current_page: 1, per_page: 10, total: 1, last_page: 1 },
          loading: false
        }
      });

      expect(wrapper.find('.btn-edit').exists()).toBe(false);
      expect(wrapper.find('.btn-delete').exists()).toBe(false);

      await wrapper.find('.btn-detail').trigger('click');
      expect(wrapper.emitted('view')).toBeTruthy();
    });
  });

  describe('PosSaleFormModal Component (Simplified 2 Fields)', () => {
    it('renders Tanggal and Pembeli fields and emits submit with payload', async () => {
      const customers = [
        { id: 70, name: 'Person 45655962', code: 'EMP070' },
        { id: 12, name: 'Bpk. Rahmat Hidayat', code: 'EMP012' }
      ];

      const wrapper = mount(PosSaleFormModal, {
        props: {
          isOpen: true,
          customers,
          saleToEdit: null,
          isSubmitting: false
        },
        global: {
          stubs: {
            teleport: true
          }
        }
      });

      expect(wrapper.text()).toContain('Tambah Penjualan Bebas');
      expect(wrapper.text()).toContain('Tanggal');
      expect(wrapper.text()).toContain('Pembeli');

      const customerInput = wrapper.find('#input-pos-sale-customer');
      await customerInput.setValue('Person 45655962');
      await wrapper.find('form').trigger('submit.prevent');

      expect(wrapper.emitted('submit')).toBeTruthy();
      expect(wrapper.emitted('submit')[0][0].pembeli).toBe('Person 45655962');
    });
  });

  describe('PosSaleView Full Integration', () => {
    it('mounts view in read-only mode with Mode Baca Saja notice and without unsupported write buttons', async () => {
      const wrapper = mount(PosSaleView);
      await new Promise((r) => setTimeout(r, 20));

      expect(wrapper.text()).toContain('Logistik');
      expect(wrapper.text()).toContain('Penjualan Bebas');
      expect(wrapper.text()).toContain('SIMRS-LOG');
      expect(wrapper.text()).toContain('Mode Baca Saja');
      expect(wrapper.text()).not.toContain('Tambah Penjualan Bebas');
      expect(wrapper.find('.btn-edit').exists()).toBe(false);
      expect(wrapper.find('.btn-delete').exists()).toBe(false);
    });
  });

  describe('PosSaleStockSelect Component', () => {
    it('requires at least 2 characters before searching', async () => {
      const wrapper = mount(PosSaleStockSelect, {
        props: {
          warehouseId: 1,
          warehouseName: 'Gudang Utama',
          modelValue: ''
        },
        global: { stubs: { teleport: true } }
      });

      const input = wrapper.find('input.stock-select-input');
      await input.setValue('a');
      await input.trigger('input');
      expect(wrapper.vm.isOpen).toBe(true);
      expect(wrapper.vm.options.length).toBe(0);
      expect(posSalesService.getWarehouseStocks).not.toHaveBeenCalled();
    });

    it('emits clear and update:modelValue when clear button is clicked', async () => {
      const wrapper = mount(PosSaleStockSelect, {
        props: {
          warehouseId: 1,
          warehouseName: 'Gudang Utama',
          modelValue: '123'
        },
        global: { stubs: { teleport: true } }
      });

      wrapper.vm.selectedStockItem = { stock_id: 123, item_name: 'Amoxan Drop' };
      await wrapper.vm.$nextTick();

      await wrapper.find('.clear-btn').trigger('click');

      expect(wrapper.emitted('clear')).toBeTruthy();
      expect(wrapper.emitted('update:modelValue')[0][0]).toBe('');
    });

    it('queries paginated warehouse stocks when >= 2 characters typed and loads next page via Muat lebih banyak', async () => {
      posSalesService.getWarehouseStocks
        .mockResolvedValueOnce({
          data: [
            {
              id: 87,
              stock_id: 87,
              item_id: 134,
              item_name: 'Amoxicilin syr kering 250 mg / 5ml',
              item_code: 'DRG000001984',
              batch_number: 'FFFF',
              expiry_date: '2026-11-11',
              available_stock: 500,
              selling_price: 1000,
              unit_name: 'Botol 60 ml'
            }
          ],
          meta: { current_page: 1, last_page: 2, per_page: 15, total: 2 }
        })
        .mockResolvedValueOnce({
          data: [
            {
              id: 88,
              stock_id: 88,
              item_id: 135,
              item_name: 'Amoxicilin Kaplet 500 mg',
              item_code: 'DRG000001985',
              batch_number: 'GGGG',
              expiry_date: '2027-01-01',
              available_stock: 100,
              selling_price: 2000,
              unit_name: 'Kaplet'
            }
          ],
          meta: { current_page: 2, last_page: 2, per_page: 15, total: 2 }
        });

      const wrapper = mount(PosSaleStockSelect, {
        props: {
          warehouseId: 1,
          warehouseName: 'Gudang Utama',
          saleDate: '2026-09-02',
          modelValue: ''
        },
        global: { stubs: { teleport: true } }
      });

      const input = wrapper.find('input.stock-select-input');
      await input.setValue('amo');
      await input.trigger('input');

      await new Promise((r) => setTimeout(r, 350));
      await wrapper.vm.$nextTick();

      expect(posSalesService.getWarehouseStocks).toHaveBeenCalledWith(
        expect.objectContaining({
          warehouse_id: 1,
          search: 'amo',
          issue_date: '2026-09-02',
          page: 1,
          per_page: 15
        }),
        expect.anything()
      );
      expect(wrapper.vm.options.length).toBe(1);
      expect(wrapper.text()).toContain('Muat lebih banyak');

      await wrapper.find('.btn-load-more').trigger('click');
      await wrapper.vm.$nextTick();

      expect(posSalesService.getWarehouseStocks).toHaveBeenLastCalledWith(
        expect.objectContaining({
          warehouse_id: 1,
          search: 'amo',
          page: 2,
          per_page: 15
        }),
        expect.anything()
      );
      expect(wrapper.vm.options.length).toBe(2);
      expect(wrapper.text()).toContain('Amoxicilin Kaplet 500 mg');
    });

    it('shows error state and retry button if getWarehouseStocks fails', async () => {
      posSalesService.getWarehouseStocks.mockRejectedValue(new Error('Network error'));

      const wrapper = mount(PosSaleStockSelect, {
        props: {
          warehouseId: 1,
          warehouseName: 'Gudang Utama',
          modelValue: ''
        },
        global: { stubs: { teleport: true } }
      });

      const input = wrapper.find('input.stock-select-input');
      await input.setValue('amo');
      await input.trigger('input');

      await new Promise((r) => setTimeout(r, 350));
      await wrapper.vm.$nextTick();

      expect(wrapper.vm.errorMessage).toBe('Gagal memuat sediaan. Silakan coba lagi.');
      expect(wrapper.find('button.btn-retry').exists()).toBe(true);
    });
  });

  describe('PosSaleDetailView Component', () => {
    it('renders read-only INFO and DETAIL LIST DATA cards without write FORM DETAIL card', async () => {
      const wrapper = mount(PosSaleDetailView, {
        global: {
          stubs: {
            teleport: true,
            RouterLink: { template: '<a><slot /></a>' }
          }
        }
      });

      await new Promise((r) => setTimeout(r, 20));
      expect(wrapper.text()).toContain('Mode Baca Saja');
      expect(wrapper.text()).toContain('INFO');
      expect(wrapper.text()).toContain('Person Test');
      expect(wrapper.text()).toContain('Amoxan Drop');
      expect(wrapper.text()).toContain('Estimasi Total :');
      expect(wrapper.text()).toContain('Print Nota Nonaktif (Estimasi)');
      expect(wrapper.find('.btn-print-nota').attributes('disabled')).toBeDefined();
      expect(wrapper.find('.form-card').exists()).toBe(false);
      expect(wrapper.find('.detail-table .btn-edit').exists()).toBe(false);
      expect(wrapper.find('.detail-table .btn-delete').exists()).toBe(false);
    });

    it('shows error banner and retries loading sale detail when Coba Lagi is clicked', async () => {
      posSalesService.getPosSale
        .mockRejectedValueOnce(new Error('Network error'))
        .mockResolvedValueOnce({
          data: {
            id: 1,
            formatted_date: '31-10-2026',
            buyer_name: 'Person Test',
            items: []
          }
        });

      const wrapper = mount(PosSaleDetailView, {
        global: {
          stubs: {
            teleport: true,
            RouterLink: { template: '<a><slot /></a>' }
          }
        }
      });

      await new Promise((r) => setTimeout(r, 20));
      expect(wrapper.text()).toContain('Coba Lagi');

      await wrapper.find('.detail-error-card button.btn-outline').trigger('click');
      await new Promise((r) => setTimeout(r, 20));
      expect(posSalesService.getPosSale).toHaveBeenCalledTimes(2);
    });
  });
});
