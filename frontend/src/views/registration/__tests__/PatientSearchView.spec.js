import { describe, it, expect, beforeEach, vi } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import PatientSearchView from '../PatientSearchView.vue'
import patientService from '@/services/registration/patient.service'
import lookupService from '@/services/lookup.service'

const mockPush = vi.fn()
vi.mock('vue-router', () => ({
  useRouter: () => ({ push: mockPush }),
}))

vi.mock('@/services/registration/patient.service', () => ({
  default: {
    list: vi.fn(),
    search: vi.fn(),
    show: vi.fn(),
    create: vi.fn(),
  },
}))

vi.mock('@/services/lookup.service', () => ({
  default: {
    getGuarantors: vi.fn(),
  },
}))

const sampleRow = {
  id: 11,
  medical_record_number: '000011',
  nik: '3471011205860001',
  name: 'Bambang Setyadi',
  birth_date: '1986-05-12',
  gender: 'L',
  phone: '081227788991',
  address: 'Jl. Malioboro No. 12',
  guarantor: { id: 1, name: 'UMUM', type: 'UMUM' },
  registered_at: '2026-12-10',
  is_active: true,
}

describe('PatientSearchView', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    lookupService.getGuarantors.mockResolvedValue([
      { id: 1, name: 'UMUM', type: 'UMUM' },
      { id: 2, name: 'BPJS KESEHATAN', type: 'BPJS' },
    ])
    patientService.list.mockResolvedValue({
      data: [sampleRow],
      meta: { current_page: 1, per_page: 10, last_page: 1, total: 1, from: 1, to: 1 },
    })
  })

  it('loads patient directory and guarantor lookup from backend without mock admission state', async () => {
    const wrapper = mount(PatientSearchView, {
      global: { stubs: { Teleport: true } },
    })
    await flushPromises()

    expect(lookupService.getGuarantors).toHaveBeenCalled()
    expect(patientService.list).toHaveBeenCalledWith(
      { page: 1, per_page: 10, sort: 'registered_at', direction: 'desc' },
      expect.any(Object),
    )
    expect(wrapper.text()).toContain('DAFTAR PASIEN TERDAFTAR')
    expect(wrapper.text()).toContain('Bambang Setyadi')
    expect(wrapper.text()).toContain('000011')
    expect(wrapper.find('select#reg-guarantor-filter').text()).toContain('BPJS KESEHATAN')
  })

  it('searches via backend, loads detail modal by ID, and shows non-simulated KYC notice', async () => {
    patientService.search.mockResolvedValue({
      data: [sampleRow],
      meta: { current_page: 1, per_page: 15, last_page: 1, total: 1, from: 1, to: 1 },
    })
    patientService.show.mockResolvedValue({
      data: {
        ...sampleRow,
        birth_place: 'Yogyakarta',
        nationality: 'WNI',
        region: {
          province: { id: '02', name: 'DI Yogyakarta' },
          regency: { id: '0201', name: 'Kota Yogyakarta' },
          district: { id: '0201001', name: 'Gedongtengen' },
          village: { id: '5', name: 'Sosromenduran' },
        },
        education: { id: 1, name: 'S1' },
        occupation: { id: 2, name: 'Pegawai Swasta' },
        allergies: { status: 'tidak', notes: null },
        fast_track: false,
        emergency_contact: { name: 'Sri', relationship: 'Istri', phone: '08123', address: 'Yogya' },
      },
    })

    const wrapper = mount(PatientSearchView, {
      global: { stubs: { Teleport: true } },
    })
    await flushPromises()

    await wrapper.find('input#reg-patient-query').setValue('000011')
    await wrapper.find('form.patient-search-form').trigger('submit.prevent')
    await flushPromises()

    expect(patientService.search).toHaveBeenCalledWith(
      { page: 1, per_page: 15, q: '000011' },
      expect.any(Object),
    )
    expect(wrapper.find('.search-results-panel').text()).toContain('Bambang Setyadi')

    await wrapper.find('.search-results-panel button.btn-detail-sm').trigger('click')
    await flushPromises()

    expect(patientService.show).toHaveBeenCalledWith(11, expect.any(Object))
    expect(wrapper.text()).toContain('Sosromenduran, Gedongtengen, Kota Yogyakarta, DI Yogyakarta')

    await wrapper.find('button.btn-register-patient').trigger('click')
    expect(mockPush).toHaveBeenCalledWith('/pendaftaran/baru')

    await wrapper.find('button.btn-satusehat-kyc').trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('Status Integrasi: Belum Terhubung')
    expect(wrapper.text()).not.toContain('Terverifikasi SatuSehat KYC')
  })

  it('filters patient directory by guarantor_id from lookup', async () => {
    const wrapper = mount(PatientSearchView, {
      global: { stubs: { Teleport: true } },
    })
    await flushPromises()

    await wrapper.find('select#reg-guarantor-filter').setValue('2')
    await flushPromises()

    expect(patientService.list).toHaveBeenLastCalledWith(
      { page: 1, per_page: 10, sort: 'registered_at', direction: 'desc', guarantor_id: 2 },
      expect.any(Object),
    )
  })

  it('ignores stale detail response when closing Patient A and opening Patient B', async () => {
    const rowB = {
      ...sampleRow,
      id: 22,
      medical_record_number: '000022',
      name: 'Siti Aminah',
    }
    patientService.list.mockResolvedValue({
      data: [sampleRow, rowB],
      meta: { current_page: 1, per_page: 10, last_page: 1, total: 2, from: 1, to: 2 },
    })

    let resolveA
    let resolveB
    patientService.show
      .mockImplementationOnce(() => new Promise((r) => { resolveA = r }))
      .mockImplementationOnce(() => new Promise((r) => { resolveB = r }))

    const wrapper = mount(PatientSearchView, {
      global: { stubs: { Teleport: true } },
    })
    await flushPromises()

    const detailButtons = wrapper.findAll('button.btn-detail-sm')
    await detailButtons[0].trigger('click')
    await wrapper.find('button[aria-label="Tutup modal"]').trigger('click')
    await detailButtons[1].trigger('click')

    resolveB({ data: rowB })
    await flushPromises()
    expect(wrapper.text()).toContain('Siti Aminah')

    // Late response for Patient A must NOT overwrite Patient B in the modal
    resolveA({ data: sampleRow })
    await flushPromises()
    expect(wrapper.text()).toContain('Siti Aminah')
    expect(wrapper.find('#patient-detail-title').text()).toBe('Siti Aminah')

    const admitBtn = wrapper.findAll('button').find((b) => b.text().includes('Lanjut ke Admisi'))
    await admitBtn.trigger('click')
    expect(mockPush).toHaveBeenCalledWith({ path: '/admisi', query: { patient_id: 22 } })
  })
})
