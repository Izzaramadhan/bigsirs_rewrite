import { ref, reactive, computed } from 'vue'
import { roomsService } from '@/services/master-data/rooms.service'

export function useRooms() {
  const items = ref([])
  const pagination = reactive({
    current_page: 1,
    per_page: 10,
    total: 0,
    last_page: 1,
    from: 0,
    to: 0,
  })

  const filters = reactive({
    search: '',
    building_id: null,
    floor_id: null,
    ward_id: null,
    room_class_id: null,
  })

  const sort = reactive({
    column: 'name',
    direction: 'asc',
  })

  const loading = ref(false)
  const submitting = ref(false)
  const error = ref(null)
  let latestFetchId = 0

  const fetchRooms = async (customParams = {}) => {
    const fetchId = ++latestFetchId
    loading.value = true
    error.value = null

    try {
      const params = {
        page: pagination.current_page,
        per_page: pagination.per_page,
        sort: sort.column,
        direction: sort.direction,
        ...customParams,
      }

      if (filters.search && filters.search.trim()) {
        params.search = filters.search.trim()
      }

      if (filters.building_id) {
        params.building_id = filters.building_id
      }

      if (filters.floor_id) {
        params.floor_id = filters.floor_id
      }

      if (filters.ward_id) {
        params.ward_id = filters.ward_id
      }

      if (filters.room_class_id) {
        params.room_class_id = filters.room_class_id
      }

      const response = await roomsService.getRooms(params)
      if (fetchId !== latestFetchId) return { success: true, stale: true, data: response }

      const dataList = response.data || []
      items.value = Array.isArray(dataList) ? dataList : dataList.data || []

      if (response.meta) {
        pagination.current_page = response.meta.current_page || 1
        pagination.per_page = response.meta.per_page || 10
        pagination.total = response.meta.total || 0
        pagination.last_page = response.meta.last_page || 1
        pagination.from =
          response.meta.from ?? (pagination.current_page - 1) * pagination.per_page + 1
        pagination.to =
          response.meta.to ??
          Math.min(pagination.current_page * pagination.per_page, pagination.total)
      } else {
        pagination.total = items.value.length
        pagination.from = items.value.length > 0 ? 1 : 0
        pagination.to = items.value.length
        pagination.last_page = 1
      }

      return { success: true, data: response }
    } catch (err) {
      if (fetchId !== latestFetchId) return { success: false, stale: true, error: err }
      const msg = err.response?.data?.message || 'Data Kamar gagal dimuat.'
      error.value = msg
      return { success: false, error: err }
    } finally {
      if (fetchId === latestFetchId) {
        loading.value = false
      }
    }
  }

  const createRoom = async (payload) => {
    submitting.value = true

    try {
      const response = await roomsService.createRoom(payload)
      return { success: true, data: response }
    } catch (err) {
      return {
        success: false,
        error: err,
        errors: err.response?.data?.errors || {},
      }
    } finally {
      submitting.value = false
    }
  }

  const updateRoom = async (id, payload) => {
    submitting.value = true

    try {
      const response = await roomsService.updateRoom(id, payload)
      return { success: true, data: response }
    } catch (err) {
      return {
        success: false,
        error: err,
        errors: err.response?.data?.errors || {},
      }
    } finally {
      submitting.value = false
    }
  }

  const deleteRoom = async (id) => {
    submitting.value = true

    try {
      await roomsService.deleteRoom(id)
      return { success: true }
    } catch (err) {
      return {
        success: false,
        error: err,
      }
    } finally {
      submitting.value = false
    }
  }

  const setPage = (page) => {
    if (page >= 1 && page <= pagination.last_page) {
      pagination.current_page = page
      return fetchRooms()
    }
  }

  const setSort = (column) => {
    if (sort.column === column) {
      sort.direction = sort.direction === 'asc' ? 'desc' : 'asc'
    } else {
      sort.column = column
      sort.direction = 'asc'
    }
    pagination.current_page = 1
    return fetchRooms()
  }

  return {
    items,
    pagination,
    filters,
    sort,
    loading,
    submitting,
    error,
    fetchRooms,
    createRoom,
    updateRoom,
    deleteRoom,
    setPage,
    setSort,
    isEmpty: computed(() => !loading.value && items.value.length === 0),
  }
}
