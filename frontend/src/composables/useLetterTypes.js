import { ref } from 'vue'
import letterTypeService from '../services/letterType.service'

export function useLetterTypes() {
  const letterTypes = ref([])
  const loading = ref(false)
  const submitting = ref(false)
  const error = ref(null)
  const meta = ref({
    current_page: 1,
    last_page: 1,
    total: 0,
    per_page: 10,
    from: 0,
    to: 0
  })
  let latestRequest = 0

  const fetchLetterTypes = async (params = {}) => {
    const requestId = ++latestRequest
    loading.value = true
    error.value = null
    try {
      const response = await letterTypeService.getLetterTypes(params)
      if (requestId !== latestRequest) return false

      letterTypes.value = response.data || []
      meta.value = response.meta || {
        current_page: 1,
        last_page: 1,
        total: letterTypes.value.length,
        per_page: params.per_page || 10,
        from: letterTypes.value.length > 0 ? 1 : 0,
        to: letterTypes.value.length
      }
      return true
    } catch (err) {
      if (requestId === latestRequest) {
        error.value = err.response?.data?.message || 'Gagal memuat data surat-surat.'
      }
      return false
    } finally {
      if (requestId === latestRequest) {
        loading.value = false
      }
    }
  }

  const createLetterType = async (data) => {
    submitting.value = true
    try {
      return await letterTypeService.createLetterType(data)
    } finally {
      submitting.value = false
    }
  }

  const updateLetterType = async (id, data) => {
    submitting.value = true
    try {
      return await letterTypeService.updateLetterType(id, data)
    } finally {
      submitting.value = false
    }
  }

  const deleteLetterType = async (id) => {
    submitting.value = true
    try {
      await letterTypeService.deleteLetterType(id)
    } finally {
      submitting.value = false
    }
  }

  return {
    letterTypes,
    loading,
    submitting,
    error,
    meta,
    fetchLetterTypes,
    createLetterType,
    updateLetterType,
    deleteLetterType
  }
}
