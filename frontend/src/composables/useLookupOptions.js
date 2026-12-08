import { onBeforeUnmount, ref } from 'vue'

export function useLookupOptions(fetchOptions) {
  const options = ref([])
  const loading = ref(false)
  const error = ref('')
  let requestId = 0

  function reset() {
    requestId += 1
    options.value = []
    loading.value = false
    error.value = ''
  }

  async function search(term = '') {
    const id = ++requestId
    options.value = []
    loading.value = true
    error.value = ''
    try {
      const results = await fetchOptions({ search: term.trim() })
      if (id === requestId) options.value = results
    } catch {
      if (id === requestId) error.value = 'Gagal memuat pilihan. Coba cari lagi.'
    } finally {
      if (id === requestId) loading.value = false
    }
  }

  onBeforeUnmount(reset)

  return { options, loading, error, search, reset }
}
