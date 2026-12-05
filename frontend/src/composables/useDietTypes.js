import { ref } from 'vue'
import DietTypeService from '@/services/dietType.service'

export function useDietTypes() {
  const dietTypes = ref([])
  const meta = ref({
    current_page: 1,
    last_page: 1,
    total: 0,
    per_page: 10,
    from: 0,
    to: 0
  })
  const loading = ref(false)
  const submitting = ref(false)
  const error = ref(null)
  let latestRequest = 0

  const fetchDietTypes = async (params = {}) => {
    const requestId = ++latestRequest
    loading.value = true
    error.value = null
    try {
      const response = await DietTypeService.getAll(params)
      if (requestId !== latestRequest) return false

      dietTypes.value = response.data || []
      meta.value = response.meta || {
        current_page: 1,
        last_page: 1,
        total: dietTypes.value.length,
        per_page: params.per_page || 10,
        from: dietTypes.value.length > 0 ? 1 : 0,
        to: dietTypes.value.length
      }
      return true
    } catch (err) {
      if (requestId === latestRequest) {
        error.value = err.response?.data?.message || 'Gagal memuat data asuhan gizi.'
      }
      return false
    } finally {
      if (requestId === latestRequest) {
        loading.value = false
      }
    }
  }

  const createDietType = async (data) => {
    submitting.value = true
    try {
      return await DietTypeService.create(data)
    } finally {
      submitting.value = false
    }
  }

  const updateDietType = async (id, data) => {
    submitting.value = true
    try {
      return await DietTypeService.update(id, data)
    } finally {
      submitting.value = false
    }
  }

  const updateStatus = async (id, isActive) => {
    submitting.value = true
    try {
      const response = await DietTypeService.updateStatus(id, isActive)
      const index = dietTypes.value.findIndex(item => item.id === id)
      if (index !== -1) {
        dietTypes.value[index].is_active = isActive
      }
      return response
    } finally {
      submitting.value = false
    }
  }

  const deleteDietType = async (id) => {
    submitting.value = true
    try {
      await DietTypeService.delete(id)
    } finally {
      submitting.value = false
    }
  }

  return {
    dietTypes,
    meta,
    loading,
    submitting,
    error,
    fetchDietTypes,
    createDietType,
    updateDietType,
    updateStatus,
    deleteDietType
  }
}
