import { describe, it, expect, vi, beforeEach } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import ExaminationPatientView from '../ExaminationPatientView.vue'
import examinationService from '@/services/examination/examination.service'
import lookupService from '@/services/lookup.service'

const mockPush = vi.fn()

vi.mock('vue-router', () => ({
  useRoute: () => ({
    params: { id: '55' },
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
    saveAssessment: vi.fn(),
    saveAllergies: vi.fn(),
    addPrescription: vi.fn(),
    updatePrescription: vi.fn(),
    deletePrescription: vi.fn(),
    addLabOrder: vi.fn(),
    updateLabOrder: vi.fn(),
    deleteLabOrder: vi.fn(),
    addRadiologyOrder: vi.fn(),
    updateRadiologyOrder: vi.fn(),
    deleteRadiologyOrder: vi.fn(),
  },
}))

vi.mock('@/services/lookup.service', () => ({
  default: {
    getDoctors: vi.fn(),
    getEmployees: vi.fn(),
    getWarehouses: vi.fn(),
    getMedicationSignas: vi.fn(),
    getMedicinePackages: vi.fn(),
    getWarehouseStocks: vi.fn(),
    getLaboratoryGroups: vi.fn(),
    getRadiologyGroups: vi.fn(),
  },
}))

describe('Examination Part 5: Order Resep, Laboratorium, dan Radiologi', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    lookupService.getDoctors.mockResolvedValue({ data: [{ id: 1, name: 'dr. Ahmad Pratama, Sp.PD' }] })
    lookupService.getEmployees.mockResolvedValue({
      data: [{ id: 8, person: { nama: 'Rina Analis, A.Md.AK' }, position: { jabatan: 'Analis Laboratorium' } }],
    })
    lookupService.getWarehouses.mockResolvedValue([
      { id: 3, code: 'GDG-APT', name: 'Depo Farmasi RJ', is_active: true },
    ])
    lookupService.getMedicationSignas.mockResolvedValue([{ id: 1, name: '3 x 1' }])
    lookupService.getMedicinePackages.mockResolvedValue([
      { id: 9, name: 'Paket Demam', price: 15000, is_active: true, items: [] },
    ])
    lookupService.getWarehouseStocks.mockResolvedValue([
      {
        id: 101,
        warehouse_id: 3,
        warehouse_name: 'Depo Farmasi RJ',
        medicine_id: 21,
        medicine_code: 'OBT-PCT',
        medicine_name: 'Paracetamol 500 mg',
        unit: 'Tablet',
        available_stock: 25,
        selling_price: 3000,
      },
    ])
    lookupService.getLaboratoryGroups.mockResolvedValue([
      { id: 31, name: 'Darah Lengkap', category_name: 'Hematologi', price: 80000, is_active: true, items: [] },
    ])
    lookupService.getRadiologyGroups.mockResolvedValue([
      {
        id: 41,
        name: 'Foto Thorax PA',
        price: 120000,
        interpretation_price: 30000,
        category: { id: 1, name: 'Konvensional' },
        type: { id: 1, name: 'Umum/Residen' },
        is_active: true,
      },
    ])

    examinationService.get.mockResolvedValue({
      data: {
        id: 55,
        visit_id: 55,
        patient_name: 'Dewi Sartika',
        medical_record_number: '000601',
        polyclinic_id: 1,
        polyclinic: 'Poliklinik Umum',
        doctor_id: 1,
        doctor: 'dr. Ahmad Pratama, Sp.PD',
        guarantor_type: 'UMUM',
        status: 'Sedang Diperiksa',
        service_status: 'Proses',
        service_locked: false,
        allergy_note: '',
        visit_history: [],
        prescriptions: [
          {
            id: 901,
            visit_id: 55,
            status_resep: 'selesai',
            penyerahan_obat: 'Sudah',
            estimated_total: 6000,
            can_edit: false,
            can_cancel: false,
            items: [{ id: 1, name: 'Paracetamol 500 mg', qty: 2, unit: 'Tablet', subtotal: 6000 }],
            compounds: [],
          },
        ],
        lab_orders: [],
        radiology_orders: [],
        staff_availability: { dokter: true, perawat: false, bidan: false, bidan_schema_mapped: false, hais_schema_mapped: false },
      },
    })
  })

  it('menghubungkan Order Resep dengan stok farmasi nyata, mengunci resep selesai, dan mengirim payload satuan ke API', async () => {
    examinationService.addPrescription.mockResolvedValue({
      data: {
        id: 902,
        visit_id: 55,
        status_resep: 'order',
        penyerahan_obat: 'Belum',
        estimated_total: 3000,
        can_edit: true,
        can_cancel: true,
        items: [{ id: 2, stock_log_id: 101, medicine_id: 21, name: 'Paracetamol 500 mg', qty: 1, unit: 'Tablet', subtotal: 3000 }],
        compounds: [],
      },
    })

    const wrapper = mount(ExaminationPatientView)
    await flushPromises()

    // Buka dropdown ORDER -> RESEP
    const orderToggle = wrapper.findAll('button').find((b) => b.text().includes('ORDER'))
    await orderToggle.trigger('click')
    const resepBtn = wrapper.findAll('button').find((b) => b.text().trim() === 'RESEP')
    await resepBtn.trigger('click')
    await flushPromises()

    // Resep #901 yang sudah diserahkan harus menampilkan tombol Ubah & Batalkan Order disabled
    const lockedBox = wrapper.find('.saved-order-box')
    expect(lockedBox.text()).toContain('#901')
    expect(lockedBox.findAll('button')[0].attributes('disabled')).toBeDefined()
    expect(lockedBox.findAll('button')[1].attributes('disabled')).toBeDefined()

    // Pilih stok Paracetamol dari dropdown sugesti lalu klik Simpan Resep
    await wrapper.find('#cari-obat-resep').trigger('focus')
    await flushPromises()
    await wrapper.find('.resep-suggestion-item').trigger('click')
    await wrapper.find('.btn-save-resep').trigger('click')
    await flushPromises()

    expect(examinationService.addPrescription).toHaveBeenCalledWith(
      '55',
      expect.objectContaining({
        doctor_id: 1,
        warehouse_id: 3,
        idempotency_key: expect.stringMatching(/^rx-/),
        items: [
          expect.objectContaining({
            type: 'satuan',
            stock_log_id: 101,
            medicine_id: 21,
            qty: 1,
          }),
        ],
      }),
    )
  })

  it('menghubungkan Order Lab dan Radiologi ke endpoint API dengan lookup Master Data dan idempotency_key', async () => {
    examinationService.addLabOrder.mockResolvedValue({
      data: {
        id: 801,
        visit_id: 55,
        status_pemeriksaan: 'proses',
        estimated_total: 80000,
        can_edit: true,
        can_cancel: true,
        items: [{ id: 1, group_id: 31, group_name: 'Darah Lengkap', price: 80000 }],
      },
    })
    examinationService.addRadiologyOrder.mockResolvedValue({
      data: {
        id: 701,
        visit_id: 55,
        status_pemeriksaan: 'proses',
        estimated_total: 150000,
        can_edit: true,
        can_cancel: true,
        items: [{ id: 1, group_id: 41, group_name: 'Foto Thorax PA', price: 150000 }],
      },
    })

    const wrapper = mount(ExaminationPatientView)
    await flushPromises()

    // Order -> LABORATORIUM
    const orderToggle = wrapper.findAll('button').find((b) => b.text().includes('ORDER'))
    await orderToggle.trigger('click')
    await wrapper.findAll('button').find((b) => b.text().trim() === 'LABORATORIUM').trigger('click')
    await flushPromises()

    const labCheckbox = wrapper.find('.lab-children-list input[type="checkbox"]')
    await labCheckbox.setValue(true)
    await wrapper.find('.btn-save-lab').trigger('click')
    await flushPromises()

    expect(examinationService.addLabOrder).toHaveBeenCalledWith(
      '55',
      expect.objectContaining({
        doctor_id: 1,
        laboran_id: 8,
        idempotency_key: expect.stringMatching(/^lab-/),
        items: [{ group_id: 31, note: '' }],
      }),
    )

    // Order -> RADIOLOGI
    await wrapper.findAll('button').find((b) => b.text().includes('ORDER')).trigger('click')
    await wrapper.findAll('button').find((b) => b.text().trim() === 'RADIOLOGI').trigger('click')
    await flushPromises()

    const radCheckbox = wrapper.find('.rad-items-list input[type="checkbox"]')
    await radCheckbox.setValue(true)
    await wrapper.find('.btn-save-rad-umum').trigger('click')
    await flushPromises()

    expect(examinationService.addRadiologyOrder).toHaveBeenCalledWith(
      '55',
      expect.objectContaining({
        doctor_id: 1,
        idempotency_key: expect.stringMatching(/^rad-/),
        items: [{ group_id: 41, note: 'Umum/Residen' }],
      }),
    )
  })
})
