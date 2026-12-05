import { ref } from 'vue'
import ServiceTypeService from '@/services/serviceType.service'

export function useServiceTypes() {
  const serviceTypes = ref([])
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

  const fetchServiceTypes = async (params = {}) => {
    const requestId = ++latestRequest
    loading.value = true
    error.value = null
    try {
      const response = await ServiceTypeService.getAll(params)
      if (requestId !== latestRequest) return false

      serviceTypes.value = response.data || []
      meta.value = response.meta || {
        current_page: 1,
        last_page: 1,
        total: serviceTypes.value.length,
        per_page: params.per_page || 10,
        from: serviceTypes.value.length > 0 ? 1 : 0,
        to: serviceTypes.value.length
      }
      return true
    } catch (err) {
      if (requestId === latestRequest) {
        error.value = err.response?.data?.message || 'Gagal memuat data jenis layanan.'
      }
      return false
    } finally {
      if (requestId === latestRequest) {
        loading.value = false
      }
    }
  }

  const createServiceType = async (data) => {
    submitting.value = true
    try {
      return await ServiceTypeService.create(data)
    } finally {
      submitting.value = false
    }
  }

  const updateServiceType = async (id, data) => {
    submitting.value = true
    try {
      return await ServiceTypeService.update(id, data)
    } finally {
      submitting.value = false
    }
  }

  const updateStatus = async (id, isActive) => {
    submitting.value = true
    try {
      return await ServiceTypeService.updateStatus(id, isActive)
    } finally {
      submitting.value = false
    }
  }

  const deleteServiceType = async (id) => {
    submitting.value = true
    try {
      await ServiceTypeService.delete(id)
    } finally {
      submitting.value = false
    }
  }

  return {
    serviceTypes,
    loading,
    submitting,
    error,
    meta,
    fetchServiceTypes,
    createServiceType,
    updateServiceType,
    updateStatus,
    deleteServiceType
  }
}
