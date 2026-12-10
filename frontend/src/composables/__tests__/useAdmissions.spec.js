import { beforeEach, describe, expect, it, vi } from 'vitest'
import { useAdmissions } from '../useAdmissions'
import admissionService from '@/services/admission/admission.service'
import lookupService from '@/services/lookup.service'

vi.mock('@/services/admission/admission.service', () => ({
  default: {
    list: vi.fn(),
    get: vi.fn(),
    create: vi.fn(),
    update: vi.fn(),
    remove: vi.fn(),
    cancel: vi.fn(),
    nextQueue: vi.fn(),
  },
}))

vi.mock('@/services/lookup.service', () => ({
  default: {
    getGuarantors: vi.fn(),
  },
}))

describe('useAdmissions composable (API-backed)', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    lookupService.getGuarantors.mockResolvedValue([
      { id: 1, name: 'UMUM', type: 'UMUM' },
      { id: 2, name: 'BPJS KESEHATAN', type: 'BPJS' },
    ])
    admissionService.list.mockResolvedValue({
      data: [
        {
          id: 10,
          visit_id: 21,
          queue_number: '001',
          admission_date: '2026-12-14',
          admission_time: '08:30:00',
          patient_name: 'Bambang Setyadi',
          medical_record_number: '000001',
          polyclinic: { id: 1, name: 'Poliklinik Umum' },
          doctor: { id: 1, name: 'dr. Ahmad Pratama' },
          guarantor: { id: 2, name: 'BPJS KESEHATAN', type: 'BPJS' },
          status: 'Menunggu',
        },
      ],
      meta: { current_page: 1, last_page: 1, per_page: 10, total: 1, from: 1, to: 1 },
    })
  })

  it('fetches guarantors and paginated admissions from API', async () => {
    const store = useAdmissions()
    await store.fetchGuarantors()
    const res = await store.fetchAdmissions()

    expect(res.ok).toBe(true)
    expect(store.guarantors.value).toHaveLength(2)
    expect(store.admissionsList.value).toHaveLength(1)
    expect(store.admissionsList.value[0].queue_number).toBe('001')
    expect(store.admissionsList.value[0].visit_id).toBe(21)
    expect(store.pagination.total).toBe(1)
  })

  it('rejects invalid admission ID cleanly without falling back to row 0', async () => {
    const store = useAdmissions()
    await expect(store.fetchAdmissionDetail('abc')).rejects.toMatchObject({
      response: { status: 404 },
    })
    expect(admissionService.get).not.toHaveBeenCalled()
  })

  it('fetches estimated next queue number from API', async () => {
    admissionService.nextQueue.mockResolvedValue({
      data: { polyclinic_id: 1, date: '2026-12-14', next_queue_number: '003' },
    })

    const store = useAdmissions()
    const next = await store.fetchNextQueueNumber(1, '2026-12-14')

    expect(next).toBe('003')
    expect(admissionService.nextQueue).toHaveBeenCalledWith({
      polyclinic_id: 1,
      date: '2026-12-14',
    })
  })

  it('creates, updates, and cancels admission through API', async () => {
    admissionService.create.mockResolvedValue({
      data: {
        id: 15,
        visit_id: 35,
        queue_number: '002',
        patient_name: 'Dewi Lestari',
        polyclinic: { id: 1, name: 'Poliklinik Umum' },
      },
    })
    admissionService.update.mockResolvedValue({
      data: {
        id: 15,
        visit_id: 35,
        queue_number: '001',
        polyclinic: { id: 2, name: 'Poliklinik Gigi' },
      },
    })
    admissionService.remove.mockResolvedValue({})

    const store = useAdmissions()
    const createRes = await store.createAdmissionRecord({ patient_id: 2, polyclinic_id: 1, doctor_id: 1, guarantor_id: 1 })
    expect(createRes.ok).toBe(true)
    expect(createRes.data.queue_number).toBe('002')
    expect(createRes.data.visit_id).toBe(35)

    const updateRes = await store.updateAdmissionRecord(15, { visit_id: 35, polyclinic_id: 2 })
    expect(updateRes.ok).toBe(true)
    expect(updateRes.data.visit_id).toBe(35)

    const cancelRes = await store.cancelAdmissionRecord(15, 'Batal')
    expect(cancelRes.ok).toBe(true)
    expect(admissionService.remove).toHaveBeenCalledWith(15, { reason: 'Batal' })
  })
})
