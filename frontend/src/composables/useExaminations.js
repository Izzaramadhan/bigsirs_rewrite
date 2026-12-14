import { computed, reactive, ref } from 'vue'
import examinationService from '@/services/examination/examination.service'
import lookupService from '@/services/lookup.service'
import { isAbortOrCancelError } from '@/composables/registration/patient.helpers'
import {
  buildExaminationListParams,
  classifyExaminationApiError,
  extractNamedLookupOptions,
  normalizeExaminationListItem,
  todayIsoDate,
} from '@/composables/examination/examination.helpers'

/**
 * Composable daftar kunjungan & transisi status Pemeriksaan Rawat Jalan (`/pemeriksaan`).
 * Terhubung ke `/api/v1/examinations` dan `/api/v1/lookups/polyclinics`.
 */
export function useExaminations() {
  const defaultDate = todayIsoDate()

  const examinations = ref([])
  const searchQuery = ref('')
  const loading = ref(false)
  const loadError = ref('')
  const updatingId = ref(null)
  const polyclinicOptions = ref([])

  const filters = reactive({
    period: 'today',
    customStartDate: defaultDate,
    customEndDate: defaultDate,
    polyclinic: 'Semua Poliklinik',
    doctor: 'Semua Dokter Pemeriksa',
    status: 'Semua Status',
    guarantor: 'Semua Penjamin',
  })

  const pagination = reactive({
    currentPage: 1,
    perPage: 10,
    lastPage: 1,
    total: 0,
    from: 0,
    to: 0,
  })

  const sort = reactive({
    key: '',
    direction: 'asc',
  })

  let listSeq = 0
  let listController = null

  const paginationInfo = computed(() => ({
    total: pagination.total,
    last_page: pagination.lastPage,
    from: pagination.from,
    to: pagination.to,
    activeQueueCount: examinations.value.filter(
      (item) => item.status === 'Menunggu' || item.status === 'Sedang Diperiksa',
    ).length,
  }))

  const fetchExaminations = async (overrides = {}) => {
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

    const params = buildExaminationListParams({
      page: targetPage,
      perPage: targetPerPage,
      search: overrides.search ?? searchQuery.value,
      sortColumn: overrides.sort ?? sort.key,
      sortDirection: overrides.direction ?? sort.direction,
      filters,
    })

    try {
      const response = await examinationService.list(
        params,
        controller ? { signal: controller.signal } : {},
      )
      if (seq !== listSeq) return { ok: false, stale: true }

      const rawRows = Array.isArray(response?.data) ? response.data : null
      const meta = response?.meta && typeof response.meta === 'object' ? response.meta : null
      if (!rawRows || !meta) {
        throw new Error('Respons daftar kunjungan pemeriksaan tidak valid.')
      }

      examinations.value = rawRows.map(normalizeExaminationListItem)
      pagination.currentPage = Number(meta.current_page || targetPage)
      pagination.perPage = Number(meta.per_page || targetPerPage)
      pagination.lastPage = Math.max(1, Number(meta.last_page || 1))
      pagination.total = Number(meta.total || 0)
      pagination.from = Number(meta.from || (examinations.value.length > 0 ? 1 : 0))
      pagination.to = Number(meta.to || examinations.value.length)

      return { ok: true, data: examinations.value }
    } catch (err) {
      if (isAbortOrCancelError(err) || seq !== listSeq) {
        return { ok: false, aborted: true }
      }
      examinations.value = []
      pagination.total = 0
      pagination.lastPage = 1
      pagination.from = 0
      pagination.to = 0
      loadError.value = classifyExaminationApiError(err, 'Gagal memuat daftar pemeriksaan dari server.')
      return { ok: false, error: loadError.value }
    } finally {
      if (seq === listSeq) {
        loading.value = false
      }
    }
  }

  const loadPolyclinicOptions = async () => {
    try {
      const items = await lookupService.getPolyclinics({ is_active: true, per_page: 100 })
      polyclinicOptions.value = extractNamedLookupOptions(items, [])
    } catch {
      polyclinicOptions.value = []
    }
  }

  const applyFilters = () => {
    pagination.currentPage = 1
    return fetchExaminations({ page: 1 })
  }

  const resetFilters = () => {
    const freshToday = todayIsoDate()
    searchQuery.value = ''
    filters.period = 'today'
    filters.customStartDate = freshToday
    filters.customEndDate = freshToday
    filters.polyclinic = 'Semua Poliklinik'
    filters.doctor = 'Semua Dokter Pemeriksa'
    filters.status = 'Semua Status'
    filters.guarantor = 'Semua Penjamin'
    sort.key = ''
    sort.direction = 'asc'
    pagination.currentPage = 1
    return fetchExaminations({ page: 1 })
  }

  const setSort = (key) => {
    if (sort.key === key) {
      if (sort.direction === 'asc') {
        sort.direction = 'desc'
      } else {
        sort.key = ''
        sort.direction = 'asc'
      }
    } else {
      sort.key = key
      sort.direction = 'asc'
    }
    pagination.currentPage = 1
    return fetchExaminations({ page: 1 })
  }

  const setPage = (page) => {
    if (page < 1 || page > pagination.lastPage || page === pagination.currentPage) {
      return Promise.resolve({ ok: true })
    }
    pagination.currentPage = page
    return fetchExaminations({ page })
  }

  const setPerPage = (perPage) => {
    const nextPerPage = Number(perPage) || 10
    pagination.perPage = nextPerPage
    pagination.currentPage = 1
    return fetchExaminations({ page: 1, perPage: nextPerPage })
  }

  const startExamination = async (visitId) => {
    if (!visitId || updatingId.value !== null) {
      return { ok: false, inFlight: updatingId.value !== null }
    }
    updatingId.value = visitId
    try {
      const response = await examinationService.updateStatus(visitId, 'Proses')
      const updated = normalizeExaminationListItem(response?.data ?? response ?? { id: visitId, status: 'Sedang Diperiksa' })
      examinations.value = examinations.value.map((item) =>
        String(item.id) === String(visitId) ? { ...item, ...updated } : item,
      )
      return { ok: true, data: updated }
    } catch (err) {
      return {
        ok: false,
        error: classifyExaminationApiError(err, 'Gagal memulai status pemeriksaan kunjungan.'),
      }
    } finally {
      updatingId.value = null
    }
  }

  const callPatientQueue = async (visitId) => {
    if (!visitId || updatingId.value !== null) {
      return { ok: false, inFlight: updatingId.value !== null }
    }
    updatingId.value = visitId
    try {
      const response = await examinationService.callPatient(visitId)
      const payload = response?.data ?? response
      if (!payload || typeof payload !== 'object' || Array.isArray(payload)) {
        return {
          ok: false,
          error: 'Respons status panggilan antrean dari server tidak valid.',
        }
      }
      const updated = normalizeExaminationListItem(payload)
      examinations.value = examinations.value.map((item) =>
        String(item.id) === String(visitId) ? { ...item, ...updated } : item,
      )
      if (!updated.queue_called) {
        return {
          ok: false,
          error: 'Status panggilan antrean belum tercatat sebagai Dipanggil oleh server.',
          data: updated,
        }
      }
      return { ok: true, data: updated }
    } catch (err) {
      return {
        ok: false,
        error: classifyExaminationApiError(err, 'Gagal mencatat status panggilan antrean.'),
      }
    } finally {
      updatingId.value = null
    }
  }

  return {
    examinations,
    searchQuery,
    filters,
    pagination,
    sort,
    loading,
    loadError,
    updatingId,
    polyclinicOptions,
    paginatedExaminations: examinations,
    paginationInfo,
    loadPolyclinicOptions,
    fetchExaminations,
    applyFilters,
    resetFilters,
    setSort,
    setPage,
    setPerPage,
    startExamination,
    callPatientQueue,
  }
}
