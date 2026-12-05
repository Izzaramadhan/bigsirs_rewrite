import { ref } from 'vue'

export function useRegionOptions(fetchOptions, label) {
  const options = ref([])
  const loading = ref(false)
  const error = ref('')
  let latestRequest = 0

  function reset() {
    latestRequest++
    options.value = []
    loading.value = false
    error.value = ''
  }

  async function load(scope) {
    const request = ++latestRequest
    loading.value = true
    error.value = ''
    try {
      const result = await fetchOptions(scope)
      if (request === latestRequest) options.value = result
    } catch {
      if (request === latestRequest) error.value = 'Daftar ' + label.toLowerCase() + ' gagal dimuat.'
    } finally {
      if (request === latestRequest) loading.value = false
    }
  }

  return { options, loading, error, load, reset }
}
