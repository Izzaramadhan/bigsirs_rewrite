import { beforeEach, describe, expect, it, vi } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import AdmissionView from '../AdmissionView.vue'
import AdmissionEditView from '../AdmissionEditView.vue'
import AdmissionPrintModal from '../components/AdmissionPrintModal.vue'
import admissionService from '@/services/admission/admission.service'
import lookupService from '@/services/lookup.service'
import patientService from '@/services/registration/patient.service'

const mockPush = vi.fn()
const mockRoute = {
  params: { id: '10' },
  query: {},
}

vi.mock('vue-router', () => ({
  useRoute: () => mockRoute,
  useRouter: () => ({
    push: mockPush,
  }),
}))

vi.mock('@/services/admission/admission.service', () => ({
  default: {
    list: vi.fn(),
    get: vi.fn(),
    create: vi.fn(),
    update: vi.fn(),
    remove: vi.fn(),
    nextQueue: vi.fn(),
  },
}))

vi.mock('@/services/lookup.service', () => ({
  default: {
    getGuarantors: vi.fn(),
    getPolyclinics: vi.fn(),
    getDoctorsByPolyclinic: vi.fn(),
    getReferralSources: vi.fn(),
  },
}))

vi.mock('@/services/registration/patient.service', () => ({
  default: {
    search: vi.fn(),
    show: vi.fn(),
  },
}))

const sampleAdmission = {
  id: 10,
  visit_id: 21,
  queue_number: '004',
  admission_date: '2026-12-14',
  admission_time: '08:30:00',
  patient_id: 1,
  patient_name: 'Bambang Setyadi',
  medical_record_number: '000001',
  nik: '3471011205860001',
  gender: 'L',
  birth_date: '1986-05-12',
  phone: '081227788991',
  address: 'Jl. Malioboro No. 12',
  polyclinic_id: 1,
  polyclinic_name: 'Poliklinik Umum',
  polyclinic: { id: 1, name: 'Poliklinik Umum', service_type: 'rawat-jalan' },
  doctor_id: 1,
  doctor_name: 'dr. Ahmad Pratama',
  doctor: { id: 1, name: 'dr. Ahmad Pratama' },
  guarantor_id: 2,
  guarantor_name: 'BPJS KESEHATAN',
  guarantor: { id: 2, name: 'BPJS KESEHATAN', type: 'BPJS' },
  insurance_number: '0001234567890',
  referral_source_id: 2,
  referral_name: 'Puskesmas Jetis',
  visit_type: 'rawat-jalan',
  case_type: 'pemeriksaan kasus baru',
  notes: 'Kontrol rutin',
  status: 'Menunggu',
  can_change_clinic: true,
  is_service_locked: false,
  emergency_contact: {
    name: 'Sri Wahyuni',
    relationship: 'Istri',
    phone: '081227788992',
    address: 'Jl. Malioboro No. 12',
  },
}

describe('AdmissionView & AdmissionEditView (API Integration)', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    mockRoute.params = { id: '10' }
    mockRoute.query = {}

    lookupService.getGuarantors.mockResolvedValue([
      { id: 1, name: 'UMUM', type: 'UMUM' },
      { id: 2, name: 'BPJS KESEHATAN', type: 'BPJS' },
    ])
    lookupService.getPolyclinics.mockResolvedValue([
      { id: 1, name: 'Poliklinik Umum', service_type: 'rawat-jalan', is_active: true },
      { id: 2, name: 'Poliklinik Gigi', service_type: 'rawat-jalan', is_active: true },
    ])
    lookupService.getReferralSources.mockResolvedValue([
      { id: 1, code: 'DS', name: 'Datang Sendiri' },
      { id: 2, code: 'FKTP', name: 'FKT Primer' },
    ])
    const doctorsList = [{ id: 1, name: 'dr. Ahmad Pratama', label: 'dr. Ahmad Pratama — Penyakit Dalam' }]
    doctorsList.meta = { has_assigned_doctors: true, total_assigned_doctors: 1, available_on_schedule: 1 }
    lookupService.getDoctorsByPolyclinic.mockResolvedValue(doctorsList)

    admissionService.list.mockResolvedValue({
      data: [sampleAdmission],
      meta: { current_page: 1, last_page: 1, per_page: 10, total: 1, from: 1, to: 1 },
    })
    admissionService.get.mockResolvedValue({ data: sampleAdmission })
    admissionService.nextQueue.mockResolvedValue({ data: { next_queue_number: '005' } })
  })

  it('loads server admissions, searches old patients, and submits a new admission with server queue number', async () => {
    patientService.search.mockResolvedValue({
      data: [
        {
          id: 1,
          medical_record_number: '000001',
          nik: '3471011205860001',
          name: 'Bambang Setyadi',
          birth_date: '1986-05-12',
          gender: 'L',
          phone: '081227788991',
          address: 'Jl. Malioboro No. 12',
          guarantor: { id: 2, name: 'BPJS KESEHATAN', type: 'BPJS' },
        },
      ],
      meta: { current_page: 1, last_page: 1, per_page: 10, total: 1, from: 1, to: 1 },
    })
    patientService.show.mockResolvedValue({
      data: {
        id: 1,
        medical_record_number: '000001',
        nik: '3471011205860001',
        name: 'Bambang Setyadi',
        gender: 'L',
        guarantor: { id: 2, name: 'BPJS KESEHATAN', type: 'BPJS' },
        insurance_number: '0001234567890',
        has_unpaid_bills: false,
      },
    })
    admissionService.create.mockResolvedValue({
      data: { ...sampleAdmission, id: 99, visit_id: 199, queue_number: '005' },
    })

    const wrapper = mount(AdmissionView, {
      global: { stubs: { AppToast: true, Teleport: true } },
    })
    await flushPromises()

    expect(wrapper.text()).toContain('Bambang Setyadi')
    expect(wrapper.text()).toContain('Poliklinik Umum')

    await wrapper.find('input#old-patient-query').setValue('Bambang')
    await wrapper.find('form.old-patient-search-form').trigger('submit.prevent')
    await flushPromises()

    expect(wrapper.find('.search-results-panel').text()).toContain('Bambang Setyadi')
    await wrapper.find('.btn-admit-patient').trigger('click')
    await flushPromises()

    expect(wrapper.find('#add-poly').exists()).toBe(true)
    await wrapper.find('#add-poly').setValue('1')
    await flushPromises()

    expect(wrapper.text()).toContain('005')
    await wrapper.find('#add-doctor').setValue('1')
    await wrapper.find('.modal-footer .btn-primary').trigger('click')
    await flushPromises()

    expect(admissionService.create).toHaveBeenCalledWith(
      expect.objectContaining({
        patient_id: 1,
        polyclinic_id: 1,
        doctor_id: 1,
        guarantor_id: 2,
      }),
    )
  })

  it('loads edit record by ID and updates in place with visit_id', async () => {
    admissionService.update.mockResolvedValue({ data: sampleAdmission })

    const wrapper = mount(AdmissionEditView, {
      global: { stubs: { AppToast: true, Teleport: true } },
    })
    await flushPromises()

    expect(admissionService.get).toHaveBeenCalledWith(10)
    expect(wrapper.text()).toContain('No. Antrean: 004')
    expect(wrapper.find('#edit-referral-name').element.value).toBe('Puskesmas Jetis')

    await wrapper.find('#edit-guarantor').setValue('1')
    expect(wrapper.find('#edit-insurance-number').element.disabled).toBe(true)

    await wrapper.find('#edit-guarantor').setValue('2')
    expect(wrapper.find('#edit-insurance-number').element.disabled).toBe(false)

    await wrapper.find('#edit-referral-name').setValue('Puskesmas Banguntapan I')
    await wrapper.find('form.edit-admission-form').trigger('submit.prevent')
    await flushPromises()

    expect(admissionService.update).toHaveBeenCalledWith(
      '10',
      expect.objectContaining({
        visit_id: 21,
        polyclinic_id: 1,
        doctor_id: 1,
        referral_name: 'Puskesmas Banguntapan I',
      }),
    )
  })

  it('shows error state and never displays another admission when URL ID is missing or 404', async () => {
    mockRoute.params = { id: '999999' }
    admissionService.get.mockRejectedValue({
      response: { status: 404, data: { message: 'Data admisi tidak ditemukan.' } },
    })

    const wrapper = mount(AdmissionEditView, {
      global: { stubs: { AppToast: true, Teleport: true } },
    })
    await flushPromises()

    expect(wrapper.text()).toContain('Gagal memuat data admisi.')
    expect(wrapper.text()).toContain('Data admisi tidak ditemukan.')
    expect(wrapper.find('form.edit-admission-form').exists()).toBe(false)
  })

  it('renders server-recorded queue number on print modal card', () => {
    const wrapper = mount(AdmissionPrintModal, {
      props: {
        isOpen: true,
        admission: sampleAdmission,
        documentType: 'No. Antrean',
      },
    })

    expect(wrapper.find('.ticket-queue-number').text()).toBe('004')
    expect(wrapper.text()).toContain('Poliklinik Umum')
    expect(wrapper.text()).toContain('dr. Ahmad Pratama')
    expect(wrapper.text()).not.toContain('simulasi frontend')
  })

  it('requires clinic transfer reason and locks guarantor/datetime when visit is locked', async () => {
    admissionService.get.mockResolvedValueOnce({
      data: {
        ...sampleAdmission,
        is_service_locked: true,
        can_change_clinic: false,
        cannot_change_reason: 'Pelayanan pasien sudah selesai.',
      },
    })

    const lockedWrapper = mount(AdmissionEditView, {
      global: { stubs: { AppToast: true, Teleport: true } },
    })
    await flushPromises()

    expect(lockedWrapper.find('#edit-guarantor').element.disabled).toBe(true)
    expect(lockedWrapper.find('#edit-admission-datetime').element.disabled).toBe(true)

    // Sibling visit locked (is_header_locked: true on open visit) also locks shared guarantor/insurance/datetime
    admissionService.get.mockResolvedValueOnce({
      data: {
        ...sampleAdmission,
        is_service_locked: false,
        is_header_locked: true,
        can_change_clinic: true,
      },
    })
    const headerLockedWrapper = mount(AdmissionEditView, {
      global: { stubs: { AppToast: true, Teleport: true } },
    })
    await flushPromises()
    expect(headerLockedWrapper.find('#edit-guarantor').element.disabled).toBe(true)
    expect(headerLockedWrapper.find('#edit-insurance-number').element.disabled).toBe(true)
    expect(headerLockedWrapper.find('#edit-admission-datetime').element.disabled).toBe(true)
    expect(headerLockedWrapper.find('#edit-clinic').element.disabled).toBe(false)

    // Unlocked transfer without reason is blocked client-side before API call
    admissionService.get.mockResolvedValueOnce({ data: { ...sampleAdmission, is_service_locked: false } })
    const wrapper = mount(AdmissionEditView, {
      global: { stubs: { AppToast: true, Teleport: true } },
    })
    await flushPromises()

    await wrapper.find('#edit-clinic').setValue('2')
    await flushPromises()
    await wrapper.find('#edit-doctor').setValue('1')
    expect(wrapper.find('#edit-clinic-reason').exists()).toBe(true)

    await wrapper.find('form.edit-admission-form').trigger('submit.prevent')
    await flushPromises()
    expect(admissionService.update).not.toHaveBeenCalled()
    expect(wrapper.text()).toContain('Alasan pindah poliklinik wajib diisi')
  })

  it('renders dynamic Code 39 SVG barcode by medical record number and full General Consent', () => {
    const labelA = mount(AdmissionPrintModal, {
      props: {
        isOpen: true,
        admission: { ...sampleAdmission, medical_record_number: '000001' },
        documentType: 'Label Barcode Pasien',
      },
    })
    const labelB = mount(AdmissionPrintModal, {
      props: {
        isOpen: true,
        admission: { ...sampleAdmission, medical_record_number: '000099' },
        documentType: 'Label Barcode Pasien',
      },
    })

    const svgA = labelA.find('svg.barcode-svg')
    const svgB = labelB.find('svg.barcode-svg')
    expect(svgA.exists()).toBe(true)
    expect(svgA.findAll('rect').length).toBeGreaterThan(10)
    expect(labelA.text()).not.toContain('||||||||||')
    const barsA = svgA.findAll('rect').map((r) => `${r.attributes('x')}:${r.attributes('width')}`).join(',')
    const barsB = svgB.findAll('rect').map((r) => `${r.attributes('x')}:${r.attributes('width')}`).join(',')
    expect(barsA).not.toBe(barsB)

    const consent = mount(AdmissionPrintModal, {
      props: {
        isOpen: true,
        admission: sampleAdmission,
        documentType: 'General Consent',
      },
    })
    expect(consent.text()).toContain('Persetujuan Umum Pelayanan Rawat Jalan (General Consent)')
    expect(consent.text()).toContain(sampleAdmission.patient_name)
    expect(consent.text()).toContain('Pasien / Keluarga')
    expect(consent.text()).toContain('Petugas Admisi')
  })
})
