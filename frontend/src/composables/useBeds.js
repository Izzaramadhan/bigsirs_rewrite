import { useCrudResource } from '@/composables/core/useCrudResource'
import { bedsService } from '@/services/master-data/beds.service'

/**
 * Composable modul Bed. Logika CRUD ada di useCrudResource; file ini hanya
 * berisi konfigurasi khusus Bed. Tambahkan logika di sini HANYA jika memang
 * spesifik Bed (mis. filter per kamar).
 */
export function useBeds() {
  return useCrudResource(bedsService, {
    label: 'bed',
    sort: { column: 'created_at', direction: 'desc' },
  })
}
