import { describe, it, expect, beforeEach, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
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
    finalizePosSale: vi.fn(),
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
        { id: 70, name: 'Person 45655962', code: 'EMP070', profession: 'Dokter' },
        { id: 12, name: 'Bpk. Rahmat Hidayat', code: 'EMP012', profession: 'Perawat' }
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

    it('keeps the list unchanged when a write fails', async () => {
      await composable.fetchSales();
      const countBefore = composable.sales.value.length;

      posSalesService.createPosSale.mockRejectedValueOnce({ response: { status: 405 } });
      const resCreate = await composable.createSale({ customer_id: 70 });
      expect(resCreate.success).toBe(false);
      expect(resCreate.message).toContain('Gagal membuat draf');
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

  describe('PosSaleTable Component', () => {
    it('renders transaction headers and status', () => {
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
          buyer_name: 'Bpk. Rahmat Hidayat',
          status: 'draft'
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
      expect(ths.length).toBe(5);
      expect(wrapper.text()).toContain('No.');
      expect(wrapper.text()).toContain('Tanggal');
      expect(wrapper.text()).toContain('Pembeli');
      expect(wrapper.text()).toContain('Aksi');
      expect(wrapper.text()).toContain('02-09-2026');
      expect(wrapper.text()).toContain('Person 45655962');
      expect(wrapper.text()).toContain('15-09-2026');
      expect(wrapper.text()).toContain('Bpk. Rahmat Hidayat');
      expect(wrapper.text()).toContain('Draf');
    });

    it('allows export with results and shows only recovery for a load error', async () => {
      const wrapper = mount(PosSaleTable, {
        props: {
          items: [{ id: 1, buyer_name: 'Pembeli Uji' }],
          paginationInfo: { current_page: 1, per_page: 10, total: 1, last_page: 1 },
          loading: false
        }
      });

      await wrapper.find('button.btn-export-csv').trigger('click');
      expect(wrapper.emitted('export')).toBeTruthy();

      await wrapper.setProps({ items: [], error: 'Gagal memuat data penjualan bebas' });
      expect(wrapper.text()).toContain('Gagal memuat data penjualan bebas');
      expect(wrapper.text()).not.toContain('Belum ada transaksi');
      expect(wrapper.find('button.btn-export-csv').element.disabled).toBe(true);
      await wrapper.find('button.btn-retry-table').trigger('click');
      expect(wrapper.emitted('retry')).toBeTruthy();
    });

    it('distinguishes empty history from empty search results', async () => {
      const wrapper = mount(PosSaleTable, {
        props: {
          items: [],
          paginationInfo: { current_page: 1, per_page: 10, total: 0, last_page: 1 }
        }
      });

      expect(wrapper.text()).toContain('Belum ada transaksi Penjualan Bebas');
      expect(wrapper.find('.btn-clear-search').exists()).toBe(false);
      expect(wrapper.find('button.btn-export-csv').element.disabled).toBe(true);

      await wrapper.setProps({ search: 'Pembeli Uji' });
      expect(wrapper.text()).toContain('Pencarian Tidak Ditemukan');
      await wrapper.find('.btn-clear-search').trigger('click');
      expect(wrapper.emitted('reset-filter')).toHaveLength(1);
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
    it('searches employee references, identifies duplicate names and requires an explicit selection', async () => {
      posSalesService.getEmployeesLookup.mockResolvedValueOnce({
        data: [
          { id: 70, name: 'Person Sama', code: 'EMP070', profession: 'Dokter' },
          { id: 12, name: 'Person Sama', code: 'EMP012', profession: 'Perawat' }
        ]
      });
      const wrapper = mount(PosSaleFormModal, {
        props: {
          isOpen: true,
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
      expect(customerInput.element.value).toBe('');
      await customerInput.setValue('Person Sama');
      await wrapper.find('form').trigger('submit.prevent');
      expect(wrapper.emitted('submit')).toBeFalsy();
      await vi.waitFor(() => expect(wrapper.findAll('[role="option"]')).toHaveLength(2));

      expect(posSalesService.getEmployeesLookup).toHaveBeenCalledWith({
        search: 'Person Sama', is_active: 1, per_page: 50
      });
      expect(wrapper.findAll('[role="option"]')[0].text()).toContain('Dokter');
      expect(wrapper.findAll('[role="option"]')[1].text()).toContain('NIP EMP012');
      await customerInput.trigger('keydown', { key: 'ArrowDown' });
      await customerInput.trigger('keydown', { key: 'ArrowDown' });
      await customerInput.trigger('keydown', { key: 'Enter' });
      await wrapper.find('form').trigger('submit');

      expect(wrapper.emitted('submit')[0][0]).toEqual(expect.objectContaining({ customer_id: 12 }));
      expect(wrapper.emitted('submit')[0][0]).not.toHaveProperty('customer_name');
      await customerInput.setValue('Person Sama diubah');
      await wrapper.find('form').trigger('submit');
      expect(wrapper.emitted('submit')).toHaveLength(1);
      wrapper.unmount();
    });
  });

  describe('PosSaleView Full Integration', () => {
    it('creates a draft and opens its detail page', async () => {
      posSalesService.createPosSale.mockResolvedValueOnce({ data: { id: 12, status: 'draft' } });
      const wrapper = mount(PosSaleView, { global: { stubs: { teleport: true } } });
      await flushPromises();

      expect(wrapper.text()).toContain('Logistik');
      expect(wrapper.text()).toContain('Penjualan Bebas');
      await wrapper.get('.btn-add-sale').trigger('click');
      await wrapper.get('#input-pos-sale-date').setValue('2026-12-09');
      await wrapper.get('#input-pos-sale-customer').setValue('Person');
      await vi.waitFor(() => expect(wrapper.find('[role="option"]').exists()).toBe(true));
      await wrapper.get('[role="option"]').trigger('click');
      await wrapper.get('form').trigger('submit');
      await flushPromises();

      expect(posSalesService.createPosSale).toHaveBeenCalledWith({
        transaction_date: '2026-12-09',
        customer_id: 70
      });
      expect(mockPush).toHaveBeenCalledWith({ name: 'logistics.pos.detail', params: { id: 12 } });
    });

    it('keeps the applied search when paging, retrying or exporting the list', async () => {
      posSalesService.getPosSales.mockImplementation(async ({ page, per_page }) => ({
        data: [{ id: page, buyer_name: 'Pembeli Uji' }],
        meta: { current_page: page, per_page, total: 20, last_page: 2 }
      }));
      posSalesService.exportCsv.mockRejectedValueOnce(new Error('Ekspor gagal'));
      const wrapper = mount(PosSaleView);
      await flushPromises();

      await wrapper.find('#table-search-input').setValue('Pembeli Uji');
      await vi.waitFor(() => expect(posSalesService.getPosSales).toHaveBeenLastCalledWith({
        page: 1, per_page: 10, search: 'Pembeli Uji'
      }));
      expect(posSalesService.getPosSales).toHaveBeenCalledTimes(2);

      posSalesService.getPosSales.mockRejectedValueOnce(new Error('Koneksi API gagal'));
      wrapper.getComponent(PosSaleTable).vm.$emit('page-change', 2);
      await flushPromises();
      await wrapper.find('.btn-retry-table').trigger('click');
      await flushPromises();
      expect(posSalesService.getPosSales).toHaveBeenLastCalledWith({
        page: 2, per_page: 10, search: 'Pembeli Uji'
      });

      await wrapper.find('.btn-export-csv').trigger('click');
      expect(posSalesService.exportCsv).toHaveBeenCalledWith({ search: 'Pembeli Uji' });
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
      expect(wrapper.text()).toContain('Estimasi Total');
      expect(wrapper.text()).toContain('Cetak Nota (Estimasi)');
      expect(wrapper.find('.btn-print-nota').attributes('disabled')).toBeDefined();
      expect(wrapper.find('.form-card').exists()).toBe(false);
      expect(wrapper.find('.detail-table .btn-edit').exists()).toBe(false);
      expect(wrapper.find('.detail-table .btn-delete').exists()).toBe(false);
    });

    it('finalizes a draft with payment and cancels the completed sale with a reason', async () => {
      const draft = {
        id: 1,
        buyer_name: 'Pembeli Uji',
        sale_date: '2026-12-09',
        status: 'draft',
        customer_id: 70,
        price_is_estimated: false,
        items: [{ id: 7, medicine_name: 'Vitamin Uji', quantity: 2, unit_price: 500, subtotal: 1000 }]
      };
      const completed = { ...draft, status: 'completed', payment_method: 'tunai' };
      posSalesService.getPosSale.mockResolvedValueOnce({ data: draft });
      posSalesService.finalizePosSale.mockResolvedValueOnce({ data: completed });
      posSalesService.cancelPosSale.mockResolvedValueOnce({
        data: { ...completed, status: 'cancelled', cancel_reason: 'Barang dikembalikan' }
      });
      const wrapper = mount(PosSaleDetailView, {
        global: { stubs: { teleport: true, RouterLink: { template: '<a><slot /></a>' } } }
      });
      await flushPromises();

      expect(wrapper.find('.form-card').exists()).toBe(true);
      await wrapper.findAll('button').find(button => button.text() === 'Selesaikan Penjualan').trigger('click');
      await wrapper.get('#pos-payment-method').setValue('tunai');
      await wrapper.get('#pos-paid-amount').setValue('1500');
      expect(wrapper.text()).toContain('Kembalian:');
      await wrapper.get('#pos-sale-action-form').trigger('submit');
      await flushPromises();
      expect(posSalesService.finalizePosSale).toHaveBeenCalledWith(1, {
        payment_method: 'tunai',
        paid_amount: 1500
      });
      expect(wrapper.find('.form-card').exists()).toBe(false);
      expect(wrapper.get('.btn-print-nota').element.disabled).toBe(false);

      await wrapper.findAll('button').find(button => button.text() === 'Batalkan Penjualan').trigger('click');
      await wrapper.get('#pos-cancel-reason').setValue('Barang dikembalikan');
      await wrapper.get('#pos-sale-action-form').trigger('submit');
      await flushPromises();
      expect(posSalesService.cancelPosSale).toHaveBeenCalledWith(1, 'Barang dikembalikan');
      expect(wrapper.text()).toContain('Barang dikembalikan');
      expect(wrapper.get('.btn-print-nota').element.disabled).toBe(true);
    });

    it('rejects zero-price lot items, validates cash tender minimum, and renders all items in print nota even when table is filtered', async () => {
      const multiItemSale = {
        id: 2,
        transaction_number: 'POS-202612-0002',
        buyer_name: 'Pembeli Nota',
        sale_date: '2026-12-09',
        status: 'draft',
        customer_id: 70,
        price_is_estimated: false,
        total_amount: 3500,
        items: [
          { id: 1, medicine_name: 'Paracetamol Uji', unit: 'Tablet', quantity: 2, unit_price: 1000, subtotal: 2000, warehouse_name: 'Gudang A' },
          { id: 2, medicine_name: 'Amoxicillin Uji', unit: 'Kapsul', quantity: 1, unit_price: 1500, subtotal: 1500, warehouse_name: 'Gudang A' }
        ]
      };
      posSalesService.getPosSale.mockResolvedValueOnce({ data: multiItemSale });
      posSalesService.finalizePosSale.mockResolvedValueOnce({
        data: { ...multiItemSale, status: 'completed', payment_method: 'tunai', paid_amount: 4000, change_amount: 500 }
      });
      const wrapper = mount(PosSaleDetailView, {
        global: { stubs: { teleport: true, RouterLink: { template: '<a><slot /></a>' } } }
      });
      await flushPromises();

      // Draft transaction must NOT render official print nota DOM (even via browser File > Print)
      expect(wrapper.find('.print-only-nota').exists()).toBe(false);
      expect(wrapper.find('.print-only-blocked').exists()).toBe(true);

      // Zero-price lot keeps form submit disabled & displays warning
      wrapper.getComponent(PosSaleStockSelect).vm.$emit('select', { stock_id: 99, available_stock: 10, selling_price: 0 });
      await wrapper.vm.$nextTick();
      expect(wrapper.text()).toContain('Harga jual sediaan Rp 0.');
      expect(wrapper.get('button.btn-save-blue').element.disabled).toBe(true);

      // Underpaying cash keeps finalize button disabled
      await wrapper.findAll('button').find(button => button.text() === 'Selesaikan Penjualan').trigger('click');
      await wrapper.get('#pos-payment-method').setValue('tunai');
      await wrapper.get('#pos-paid-amount').setValue('2000');
      expect(wrapper.text()).toContain('Nominal bayar kurang dari total tagihan.');
      expect(wrapper.get('button[form="pos-sale-action-form"]').element.disabled).toBe(true);

      // Completing payment renders full official nota DOM and keeps ALL items regardless of filter
      await wrapper.get('#pos-paid-amount').setValue('4000');
      await wrapper.get('#pos-sale-action-form').trigger('submit');
      await flushPromises();

      // Filtering the on-screen detail table to only "Paracetamol" must STILL keep BOTH items in the print nota DOM
      await wrapper.get('#detail-search-input').setValue('Paracetamol');
      await wrapper.vm.$nextTick();
      expect(wrapper.findAll('.table-card tbody tr.detail-row')).toHaveLength(1);
      const printRows = wrapper.findAll('.print-only-nota tbody tr');
      expect(printRows).toHaveLength(2);
      expect(wrapper.get('.print-only-nota').text()).toContain('Amoxicillin Uji');
      expect(wrapper.get('.print-only-nota').text()).toContain('Paracetamol Uji');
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
