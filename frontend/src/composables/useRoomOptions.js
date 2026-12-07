import { ref } from 'vue'
import lookupService from '@/services/lookup.service'
import { normalizeApiError } from '@/utils/http-error'
import { formatRoomOption } from '@/components/master-data/beds/bed.helpers'

/** Daftar kamar untuk dropdown, dalam bentuk { id, name } yang dibaca SearchableSelect. */
export function useRoomOptions() {
  const options = ref([])
  const loading = ref(false)
  const error = ref('')

  async function load(roomId = null) {
    loading.value = true
    error.value = ''
    try {
      const params = roomId ? { ids: String(roomId) } : {}
      const items = await lookupService.getRooms(params)
      options.value = (Array.isArray(items) ? items : []).map((room) => ({
        id: room.id,
        name: formatRoomOption(room),
      }))
    } catch (err) {
      options.value = []
      error.value = normalizeApiError(err, 'Gagal memuat data kamar.').message
    } finally {
      loading.value = false
    }
  }

  return { options, loading, error, load }
}
