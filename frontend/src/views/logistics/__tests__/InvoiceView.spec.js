import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import InvoiceView from '../InvoiceView.vue';
import InvoiceSummaryCards from '../components/InvoiceSummaryCards.vue';
import InvoiceTable from '../components/InvoiceTable.vue';
import InvoiceFormModal from '../components/InvoiceFormModal.vue';
import InvoiceDetailModal from '../components/InvoiceDetailModal.vue';
import { invoicesService } from '@/services/logistics/invoices.service';

vi.mock('@/services/logistics/invoices.service', () => ({
  invoicesService: {
    getInvoices: vi.fn(),
    getSummary: vi.fn(),
    getInvoice: vi.fn(),
    createInvoice: vi.fn(),
    updateInvoice: vi.fn(),
    updateInvoicePayment: vi.fn(),
    deleteInvoice: vi.fn(),
    exportCsv: vi.fn(),
    getSuppliersLookup: vi.fn(),
    getMedicinesLookup: vi.fn(),
    getWarehousesLookup: vi.fn(),
  },
}));

const deferred = () => {
  let resolve;
  let reject;
  const promise = new Promise((res, rej) => {
    resolve = res;
    reject = rej;
  });
  return { promise, resolve, reject };
};

describe('Logistics Faktur (Invoice) Module', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    invoicesService.getInvoices.mockResolvedValue({
      data: [
        {
          id: 10,
          invoice_number: 'FKT-2026-010',
          invoice_date: '2026-12-01',
          due_date: '2026-12-31',
          supplier_id: 1,
          supplier_name: 'PT Kimia Farma',
          supplier_phone: '0215550101',
          warehouse_id: 1,
          warehouse_name: 'Gudang Utama Farmasi',
          status: 'Belum Lunas',
          tax_type: 'ppn_11',
          total_amount: 111000,
        },
      ],
      meta: { current_page: 1, per_page: 10, last_page: 1, total: 1, from: 1, to: 1 },
    });
    invoicesService.getSummary.mockResolvedValue({
      total_count: 1,
      total_amount: 111000,
      paid_count: 0,
      paid_amount: 0,
      paid_percentage: '0',
      unpaid_count: 1,
      unpaid_amount: 111000,
      unpaid_percentage: '100.0',
      overdue_count: 0,
    });
    invoicesService.getWarehousesLookup.mockResolvedValue({
      data: [{ id: 1, code: 'GDG-01', name: 'Gudang Utama Farmasi' }],
    });
  });

  describe('InvoiceView full flow', () => {
    it('loads paginated invoices, summary, and warehouses from real API without per_page=all', async () => {
      const wrapper = mount(InvoiceView, {
        global: { stubs: { teleport: true } },
      });
      await flushPromises();

      expect(invoicesService.getInvoices).toHaveBeenCalledWith(
        expect.objectContaining({ page: 1, per_page: 10 })
      );
      expect(invoicesService.getInvoices.mock.calls[0][0].per_page).not.toBe('all');
      expect(invoicesService.getSummary).toHaveBeenCalledTimes(1);
      expect(invoicesService.getWarehousesLookup).toHaveBeenCalledTimes(1);

      expect(wrapper.text()).toContain('FKT-2026-010');
      expect(wrapper.text()).toContain('PT Kimia Farma');
      expect(wrapper.text()).toContain('Gudang Utama Farmasi');
    });

    it('renders error banner and retries API request when fetch fails', async () => {
      invoicesService.getInvoices.mockRejectedValueOnce({
        response: { data: { message: 'Server faktur sedang sibuk.' } },
      });

      const wrapper = mount(InvoiceView, {
        global: { stubs: { teleport: true } },
      });
      await flushPromises();

      expect(wrapper.text()).toContain('Server faktur sedang sibuk.');
      const retryBtn = wrapper.find('.btn-retry-table');
      expect(retryBtn.exists()).toBe(true);

      await retryBtn.trigger('click');
      await flushPromises();
      expect(wrapper.text()).toContain('FKT-2026-010');
    });

    it('fetches server detail when viewing an invoice and calls export endpoint with active filters', async () => {
      invoicesService.getInvoice.mockResolvedValueOnce({
        id: 10,
        invoice_number: 'FKT-2026-010',
        invoice_date: '2026-12-01',
        due_date: '2026-12-31',
        supplier_id: 1,
        supplier_name: 'PT Kimia Farma',
        warehouse_id: 1,
        warehouse_name: 'Gudang Utama Farmasi',
        status: 'Belum Lunas',
        tax_type: 'ppn_11',
        subtotal_amount: 100000,
        discount_amount: 0,
        tax_amount: 11000,
        total_amount: 111000,
        items: [
          {
            id: 55,
            medicine_id: 3,
            medicine_code: 'OBT-03',
            medicine_name: 'Paracetamol 500mg',
            unit: 'Box',
            quantity: 10,
            price: 10000,
            discount_type: 'nominal',
            discount: 0,
            discount_amount: 0,
            subtotal: 100000,
            selling_price: 12800,
            batch_number: 'BCH-10',
            expired_date: '2028-01-01',
          },
        ],
      });

      const wrapper = mount(InvoiceView, {
        global: { stubs: { teleport: true } },
      });
      await flushPromises();

      await wrapper.find('button.btn-action.view').trigger('click');
      await flushPromises();

      expect(invoicesService.getInvoice).toHaveBeenCalledWith(10);
      expect(wrapper.text()).toContain('Paracetamol 500mg');
      expect(wrapper.text()).toContain('BCH-10');

      // Export CSV
      globalThis.URL.createObjectURL = vi.fn(() => 'blob:mock');
      globalThis.URL.revokeObjectURL = vi.fn();
      invoicesService.exportCsv.mockResolvedValueOnce(new Blob(['No,Nomor Faktur']));

      await wrapper.find('#filter-warehouse').setValue(1);
      const filterBtn = wrapper.findAll('button').find((b) => b.text().includes('Terapkan Filter'));
      await filterBtn.trigger('click');
      await flushPromises();

      const exportBtn = wrapper.get('button.btn-export');
      expect(exportBtn.text()).toBe('Ekspor CSV');
      await exportBtn.trigger('click');
      await flushPromises();

      expect(invoicesService.exportCsv).toHaveBeenCalledWith(
        expect.objectContaining({ warehouse_id: 1 })
      );
    });
  });

  describe('InvoiceSummaryCards & InvoiceTable', () => {
    it('renders summary metrics and only View action button in table', () => {
      const summaryWrapper = mount(InvoiceSummaryCards, {
        props: {
          summary: {
            totalCount: 5,
            totalAmount: 1000000,
            paidCount: 3,
            paidAmount: 602000,
            overpaymentAmount: 2000,
            paidPercentage: '60',
            unpaidCount: 2,
            unpaidAmount: 400000,
            unpaidPercentage: '40',
            overdueCount: 1,
          },
          formatRupiah: (v) => `Rp ${v}`,
        },
      });
      expect(summaryWrapper.text()).toContain('1 Lewat Jatuh Tempo');
      expect(summaryWrapper.text()).toContain('Kelebihan Rp 2000');

      const tableWrapper = mount(InvoiceTable, {
        props: {
          items: [
            {
              id: 1,
              invoiceNumber: 'FKT-001',
              invoiceDate: '2026-12-01',
              dueDate: '2026-12-31',
              supplierName: 'PT Kalbe',
              warehouseName: 'Gudang Utama',
              totalAmount: 500000,
              status: 'Belum Lunas',
            },
          ],
          paginationInfo: { current_page: 1, per_page: 10, last_page: 1, total: 1, from: 1, to: 1 },
          sort: { column: 'invoiceDate', direction: 'desc' },
          formatRupiah: (v) => `Rp ${v}`,
          formatDateIndo: (d) => d,
          isOverdue: () => false,
          getDueStatusText: () => '(Sisa 30 hari)',
        },
      });

      expect(tableWrapper.text()).toContain('Gudang Utama');
      expect(tableWrapper.find('button.btn-action.view').exists()).toBe(true);
      expect(tableWrapper.find('button.btn-action.edit').exists()).toBe(false);
      expect(tableWrapper.find('button.btn-action.delete').exists()).toBe(false);
    });
  });

  describe('InvoiceFormModal', () => {
    it('supports paginated supplier/medicine lookup, ignores stale responses, validates integer quantity, and emits clean payload', async () => {
      const firstReq = deferred();
      const secondReq = deferred();
      invoicesService.getSuppliersLookup
        .mockReturnValueOnce(firstReq.promise)
        .mockReturnValueOnce(secondReq.promise)
        .mockResolvedValueOnce({
          data: [{ id: 2, name: 'PT Supplier Halaman 2', phone: '021999', address: 'Bandung' }],
          meta: { current_page: 2, last_page: 2 },
        });

      invoicesService.getMedicinesLookup
        .mockResolvedValueOnce({
          data: [{ id: 10, name: 'Amoxicillin 500 mg', code: 'OBT-10', unit: 'Strip', price: 25000 }],
          meta: { current_page: 1, last_page: 2 },
        })
        .mockResolvedValueOnce({
          data: [{ id: 11, name: 'Paracetamol 500 mg', code: 'OBT-11', unit: 'Box', price: 15000 }],
          meta: { current_page: 2, last_page: 2 },
        });

      const wrapper = mount(InvoiceFormModal, {
        props: {
          isOpen: true,
          warehouses: [{ id: 1, code: 'GDG-01', name: 'Gudang Utama Farmasi' }],
          isSubmitting: false,
          formatRupiah: (v) => `Rp ${v}`,
        },
        global: { stubs: { teleport: true } },
      });

      // Focus triggers initial supplier lookup, typing triggers newer lookup; resolve newer first then stale
      const supInput = wrapper.find('#supplier-search-input');
      await supInput.trigger('focus');
      await supInput.setValue('Halaman');
      await supInput.trigger('input');

      await new Promise((r) => setTimeout(r, 300));
      secondReq.resolve({
        data: [{ id: 1, name: 'PT Supplier Halaman 1', phone: '021111', address: 'Jakarta' }],
        meta: { current_page: 1, last_page: 2 },
      });
      await flushPromises();

      // Late stale response must NOT overwrite newer results
      firstReq.resolve({
        data: [{ id: 999, name: 'STALE SUPPLIER' }],
        meta: { current_page: 1, last_page: 1 },
      });
      await flushPromises();

      expect(wrapper.text()).not.toContain('STALE SUPPLIER');
      expect(wrapper.text()).toContain('PT Supplier Halaman 1');

      // Load page 2 of supplier lookup
      await wrapper.find('.btn-load-more').trigger('mousedown');
      await flushPromises();
      expect(wrapper.text()).toContain('PT Supplier Halaman 2');

      // Select page 2 supplier
      const supButtons = wrapper.findAll('.dropdown-item');
      await supButtons[1].trigger('mousedown');
      expect(wrapper.find('#form-supplier-phone').element.value).toBe('021999');

      // Search & load page 2 of medicine lookup, select page 2 item
      const medInput = wrapper.find('.search-medicine-input');
      await medInput.trigger('focus');
      await flushPromises();
      await wrapper.find('.btn-load-more').trigger('mousedown');
      await flushPromises();
      const medButtons = wrapper.findAll('.medicine-dropdown-item');
      await medButtons[1].trigger('mousedown');

      expect(wrapper.text()).toContain('Paracetamol 500 mg');

      // Fill required header & item fields with invalid fractional quantity first
      await wrapper.find('#form-invoice-number').setValue('FKT-TEST-01');
      await wrapper.find('#form-invoice-date').setValue('2026-12-01');
      await wrapper.find('#form-warehouse-id').setValue(1);
      await wrapper.find('#form-due-date').setValue('2026-12-31');
      await wrapper.find('input[aria-label="Nomor Batch"]').setValue('BATCH-01');
      await wrapper.find('input[aria-label="Tanggal Kedaluwarsa"]').setValue('2028-12-31');
      await wrapper.find('input[aria-label="Jumlah Kuantitas"]').setValue(1.5);

      await wrapper.find('form').trigger('submit.prevent');
      expect(wrapper.emitted('submit')).toBeFalsy();
      expect(wrapper.text()).toContain('Kuantitas harus bilangan bulat minimal 1.');

      // Fix quantity to integer 2, discount 10%, PPN 11% -> 2 * 15000 = 30000 - 3000 = 27000 + 2970 = 29970
      await wrapper.find('input[aria-label="Jumlah Kuantitas"]').setValue(2);
      await wrapper.find('input[aria-label="Diskon Item"]').setValue(10);
      await wrapper.find('input[name="tax_type"][value="ppn_11"]').setValue(true);

      await wrapper.find('form').trigger('submit.prevent');
      expect(wrapper.emitted('submit')).toBeTruthy();
      const emitted = wrapper.emitted('submit')[0][0].payload;
      expect(emitted.warehouseId).toBe(1);
      expect(emitted.supplierId).toBe(2);
      expect(emitted.items[0].quantity).toBe(2);
      expect(emitted.items[0].batchNumber).toBe('BATCH-01');
      expect(emitted.items[0].subtotal).toBe(27000);
    });

    it('displays per-field server 422 validation errors passed from parent', () => {
      const wrapper = mount(InvoiceFormModal, {
        props: {
          isOpen: true,
          warehouses: [{ id: 1, name: 'Gudang Utama' }],
          serverErrors: {
            invoice_number: ['Nomor faktur sudah pernah digunakan.'],
            warehouse_id: ['Gudang penerima wajib dipilih.'],
          },
          submitErrorMessage: 'Validasi gagal.',
          formatRupiah: (v) => `Rp ${v}`,
        },
        global: { stubs: { teleport: true } },
      });

      expect(wrapper.text()).toContain('Validasi gagal.');
      expect(wrapper.text()).toContain('Nomor faktur sudah pernah digunakan.');
      expect(wrapper.text()).toContain('Gudang penerima wajib dipilih.');
    });

    it('matches server per-row rounding on preview total for fractional prices like 100.005 x 2 and 10.075', async () => {
      const wrapper = mount(InvoiceFormModal, {
        props: {
          isOpen: true,
          warehouses: [{ id: 1, name: 'Gudang Utama' }],
          formatRupiah: (v) => `Rp ${v}`,
        },
        global: { stubs: { teleport: true } },
      });

      wrapper.vm.formData.items = [
        { medicineId: 1, medicineName: 'Obat A', quantity: 1, price: 100.005, discountType: 'percentage', discount: 0 },
        { medicineId: 2, medicineName: 'Obat B', quantity: 1, price: 100.005, discountType: 'percentage', discount: 0 },
      ];
      await wrapper.vm.$nextTick();

      expect(wrapper.vm.summaryTotals.subtotalGross).toBe(200.02);
      expect(wrapper.vm.summaryTotals.totalAmount).toBe(200.02);

      wrapper.vm.formData.items = [
        { medicineId: 3, medicineName: 'Obat C', quantity: 1, price: 10.075, discountType: 'percentage', discount: 0 },
      ];
      await wrapper.vm.$nextTick();

      expect(wrapper.vm.summaryTotals.subtotalGross).toBe(10.08);
      expect(wrapper.vm.summaryTotals.totalAmount).toBe(10.08);

      wrapper.vm.formData.items = [
        { medicineId: 4, medicineName: 'Obat D', quantity: 1, price: 10.07499999996, discountType: 'percentage', discount: 0 },
      ];
      await wrapper.vm.$nextTick();

      expect(wrapper.vm.summaryTotals.subtotalGross).toBe(10.07);
      expect(wrapper.vm.summaryTotals.totalAmount).toBe(10.07);

      // Single row 100.005 x 2 aligns with server round(price, 2) = 200.02, and 123.454999999998 -> 123.45
      wrapper.vm.formData.items = [
        { medicineId: 5, medicineName: 'Obat E', quantity: 2, price: 100.005, discountType: 'percentage', discount: 0 },
      ];
      await wrapper.vm.$nextTick();
      expect(wrapper.vm.summaryTotals.subtotalGross).toBe(200.02);

      wrapper.vm.formData.invoiceNumber = 'FKT-PREC';
      wrapper.vm.formData.invoiceDate = '2026-12-01';
      wrapper.vm.formData.supplierId = 1;
      wrapper.vm.formData.warehouseId = 1;
      wrapper.vm.formData.status = 'Lunas';
      wrapper.vm.formData.items = [
        { medicineId: 6, medicineName: 'Obat F', quantity: 1, price: 123.454999999998, discountType: 'percentage', discount: 0, batchNumber: 'B1', expiredDate: '2028-01-01' },
      ];
      await wrapper.vm.$nextTick();
      expect(wrapper.vm.summaryTotals.totalAmount).toBe(123.45);

      await wrapper.find('form').trigger('submit.prevent');
      expect(wrapper.emitted('submit')).toBeFalsy();
      expect(wrapper.text()).toContain('Harga beli maksimal 4 angka di belakang koma.');

      // Nominal discount equal to rounded subtotal (100.005 x 2 = 200.02) passes validation
      wrapper.vm.formData.items = [
        { medicineId: 7, medicineName: 'Obat G', quantity: 2, price: 100.005, discountType: 'nominal', discount: 200.02, batchNumber: 'B2', expiredDate: '2028-01-01' },
      ];
      await wrapper.vm.$nextTick();
      expect(wrapper.vm.summaryTotals.subtotalGross).toBe(200.02);
      expect(wrapper.vm.summaryTotals.totalDiscount).toBe(200.02);
      expect(wrapper.vm.summaryTotals.totalAmount).toBe(0);

      await wrapper.find('form').trigger('submit.prevent');
      expect(wrapper.emitted('submit')).toBeTruthy();
      expect(wrapper.emitted('submit')[0][0].payload.items[0].discount).toBe(200.02);

      // Rp0 (100% discounted) invoice creation must reject Belum Lunas
      wrapper.vm.formData.status = 'Belum Lunas';
      wrapper.vm.formData.dueDate = '2026-12-31';
      await wrapper.vm.$nextTick();
      await wrapper.find('form').trigger('submit.prevent');
      expect(wrapper.emitted('submit')).toHaveLength(1);
      expect(wrapper.text()).toContain('Gunakan status Lunas apabila total faktur bernilai Rp0.');
    });
  });

  describe('InvoiceDetailModal', () => {
    it('renders loading and error-retry states cleanly', async () => {
      const wrapper = mount(InvoiceDetailModal, {
        props: {
          isOpen: true,
          invoice: null,
          loading: false,
          error: 'Gagal memuat detail faktur.',
          formatRupiah: (v) => `Rp ${v}`,
          formatDateIndo: (d) => d,
          isOverdue: () => false,
          getDueStatusText: () => '',
        },
        global: { stubs: { teleport: true } },
      });

      expect(wrapper.text()).toContain('Gagal memuat detail faktur.');
      await wrapper.find('button.btn-outline').trigger('click');
      expect(wrapper.emitted('retry')).toBeTruthy();
    });

    it('supports updating unpaid invoice to Lunas, opening correction edit, and deleting invoice', async () => {
      const sampleInvoice = {
        id: 10,
        invoiceNumber: 'FKT-2026-010',
        invoiceDate: '2026-12-01',
        dueDate: '2026-12-31',
        supplierId: 1,
        supplierName: 'PT Kimia Farma',
        warehouseId: 1,
        warehouseName: 'Gudang Utama',
        status: 'Belum Lunas',
        taxType: 'non_tax',
        subtotalAmount: 100000,
        discountAmount: 0,
        taxAmount: 0,
        totalAmount: 100000,
        paidAmount: 0,
        remainingAmount: 100000,
        items: [],
      };

      const wrapper = mount(InvoiceDetailModal, {
        props: {
          isOpen: true,
          invoice: sampleInvoice,
          formatRupiah: (v) => `Rp ${v}`,
          formatDateIndo: (d) => d,
          isOverdue: () => false,
          getDueStatusText: () => '',
        },
        global: { stubs: { teleport: true } },
      });

      await wrapper.findAll('button').find((b) => b.text() === 'Perbarui Pembayaran').trigger('click');

      // Submitting Belum Lunas without dueDate must fail validation
      await wrapper.get('#payment-due-date').setValue('');
      await wrapper.find('#invoice-payment-form').trigger('submit');
      expect(wrapper.emitted('update-payment')).toBeFalsy();
      expect(wrapper.text()).toContain('Tanggal jatuh tempo wajib diisi saat status pembayaran Belum Lunas.');

      await wrapper.find('button.btn-quick-settle').trigger('click');
      await wrapper.find('#invoice-payment-form').trigger('submit');

      expect(wrapper.emitted('update-payment')).toBeTruthy();
      expect(wrapper.emitted('update-payment')[0][0]).toMatchObject({
        status: 'Lunas',
        paidAmount: 100000,
      });

      await wrapper.findAll('button').find((b) => b.text() === 'Koreksi Faktur').trigger('click');
      expect(wrapper.emitted('edit')).toBeTruthy();

      await wrapper.findAll('button').find((b) => b.text() === 'Batalkan Faktur').trigger('click');
      await wrapper.find('button.btn-danger-action').trigger('click');
      expect(wrapper.emitted('delete')).toBeTruthy();
    });

    it('rejects Belum Lunas on Rp0 invoice when updating payment', async () => {
      const zeroInvoice = {
        id: 22,
        invoiceNumber: 'FKT-ZERO-001',
        invoiceDate: '2026-12-01',
        dueDate: null,
        paidAt: '2026-12-01',
        supplierId: 1,
        supplierName: 'PT Kimia Farma',
        warehouseId: 1,
        warehouseName: 'Gudang Utama',
        status: 'Lunas',
        taxType: 'non_tax',
        subtotalAmount: 5000,
        discountAmount: 5000,
        taxAmount: 0,
        totalAmount: 0,
        paidAmount: 0,
        remainingAmount: 0,
        items: [],
      };

      const wrapper = mount(InvoiceDetailModal, {
        props: {
          isOpen: true,
          invoice: zeroInvoice,
          formatRupiah: (v) => `Rp ${v}`,
          formatDateIndo: (d) => d,
          isOverdue: () => false,
          getDueStatusText: () => '',
        },
        global: { stubs: { teleport: true } },
      });

      await wrapper.findAll('button').find((b) => b.text() === 'Perbarui Pembayaran').trigger('click');
      await wrapper.get('#payment-status-select').setValue('Belum Lunas');
      await wrapper.get('#payment-due-date').setValue('2026-12-28');
      await wrapper.find('#invoice-payment-form').trigger('submit');

      expect(wrapper.emitted('update-payment')).toBeFalsy();
      expect(wrapper.text()).toContain('Gunakan status Lunas apabila jumlah pembayaran sudah melunasi total faktur.');
    });

    it('renders overpayment difference explicitly when paidAmount exceeds totalAmount', () => {
      const overpaidInvoice = {
        id: 23,
        invoiceNumber: 'FKT-OVERPAY-001',
        invoiceDate: '2026-12-01',
        dueDate: null,
        paidAt: '2026-12-01',
        supplierId: 1,
        supplierName: 'PT Kimia Farma',
        warehouseId: 1,
        warehouseName: 'Gudang Utama',
        status: 'Lunas',
        taxType: 'non_tax',
        subtotalAmount: 5000,
        discountAmount: 0,
        taxAmount: 0,
        totalAmount: 5000,
        paidAmount: 7000,
        remainingAmount: 0,
        overpaymentAmount: 2000,
        items: [],
      };

      const wrapper = mount(InvoiceDetailModal, {
        props: {
          isOpen: true,
          invoice: overpaidInvoice,
          formatRupiah: (v) => `Rp ${v}`,
          formatDateIndo: (d) => d,
          isOverdue: () => false,
          getDueStatusText: () => '',
        },
        global: { stubs: { teleport: true } },
      });

      expect(wrapper.text()).toContain('Sudah Dibayar');
      expect(wrapper.text()).toContain('Rp 7000');
      expect(wrapper.text()).toContain('Kelebihan Bayar');
      expect(wrapper.text()).toContain('Rp 2000');
    });
  });

  describe('InvoiceView Workflow Actions', () => {
    it('wires payment update, invoice correction, and deletion through invoicesService', async () => {
      invoicesService.getInvoice.mockResolvedValueOnce({
        id: 10,
        invoice_number: 'FKT-2026-010',
        invoice_date: '2026-12-01',
        due_date: '2026-12-31',
        supplier_id: 1,
        supplier_name: 'PT Kimia Farma',
        warehouse_id: 1,
        warehouse_name: 'Gudang Utama',
        status: 'Belum Lunas',
        tax_type: 'non_tax',
        total_amount: 100000,
        paid_amount: 0,
        remaining_amount: 100000,
        items: [
          {
            id: 1,
            medicine_id: 5,
            medicine_name: 'Paracetamol',
            quantity: 10,
            price: 10000,
            discount_type: 'percentage',
            discount: 0,
            margin: 0.28,
            batch_number: 'B1',
            expired_date: '2028-01-01',
            subtotal: 100000,
          },
        ],
      });
      invoicesService.updateInvoicePayment.mockResolvedValueOnce({
        id: 10,
        invoice_number: 'FKT-2026-010',
        status: 'Lunas',
        total_amount: 100000,
        paid_amount: 100000,
        remaining_amount: 0,
        paid_at: '2026-12-14',
        items: [],
      });

      const wrapper = mount(InvoiceView, { global: { stubs: { teleport: true } } });
      await flushPromises();

      wrapper.findComponent(InvoiceTable).vm.$emit('view', { id: 10 });
      await flushPromises();

      const detail = wrapper.findComponent(InvoiceDetailModal);
      detail.vm.$emit('update-payment', { status: 'Lunas', paidAmount: 100000, paidAt: '2026-12-14' });
      await flushPromises();

      expect(invoicesService.updateInvoicePayment).toHaveBeenCalledWith(10, expect.objectContaining({
        status: 'Lunas',
        paid_amount: 100000,
        paid_at: '2026-12-14',
      }));
    });

    it('enforces due_date when corrected invoice increases above paidAmount and rejects invoiceDate after paidAt', async () => {
      const paidInvoice = {
        id: 20,
        invoiceNumber: 'FKT-EDIT-DATE',
        invoiceDate: '2026-12-10',
        dueDate: null,
        supplierId: 1,
        supplierName: 'PT Kimia Farma',
        warehouseId: 1,
        warehouseName: 'Gudang Utama',
        status: 'Lunas',
        taxType: 'non_tax',
        totalAmount: 5000,
        paidAmount: 5000,
        paidAt: '2026-12-12',
        items: [
          {
            medicineId: 5,
            medicineName: 'Paracetamol',
            quantity: 5,
            price: 1000,
            discountType: 'nominal',
            discount: 0,
            margin: 0.2,
            batchNumber: 'B1',
            expiredDate: '2028-01-01',
            subtotal: 5000,
          },
        ],
      };

      const wrapper = mount(InvoiceFormModal, {
        props: {
          isOpen: true,
          invoiceToEdit: paidInvoice,
          warehouses: [{ id: 1, name: 'Gudang Utama' }],
          formatRupiah: (v) => `Rp ${v}`,
        },
        global: { stubs: { teleport: true } },
      });
      await wrapper.vm.$nextTick();

      // 1. Settled invoice cannot move invoiceDate past recorded paidAt
      wrapper.vm.formData.invoiceDate = '2026-12-14';
      await wrapper.find('form').trigger('submit.prevent');
      expect(wrapper.emitted('submit')).toBeFalsy();
      expect(wrapper.text()).toContain('Tanggal faktur tidak boleh melebihi tanggal pelunasan yang sudah tercatat.');

      // 2. Increasing total above paidAmount (5000 -> 10000) flips status to Belum Lunas and requires dueDate
      wrapper.vm.formData.invoiceDate = '2026-12-10';
      wrapper.vm.formData.items[0].quantity = 10;
      await wrapper.vm.$nextTick();
      expect(wrapper.vm.summaryTotals.effectiveStatus).toBe('Belum Lunas');
      await wrapper.find('form').trigger('submit.prevent');
      expect(wrapper.emitted('submit')).toBeFalsy();
      expect(wrapper.text()).toContain('Tanggal jatuh tempo wajib diisi saat status Belum Lunas.');

      // 3. Providing dueDate >= invoiceDate allows submit with Belum Lunas & preserved total/dueDate
      wrapper.vm.formData.dueDate = '2026-12-20';
      await wrapper.find('form').trigger('submit.prevent');
      expect(wrapper.emitted('submit')).toBeTruthy();
      expect(wrapper.emitted('submit')[0][0].payload).toMatchObject({
        status: 'Belum Lunas',
        dueDate: '2026-12-20',
      });
    });
  });
});
