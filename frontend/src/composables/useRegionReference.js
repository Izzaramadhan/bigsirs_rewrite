import { ref } from 'vue'
import axios from '@/utils/axios'

export function useRegionReference(resource, label) {
  const path = '/master-data/' + resource
  const items = ref([])
  const meta = ref(null)
  const loading = ref(false)
  const error = ref(null)
  const submitting = ref(false)
  let latestRequest = 0

  const fetchItems = async (params) => {
    const request = ++latestRequest
    loading.value = true
    error.value = null

    try {
      const { data } = await axios.get(path, { params })
      if (request !== latestRequest) return false

      items.value = data.data
      meta.value = data.meta
      return true
    } catch (err) {
      if (request === latestRequest) {
        error.value = err.response?.data?.message || ('Daftar ' + label + ' gagal dimuat.')
      }
      return false
    } finally {
      if (request === latestRequest) loading.value = false
    }
  }

  const saveItem = async (payload, id) => {
    submitting.value = true
    try {
      if (id === null) {
        await axios.post(path, payload)
      } else {
        await axios.put(path + '/' + encodeURIComponent(id), payload)
      }
    } finally {
      submitting.value = false
    }
  }

  const archiveItem = async (id) => {
    submitting.value = true
    try {
      await axios.delete(path + '/' + encodeURIComponent(id))
    } finally {
      submitting.value = false
    }
  }

  return { items, meta, loading, error, submitting, fetchItems, saveItem, archiveItem }
}
