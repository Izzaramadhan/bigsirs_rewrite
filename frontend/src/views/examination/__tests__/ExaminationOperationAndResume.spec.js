import { describe, it, expect, vi, beforeEach } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import ExaminationPatientView from '../ExaminationPatientView.vue'
import { useExaminationWorkspace } from '@/composables/examination/useExaminationWorkspace'
import examinationService from '@/services/examination/examination.service'
import lookupService from '@/services/lookup.service'

const mockPush = vi.fn()

vi.mock('vue-router', () => ({
  useRoute: () => ({
    params: { id: '77' },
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
    addSurgerySchedule: vi.fn(),
    updateSurgerySchedule: vi.fn(),
    deleteSurgerySchedule: vi.fn(),
    addVkLog: vi.fn(),
    updateVkLog: vi.fn(),
    deleteVkLog: vi.fn(),
    addSurgeryReport: vi.fn(),
    updateSurgeryReport: vi.fn(),
    deleteSurgeryReport: vi.fn(),
    saveResume: vi.fn(),
  },
}))

vi.mock('@/services/lookup.service', () => ({
  default: {
    getDoctors: vi.fn(),
    getEmployees: vi.fn(),
    getWarehouses: vi.fn(),
    getMedicationSignas: vi.fn(),
    getMedicinePackages: vi.fn(),
    getLaboratoryGroups: vi.fn(),
    getRadiologyGroups: vi.fn(),
    getSpecializations: vi.fn(),
    getBeds: vi.fn(),
    getFollowUpHandlings: vi.fn(),
  },
}))

describe('Examination Part 6: Operasi dan Resume Medis', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    lookupService.getDoctors.mockResolvedValue({ data: [{ id: 1, name: 'dr. Hendra Bedah, Sp.B' }] })
    lookupService.getEmployees.mockResolvedValue({
      data: [{ id: 9, person: { nama: 'Ns. Budi, S.Kep' }, position: { jabatan: 'Perawat Pelaksana' } }],
    })
    lookupService.getWarehouses.mockResolvedValue([{ id: 3, name: 'Depo Farmasi', is_active: true }])
    lookupService.getMedicationSignas.mockResolvedValue([{ id: 1, name: '3 x 1' }])
    lookupService.getMedicinePackages.mockResolvedValue([{ id: 2, name: 'Paket Dasar', is_active: true }])
    lookupService.getLaboratoryGroups.mockResolvedValue([{ id: 4, name: 'Darah Rutin', is_active: true }])
    lookupService.getRadiologyGroups.mockResolvedValue([{ id: 5, name: 'Thorax PA', is_active: true }])
    lookupService.getSpecializations.mockResolvedValue([
      { id: 3, name: 'Bedah Umum', is_active: true },
    ])
    lookupService.getBeds.mockResolvedValue([
      {
        id: 12,
        room_id: 4,
        name: 'Meja Operasi 1',
        display_name: 'Meja Operasi 1 (Ruang OK 1 - IBS)',
        availability: 'kosong',
        is_active: true,
        room: {
          id: 4,
          name: 'Ruang OK 1',
          room_class_id: 2,
          ward: { id: 1, name: 'IBS' },
          room_class: { id: 2, name: 'Kelas OK' },
        },
      },
    ])
    lookupService.getFollowUpHandlings.mockResolvedValue([
      { id: 2, name: 'Kontrol Rawat Jalan', is_active: true },
    ])

    examinationService.get.mockResolvedValue({
      data: {
        id: 77,
        visit_id: 77,
        patient_name: 'Siti Aminah',
        medical_record_number: '000701',
        polyclinic_id: 1,
        polyclinic: 'Poliklinik Umum',
        doctor_id: 1,
        doctor: 'dr. Hendra Bedah, Sp.B',
        guarantor_type: 'UMUM',
        status: 'Sedang Diperiksa',
        service_status: 'Proses',
        service_locked: false,
        allergy_note: 'Amoxicillin',
        visit_history: [],
        procedures: [{ id: 501, code: 'TDK-VK01', name: 'Partus Normal', qty: 1 }],
        diagnoses: [{ id: 601, code: 'K35', name: 'Acute appendicitis', case_type: 'Baru', category: 'Primer' }],
        prescriptions: [],
        lab_orders: [],
        radiology_orders: [],
        surgery_schedules: [],
        vk_logs: [],
        surgery_reports: [],
        resume: {
          follow_up_handling_id: null,
          doctor_id: 1,
          doctor_name: 'dr. Hendra Bedah, Sp.B',
          paramedic_id: 9,
          paramedic_name: 'Ns. Budi, S.Kep',
          final_condition: '',
          discharge_instruction: '',
          is_finalized: false,
        },
        staff_availability: { dokter: true, perawat: true, bidan: false, bidan_schema_mapped: false, hais_schema_mapped: false },
      },
    })
  })

  it('menyimpan jadwal operasi IBS, log VK, dan laporan operasi melalui endpoint masing-masing', async () => {
    examinationService.addSurgerySchedule.mockResolvedValue({
      data: {
        id: 81,
        visit_id: 77,
        bed_id: 12,
        bed_name: 'Meja Operasi 1',
        room_name: 'Ruang OK 1',
        room_class_name: 'Kelas OK',
        specialization_id: 3,
        specialization_name: 'Bedah Umum',
        booking_code: 'OP-261211-ABC123',
        scheduled_at: '2026-12-12 10:00:00',
        procedure_type: 'Apendektomi',
        is_performed: false,
        can_edit: true,
        can_cancel: true,
      },
    })
    examinationService.addVkLog.mockResolvedValue({
      data: { id: 91, visit_id: 77, procedure_order_id: 501, procedure_name: 'Partus Normal', qty: 1, time: '08:00:00' },
    })
    examinationService.addSurgeryReport.mockResolvedValue({
      data: { id: 101, visit_id: 77, surgeon_id: 1, surgeon_name: 'dr. Hendra Bedah, Sp.B', findings: 'Operasi lancar' },
    })

    const wrapper = mount(ExaminationPatientView)
    await flushPromises()

    // 1. OPERASI -> IBS
    await wrapper.findAll('button').find((b) => b.text().includes('OPERASI')).trigger('click')
    await wrapper.findAll('button').find((b) => b.text().trim() === 'IBS').trigger('click')
    await flushPromises()

    await wrapper.find('#ibs-spesialisasi').trigger('click')
    await wrapper.findAll('.clinical-select-popover button').find((o) => o.text().includes('Bedah Umum')).trigger('click')
    await wrapper.find('#ibs-tindakan').setValue('Apendektomi')
    await wrapper.find('#ibs-bed').trigger('click')
    await wrapper.findAll('.clinical-select-popover button').find((o) => o.text().includes('Meja Operasi 1')).trigger('click')
    await wrapper.find('.btn-save-ibs').trigger('click')
    await flushPromises()

    expect(examinationService.addSurgerySchedule).toHaveBeenCalledWith(
      '77',
      expect.objectContaining({
        bed_id: 12,
        specialization_id: 3,
        procedure_type: 'Apendektomi',
        idempotency_key: expect.stringMatching(/^ibs-/),
      }),
    )

    // 2. OPERASI -> VK
    await wrapper.findAll('button').find((b) => b.text().includes('OPERASI')).trigger('click')
    await wrapper.findAll('button').find((b) => b.text().trim() === 'VK').trigger('click')
    await flushPromises()

    await wrapper.find('#vk-procedure').trigger('click')
    await wrapper.findAll('.clinical-select-popover button').find((o) => o.text().includes('Partus Normal')).trigger('click')
    await wrapper.find('.btn-save-vk').trigger('click')
    await flushPromises()

    expect(examinationService.addVkLog).toHaveBeenCalledWith(
      '77',
      expect.objectContaining({
        procedure_order_id: 501,
        qty: 1,
        idempotency_key: expect.stringMatching(/^vk-/),
      }),
    )

    // 3. OPERASI -> LAPORAN OPERASI
    await wrapper.findAll('button').find((b) => b.text().includes('OPERASI')).trigger('click')
    await wrapper.findAll('button').find((b) => b.text().trim() === 'LAPORAN OPERASI').trigger('click')
    await flushPromises()

    await wrapper.find('#laporan-operasi-text').setValue('Operasi lancar')
    await wrapper.find('.btn-save-oprep').trigger('click')
    await flushPromises()

    expect(examinationService.addSurgeryReport).toHaveBeenCalledWith(
      '77',
      expect.objectContaining({
        surgeon_id: 1,
        findings: 'Operasi lancar',
        idempotency_key: expect.stringMatching(/^oprep-/),
      }),
    )
  })

  it('memuat ref_penanganan_lanjutan untuk Resume Medis dan memfinalisasi kunjungan ke server', async () => {
    examinationService.saveResume.mockResolvedValue({
      data: {
        id: 77,
        visit_id: 77,
        patient_name: 'Siti Aminah',
        medical_record_number: '000701',
        doctor_id: 1,
        doctor: 'dr. Hendra Bedah, Sp.B',
        status: 'Selesai',
        service_status: 'Ya',
        service_locked: true,
        diagnoses: [{ id: 601, code: 'K35', name: 'Acute appendicitis' }],
        resume: {
          follow_up_handling_id: 2,
          follow_up_handling_name: 'Kontrol Rawat Jalan',
          doctor_id: 1,
          doctor_name: 'dr. Hendra Bedah, Sp.B',
          verified_at: '2026-12-11 10:00:00',
          is_finalized: true,
        },
      },
    })

    const wrapper = mount(ExaminationPatientView)
    await flushPromises()

    await wrapper.findAll('button').find((b) => b.text().includes('RESUME')).trigger('click')
    await flushPromises()

    await wrapper.find('#res-disposition').trigger('click')
    await wrapper.findAll('.clinical-select-popover button').find((o) => o.text().includes('Kontrol Rawat Jalan')).trigger('click')
    await wrapper.find('#res-condition').setValue('Membaik')
    await wrapper.find('#res-instruction').setValue('Kontrol 7 hari lagi')
    await wrapper.find('.btn-complete-exam').trigger('click')
    await flushPromises()

    expect(examinationService.saveResume).toHaveBeenCalledWith(
      '77',
      expect.objectContaining({
        follow_up_handling_id: 2,
        doctor_id: 1,
        final_condition: 'Membaik',
        discharge_instruction: 'Kontrol 7 hari lagi',
        finalize: true,
      }),
    )
    expect(wrapper.find('.resume-locked-banner').exists()).toBe(true)
  })

  it('menolak finalisasi resume ketika diagnosis utama (Primer/Utama) belum ada (AC-RSM-02)', async () => {
    const baseData = (await examinationService.get('77')).data
    examinationService.get.mockResolvedValueOnce({
      data: {
        ...baseData,
        diagnoses: [{ id: 602, code: 'Z00', name: 'General exam', type: 'Sekunder', kategori: 'Sekunder' }],
      },
    })

    const wrapper = mount(ExaminationPatientView)
    await flushPromises()

    await wrapper.findAll('button').find((b) => b.text().includes('RESUME')).trigger('click')
    await flushPromises()

    await wrapper.find('#res-disposition').trigger('click')
    await wrapper.findAll('.clinical-select-popover button').find((o) => o.text().includes('Kontrol Rawat Jalan')).trigger('click')
    await wrapper.find('.btn-complete-exam').trigger('click')
    await flushPromises()

    expect(examinationService.saveResume).not.toHaveBeenCalled()
    expect(wrapper.text()).toContain('Diagnosis Utama (ICD-10 Primer)')

    // Setelah diagnosis utama ada namun kondisi akhir & instruksi pulang kosong tetap ditolak
    examinationService.get.mockResolvedValueOnce({ data: baseData })
    const wrapperWithDx = mount(ExaminationPatientView)
    await flushPromises()
    await wrapperWithDx.findAll('button').find((b) => b.text().includes('RESUME')).trigger('click')
    await flushPromises()
    await wrapperWithDx.find('#res-disposition').trigger('click')
    await wrapperWithDx.findAll('.clinical-select-popover button').find((o) => o.text().includes('Kontrol Rawat Jalan')).trigger('click')
    await wrapperWithDx.find('.btn-complete-exam').trigger('click')
    await flushPromises()

    expect(examinationService.saveResume).not.toHaveBeenCalled()
    expect(wrapperWithDx.text()).toContain('Kondisi Akhir Pasien')
    expect(wrapperWithDx.text()).toContain('Instruksi Pulang')
  })

  it('tidak menampilkan banner finalisasi resume ketika kunjungan Sedang Diperiksa terkunci billing tanpa verifikasi DPJP', async () => {
    const baseData = (await examinationService.get('77')).data
    examinationService.get.mockResolvedValueOnce({
      data: {
        ...baseData,
        status: 'Sedang Diperiksa',
        service_status: 'Proses',
        service_locked: true,
        resume: {
          ...baseData.resume,
          verified_at: null,
          is_finalized: true,
        },
      },
    })

    const wrapper = mount(ExaminationPatientView)
    await flushPromises()

    await wrapper.findAll('button').find((b) => b.text().includes('RESUME')).trigger('click')
    await flushPromises()

    expect(wrapper.find('.resume-locked-banner').exists()).toBe(false)
    expect(wrapper.find('.btn-complete-exam').text()).not.toContain('Telah Selesai')
  })

  it('tidak membuang katalog order saat dimuat bersamaan dengan katalog operasi/resume dan merender Diagnosis Utama serta Golongan Darah Resume secara akurat', async () => {
    const baseData = (await examinationService.get('77')).data
    examinationService.get.mockResolvedValueOnce({
      data: {
        ...baseData,
        blood_type: '',
        procedures: [
          { id: 501, code: 'TDK-VK01', name: 'Partus Normal', qty: 1, doctor_name: 'dr. Hendra Bedah, Sp.B' },
        ],
        dokter: {
          chief_complaint: 'Nyeri perut kanan bawah sejak kemarin',
        },
        diagnoses: [
          { id: 601, code: 'K35', name: 'Acute appendicitis', type: 'Primer', kategori: 'Primer' },
        ],
      },
    })

    const wrapper = mount(ExaminationPatientView)
    await flushPromises()

    await wrapper.findAll('button').find((b) => b.text().includes('RESUME')).trigger('click')
    await flushPromises()

    // P0-03: Katalog order tidak terbuang & loading selesai saat dimuat bersamaan dengan katalog operasi/resume
    const ws = useExaminationWorkspace()
    await Promise.all([ws.loadOrderCatalogs(), ws.loadOperationAndResumeCatalogs()])
    expect(ws.warehouseOptions.value).toHaveLength(1)
    expect(ws.labCatalog.value).toHaveLength(1)
    expect(ws.radiologyCatalog.value).toHaveLength(1)
    expect(ws.followUpHandlingCatalog.value).toHaveLength(1)
    expect(ws.loadingOrderCatalogs.value).toBe(false)

    // P1-01: Diagnosis Utama memakai ICD-10 Primer, bukan chief_complaint; darah kosong '-' bukan 'O'; dokter tindakan tampil
    const text = wrapper.text()
    expect(text).toContain('Diagnosis Utama / Kerja : K35 - Acute appendicitis')
    expect(text).toContain('Nyeri perut kanan bawah sejak kemarin')
    expect(text).toContain('(dr. Hendra Bedah, Sp.B)')
    const bloodRow = wrapper.findAll('.resume-kv-row').find((r) => r.text().includes('Golongan Darah'))
    expect(bloodRow?.text()).toContain('-')
    expect(bloodRow?.text()).not.toContain(': O')
    expect(bloodRow?.text()).not.toContain(':-O')
    const smokeRow = wrapper.findAll('.resume-kv-row').find((r) => r.text().includes('Merokok'))
    expect(smokeRow?.text()).toContain('-')
    expect(smokeRow?.text()).not.toContain('Tidak')
  })
})
