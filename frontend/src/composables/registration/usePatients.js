import { reactive, ref } from 'vue'
import patientService from '@/services/registration/patient.service'
import lookupService from '@/services/lookup.service'
import {
  classifyPatientApiError,
  extractPatientFormErrors,
  isAbortOrCancelError,
} from './patient.helpers'

/**
 * Composable daftar pasien, detail pasien, lookup penjamin, dan registrasi pasien baru.
 */
export function usePatients() {
  const rows = ref([])
  const loading = ref(false)
  const loadError = ref('')
  const saving = ref(false)

  const guarantors = ref([])
  const guarantorsLoading = ref(false)
  const guarantorsError = ref('')

  const filters = reactive({
    guarantorId: '',
    search: '',
  })

  const sort = reactive({
    key: 'registered_at',
    direction: 'desc',
  })

  const meta = reactive({
    page: 1,
    perPage: 10,
    lastPage: 1,
    total: 0,
    from: 0,
    to: 0,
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
      guarantorsError.value = classifyPatientApiError(err, 'Gagal memuat pilihan jenis asuransi.')
      guarantors.value = []
    } finally {
      guarantorsLoading.value = false
    }
  }

  async function fetchList(overrides = {}) {
    const seq = ++listSeq
    if (listController) {
      listController.abort()
    }
    const controller = typeof AbortController !== 'undefined' ? new AbortController() : null
    listController = controller

    loading.value = true
    loadError.value = ''

    const targetPage = overrides.page ?? meta.page
    const targetPerPage = overrides.perPage ?? meta.perPage

    const params = {
      page: targetPage,
      per_page: targetPerPage,
      sort: sort.key,
      direction: sort.direction,
    }
    if (filters.guarantorId) params.guarantor_id = Number(filters.guarantorId)
    if (filters.search.trim()) params.search = filters.search.trim()

    try {
      const response = await patientService.list(
        params,
        controller ? { signal: controller.signal } : {},
      )
      if (seq !== listSeq) return { ok: false, stale: true }

      const items = Array.isArray(response?.data) ? response.data : []
      const resMeta = response?.meta ?? {}
      rows.value = items
      Object.assign(meta, {
        page: Number(resMeta.current_page ?? targetPage),
        perPage: Number(resMeta.per_page ?? targetPerPage),
        lastPage: Math.max(1, Number(resMeta.last_page ?? 1)),
        total: Number(resMeta.total ?? items.length),
        from: Number(resMeta.from ?? (items.length > 0 ? 1 : 0)),
        to: Number(resMeta.to ?? items.length),
      })

      return { ok: true, data: items }
    } catch (err) {
      if (isAbortOrCancelError(err) || seq !== listSeq) {
        return { ok: false, stale: true }
      }
      rows.value = []
      loadError.value = classifyPatientApiError(err, 'Gagal memuat daftar pasien dari server.')
      return { ok: false, message: loadError.value }
    } finally {
      if (seq === listSeq) {
        loading.value = false
        listController = null
      }
    }
  }

  function setGuarantorFilter(guarantorId) {
    filters.guarantorId = guarantorId ? String(guarantorId) : ''
    meta.page = 1
    return fetchList()
  }

  function setTableSearch(search) {
    filters.search = String(search ?? '')
    meta.page = 1
    return fetchList()
  }

  function resetFilters() {
    filters.guarantorId = ''
    filters.search = ''
    meta.page = 1
    return fetchList()
  }

  function setPerPage(perPage) {
    meta.perPage = Math.max(1, Number(perPage) || 10)
    meta.page = 1
    return fetchList()
  }

  function setPage(page) {
    if (page < 1 || page > meta.lastPage || page === meta.page) return
    meta.page = page
    return fetchList()
  }

  function toggleSort(key) {
    if (!['registered_at', 'medical_record_number', 'name'].includes(key)) return
    if (sort.key === key) {
      sort.direction = sort.direction === 'asc' ? 'desc' : 'asc'
    } else {
      sort.key = key
      sort.direction = 'asc'
    }
    meta.page = 1
    return fetchList()
  }

  async function fetchPatientDetail(id, config = {}) {
    const response = await patientService.show(id, config)
    const detail = response?.data ?? response
    if (!detail || typeof detail !== 'object' || !detail.id) {
      throw new Error('Data detail pasien tidak valid.')
    }
    return detail
  }

  async function createPatientRecord(payload) {
    if (saving.value) {
      return { ok: false, inFlight: true }
    }

    saving.value = true
    try {
      const response = await patientService.create(payload)
      const data = response?.data ?? response
      return { ok: true, data }
    } catch (err) {
      return {
        ok: false,
        error: extractPatientFormErrors(err, 'Gagal mendaftarkan pasien baru.'),
      }
    } finally {
      saving.value = false
    }
  }

  async function updatePatientRecord(id, payload) {
    if (saving.value) {
      return { ok: false, inFlight: true }
    }

    saving.value = true
    try {
      const response = await patientService.update(id, payload)
      const data = response?.data ?? response
      return { ok: true, data }
    } catch (err) {
      return {
        ok: false,
        error: extractPatientFormErrors(err, 'Gagal memperbarui data pasien.'),
      }
    } finally {
      saving.value = false
    }
  }

  return {
    rows,
    loading,
    loadError,
    saving,
    guarantors,
    guarantorsLoading,
    guarantorsError,
    filters,
    sort,
    meta,
    fetchGuarantors,
    fetchList,
    setGuarantorFilter,
    setTableSearch,
    resetFilters,
    setPerPage,
    setPage,
    toggleSort,
    fetchPatientDetail,
    createPatientRecord,
    updatePatientRecord,
  }
}
