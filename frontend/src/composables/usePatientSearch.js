import { reactive, ref } from 'vue'
import patientService from '@/services/registration/patient.service'
import {
  PATIENT_SEARCH_PER_PAGE,
  classifyPatientApiError,
  isAbortOrCancelError,
  validatePatientSearchCriteria,
} from '@/composables/registration/patient.helpers'

/**
 * Pencarian cepat pasien via API `/api/v1/patients/search`.
 */
export function usePatientSearch(options = {}) {
  const defaultPerPage = Math.max(1, Number(options?.perPage) || PATIENT_SEARCH_PER_PAGE)

  const keyword = ref('')
  const birthDate = ref('')
  const results = ref([])
  const hasSearched = ref(false)
  const validationError = ref('')
  const error = ref('')
  const loading = ref(false)

  const meta = reactive({
    page: 1,
    perPage: defaultPerPage,
    lastPage: 1,
    total: 0,
    from: 0,
    to: 0,
  })

  let latestRequest = 0
  let activeController = null

  function clearResultsState(resetPerPage = false) {
    results.value = []
    hasSearched.value = false
    error.value = ''
    validationError.value = ''
    Object.assign(meta, {
      page: 1,
      perPage: resetPerPage ? defaultPerPage : meta.perPage || defaultPerPage,
      lastPage: 1,
      total: 0,
      from: 0,
      to: 0,
    })
  }

  function reset() {
    latestRequest += 1
    if (activeController) {
      activeController.abort()
      activeController = null
    }
    loading.value = false
    keyword.value = ''
    birthDate.value = ''
    clearResultsState(true)
  }

  async function search(targetPage = 1) {
    const check = validatePatientSearchCriteria({
      keyword: keyword.value,
      birthDate: birthDate.value,
    })

    if (!check.valid) {
      validationError.value = check.error
      error.value = ''
      return {
        ok: false,
        reason: 'validation_error',
        title: check.title,
        message: check.error,
      }
    }

    validationError.value = ''
    error.value = ''

    const requestId = ++latestRequest
    if (activeController) {
      activeController.abort()
    }
    const controller = typeof AbortController !== 'undefined' ? new AbortController() : null
    activeController = controller
    loading.value = true

    const page = typeof targetPage === 'number' && targetPage >= 1 ? targetPage : 1
    const params = {
      page,
      per_page: meta.perPage,
    }
    if (check.keyword) params.q = check.keyword
    if (check.birthDate) params.birth_date = check.birthDate

    try {
      const response = await patientService.search(
        params,
        controller ? { signal: controller.signal } : {},
      )

      if (requestId !== latestRequest) {
        return { ok: false, stale: true }
      }

      const rows = Array.isArray(response?.data) ? response.data : []
      const resMeta = response?.meta ?? {}
      results.value = rows
      hasSearched.value = true
      Object.assign(meta, {
        page: Number(resMeta.current_page ?? page),
        perPage: Number(resMeta.per_page ?? meta.perPage),
        lastPage: Math.max(1, Number(resMeta.last_page ?? 1)),
        total: Number(resMeta.total ?? rows.length),
        from: Number(resMeta.from ?? (rows.length > 0 ? 1 : 0)),
        to: Number(resMeta.to ?? rows.length),
      })

      return { ok: true, data: rows, meta: { ...meta } }
    } catch (err) {
      if (isAbortOrCancelError(err) || requestId !== latestRequest) {
        return { ok: false, stale: true }
      }

      results.value = []
      hasSearched.value = true
      const message = classifyPatientApiError(err, 'Gagal mencari data pasien.')
      error.value = message
      return { ok: false, reason: 'api_error', message }
    } finally {
      if (requestId === latestRequest) {
        loading.value = false
        activeController = null
      }
    }
  }

  return {
    keyword,
    birthDate,
    results,
    hasSearched,
    validationError,
    error,
    loading,
    meta,
    search,
    reset,
  }
}
