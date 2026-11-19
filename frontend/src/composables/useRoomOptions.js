import { ref } from 'vue'
import { roomsService } from '@/services/master-data/rooms.service'
import { normalizeApiError } from '@/utils/http-error'
import { formatRoomOption } from '@/components/master-data/beds/bed.helpers'

/** Daftar kamar untuk dropdown, dalam bentuk { id, name } yang dibaca SearchableSelect. */
export function useRoomOptions() {
  const options = ref([])
  const loading = ref(false)
  const error = ref('')

  async function load() {
    loading.value = true
    error.value = ''
    try {
      const response = await roomsService.getRooms({ per_page: -1, sort: 'name', direction: 'asc' })
      options.value = (response.data ?? []).map((room) => ({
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
