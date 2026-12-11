import { describe, it, expect, vi, beforeEach } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import ExaminationPatientView from '../ExaminationPatientView.vue'
import examinationService from '@/services/examination/examination.service'
import lookupService from '@/services/lookup.service'

const mockPush = vi.fn()

vi.mock('vue-router', () => ({
  useRoute: () => ({
    params: { id: '33' },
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
    addDiagnosis: vi.fn(),
    updateDiagnosis: vi.fn(),
    deleteDiagnosis: vi.fn(),
    addIcd9: vi.fn(),
    updateIcd9: vi.fn(),
    deleteIcd9: vi.fn(),
  },
}))

vi.mock('@/services/lookup.service', () => ({
  default: {
    getDoctors: vi.fn(),
    getEmployees: vi.fn(),
    getIcd10Codes: vi.fn(),
    getIcd9Cms: vi.fn(),
  },
}))

describe('Examination Part 3: Diagnosis ICD-10 dan ICD-9', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    lookupService.getDoctors.mockResolvedValue({ data: [{ id: 1, name: 'dr. Ahmad Pratama, Sp.PD' }] })
    lookupService.getEmployees.mockResolvedValue({ data: [] })
    lookupService.getIcd10Codes.mockResolvedValue([
      { id: 101, code: 'J06.9', name: 'Infeksi Saluran Pernapasan Akut' },
    ])
    lookupService.getIcd9Cms.mockResolvedValue([
      { id: 201, code: '89.03', name: 'Comprehensive Evaluation' },
    ])
    examinationService.get.mockResolvedValue({
      data: {
        id: 33,
        visit_id: 33,
        patient_name: 'Hendra Wijaya',
        medical_record_number: '000401',
        polyclinic: 'Poliklinik Umum',
        doctor: 'dr. Ahmad Pratama, Sp.PD',
        guarantor_type: 'UMUM',
        complaint: 'Demam dan batuk',
        status: 'Sedang Diperiksa',
        service_status: 'Proses',
        service_locked: false,
        allergy_note: '',
        visit_history: [],
        diagnoses: [],
        icd9_procedures: [],
        odontograms: [{ id: 88, no_gigi: '11', kategori_gigi: 'Dewasa' }],
        staff_availability: { dokter: true, perawat: false, bidan: false, bidan_schema_mapped: false, hais_schema_mapped: false },
      },
    })
  })

  it('mencari lookup ICD-10 dan ICD-9 lalu melakukan tambah, ubah, dan hapus terhadap API kunjungan', async () => {
    examinationService.addDiagnosis.mockResolvedValue({
      data: {
        id: 501,
        visit_id: 33,
        diagnosis_id: 101,
        code: 'J06.9',
        name: 'Infeksi Saluran Pernapasan Akut',
        note: '',
        case_type: 'Kasus Baru',
        type: 'Utama',
        kategori: 'Primer',
        category: 'Diagnosis Kerja',
        jenis_diagnosis: 'kerja',
        group: 'umum',
        odontogram_id: null,
        integration_locked: false,
      },
    })
    examinationService.updateDiagnosis.mockResolvedValue({
      data: {
        id: 501,
        visit_id: 33,
        diagnosis_id: 101,
        code: 'J06.9',
        name: 'Infeksi Saluran Pernapasan Akut',
        note: 'Batuk 4 hari',
        case_type: 'Kasus Baru',
        type: 'Utama',
        kategori: 'Primer',
        category: 'Diagnosis Kerja',
        jenis_diagnosis: 'kerja',
        group: 'umum',
        odontogram_id: null,
        integration_locked: false,
      },
    })
    examinationService.deleteDiagnosis.mockResolvedValue({ message: 'OK' })
    examinationService.addIcd9.mockResolvedValue({
      data: {
        id: 601,
        visit_id: 33,
        icd9_id: 201,
        code: '89.03',
        name: 'Comprehensive Evaluation',
        group: 'umum',
        odontogram_id: null,
      },
    })
    examinationService.deleteIcd9.mockResolvedValue({ message: 'OK' })

    const wrapper = mount(ExaminationPatientView, {
      global: { stubs: { AppToast: true } },
    })
    await flushPromises()

    const dxTab = wrapper.findAll('.clinical-tabs-bar [role="tab"]').find((el) => el.text().includes('DIAGNOSIS'))
    await dxTab.trigger('click')

    // Tambah ICD-10
    await wrapper.find('#cari-icd10').trigger('focus')
    await flushPromises()
    expect(lookupService.getIcd10Codes).toHaveBeenCalled()
    await wrapper.find('.icd10-suggestion-item').trigger('click')
    await flushPromises()

    expect(examinationService.addDiagnosis).toHaveBeenCalledWith(
      '33',
      expect.objectContaining({ diagnosis_id: 101, type: 'Utama' }),
    )
    expect(wrapper.text()).toContain('J06.9')

    // Edit catatan ICD-10 & klik Simpan baris
    await wrapper.find('.table-inline-input').setValue('Batuk 4 hari')
    await wrapper.find('.btn-dx-row-save').trigger('click')
    await flushPromises()
    expect(examinationService.updateDiagnosis).toHaveBeenCalledWith(
      '33',
      501,
      expect.objectContaining({ note: 'Batuk 4 hari' }),
    )

    // Tambah ICD-9
    await wrapper.find('#cari-icd9').trigger('focus')
    await flushPromises()
    expect(lookupService.getIcd9Cms).toHaveBeenCalled()
    await wrapper.find('.icd9-suggestion-item').trigger('click')
    await flushPromises()
    expect(examinationService.addIcd9).toHaveBeenCalledWith(
      '33',
      expect.objectContaining({ icd9_id: 201, group: 'umum', odontogram_id: 0 }),
    )
    expect(wrapper.text()).toContain('89.03')

    // Hapus ICD-10 & ICD-9
    await wrapper.find('.icd10-table .cw-btn-danger-icon').trigger('click')
    await flushPromises()
    expect(examinationService.deleteDiagnosis).toHaveBeenCalledWith('33', 501)

    await wrapper.find('.icd9-table .cw-btn-danger-icon').trigger('click')
    await flushPromises()
    expect(examinationService.deleteIcd9).toHaveBeenCalledWith('33', 601)
  })
})
