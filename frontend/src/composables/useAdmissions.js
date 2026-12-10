import { reactive, ref } from 'vue'
import admissionService from '@/services/admission/admission.service'
import lookupService from '@/services/lookup.service'
import {
  classifyAdmissionApiError,
  extractAdmissionFormErrors,
  isAbortOrCancelError,
  normalizeAdmissionRecord,
} from '@/composables/admission/admission.helpers'

/**
 * Composable modul Profil Admisi terhubung penuh ke REST API `/api/v1/admissions`.
 */
export function useAdmissions() {
  const admissionsList = ref([])
  const loading = ref(false)
  const loadError = ref('')
  const saving = ref(false)

  const guarantors = ref([])
  const guarantorsLoading = ref(false)
  const guarantorsError = ref('')

  const filters = reactive({
    guarantor: 'all',
    polyclinic_id: '',
    status: 'all',
  })

  const searchQuery = ref('')

  const pagination = reactive({
    currentPage: 1,
    perPage: 10,
    lastPage: 1,
    total: 0,
    from: 0,
    to: 0,
  })

  const sort = reactive({
    key: 'waktu',
    direction: 'desc',
  })

  let listSeq = 0
  let listController = null

  async function fetchGuarantors() {
    guarantorsLoading.value = true
    guarantorsError.value = ''
    try {
      const list = await lookupService.getGuarantors()
      guarantors.value = Array.isArray(list) ? list : []
    } catch (err) {
      guarantorsError.value = classifyAdmissionApiError(err, 'Gagal memuat daftar jenis asuransi.')
      guarantors.value = []
    } finally {
      guarantorsLoading.value = false
    }
  }

  async function fetchAdmissions(overrides = {}) {
    const seq = ++listSeq
    if (listController) {
      listController.abort()
    }
    const controller = typeof AbortController !== 'undefined' ? new AbortController() : null
    listController = controller

    loading.value = true
    loadError.value = ''

    const targetPage = overrides.page ?? pagination.currentPage
    const targetPerPage = overrides.perPage ?? pagination.perPage

    const params = {
      page: targetPage,
      per_page: targetPerPage,
    }

    if (['waktu', 'nama', 'asuransi'].includes(sort.key)) {
      params.sort = sort.key === 'asuransi' ? 'guarantor' : sort.key
      params.direction = sort.direction
    }
    if (searchQuery.value.trim()) {
      params.search = searchQuery.value.trim()
    }
    if (filters.guarantor && filters.guarantor !== 'all') {
      params.guarantor_id = Number(filters.guarantor)
    }
    if (filters.polyclinic_id) {
      params.polyclinic_id = Number(filters.polyclinic_id)
    }
    if (filters.status && filters.status !== 'all') {
      params.status = filters.status
    }

    try {
      const response = await admissionService.list(
        params,
        controller ? { signal: controller.signal } : {},
      )
      if (seq !== listSeq) return { ok: false, stale: true }

      const items = Array.isArray(response?.data) ? response.data : []
      const resMeta = response?.meta ?? {}
      admissionsList.value = items.map((row) => normalizeAdmissionRecord(row))
      Object.assign(pagination, {
        currentPage: Number(resMeta.current_page ?? targetPage),
        perPage: Number(resMeta.per_page ?? targetPerPage),
        lastPage: Math.max(1, Number(resMeta.last_page ?? 1)),
        total: Number(resMeta.total ?? items.length),
        from: Number(resMeta.from ?? (items.length > 0 ? 1 : 0)),
        to: Number(resMeta.to ?? items.length),
      })

      return { ok: true, data: admissionsList.value }
    } catch (err) {
      if (isAbortOrCancelError(err) || seq !== listSeq) {
        return { ok: false, stale: true }
      }
      admissionsList.value = []
      const msg = classifyAdmissionApiError(err, 'Gagal memuat daftar data admisi.')
      loadError.value = msg
      return { ok: false, message: msg }
    } finally {
      if (seq === listSeq) {
        loading.value = false
        listController = null
      }
    }
  }

  async function fetchAdmissionDetail(id) {
    const numericId = Number(id)
    if (!Number.isInteger(numericId) || numericId <= 0) {
      const invalidErr = new Error('ID admisi tidak valid.')
      invalidErr.response = { status: 404, data: { message: 'Data admisi tidak ditemukan di server.' } }
      throw invalidErr
    }
    const response = await admissionService.get(numericId)
    const raw = response?.data && typeof response.data === 'object' ? response.data : response
    if (!raw || typeof raw !== 'object' || !raw.id) {
      const missingErr = new Error('Data admisi tidak ditemukan di server.')
      missingErr.response = { status: 404, data: { message: 'Data admisi tidak ditemukan di server.' } }
      throw missingErr
    }
    return normalizeAdmissionRecord(raw)
  }

  async function fetchNextQueueNumber(polyclinicId, dateYmd) {
    if (!polyclinicId) return null
    try {
      const response = await admissionService.nextQueue({
        polyclinic_id: Number(polyclinicId),
        ...(dateYmd ? { date: dateYmd } : {}),
      })
      return response?.data?.next_queue_number || null
    } catch {
      return null
    }
  }

  async function createAdmissionRecord(payload, { refresh = true } = {}) {
    saving.value = true
    try {
      const response = await admissionService.create(payload)
      const created = normalizeAdmissionRecord(response?.data || response)
      let refreshFailed = false
      if (refresh) {
        pagination.currentPage = 1
        const refreshed = await fetchAdmissions({ page: 1 })
        refreshFailed = !refreshed.ok && !refreshed.stale
      }
      return { ok: true, data: created, refreshFailed }
    } catch (err) {
      return {
        ok: false,
        error: extractAdmissionFormErrors(err, 'Gagal mendaftarkan admisi baru.'),
      }
    } finally {
      saving.value = false
    }
  }

  async function updateAdmissionRecord(id, payload, { refresh = false } = {}) {
    saving.value = true
    try {
      const response = await admissionService.update(id, payload)
      const updated = normalizeAdmissionRecord(response?.data || response)
      if (refresh) {
        await fetchAdmissions()
      }
      return { ok: true, data: updated }
    } catch (err) {
      return {
        ok: false,
        error: extractAdmissionFormErrors(err, 'Gagal memperbarui data admisi.'),
      }
    } finally {
      saving.value = false
    }
  }

  async function cancelAdmissionRecord(id, reason = null) {
    saving.value = true
    try {
      await admissionService.remove(id, reason ? { reason } : {})
      const targetPage =
        admissionsList.value.length <= 1 && pagination.currentPage > 1
          ? pagination.currentPage - 1
          : pagination.currentPage
      await fetchAdmissions({ page: targetPage })
      return { ok: true }
    } catch (err) {
      return {
        ok: false,
        error: extractAdmissionFormErrors(err, 'Gagal membatalkan data admisi.'),
      }
    } finally {
      saving.value = false
    }
  }

  function setGuarantorFilter(val) {
    filters.guarantor = val
    pagination.currentPage = 1
    return fetchAdmissions({ page: 1 })
  }

  function resetFilters() {
    filters.guarantor = 'all'
    filters.polyclinic_id = ''
    filters.status = 'all'
    searchQuery.value = ''
    pagination.currentPage = 1
    return fetchAdmissions({ page: 1 })
  }

  function setPage(page) {
    pagination.currentPage = Math.max(1, Number(page) || 1)
    return fetchAdmissions({ page: pagination.currentPage })
  }

  function setPerPage(perPage) {
    pagination.perPage = Math.max(1, Number(perPage) || 10)
    pagination.currentPage = 1
    return fetchAdmissions({ page: 1, perPage: pagination.perPage })
  }

  function setSort(key) {
    if (!['waktu', 'nama', 'asuransi'].includes(key)) return null
    if (sort.key === key) {
      sort.direction = sort.direction === 'asc' ? 'desc' : 'asc'
    } else {
      sort.key = key
      sort.direction = 'asc'
    }
    pagination.currentPage = 1
    return fetchAdmissions({ page: 1 })
  }

  return {
    admissionsList,
    loading,
    loadError,
    saving,
    guarantors,
    guarantorsLoading,
    guarantorsError,
    filters,
    searchQuery,
    pagination,
    sort,
    fetchGuarantors,
    fetchAdmissions,
    fetchAdmissionDetail,
    fetchNextQueueNumber,
    createAdmissionRecord,
    updateAdmissionRecord,
    cancelAdmissionRecord,
    setGuarantorFilter,
    resetFilters,
    setPage,
    setPerPage,
    setSort,
  }
}
