import { describe, it, expect, beforeEach, vi } from 'vitest'
import { usePatientSearch } from '../usePatientSearch'
import patientService from '@/services/registration/patient.service'

vi.mock('@/services/registration/patient.service', () => ({
  default: {
    search: vi.fn(),
  },
}))

describe('usePatientSearch composable', () => {
  let patientSearch

  beforeEach(() => {
    vi.clearAllMocks()
    patientSearch = usePatientSearch()
  })

  it('validates empty and short keyword before calling backend search API', async () => {
    const emptyRes = await patientSearch.search()
    expect(emptyRes.ok).toBe(false)
    expect(emptyRes.reason).toBe('validation_error')
    expect(patientService.search).not.toHaveBeenCalled()

    patientSearch.keyword.value = 'B'
    const shortRes = await patientSearch.search()
    expect(shortRes.ok).toBe(false)
    expect(shortRes.reason).toBe('validation_error')
    expect(patientSearch.validationError.value).toContain('minimal 2 karakter')
    expect(patientService.search).not.toHaveBeenCalled()
  })

  it('searches registered patients by keyword and birthDate via /patients/search', async () => {
    patientService.search.mockResolvedValue({
      data: [{ id: 1, medical_record_number: '000001', nik: '3471011205860001', name: 'Bambang Setyadi' }],
      meta: { current_page: 1, per_page: 15, last_page: 1, total: 1, from: 1, to: 1 },
    })

    patientSearch.keyword.value = 'Bambang'
    const res = await patientSearch.search()

    expect(res.ok).toBe(true)
    expect(patientService.search).toHaveBeenCalledWith(
      { page: 1, per_page: 15, q: 'Bambang' },
      expect.any(Object),
    )
    expect(patientSearch.results.value).toHaveLength(1)
    expect(patientSearch.hasSearched.value).toBe(true)
    expect(patientSearch.meta.total).toBe(1)
  })

  it('allows searching with birthDate alone and handles API errors cleanly', async () => {
    patientService.search.mockRejectedValue({
      response: { status: 403, data: { message: 'Grup aktif tidak punya akses.' } },
    })

    patientSearch.birthDate.value = '1986-05-12'
    const res = await patientSearch.search()

    expect(res.ok).toBe(false)
    expect(res.reason).toBe('api_error')
    expect(patientSearch.error.value).toContain('akses')
    expect(patientSearch.results.value).toEqual([])
  })
})
