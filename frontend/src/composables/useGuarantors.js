import { ref } from 'vue'
import { guarantorsService } from '@/services/master-data/guarantors.service'

export function useGuarantors() {
  const guarantors = ref([])
  const meta = ref({
    current_page: 1,
    last_page: 1,
    per_page: 10,
    total: 0,
    from: 0,
    to: 0,
  })

  const loading = ref(false)
  const error = ref(null)
  let latestRequest = 0

  const fetchGuarantors = async (params = {}) => {
    const requestId = ++latestRequest
    loading.value = true
    error.value = null

    try {
      const response = await guarantorsService.getGuarantors(params)
      if (requestId !== latestRequest) return false

      guarantors.value = response.data || []
      if (response.meta) {
        meta.value = response.meta
      }
      return true
    } catch (err) {
      if (requestId === latestRequest) {
        error.value = err.response?.data?.message || 'Gagal memuat data jenis asuransi.'
      }
      throw err
    } finally {
      if (requestId === latestRequest) {
        loading.value = false
      }
    }
  }

  const createGuarantor = (data) => guarantorsService.createGuarantor(data)

  const updateGuarantor = (id, data) => guarantorsService.updateGuarantor(id, data)

  const deleteGuarantor = (id) => guarantorsService.deleteGuarantor(id)

  const updateStatus = (id, isActive) => guarantorsService.updateStatus(id, isActive)

  return {
    guarantors,
    meta,
    loading,
    error,
    fetchGuarantors,
    createGuarantor,
    updateGuarantor,
    deleteGuarantor,
    updateStatus,
  }
}
