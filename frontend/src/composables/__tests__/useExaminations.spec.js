import { describe, it, expect, vi, beforeEach } from 'vitest'
import { useExaminations } from '../useExaminations'
import examinationService from '@/services/examination/examination.service'
import lookupService from '@/services/lookup.service'

vi.mock('@/services/examination/examination.service', () => ({
  default: {
    list: vi.fn(),
    updateStatus: vi.fn(),
    callPatient: vi.fn(),
  },
}))

vi.mock('@/services/lookup.service', () => ({
  default: {
    getPolyclinics: vi.fn(),
  },
}))

describe('useExaminations composable (API Stage 1)', () => {
  beforeEach(() => {
    vi.clearAllMocks()
  })

  it('memuat daftar kunjungan dan metadata paginasi dari API', async () => {
    examinationService.list.mockResolvedValue({
      data: [
        {
          id: 11,
          visit_id: 11,
          queue_number: '001',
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

    const exam = useExaminations()
    const res = await exam.fetchExaminations()

    expect(res.ok).toBe(true)
    expect(exam.paginatedExaminations.value).toHaveLength(1)
    expect(exam.paginatedExaminations.value[0].patient_name).toBe('Budi Santoso')
    expect(exam.paginationInfo.value.total).toBe(1)
    expect(exam.loadError.value).toBe('')
  })

  it('memuat opsi poliklinik aktif dari lookup tanpa fallback mock', async () => {
    lookupService.getPolyclinics.mockResolvedValue([
      { id: 1, name: 'Poliklinik Umum' },
      { id: 2, name: 'Poliklinik Gigi' },
    ])

    const exam = useExaminations()
    await exam.loadPolyclinicOptions()
    expect(exam.polyclinicOptions.value).toEqual(['Poliklinik Umum', 'Poliklinik Gigi'])
  })

  it('mengubah status Menunggu menjadi Sedang Diperiksa melalui API status', async () => {
    examinationService.list.mockResolvedValue({
      data: [{ id: 15, visit_id: 15, patient_name: 'Ani', status: 'Menunggu', service_status: 'Tidak' }],
      meta: { current_page: 1, last_page: 1, per_page: 10, total: 1, from: 1, to: 1 },
    })
    examinationService.updateStatus.mockResolvedValue({
      data: { id: 15, visit_id: 15, status: 'Sedang Diperiksa', service_status: 'Proses' },
    })

    const exam = useExaminations()
    await exam.fetchExaminations()
    const res = await exam.startExamination(15)

    expect(res.ok).toBe(true)
    expect(examinationService.updateStatus).toHaveBeenCalledWith(15, 'Proses')
    expect(exam.paginatedExaminations.value[0].status).toBe('Sedang Diperiksa')
  })

  it('menghapus daftar lama dan mengisi loadError saat API gagal', async () => {
    examinationService.list.mockRejectedValue({
      response: { status: 403, data: { message: 'Tidak memiliki akses ke menu pemeriksaan.' } },
    })

    const exam = useExaminations()
    const res = await exam.fetchExaminations()

    expect(res.ok).toBe(false)
    expect(exam.paginatedExaminations.value).toEqual([])
    expect(exam.loadError.value).toContain('akses')
  })

  it('tidak memalsukan status Dipanggil jika respons server menyatakan antrean belum dipanggil', async () => {
    examinationService.list.mockResolvedValue({
      data: [
        {
          id: 21,
          visit_id: 21,
          queue_number: '002',
          queue_called: false,
          queue_call_status: 'Menunggu',
          patient_name: 'Rina',
          status: 'Menunggu',
          service_status: 'Tidak',
        },
      ],
      meta: { current_page: 1, last_page: 1, per_page: 10, total: 1, from: 1, to: 1 },
    })
    examinationService.callPatient.mockResolvedValue({
      data: {
        id: 21,
        visit_id: 21,
        queue_number: '002',
        queue_called: false,
        queue_call_status: 'Menunggu',
        status: 'Menunggu',
      },
    })

    const exam = useExaminations()
    await exam.fetchExaminations()
    const res = await exam.callPatientQueue(21)

    expect(res.ok).toBe(false)
    expect(exam.paginatedExaminations.value[0].queue_called).toBe(false)
    expect(exam.paginatedExaminations.value[0].queue_call_status).toBe('Menunggu')
  })
})
