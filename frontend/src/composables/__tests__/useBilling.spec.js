import { beforeEach, describe, expect, it, vi } from 'vitest'
import { useBilling } from '../useBilling'
import { billingService } from '@/services/billing/billing.service'
import lookupService from '@/services/lookup.service'
import {
  BILLING_READ_ONLY_MESSAGE,
  summarizeBillingItems,
} from '@/composables/billing/billing.helpers'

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

describe('useBilling composable (Tahap Baca API)', () => {
  beforeEach(() => {
    vi.clearAllMocks()
  })

  it('memuat daftar tagihan terverifikasi & metadata paginasi dari API', async () => {
    billingService.list.mockResolvedValue({
      data: [
        {
          id: 11,
          visit_id: 11,
          billing_id: 501,
          queue_number: 'A-001',
          patient_name: 'Budi Santoso',
          medical_record_number: '00-01-23-45',
          gender: 'L',
          birth_date: '1990-05-12',
          polyclinic: 'Poliklinik Umum',
          doctor: 'dr. Ahmad Pratama, Sp.PD',
          guarantor_type: 'UMUM',
          exam_status: 'Sudah Dilayani',
          pharmacy_status: 'Sudah Diterima',
          status: 'Dibayar Sebagian',
          verified_subtotal: 125000,
          recorded_discount: 5000,
          paid_amount: 50000,
          remaining_balance: 70000,
          unpriced_item_count: 0,
          read_only_mode: true,
          payment_enabled: false,
        },
      ],
      meta: {
        current_page: 1,
        last_page: 2,
        per_page: 10,
        total: 12,
        from: 1,
        to: 10,
        read_only_mode: true,
        payment_enabled: false,
      },
    })

    const billing = useBilling()
    const res = await billing.fetchBillings()

    expect(res.ok).toBe(true)
    expect(billing.items.value).toHaveLength(1)
    expect(billing.items.value[0].visit_id).toBe(11)
    expect(billing.meta.total).toBe(12)
    expect(billing.meta.lastPage).toBe(2)
    expect(billing.pageVerifiedSubtotal.value).toBe(125000)
    expect(billing.pageRemainingBalance.value).toBe(70000)
    expect(billing.readOnlyMode.value).toBe(true)
    expect(billing.paymentEnabled.value).toBe(false)
    expect(billing.loadError.value).toBe('')
  })

  it('mengirim parameter filter & reset filter ke endpoint backend', async () => {
    billingService.list.mockResolvedValue({
      data: [],
      meta: { current_page: 1, last_page: 1, per_page: 10, total: 0, from: 0, to: 0 },
    })

    const billing = useBilling()
    await billing.applyFilters({
      search: 'Budi',
      polyclinic: 'Poliklinik Umum',
      guarantor: 'BPJS Kesehatan',
      status: 'Lunas',
      customStartDate: '2026-12-01',
      customEndDate: '2026-12-10',
    })

    expect(billingService.list).toHaveBeenCalledWith(
      expect.objectContaining({
        q: 'Budi',
        polyclinic: 'Poliklinik Umum',
        guarantor: 'BPJS Kesehatan',
        status: 'Lunas',
        date_from: '2026-12-01',
        date_to: '2026-12-10',
      }),
      expect.any(Object),
    )

    await billing.resetFilters()
    expect(billing.filters.search).toBe('')
    expect(billing.filters.status).toBe('Semua')
    expect(billing.filters.polyclinic).toBe('Semua Poliklinik')
  })

  it('menghormati penolakan 404 detail kunjungan tanpa fallback ke data dummy', async () => {
    billingService.get.mockRejectedValue({
      response: {
        status: 404,
        data: { message: 'Data tagihan kunjungan tidak ditemukan.' },
      },
    })

    const billing = useBilling()
    const res = await billing.fetchBillingDetail(999999)

    expect(res.success).toBe(false)
    expect(res.status).toBe(404)
    expect(res.message).toContain('tidak ditemukan')
  })

  it('menjaga aksi pembayaran dan verifikasi tetap terkunci pada mode baca saja', () => {
    const billing = useBilling()
    const payRes = billing.processPayment(11)
    const verifyRes = billing.verifyBill(11)

    expect(payRes).toEqual({
      success: false,
      disabled: true,
      readOnly: true,
      message: BILLING_READ_ONLY_MESSAGE,
    })
    expect(verifyRes.disabled).toBe(true)
  })

  it('memuat daftar poliklinik aktif dari lookup tanpa fallback mock', async () => {
    lookupService.getPolyclinics.mockResolvedValue([
      { id: 1, name: 'Poliklinik Umum' },
      { id: 2, name: 'Poliklinik Gigi' },
    ])

    const billing = useBilling()
    await billing.loadPolyclinics()

    expect(billing.polyclinics.value).toEqual(['Poliklinik Umum', 'Poliklinik Gigi'])
    expect(billing.polyclinicsError.value).toBe('')
  })

  it('merekonsiliasi item bertarif dan menghitung item belum bertarif dengan benar', () => {
    const summary = summarizeBillingItems([
      { qty: 2, price: 40000, discount: 5000, subtotal: 75000, pricing_status: 'verified', is_verified_price: true },
      { qty: 1, price: null, discount: 0, subtotal: null, pricing_status: 'unpriced', is_verified_price: false },
    ])

    expect(summary).toEqual({
      verifiedSubtotal: 75000,
      unpricedCount: 1,
      verifiedCount: 1,
      totalItems: 2,
    })
  })
})
