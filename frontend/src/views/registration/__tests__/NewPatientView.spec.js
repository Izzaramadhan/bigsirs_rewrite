import { describe, it, expect, beforeEach, vi } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import NewPatientView from '../NewPatientView.vue'
import lookupService from '@/services/lookup.service'
import patientService from '@/services/registration/patient.service'

const mockPush = vi.fn()
const mockRoute = { params: {} }
vi.mock('vue-router', () => ({
  useRoute: () => mockRoute,
  useRouter: () => ({ push: mockPush }),
}))

vi.mock('@/services/lookup.service', () => ({
  default: {
    getProvinces: vi.fn(),
    getRegencies: vi.fn(),
    getDistrictsPage: vi.fn(),
    getVillagesPage: vi.fn(),
    getEducations: vi.fn(),
    getOccupations: vi.fn(),
    getGuarantors: vi.fn(),
  },
}))

vi.mock('@/services/registration/patient.service', () => ({
  default: {
    show: vi.fn(),
    create: vi.fn(),
    update: vi.fn(),
  },
}))

describe('NewPatientView', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    mockRoute.params = {}
    lookupService.getProvinces.mockResolvedValue([{ id: '02', name: 'DI Yogyakarta' }])
    lookupService.getRegencies.mockResolvedValue([{ id: '0201', name: 'Kota Yogyakarta' }])
    lookupService.getDistrictsPage.mockResolvedValue({
      data: [{ id: '0201001', name: 'Gedongtengen' }],
      meta: { current_page: 1, last_page: 2, total: 2 },
    })
    lookupService.getVillagesPage.mockResolvedValue({
      data: [{ id: 10, name: 'Sosromenduran' }],
      meta: { current_page: 1, last_page: 1, total: 1 },
    })
    lookupService.getEducations.mockResolvedValue([{ id: 3, name: 'S1' }])
    lookupService.getOccupations.mockResolvedValue([{ id: 4, name: 'Pegawai Swasta' }])
    lookupService.getGuarantors.mockResolvedValue([
      { id: 1, name: 'UMUM', type: 'UMUM' },
      { id: 2, name: 'BPJS KESEHATAN', type: 'BPJS' },
    ])
  })

  it('loads cascading lookups with IDs, supports paginated districts, and submits atomic registration payload', async () => {
    patientService.create.mockResolvedValue({
      data: {
        id: 42,
        medical_record_number: '000042',
        nik: '3471011205860001',
        name: 'Bambang Setyadi',
        address: 'Jl. Malioboro No. 12',
        guarantor: { id: 1, name: 'UMUM', type: 'UMUM' },
      },
    })

    const wrapper = mount(NewPatientView, {
      global: {
        stubs: { MasterDataPageHeader: true, Teleport: true },
      },
    })
    await flushPromises()

    await wrapper.find('input#nik').setValue('3471011205860001')
    await wrapper.find('input#name').setValue('Bambang Setyadi')
    await wrapper.find('input#birth_place').setValue('Yogyakarta')
    await wrapper.find('input#birth_date').setValue('2000-01-01')
    expect(wrapper.find('.age-badge').text()).toContain('Thn')

    await wrapper.find('textarea#address').setValue('Jl. Malioboro No. 12')
    await wrapper.find('input#phone').setValue('081227788991')

    await wrapper.find('select#province_id').setValue('02')
    await flushPromises()
    expect(lookupService.getRegencies).toHaveBeenCalledWith({ province_id: '02' })

    await wrapper.find('select#regency_id').setValue('0201')
    await flushPromises()
    expect(lookupService.getDistrictsPage).toHaveBeenCalledWith({ regency_id: '0201', page: 1 })
    expect(wrapper.text()).toContain('Muat kecamatan berikutnya (1/2)')

    await wrapper.find('select#district_id').setValue('0201001')
    await flushPromises()
    expect(lookupService.getVillagesPage).toHaveBeenCalledWith({ district_id: '0201001', page: 1 })

    await wrapper.find('select#village_id').setValue('10')
    await wrapper.find('select#education').setValue('3')
    await wrapper.find('select#occupation').setValue('4')
    await wrapper.find('select#guarantor').setValue('1')

    await wrapper.find('form').trigger('submit.prevent')
    await flushPromises()

    expect(patientService.create).toHaveBeenCalledWith(
      expect.objectContaining({
        nik: '3471011205860001',
        province_id: '02',
        regency_id: '0201',
        district_id: '0201001',
        village_id: 10,
        education_id: 3,
        occupation_id: 4,
        guarantor_id: 1,
        insurance_number: null,
      }),
    )
    expect(wrapper.text()).toContain('000042')
  })

  it('displays validation errors when empty and surfaces duplicate NIK 422 without faking IHS', async () => {
    patientService.create.mockRejectedValue({
      response: {
        status: 422,
        data: {
          message: 'Pasien dengan NIK 3471011205860001 sudah terdaftar dalam sistem.',
          errors: { nik: ['Pasien dengan NIK 3471011205860001 sudah terdaftar dalam sistem.'] },
        },
      },
    })

    const wrapper = mount(NewPatientView, {
      global: {
        stubs: { MasterDataPageHeader: true, Teleport: true },
      },
    })
    await flushPromises()

    await wrapper.find('form').trigger('submit.prevent')
    expect(wrapper.findAll('.error-message').length).toBeGreaterThan(0)
    expect(patientService.create).not.toHaveBeenCalled()

    await wrapper.find('input#nik').setValue('3471011205860001')
    await wrapper.find('button.btn-refresh-ihs').trigger('click')
    expect(wrapper.find('input#ihs').element.value).toBe('')
    expect(wrapper.text()).toContain('Integrasi SATUSEHAT belum dikonfigurasi')

    await wrapper.find('input#name').setValue('Bambang Setyadi')
    await wrapper.find('input#birth_place').setValue('Yogyakarta')
    await wrapper.find('input#birth_date').setValue('2000-01-01')
    await wrapper.find('textarea#address').setValue('Jl. Malioboro No. 12')
    await wrapper.find('input#phone').setValue('081227788991')
    await wrapper.find('select#province_id').setValue('02')
    await flushPromises()
    await wrapper.find('select#regency_id').setValue('0201')
    await flushPromises()
    await wrapper.find('select#district_id').setValue('0201001')
    await flushPromises()
    await wrapper.find('select#village_id').setValue('10')
    await wrapper.find('select#guarantor').setValue('1')

    await wrapper.find('form').trigger('submit.prevent')
    await flushPromises()

    expect(wrapper.text()).toContain('sudah terdaftar dalam sistem')
  })

  it('loads existing patient in edit mode and submits update without changing No. RM', async () => {
    mockRoute.params = { id: '42' }
    patientService.show.mockResolvedValue({
      data: {
        id: 42,
        medical_record_number: '000042',
        nik: '3471011205860001',
        name: 'Bambang Setyadi',
        birth_place: 'Yogyakarta',
        birth_date: '2000-01-01',
        gender: 'L',
        nationality: 'WNI',
        address: 'Jl. Malioboro No. 12',
        region: {
          province: { id: '02', name: 'DI Yogyakarta' },
          regency: { id: '0201', name: 'Kota Yogyakarta' },
          district: { id: '0201001', name: 'Gedongtengen' },
          village: { id: '10', name: 'Sosromenduran' },
        },
        phone: '081227788991',
        education: { id: 3, name: 'S1' },
        occupation: { id: 4, name: 'Pegawai Swasta' },
        guarantor: { id: 1, name: 'UMUM', type: 'UMUM' },
        allergies: { status: 'tidak', notes: null },
        fast_track: false,
        patient_category: 'pasien_rs',
        emergency_contact: { name: '', relationship: '', phone: '', address: '' },
      },
    })
    patientService.update.mockResolvedValue({
      data: {
        id: 42,
        medical_record_number: '000042',
        nik: '3471011205860001',
        name: 'Bambang Setyadi Update',
        address: 'Jl. Solo Km 5',
        guarantor: { id: 1, name: 'UMUM', type: 'UMUM' },
      },
    })

    const wrapper = mount(NewPatientView, {
      global: {
        stubs: { MasterDataPageHeader: true, Teleport: true },
      },
    })
    await flushPromises()

    expect(patientService.show).toHaveBeenCalledWith('42', {})
    expect(wrapper.text()).toContain('FORM EDIT PASIEN')
    expect(wrapper.text()).toContain('000042')
    expect(wrapper.find('input#name').element.value).toBe('Bambang Setyadi')

    await wrapper.find('input#name').setValue('Bambang Setyadi Update')
    await wrapper.find('textarea#address').setValue('Jl. Solo Km 5')
    await wrapper.find('form').trigger('submit.prevent')
    await flushPromises()

    expect(patientService.update).toHaveBeenCalledWith(
      '42',
      expect.objectContaining({
        name: 'Bambang Setyadi Update',
        address: 'Jl. Solo Km 5',
      }),
    )
    expect(wrapper.text()).toContain('Data Pasien Berhasil Diperbarui!')
  })

  it('preserves unknow allergy status when editing unrelated patient contact fields', async () => {
    mockRoute.params = { id: '43' }
    patientService.show.mockResolvedValue({
      data: {
        id: 43,
        medical_record_number: '000043',
        nik: '3471011205860099',
        name: 'Pasien Alergi Unknow',
        birth_place: 'Yogyakarta',
        birth_date: '2000-01-01',
        gender: 'P',
        nationality: 'WNI',
        address: 'Jl. Magelang No. 9',
        region: {
          province: { id: '02', name: 'DI Yogyakarta' },
          regency: { id: '0201', name: 'Kota Yogyakarta' },
          district: { id: '0201001', name: 'Gedongtengen' },
          village: { id: '10', name: 'Sosromenduran' },
        },
        phone: '081200000001',
        guarantor: { id: 1, name: 'UMUM', type: 'UMUM' },
        allergies: { status: 'unknow', notes: null },
        fast_track: false,
        patient_category: 'pasien_rs',
        emergency_contact: { name: '', relationship: '', phone: '', address: '' },
      },
    })
    patientService.update.mockResolvedValue({
      data: {
        id: 43,
        medical_record_number: '000043',
        nik: '3471011205860099',
        name: 'Pasien Alergi Unknow',
        phone: '081200009999',
        guarantor: { id: 1, name: 'UMUM', type: 'UMUM' },
        allergies: { status: 'unknow', notes: null },
      },
    })

    const wrapper = mount(NewPatientView, {
      global: {
        stubs: { MasterDataPageHeader: true, Teleport: true },
      },
    })
    await flushPromises()

    await wrapper.find('input#phone').setValue('081200009999')
    await wrapper.find('form').trigger('submit.prevent')
    await flushPromises()

    expect(patientService.update).toHaveBeenCalledWith(
      '43',
      expect.objectContaining({
        phone: '081200009999',
        has_allergy: 'unknow',
        allergy_notes: '',
      }),
    )
  })
})
