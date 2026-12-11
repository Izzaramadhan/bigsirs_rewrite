import { describe, it, expect, vi, beforeEach } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import ExaminationPatientView from '../ExaminationPatientView.vue'
import examinationService from '@/services/examination/examination.service'
import lookupService from '@/services/lookup.service'

const mockPush = vi.fn()

vi.mock('vue-router', () => ({
  useRoute: () => ({
    params: { id: '88' },
  }),
  useRouter: () => ({
    push: mockPush,
  }),
}))

vi.mock('@/services/examination/examination.service', () => ({
  default: {
    list: vi.fn(),
    get: vi.fn(),
    updateStatus: vi.fn(),
    getBillingSummary: vi.fn(),
  },
}))

vi.mock('@/services/lookup.service', () => ({
  default: {
    getDoctors: vi.fn(),
    getEmployees: vi.fn(),
  },
}))

describe('Examination Part 7: Tagihan Kunjungan (Baca-Saja)', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    lookupService.getDoctors.mockResolvedValue({ data: [{ id: 1, name: 'dr. Ahmad Pratama, Sp.PD' }] })
    lookupService.getEmployees.mockResolvedValue({ data: [] })
    examinationService.get.mockResolvedValue({
      data: {
        id: 88,
        visit_id: 88,
        patient_name: 'Hendra Kusuma',
        medical_record_number: '000801',
        polyclinic: 'Poliklinik Umum',
        doctor_id: 1,
        doctor: 'dr. Ahmad Pratama, Sp.PD',
        guarantor_type: 'UMUM',
        status: 'Sedang Diperiksa',
        service_status: 'Proses',
        service_locked: false,
        allergy_note: '',
        visit_history: [],
        staff_availability: { dokter: true, perawat: false, bidan: false, bidan_schema_mapped: false, hais_schema_mapped: false },
      },
    })
  })

  it('memuat rekonsiliasi tagihan server secara baca-saja tanpa tarif tiruan atau tombol pembayaran', async () => {
    examinationService.getBillingSummary.mockResolvedValue({
      data: {
        visit_id: 88,
        invoice_number: 'INV-EXAM-001',
        service_date: '2026-12-11',
        guarantor_type: 'UMUM',
        status: 'Kurang Bayar',
        verified_subtotal: 150000,
        recorded_discount: 5000,
        paid_amount: 30000,
        remaining_balance: 115000,
        unpriced_item_count: 1,
        read_only_mode: true,
        payment_enabled: false,
        items: [
          {
            id: 'BD-1',
            source: 'trx_billing_detail',
            jenis: 'TDK',
            code: 'TDK-KSL',
            name: 'Konsultasi Dokter',
            qty: 1,
            price: 60000,
            discount: 0,
            subtotal: 60000,
            status: 'Belum Bayar',
          },
          {
            id: 'TDK-2',
            source: 'trx_tindakan',
            jenis: 'TDK',
            code: 'TDK-NEB',
            name: 'Nebulizer',
            qty: 2,
            price: 45000,
            discount: 0,
            subtotal: 90000,
            status: 'Belum Bayar',
          },
        ],
      },
    })

    const wrapper = mount(ExaminationPatientView)
    await flushPromises()

    await wrapper.findAll('button').find((b) => b.text().trim() === 'TAGIHAN').trigger('click')
    await flushPromises()

    expect(examinationService.getBillingSummary).toHaveBeenCalledWith('88')
    const text = wrapper.text()
    expect(text).toContain('TAGIHAN KUNJUNGAN (BACA-SAJA)')
    expect(text).toContain('INV-EXAM-001')
    expect(text).toContain('Konsultasi Dokter')
    expect(text).toContain('Nebulizer')
    expect(text).toContain('150.000')
    expect(text).toContain('115.000')
    expect(text).toContain('belum memiliki tarif terpetakan')
    expect(wrapper.find('.btn-complete-billing').exists()).toBe(false)
  })
})
