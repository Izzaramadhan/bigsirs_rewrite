import { ref } from 'vue'
import { educationsService } from '@/services/master-data/educations.service'

export function useEducations() {
  const educations = ref([])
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

  const fetchEducations = async (params = {}) => {
    const requestId = ++latestRequest
    loading.value = true
    error.value = null

    try {
      const response = await educationsService.getEducations(params)
      if (requestId !== latestRequest) return false

      educations.value = response.data || []
      if (response.meta) {
        meta.value = response.meta
      }
      return true
    } catch (err) {
      if (requestId === latestRequest) {
        error.value = err.response?.data?.message || 'Gagal memuat data pendidikan.'
      }
      return false
    } finally {
      if (requestId === latestRequest) {
        loading.value = false
      }
    }
  }

  const createEducation = async (data) => {
    submitting.value = true
    try {
      return await educationsService.createEducation(data)
    } finally {
      submitting.value = false
    }
  }

  const updateEducation = async (id, data) => {
    submitting.value = true
    try {
      return await educationsService.updateEducation(id, data)
    } finally {
      submitting.value = false
    }
  }

  const deleteEducation = async (id) => {
    submitting.value = true
    try {
      await educationsService.deleteEducation(id)
    } finally {
      submitting.value = false
    }
  }

  return {
    educations,
    meta,
    loading,
    submitting,
    error,
    fetchEducations,
    createEducation,
    updateEducation,
    deleteEducation,
  }
}
