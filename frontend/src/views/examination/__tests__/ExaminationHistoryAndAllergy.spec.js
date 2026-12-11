import { describe, it, expect, vi, beforeEach } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import ExaminationTabHistory from '../components/patient/ExaminationTabHistory.vue'
import ExaminationTabAllergy from '../components/patient/ExaminationTabAllergy.vue'
import ExaminationPatientView from '../ExaminationPatientView.vue'
import examinationService from '@/services/examination/examination.service'
import lookupService from '@/services/lookup.service'

const mockPush = vi.fn()

vi.mock('vue-router', () => ({
  useRoute: () => ({
    params: { id: '22' },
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
    saveVitals: vi.fn(),
    saveClinical: vi.fn(),
    saveAllergies: vi.fn(),
  },
}))

vi.mock('@/services/lookup.service', () => ({
  default: {
    getDoctors: vi.fn(),
    getEmployees: vi.fn(),
  },
}))

describe('Examination Part 1: Riwayat dan Alergi', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    lookupService.getDoctors.mockResolvedValue({ data: [{ id: 1, name: 'dr. Ahmad Pratama, Sp.PD' }] })
    lookupService.getEmployees.mockResolvedValue({
      data: [{ id: 1, person: { nama: 'Siti Aminah' }, position: { jabatan: 'Perawat Pelaksana' } }],
    })
  })

  it('menampilkan diagnosis, tindakan, dan resep historis secara terpisah di Tab Riwayat', async () => {
    const wrapper = mount(ExaminationTabHistory, {
      props: {
        visitHistory: [
          {
            id: 11,
            visit_id: 11,
            visit_datetime: '08-12-2026 08:30',
            units: ['Poliklinik Umum'],
            doctor: 'dr. Ahmad Pratama, Sp.PD',
            status: 'Selesai',
            subjective: 'Demam 3 hari',
            objective: 'TD: 120/80 mmHg',
            diagnosis: 'J06.9 - ISPA (Primer)',
            diagnoses: ['J06.9 - ISPA (Primer)', 'R50.9 - Demam'],
            assessment: 'Terapi simtomatik',
            procedures: ['Nebulizer (2x)'],
            prescriptions: ['Paracetamol 500mg (10) • 3x1 tab'],
            notes: 'Perbanyak minum air putih',
          },
        ],
      },
    })

    await wrapper.find('.history-row-btn').trigger('click')
    expect(wrapper.text()).toContain('J06.9 - ISPA (Primer)')
    expect(wrapper.text()).toContain('R50.9 - Demam')
    expect(wrapper.text()).toContain('Nebulizer (2x)')
    expect(wrapper.text()).toContain('Paracetamol 500mg (10) • 3x1 tab')
    expect(wrapper.text()).toContain('Selesai')
  })

  it('menjaga info alergi obat dan makanan MPI terlihat saat membuka dan menyimpan Tab Alergi', async () => {
    const wrapper = mount(ExaminationTabAllergy, {
      props: {
        allergyNote: 'Debu rumah',
        allergyInfo: {
          drug_allergy: 'Penisilin',
          food_allergy: 'Udang',
          other_allergy: 'Debu rumah',
          source: 'visit',
        },
        saving: false,
        disabled: false,
      },
    })

    expect(wrapper.text()).toContain('Obat: Penisilin')
    expect(wrapper.text()).toContain('Makanan: Udang')

    await wrapper.find('#allergy-note').setValue('')
    await wrapper.find('.btn-save-allergy').trigger('click')

    expect(wrapper.emitted('save-allergy')).toEqual([['']])
  })

  it('memuat riwayat terisi dan memperbarui state alergi lewat API workspace saat disimpan', async () => {
    examinationService.get.mockResolvedValue({
      data: {
        id: 22,
        visit_id: 22,
        patient_name: 'Sari Wulandari',
        medical_record_number: '000201',
        polyclinic: 'Poliklinik Umum',
        doctor: 'dr. Ahmad Pratama, Sp.PD',
        guarantor_type: 'UMUM',
        status: 'Sedang Diperiksa',
        service_status: 'Proses',
        service_locked: false,
        has_allergy: true,
        allergy_note: 'Penisilin, Udang',
        allergy_info: {
          has_allergy: true,
          status: 'ada',
          source: 'mpi',
          drug_allergy: 'Penisilin',
          food_allergy: 'Udang',
          other_allergy: '',
        },
        visit_history: [
          {
            id: 11,
            visit_id: 11,
            visit_datetime: '08-12-2026 08:30',
            units: ['Poliklinik Umum'],
            doctor: 'dr. Ahmad Pratama, Sp.PD',
            status: 'Selesai',
            subjective: 'Demam',
            objective: 'TD: 120/80 mmHg',
            diagnosis: 'J06.9 - ISPA (Primer)',
            diagnoses: ['J06.9 - ISPA (Primer)'],
            assessment: 'ISPA',
            procedures: ['Nebulizer'],
            prescriptions: ['Paracetamol'],
            notes: '-',
          },
        ],
        staff_availability: { dokter: true, perawat: true, bidan: false, bidan_schema_mapped: false },
      },
    })

    examinationService.saveAllergies.mockResolvedValue({
      data: {
        visit_id: 22,
        has_allergy: true,
        status: 'ada',
        allergy_note: 'Debu',
        allergy_source: 'visit',
        drug_allergy: 'Penisilin',
        food_allergy: 'Udang',
        other_allergy: 'Debu',
      },
    })

    const wrapper = mount(ExaminationPatientView, {
      global: { stubs: { AppToast: true } },
    })
    await flushPromises()

    await wrapper.find('.history-row-btn').trigger('click')
    expect(wrapper.text()).toContain('J06.9 - ISPA (Primer)')
    expect(wrapper.text()).toContain('Nebulizer')
    expect(wrapper.text()).toContain('Paracetamol')

    const allergyTab = wrapper.findAll('[role="tab"]').find((el) => el.text().includes('ALERGI'))
    await allergyTab.trigger('click')
    expect(wrapper.text()).toContain('Obat: Penisilin')

    await wrapper.find('#allergy-note').setValue('Debu')
    await wrapper.find('.btn-save-allergy').trigger('click')
    await flushPromises()

    expect(examinationService.saveAllergies).toHaveBeenCalledWith('22', {
      allergy_note: 'Debu',
      notes: 'Debu',
    })
    expect(wrapper.find('#allergy-note').element.value).toBe('Debu')
  })
})
