import { ref } from 'vue'
import ActivityTypeService from '@/services/activityType.service'

export function useActivityTypes() {
  const activityTypes = ref([])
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

  const fetchActivityTypes = async (params = {}) => {
    const requestId = ++latestRequest
    loading.value = true
    error.value = null
    try {
      const response = await ActivityTypeService.getAll(params)
      if (requestId !== latestRequest) return false

      activityTypes.value = response.data || []
      meta.value = response.meta || {
        current_page: 1,
        last_page: 1,
        total: activityTypes.value.length,
        per_page: params.per_page || 10,
        from: activityTypes.value.length > 0 ? 1 : 0,
        to: activityTypes.value.length
      }
      return true
    } catch (err) {
      if (requestId === latestRequest) {
        error.value = err.response?.data?.message || 'Gagal memuat data jenis kegiatan.'
      }
      return false
    } finally {
      if (requestId === latestRequest) {
        loading.value = false
      }
    }
  }

  const createActivityType = async (data) => {
    submitting.value = true
    try {
      return await ActivityTypeService.create(data)
    } finally {
      submitting.value = false
    }
  }

  const updateActivityType = async (id, data) => {
    submitting.value = true
    try {
      return await ActivityTypeService.update(id, data)
    } finally {
      submitting.value = false
    }
  }

  const deleteActivityType = async (id) => {
    submitting.value = true
    try {
      await ActivityTypeService.delete(id)
    } finally {
      submitting.value = false
    }
  }

  const lookupActivityTypes = async (excludeId = null, extraParams = {}) => {
    try {
      const params = {
        ...extraParams,
        ...(excludeId ? { exclude_id: excludeId } : {})
      }
      const response = await ActivityTypeService.lookup(params)
      const items = [...(response.data || [])]
      const lookupMeta = response.meta
      if (lookupMeta && !params.page) {
        for (let page = lookupMeta.current_page + 1; page <= lookupMeta.last_page; page++) {
          const next = await ActivityTypeService.lookup({ ...params, page })
          items.push(...(next.data || []))
        }
      }
      return items
    } catch (err) {
      console.error('Failed to fetch activity types lookup', err)
      return []
    }
  }

  return {
    activityTypes,
    meta,
    loading,
    submitting,
    error,
    fetchActivityTypes,
    createActivityType,
    updateActivityType,
    deleteActivityType,
    lookupActivityTypes
  }
}
