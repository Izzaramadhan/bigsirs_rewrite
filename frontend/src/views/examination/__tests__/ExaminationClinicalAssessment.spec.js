import { describe, it, expect, vi, beforeEach } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import { reactive } from 'vue'
import ExaminationPatientView from '../ExaminationPatientView.vue'
import ExaminationSliceHais from '../components/patient/ExaminationSliceHais.vue'
import examinationService from '@/services/examination/examination.service'
import lookupService from '@/services/lookup.service'

const mockPush = vi.fn()
const mockRoute = reactive({
  params: { id: '11' },
})

vi.mock('vue-router', () => ({
  useRoute: () => mockRoute,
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

const makeVisitPayload = (id, name) => ({
  data: {
    id,
    visit_id: id,
    patient_name: name,
    medical_record_number: `00010${id}`,
    polyclinic: 'Poliklinik Umum',
    doctor_id: 1,
    doctor: 'dr. Ahmad Pratama, Sp.PD',
    guarantor_type: 'UMUM',
    status: 'Sedang Diperiksa',
    service_status: 'Proses',
    service_locked: false,
    allergy_note: '',
    staff_availability: {
      dokter: true,
      perawat: true,
      bidan: false,
      bidan_schema_mapped: false,
      hais_schema_mapped: false,
    },
    hais_mapping: {
      status_note: 'Monitor HAIs baca-saja: log evaluasi bertanggal belum memiliki tabel detail di SIMRS.',
    },
    visit_history: [],
    vitals: null,
    dokter: { chief_complaint: '', ppa_instruction: '', dpjp_id: 1, dpjp: 'dr. Ahmad Pratama, Sp.PD' },
    nursing: { nurse_id: null, chief_complaint: '', smoking: '', general_condition: '', physical_exam_note: '', advice: '' },
  },
})

describe('Examination Part 2: Asesmen Dokter, Perawat, Bidan, dan HAIS', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    mockRoute.params.id = '11'
    lookupService.getDoctors.mockResolvedValue({ data: [{ id: 1, name: 'dr. Ahmad Pratama, Sp.PD' }] })
    lookupService.getEmployees.mockResolvedValue({
      data: [{ id: 5, person: { nama: 'Siti Aminah, S.Kep., Ns' }, position: { jabatan: 'Perawat Pelaksana' } }],
    })
  })

  it('hanya mengirim nilai yang direkam dokter, mendukung simpan ulang, dan menjaga perpindahan visit saat request berlangsung', async () => {
    examinationService.get.mockImplementation(async (id) => {
      if (String(id) === '12') return makeVisitPayload(12, 'Pasien Visit Dua belas')
      return makeVisitPayload(11, 'Pasien Visit Sebelas')
    })

    let resolveSave
    examinationService.saveAssessment
      .mockImplementationOnce(
        () =>
          new Promise((resolve) => {
            resolveSave = resolve
          }),
      )
      .mockResolvedValueOnce({
        data: {
          ...makeVisitPayload(12, 'Pasien Visit Dua belas').data,
          dokter: { chief_complaint: 'Update ulang visit 12', ppa_instruction: '', dpjp_id: 1, dpjp: 'dr. Ahmad Pratama, Sp.PD' },
        },
      })

    const wrapper = mount(ExaminationPatientView, {
      global: { stubs: { AppToast: true } },
    })
    await flushPromises()

    // Masuk ke tab Asesmen Dokter & isi hanya keluhan + sistole
    await wrapper.findAll('.clinical-tabs-bar [role="tab"]')[2].trigger('click')
    await wrapper.findAll('.tab-dropdown-item')[1].trigger('click')
    await wrapper.find('#dokter-sistole').setValue('120')
    await wrapper.find('#dokter-keluhan').setValue('Pusing berputar')

    await wrapper.find('.btn-save-dokter').trigger('click')

    // Pastikan tidak ada default fiktif (physical_general='Baik', gcs='E4V5M6...') yang ikut terkirim
    const sentPayload = examinationService.saveAssessment.mock.calls[0][1]
    expect(sentPayload.role).toBe('dokter')
    expect(sentPayload.physical_general).toBeUndefined()
    expect(sentPayload.consciousness).toBeUndefined()
    expect(sentPayload.vitals.gcs).toBeUndefined()

    // Pindah ke visit 12 saat request visit 11 masih berjalan
    mockRoute.params.id = '12'
    await flushPromises()

    // Selesaikan respons terlambat visit 11 -> tidak boleh menimpa visit 12 maupun membuat tombol simpan macet
    resolveSave({
      data: makeVisitPayload(11, 'Pasien Visit Sebelas').data,
    })
    await flushPromises()

    expect(wrapper.text()).toContain('Pasien Visit Dua belas')
    await wrapper.findAll('.clinical-tabs-bar [role="tab"]')[2].trigger('click')
    await wrapper.findAll('.tab-dropdown-item')[1].trigger('click')

    const saveBtn = wrapper.find('.btn-save-dokter')
    expect(saveBtn.attributes('disabled')).toBeUndefined()

    // Simpan visit 12 sukses & bisa simpan ulang
    await wrapper.find('#dokter-keluhan').setValue('Update ulang visit 12')
    await saveBtn.trigger('click')
    await flushPromises()
    expect(examinationService.saveAssessment).toHaveBeenCalledTimes(2)
    expect(wrapper.find('.btn-save-dokter').attributes('disabled')).toBeUndefined()
  })

  it('menampilkan HAIs dalam mode baca-saja dengan status pemetaan yang jelas', () => {
    const wrapper = mount(ExaminationSliceHais, {
      props: {
        hais: { logs: [], modules: {} },
        canSave: false,
      },
    })

    expect(wrapper.text()).toContain('baca-saja')
    expect(wrapper.find('fieldset').attributes('disabled')).toBeDefined()
    expect(wrapper.find('.btn-save-hais-main').attributes('disabled')).toBeDefined()
  })

  it('mengaktifkan dan menyimpan Asesmen Awal Bidan saat pegawai bidan dan skema tersedia', async () => {
    lookupService.getEmployees.mockResolvedValue({
      data: [
        { id: 5, person: { nama: 'Siti Aminah, S.Kep., Ns' }, position: { jabatan: 'Perawat Pelaksana' } },
        { id: 8, person: { nama: 'Bd. Kartini, A.Md.Keb' }, position: { jabatan: 'Bidan Pelaksana' } },
      ],
    })
    const payload = makeVisitPayload(11, 'Pasien Kebidanan')
    payload.data.staff_availability.bidan = true
    payload.data.staff_availability.bidan_schema_mapped = true
    examinationService.get.mockResolvedValue(payload)
    examinationService.saveAssessment.mockResolvedValue({
      data: {
        ...payload.data,
        midwifery: {
          midwife_id: 8,
          midwife_name: 'Bd. Kartini, A.Md.Keb',
          chief_complaint: 'Kontrol ANC trimester 3',
        },
      },
    })

    const wrapper = mount(ExaminationPatientView, {
      global: { stubs: { AppToast: true } },
    })
    await flushPromises()

    await wrapper.findAll('.clinical-tabs-bar [role="tab"]')[2].trigger('click')
    await wrapper.findAll('.tab-dropdown-item')[0].trigger('click')
    await flushPromises()

    expect(wrapper.find('.btn-save-bidan').attributes('disabled')).toBeUndefined()
    await wrapper.find('#bidan-date').setValue('2026-01-15')
    await wrapper.find('#bidan-hpht').setValue('2026-01-01')
    expect(wrapper.find('#bidan-hpl').element.value).toBe('2026-10-08')
    expect(wrapper.find('#bidan-ga-weeks').element.value).toBe('2')
    expect(wrapper.find('#bidan-ga-days').element.value).toBe('0')

    // Jika tanggal asesmen diubah sebelum HPHT -> HPL tetap tampil, usia kehamilan dikosongkan
    await wrapper.find('#bidan-date').setValue('2025-12-25')
    expect(wrapper.find('#bidan-hpl').element.value).toBe('2026-10-08')
    expect(wrapper.find('#bidan-ga-weeks').element.value).toBe('')
    expect(wrapper.find('#bidan-ga-days').element.value).toBe('')

    // Kembalikan ke tanggal valid lalu kosongkan HPHT -> HPL dan usia kehamilan dibersihkan
    await wrapper.find('#bidan-date').setValue('2026-01-15')
    expect(wrapper.find('#bidan-ga-weeks').element.value).toBe('2')
    await wrapper.find('#bidan-hpht').setValue('')
    expect(wrapper.find('#bidan-hpl').element.value).toBe('')
    expect(wrapper.find('#bidan-ga-weeks').element.value).toBe('')
    expect(wrapper.find('#bidan-ga-days').element.value).toBe('')

    await wrapper.find('#bidan-chief-complaint').setValue('Kontrol ANC trimester 3')
    await wrapper.find('#bidan-midwife').setValue('8')
    await wrapper.find('.btn-save-bidan').trigger('click')
    await flushPromises()

    expect(examinationService.saveAssessment).toHaveBeenCalledWith(
      '11',
      expect.objectContaining({
        role: 'bidan',
        midwife_id: 8,
        chief_complaint: 'Kontrol ANC trimester 3',
      }),
    )
  })
})
