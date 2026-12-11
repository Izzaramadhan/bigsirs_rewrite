import { describe, it, expect, vi, beforeEach } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import ExaminationPatientView from '../ExaminationPatientView.vue'
import examinationService from '@/services/examination/examination.service'
import lookupService from '@/services/lookup.service'

const mockPush = vi.fn()

vi.mock('vue-router', () => ({
  useRoute: () => ({
    params: { id: '44' },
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
    addProcedure: vi.fn(),
    updateProcedure: vi.fn(),
    deleteProcedure: vi.fn(),
  },
}))

vi.mock('@/services/lookup.service', () => ({
  default: {
    getDoctors: vi.fn(),
    getEmployees: vi.fn(),
    getProcedures: vi.fn(),
    getProcedurePackages: vi.fn(),
  },
}))

describe('Examination Part 4: Tindakan Medis', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    lookupService.getDoctors.mockResolvedValue({ data: [{ id: 1, name: 'dr. Ahmad Pratama, Sp.PD' }] })
    lookupService.getEmployees.mockResolvedValue({
      data: [{ id: 7, person: { nama: 'Siti Aminah, S.Kep., Ns' }, position: { jabatan: 'Perawat Pelaksana' } }],
    })
    lookupService.getProcedures.mockResolvedValue([
      { id: 10, code: 'TDK-NEB', name: 'Nebulizer', price: 45000 },
    ])
    lookupService.getProcedurePackages.mockResolvedValue([
      { id: 20, name: 'Paket Respirasi', total_amount: 120000 },
    ])
    examinationService.get.mockResolvedValue({
      data: {
        id: 44,
        visit_id: 44,
        patient_name: 'Rudi Hartono',
        medical_record_number: '000501',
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
        procedures: [],
        staff_availability: { dokter: true, perawat: true, bidan: false, bidan_schema_mapped: false, hais_schema_mapped: false },
      },
    })
  })

  it('memuat lookup tindakan satuan & paket, mengirim idempotency_key, memperbarui, dan menghapus tindakan', async () => {
    examinationService.addProcedure.mockResolvedValue({
      data: {
        id: 701,
        visit_id: 44,
        procedure_id: 10,
        code: 'TDK-NEB',
        name: 'Nebulizer',
        group: 'umum',
        qty: 1,
        price: 45000,
        discount: 0,
        subtotal: 45000,
        paramedic_id: 7,
        doctor_id: 1,
        notes: '',
        is_billed: false,
      },
    })
    examinationService.updateProcedure.mockResolvedValue({
      data: {
        id: 701,
        visit_id: 44,
        procedure_id: 10,
        code: 'TDK-NEB',
        name: 'Nebulizer',
        group: 'umum',
        qty: 2,
        price: 45000,
        discount: 5000,
        subtotal: 85000,
        paramedic_id: 7,
        doctor_id: 1,
        notes: 'Sesuai instruksi',
        is_billed: false,
      },
    })
    examinationService.deleteProcedure.mockResolvedValue({ message: 'OK' })

    const wrapper = mount(ExaminationPatientView, {
      global: { stubs: { AppToast: true } },
    })
    await flushPromises()

    const procTab = wrapper.findAll('.clinical-tabs-bar [role="tab"]').find((el) => el.text().includes('TINDAKAN'))
    await procTab.trigger('click')

    // Cari & tambah tindakan satuan
    await wrapper.find('#cari-tindakan').trigger('focus')
    await flushPromises()
    expect(lookupService.getProcedures).toHaveBeenCalled()
    await wrapper.find('.proc-suggestion-item').trigger('click')
    await flushPromises()

    expect(examinationService.addProcedure).toHaveBeenCalledWith(
      '44',
      expect.objectContaining({
        procedure_id: 10,
        paramedic_id: 7,
        doctor_id: 1,
        idempotency_key: expect.stringMatching(/^proc-/),
      }),
    )
    expect(wrapper.text()).toContain('Nebulizer')

    // Ubah qty lalu Simpan baris
    await wrapper.find('.proc-qty-input').setValue('2')
    await wrapper.find('.btn-proc-row-save').trigger('click')
    await flushPromises()
    expect(examinationService.updateProcedure).toHaveBeenCalledWith(
      '44',
      701,
      expect.objectContaining({ qty: 2 }),
    )
    expect(wrapper.text()).toContain('85.000')

    // Beralih ke Paket memicu lookup paket
    await wrapper.find('#procedure-mode-select').setValue('Paket')
    await flushPromises()
    expect(lookupService.getProcedurePackages).toHaveBeenCalled()

    // Hapus tindakan
    await wrapper.find('.proc-table .cw-btn-danger-icon').trigger('click')
    await flushPromises()
    expect(examinationService.deleteProcedure).toHaveBeenCalledWith('44', 701)
  })
})
