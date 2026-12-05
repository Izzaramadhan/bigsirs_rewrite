import { ref } from 'vue'
import { occupationsService } from '@/services/master-data/occupations.service'

export function useOccupations() {
  const occupations = ref([])
  const meta = ref({
    current_page: 1,
    last_page: 1,
    per_page: 10,
    total: 0,
    from: 0,
    to: 0,
  })

  const loading = ref(false)
  const submitting = ref(false)
  const error = ref(null)
  let latestRequest = 0

  const fetchOccupations = async (params = {}) => {
    const requestId = ++latestRequest
    loading.value = true
    error.value = null

    try {
      const response = await occupationsService.getOccupations(params)
      if (requestId !== latestRequest) return false

      occupations.value = response.data || []
      if (response.meta) {
        meta.value = response.meta
      }
      return true
    } catch (err) {
      if (requestId === latestRequest) {
        error.value = err.response?.data?.message || 'Gagal memuat data pekerjaan.'
      }
      return false
    } finally {
      if (requestId === latestRequest) {
        loading.value = false
      }
    }
  }

  const createOccupation = async (data) => {
    submitting.value = true
    try {
      return await occupationsService.createOccupation(data)
    } finally {
      submitting.value = false
    }
  }

  const updateOccupation = async (id, data) => {
    submitting.value = true
    try {
      return await occupationsService.updateOccupation(id, data)
    } finally {
      submitting.value = false
    }
  }

  const deleteOccupation = async (id) => {
    submitting.value = true
    try {
      await occupationsService.deleteOccupation(id)
    } finally {
      submitting.value = false
    }
  }

  return {
    occupations,
    meta,
    loading,
    submitting,
    error,
    fetchOccupations,
    createOccupation,
    updateOccupation,
    deleteOccupation,
  }
}
