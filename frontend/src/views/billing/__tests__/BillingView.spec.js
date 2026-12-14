import { beforeEach, describe, expect, it, vi } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import BillingView from '../BillingView.vue'
import BillingOrderView from '../BillingOrderView.vue'
import { billingService } from '@/services/billing/billing.service'
import lookupService from '@/services/lookup.service'

const mockPush = vi.fn()
const mockRouteParams = { id: '21' }

vi.mock('vue-router', () => ({
  useRoute: () => ({
    params: mockRouteParams,
  }),
  useRouter: () => ({
    push: mockPush,
  }),
}))

vi.mock('@/services/billing/billing.service', () => ({
  billingService: {
    list: vi.fn(),
    get: vi.fn(),
    reconcileLegacy: vi.fn(),
    generate: vi.fn(),
    confirm: vi.fn(),
    storePayment: vi.fn(),
    verifyClaim: vi.fn(),
    history: vi.fn(),
    getInvoice: vi.fn(),
    getReceipt: vi.fn(),
    exportCsv: vi.fn(),
  },
}))

vi.mock('@/services/lookup.service', () => ({
  default: {
    getPolyclinics: vi.fn(),
    getProcedures: vi.fn(),
  },
}))

const sampleBill = {
  id: 21,
  visit_id: 21,
  billing_id: 301,
  invoice_number: 'INV-RJ-0021',
  visit_number: 'VIS-21',
  queue_number: 'A-001',
  service_date: '2026-12-10',
  service_time: '08:30 WIB',
  patient_name: 'Ahmad Pratama',
  medical_record_number: '00-01-23-45',
  gender: 'L',
  birth_date: '1986-04-20',
  polyclinic: 'Poliklinik Umum',
  doctor: 'dr. Siti Rahma, Sp.PD',
  guarantor_type: 'UMUM',
  guarantor_detail: 'UMUM',
  exam_status: 'Sudah Dilayani',
  pharmacy_status: 'Sudah Diterima',
  status: 'Dibayar Sebagian',
  bill_status: 'confirmed',
  guarantor_claim_status: 'not_required',
  needs_reconciliation: false,
  gross_subtotal: 125000,
  detail_discount_total: 0,
  verified_subtotal: 125000,
  total_amount: 125000,
  bill_discount: 5000,
  recorded_discount: 5000,
  net_total: 120000,
  paid_amount: 50000,
  remaining_balance: 70000,
  unpriced_item_count: 0,
  unbilled_priced_count: 0,
  can_confirm: false,
  can_pay: true,
  can_cancel_bill: false,
  permissions: { can_write: true, can_cancel: true, can_reverse: true },
  read_only_mode: false,
  payment_enabled: true,
  items: [
    {
      id: 'BD-1',
      billing_detail_id: 1,
      source: 'trx_billing_detail',
      order_date: '2026-12-10',
      jenis: 'TDK',
      name: 'Konsultasi Dokter',
      qty: 1,
      price: 50000,
      discount: 0,
      subtotal: 50000,
      pricing_status: 'verified',
      price_stage: 'confirmed',
      is_verified_price: true,
      editable: false,
      status: 'Lunas',
    },
    {
      id: 'BD-2',
      billing_detail_id: 2,
      source: 'trx_billing_detail',
      order_date: '2026-12-10',
      jenis: 'OBT',
      name: 'Amoxicillin 500 mg',
      qty: 15,
      price: 5000,
      discount: 0,
      subtotal: 75000,
      pricing_status: 'verified',
      price_stage: 'confirmed',
      is_verified_price: true,
      editable: false,
      status: 'Belum Bayar',
    },
  ],
  payments: [],
  audit_logs: [],
}

describe('BillingView & BillingOrderView (Alur Kasir Operasional)', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    mockRouteParams.id = '21'
    lookupService.getPolyclinics.mockResolvedValue([{ id: 1, name: 'Poliklinik Umum' }])
  })

  it('memuat daftar billing dari API, menandai integrasi eksternal nonaktif, dan bernavigasi memakai visit_id', async () => {
    billingService.list.mockResolvedValue({
      data: [sampleBill],
      meta: {
        current_page: 1,
        last_page: 1,
        per_page: 10,
        total: 1,
        from: 1,
        to: 1,
        read_only_mode: false,
        payment_enabled: true,
      },
    })

    const wrapper = mount(BillingView)
    await flushPromises()

    expect(billingService.list).toHaveBeenCalledTimes(1)
    expect(wrapper.text()).toContain('Billing Pasien')
    expect(wrapper.text()).toContain('Ahmad Pratama')
    expect(wrapper.text()).toContain('Rp 120.000')
    expect(wrapper.text()).toContain('belum diaktifkan')

    await wrapper.find('.btn-action-bill').trigger('click')
    expect(mockPush).toHaveBeenCalledWith({
      name: 'clinical.billing-order',
      params: { id: 21 },
    })
  })

  it('merender rincian item order, rekonsiliasi server, dan mengaktifkan tombol bayar saat sudah dikonfirmasi', async () => {
    billingService.get.mockResolvedValue({ data: sampleBill })

    const wrapper = mount(BillingOrderView)
    await flushPromises()

    expect(billingService.get).toHaveBeenCalledWith('21')
    expect(wrapper.find('.patient-hero-name').text()).toBe('Ahmad Pratama')
    expect(wrapper.text()).toContain('Konsultasi Dokter')
    expect(wrapper.text()).toContain('Amoxicillin 500 mg')
    expect(wrapper.text()).toContain('Rp 120.000')
    expect(wrapper.text()).toContain('Rp 70.000')

    expect(wrapper.find('.btn-submit-order').attributes('disabled')).toBeUndefined()

    const tabBtns = wrapper.findAll('.billing-tab-btn')
    expect(tabBtns.map((btn) => btn.text().trim())).toEqual([
      'Semua Order',
      'Tindakan',
      'Resep',
      'Laboratorium',
      'Radiologi',
      'Administrasi & Lainnya',
    ])

    await tabBtns[2].trigger('click')
    expect(wrapper.text()).toContain('Amoxicillin 500 mg')
    expect(wrapper.text()).not.toContain('Konsultasi Dokter')
  })

  it('menampilkan status 404 saat ID kunjungan tidak ditemukan tanpa fallback ke data lain', async () => {
    mockRouteParams.id = '999999'
    billingService.get.mockRejectedValue({
      response: {
        status: 404,
        data: { message: 'Kunjungan billing tidak ditemukan.' },
      },
    })

    const wrapper = mount(BillingOrderView)
    await flushPromises()

    expect(wrapper.text()).toContain('Tagihan Kunjungan Tidak Ditemukan')
    expect(wrapper.text()).toContain('Kunjungan billing tidak ditemukan.')
    expect(wrapper.find('.patient-hero-name').exists()).toBe(false)
  })

  it('tetap menampilkan tombol Bentuk/Sinkronkan Tagihan saat tagihan dibatalkan atau ada order baru tanpa tarif', async () => {
    billingService.get.mockResolvedValueOnce({
      data: {
        ...sampleBill,
        status: 'Dibatalkan',
        bill_status: 'cancelled',
        billing_id: null,
        paid_amount: 0,
        can_confirm: false,
        can_pay: false,
      },
    })

    const cancelledWrapper = mount(BillingOrderView)
    await flushPromises()
    expect(cancelledWrapper.find('.btn-generate-bill').exists()).toBe(true)
    expect(cancelledWrapper.find('.btn-generate-bill').text()).toContain('Bentuk Ulang Tagihan')

    billingService.get.mockResolvedValueOnce({
      data: {
        ...sampleBill,
        status: 'Belum Bayar',
        bill_status: 'open',
        paid_amount: 0,
        unpriced_item_count: 1,
        unbilled_priced_count: 0,
        reconciliation: {
          billed_detail_count: 2,
          unbilled_source_count: 1,
        },
      },
    })

    const unpricedWrapper = mount(BillingOrderView)
    await flushPromises()
    expect(unpricedWrapper.find('.btn-generate-bill').exists()).toBe(true)
    expect(unpricedWrapper.find('.btn-generate-bill').text()).toContain('Sinkronkan Order ke Tagihan')
  })

  it('menampilkan kandidat item pembatalan lama untuk direkonsiliasi dan memulihkan pilihan ke server', async () => {
    mockRouteParams.id = '21'
    billingService.get.mockResolvedValueOnce({
      data: {
        ...sampleBill,
        status: 'Perlu Rekonsiliasi',
        bill_status: 'cancelled',
        billing_id: null,
        paid_amount: 0,
        needs_reconciliation: true,
        reconciliation_reason: 'Pembatalan tagihan lama memerlukan rekonsiliasi item.',
        ambiguous_billings: [],
        ambiguous_cancellation_items: [
          {
            link_id: 901,
            billing_id: 301,
            detail_id: 701,
            code: 'TDK-50K',
            name: 'Tindakan Poliklinik 50k',
            subtotal: 50000,
            reason: 'Salah input',
          },
        ],
      },
    })

    billingService.reconcileLegacy.mockResolvedValueOnce({
      message: 'Rekonsiliasi komponen pembatalan tagihan lama berhasil disimpan.',
      data: {
        ...sampleBill,
        status: 'Dibatalkan',
        bill_status: 'cancelled',
        billing_id: null,
        paid_amount: 0,
        needs_reconciliation: false,
        ambiguous_billings: [],
        ambiguous_cancellation_items: [],
      },
    })

    const wrapper = mount(BillingOrderView)
    await flushPromises()

    expect(wrapper.text()).toContain('Tindakan Poliklinik 50k')
    expect(wrapper.text()).toContain('Rp 50.000')
    expect(wrapper.find('.btn-reconcile-restore').exists()).toBe(true)
    expect(wrapper.find('.btn-reconcile-keep-excluded').exists()).toBe(true)
    expect(wrapper.find('.btn-add-charge').attributes('disabled')).toBeDefined()

    await wrapper.find('.btn-reconcile-restore').trigger('click')
    await flushPromises()

    expect(billingService.reconcileLegacy).toHaveBeenCalledWith(21, {
      resolution: 'restore',
      restore_link_ids: [901],
      reason: expect.any(String),
    })
  })
})
