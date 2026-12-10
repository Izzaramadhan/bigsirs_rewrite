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
  },
}))

vi.mock('@/services/lookup.service', () => ({
  default: {
    getPolyclinics: vi.fn(),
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
  verified_subtotal: 125000,
  total_amount: 125000,
  recorded_discount: 5000,
  paid_amount: 50000,
  remaining_balance: 70000,
  unpriced_item_count: 0,
  read_only_mode: true,
  payment_enabled: false,
  items: [
    {
      id: 'BD-1',
      order_date: '2026-12-10',
      jenis: 'TDK',
      name: 'Konsultasi Dokter',
      qty: 1,
      price: 50000,
      discount: 0,
      subtotal: 50000,
      pricing_status: 'verified',
      is_verified_price: true,
      status: 'Lunas',
    },
    {
      id: 'OBT-2',
      order_date: '2026-12-10',
      jenis: 'OBT',
      name: 'Amoxicillin 500 mg',
      qty: 15,
      price: 5000,
      discount: 0,
      subtotal: 75000,
      pricing_status: 'verified',
      is_verified_price: true,
      status: 'Belum Bayar',
    },
  ],
}

describe('BillingView & BillingOrderView (Tahap Baca API)', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    mockRouteParams.id = '21'
    lookupService.getPolyclinics.mockResolvedValue([{ id: 1, name: 'Poliklinik Umum' }])
  })

  it('memuat daftar billing dari API, menampilkan filter lengkap, dan bernavigasi memakai visit_id', async () => {
    billingService.list.mockResolvedValue({
      data: [sampleBill],
      meta: {
        current_page: 1,
        last_page: 1,
        per_page: 10,
        total: 1,
        from: 1,
        to: 1,
        read_only_mode: true,
        payment_enabled: false,
      },
    })

    const wrapper = mount(BillingView)
    await flushPromises()

    expect(billingService.list).toHaveBeenCalledTimes(1)
    expect(wrapper.text()).toContain('Billing Pasien')
    expect(wrapper.text()).toContain('Mode Baca Saja')
    expect(wrapper.text()).toContain('Ahmad Pratama')
    expect(wrapper.text()).toContain('Rp 125.000')

    await wrapper.find('.btn-action-bill').trigger('click')
    expect(mockPush).toHaveBeenCalledWith({
      name: 'clinical.billing-order',
      params: { id: 21 },
    })
  })

  it('merender rincian item order, rekonsiliasi server, dan menonaktifkan tombol pembayaran pada BillingOrderView', async () => {
    billingService.get.mockResolvedValue({ data: sampleBill })

    const wrapper = mount(BillingOrderView)
    await flushPromises()

    expect(billingService.get).toHaveBeenCalledWith('21')
    expect(wrapper.find('.patient-hero-name').text()).toBe('Ahmad Pratama')
    expect(wrapper.text()).toContain('Konsultasi Dokter')
    expect(wrapper.text()).toContain('Amoxicillin 500 mg')
    expect(wrapper.text()).toContain('Rp 125.000')
    expect(wrapper.text()).toContain('Rp 70.000')

    expect(wrapper.find('.btn-submit-order').attributes('disabled')).toBeDefined()

    const tabBtns = wrapper.findAll('.billing-tab-btn')
    expect(tabBtns.map((btn) => btn.text().trim())).toEqual([
      'Semua Order',
      'Tindakan',
      'Resep',
      'Laboratorium',
      'Radiologi',
      'Ambulance',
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
})
