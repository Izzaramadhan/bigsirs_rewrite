import { describe, it, expect, vi, beforeEach } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import ExaminationView from '../ExaminationView.vue'
import ExaminationPatientView from '../ExaminationPatientView.vue'
import examinationService from '@/services/examination/examination.service'
import lookupService from '@/services/lookup.service'

const mockPush = vi.fn()
let currentRouteId = '11'

vi.mock('vue-router', () => ({
  useRoute: () => ({
    params: { id: currentRouteId },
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
    callPatient: vi.fn(),
    saveAssessment: vi.fn(),
    saveVitals: vi.fn(),
    saveClinical: vi.fn(),
    saveAllergies: vi.fn(),
  },
}))

vi.mock('@/services/lookup.service', () => ({
  default: {
    getPolyclinics: vi.fn(),
    getDoctors: vi.fn(),
    getEmployees: vi.fn(),
  },
}))

describe('Examination Stage 1 Views', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    currentRouteId = '11'
    lookupService.getPolyclinics.mockResolvedValue([
      { id: 1, name: 'Poliklinik Umum' },
    ])
    lookupService.getDoctors.mockResolvedValue({
      data: [{ id: 1, name: 'dr. Ahmad Pratama, Sp.PD' }],
    })
    lookupService.getEmployees.mockResolvedValue({
      data: [
        { id: 1, person: { nama: 'Siti Aminah, S.Kep., Ns' }, position: { jabatan: 'Perawat Pelaksana' } },
        { id: 2, person: { nama: 'Bambang Pratama, S.Farm., Apt' }, position: { jabatan: 'Apoteker' } },
      ],
    })
  })

  it('menampilkan daftar kunjungan dari API dan memperbarui status sebelum navigasi ke RME', async () => {
    examinationService.list.mockResolvedValue({
      data: [
        {
          id: 11,
          visit_id: 11,
          queue_number: '001',
          admission_date: '2026-12-10',
          admission_time: '08:30:00',
          patient_name: 'Budi Santoso',
          medical_record_number: '000101',
          gender: 'L',
          birth_date: '1995-05-12',
          polyclinic: 'Poliklinik Umum',
          doctor: 'dr. Ahmad Pratama, Sp.PD',
          guarantor_type: 'UMUM',
          status: 'Menunggu',
          service_status: 'Tidak',
        },
      ],
      meta: { current_page: 1, last_page: 1, per_page: 10, total: 1, from: 1, to: 1 },
    })
    examinationService.updateStatus.mockResolvedValue({
      data: { id: 11, visit_id: 11, status: 'Sedang Diperiksa', service_status: 'Proses' },
    })

    const wrapper = mount(ExaminationView, {
      global: { stubs: { AppToast: true } },
    })
    await flushPromises()

    expect(wrapper.text()).toContain('Budi Santoso')
    expect(wrapper.text()).toContain('Poliklinik Umum')
    await wrapper.find('.btn-action-exam').trigger('click')
    await flushPromises()

    expect(examinationService.updateStatus).toHaveBeenCalledWith(11, 'Proses')
    expect(mockPush).toHaveBeenCalledWith({
      name: 'clinical.examination-patient',
      params: { id: 11 },
    })
  })

  it('memanggil endpoint call server saat tombol panggil antrean diklik dan menampilkan status Dipanggil', async () => {
    examinationService.list.mockResolvedValue({
      data: [
        {
          id: 11,
          visit_id: 11,
          queue_number: '001',
          queue_called: false,
          queue_call_status: 'Menunggu',
          admission_date: '2026-12-10',
          admission_time: '08:30:00',
          patient_name: 'Budi Santoso',
          medical_record_number: '000101',
          gender: 'L',
          birth_date: '1995-05-12',
          polyclinic: 'Poliklinik Umum',
          doctor: 'dr. Ahmad Pratama, Sp.PD',
          guarantor_type: 'UMUM',
          status: 'Menunggu',
          service_status: 'Tidak',
        },
      ],
      meta: { current_page: 1, last_page: 1, per_page: 10, total: 1, from: 1, to: 1 },
    })
    examinationService.callPatient.mockResolvedValue({
      data: {
        id: 11,
        visit_id: 11,
        queue_called: true,
        queue_call_status: 'Dipanggil',
        status: 'Menunggu',
      },
    })

    const wrapper = mount(ExaminationView, {
      global: { stubs: { AppToast: true } },
    })
    await flushPromises()

    expect(wrapper.find('.pill-queue-called').exists()).toBe(false)
    await wrapper.find('.btn-action-call').trigger('click')
    await flushPromises()

    expect(examinationService.callPatient).toHaveBeenCalledWith(11)
    expect(wrapper.find('.pill-queue-called').text()).toBe('Dipanggil')
  })

  it('menampilkan state error 404 tanpa fallback ke data kunjungan lain saat ID salah', async () => {
    currentRouteId = '99999'
    examinationService.get.mockRejectedValue({
      response: { status: 404, data: { message: 'Data kunjungan pasien tidak ditemukan.' } },
    })

    const wrapper = mount(ExaminationPatientView, {
      global: { stubs: { AppToast: true } },
    })
    await flushPromises()

    expect(wrapper.text()).toContain('Gagal Memuat Data Kunjungan')
    expect(wrapper.find('.patient-info-card').exists()).toBe(false)
  })

  it('memuat detail visit, memfilter pegawai perawat saja, menonaktifkan bidan, dan menyimpan asesmen dokter & alergi', async () => {
    const visitDetailPayload = {
      data: {
        id: 11,
        visit_id: 11,
        admission_id: 2,
        patient_id: 3,
        queue_number: '001',
        medical_record_number: '000101',
        patient_name: 'Budi Santoso',
        gender: 'L',
        birth_place: 'Sleman',
        birth_date: '1995-05-12',
        address: 'Jl. Kaliurang',
        guarantor_type: 'UMUM',
        polyclinic: 'Poliklinik Umum',
        doctor_id: 1,
        doctor: 'dr. Ahmad Pratama, Sp.PD',
        status: 'Sedang Diperiksa',
        service_status: 'Proses',
        service_locked: false,
        allergy_note: '',
        staff_availability: { dokter: true, perawat: true, bidan: false, bidan_schema_mapped: false },
        visit_history: [
          {
            id: 9,
            visit_datetime: '01-12-2026 09:00',
            units: ['Poliklinik Umum'],
            doctor: 'dr. Ahmad Pratama, Sp.PD',
            subjective: 'Kontrol',
            objective: 'TD: 120/80 mmHg',
            diagnosis: '-',
            assessment: 'Sehat',
            procedures: [],
            prescriptions: [],
            notes: '-',
          },
        ],
        vitals: null,
        clinical_examination: null,
        soap: null,
        physical: null,
        dokter: { chief_complaint: '', ppa_instruction: '', dpjp_id: 1, dpjp: 'dr. Ahmad Pratama, Sp.PD' },
        nursing: { nurse_id: null, chief_complaint: '', smoking: 'Tidak', general_condition: 'Compos mentis', physical_exam_note: '', advice: '' },
      },
    }
    examinationService.get.mockResolvedValue(visitDetailPayload)
    examinationService.saveAllergies.mockResolvedValue({ data: { allergy_note: 'Debu' } })
    examinationService.saveAssessment.mockResolvedValue({
      data: {
        ...visitDetailPayload.data,
        vitals: { systole: '120', diastole: '80' },
        dokter: { chief_complaint: 'Batuk kering', ppa_instruction: '', dpjp_id: 1, dpjp: 'dr. Ahmad Pratama, Sp.PD' },
      },
    })

    const wrapper = mount(ExaminationPatientView, {
      global: { stubs: { AppToast: true } },
    })
    await flushPromises()

    expect(wrapper.text()).toContain('Budi Santoso')
    expect(wrapper.findAll('.history-row-btn')).toHaveLength(1)

    // Alergi
    await wrapper.findAll('.clinical-tabs-bar [role="tab"]')[1].trigger('click')
    await wrapper.find('#allergy-note').setValue('Debu')
    await wrapper.find('.btn-save-allergy').trigger('click')
    await flushPromises()
    expect(examinationService.saveAllergies).toHaveBeenCalledWith('11', { allergy_note: 'Debu', notes: 'Debu' })

    // Sub-tab Bidan harus nonaktif karena tidak ada bidan/skema
    await wrapper.findAll('.clinical-tabs-bar [role="tab"]')[2].trigger('click')
    await wrapper.findAll('.tab-dropdown-item')[0].trigger('click')
    expect(wrapper.find('.btn-save-bidan').attributes('disabled')).toBeDefined()

    // Sub-tab Perawat hanya boleh menampilkan Perawat Pelaksana (bukan Apoteker)
    await wrapper.findAll('.clinical-tabs-bar [role="tab"]')[2].trigger('click')
    await wrapper.findAll('.tab-dropdown-item')[2].trigger('click')
    const nurseOptions = wrapper.findAll('#nurse-staff-id option').map((o) => o.text())
    expect(nurseOptions.some((t) => t.includes('Siti Aminah'))).toBe(true)
    expect(nurseOptions.some((t) => t.includes('Bambang Pratama'))).toBe(false)

    // Sub-tab Dokter simpan vitals + clinical
    await wrapper.findAll('.clinical-tabs-bar [role="tab"]')[2].trigger('click')
    await wrapper.findAll('.tab-dropdown-item')[1].trigger('click')
    await wrapper.find('#dokter-sistole').setValue('120')
    await wrapper.find('#dokter-diastole').setValue('80')
    await wrapper.find('#dokter-keluhan').setValue('Batuk kering')
    await wrapper.find('.btn-save-dokter').trigger('click')
    await flushPromises()

    expect(examinationService.saveAssessment).toHaveBeenCalledWith(
      '11',
      expect.objectContaining({
        role: 'dokter',
        chief_complaint: 'Batuk kering',
        vitals: expect.objectContaining({ systole: 120, diastole: 80 }),
      }),
    )
  })
})
