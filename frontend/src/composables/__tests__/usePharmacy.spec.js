import { beforeEach, describe, expect, it, vi } from 'vitest'
import { usePharmacy } from '../usePharmacy'
import { createMockPharmacyOrders } from '@/mocks/pharmacy'
import { resetPharmacySimulationStore } from '@/composables/pharmacy/pharmacy.store'

describe('usePharmacy composable (Simulasi Farmasi Pasien)', () => {
  const fixedNow = new Date(2026, 11, 31, 10, 0, 0) // 31 Desember 2026 lokal

  beforeEach(() => {
    resetPharmacySimulationStore()
  })

  it('memuat data simulasi hari ini secara default, diurutkan dari order terbaru, dan siap dipaginasi 10 per halaman', async () => {
    const pharmacy = usePharmacy({ referenceDate: fixedNow })
    const res = await pharmacy.loadOrders()

    expect(res.ok).toBe(true)
    expect(pharmacy.panelTitle.value).toBe('Daftar Pasien Hari Ini')
    expect(pharmacy.meta.value).toEqual({
      page: 1,
      perPage: 10,
      lastPage: 2,
      total: 14,
      from: 1,
      to: 10,
    })
    expect(pharmacy.paginatedOrders.value).toHaveLength(10)
    expect(pharmacy.paginatedOrders.value[0].id).toBe('RX-2026-0014')
    expect(pharmacy.paginatedOrders.value[0].orderTime).toBe('09:42:15')

    pharmacy.setPage(2)
    expect(pharmacy.meta.value.from).toBe(11)
    expect(pharmacy.meta.value.to).toBe(14)
    expect(pharmacy.paginatedOrders.value).toHaveLength(4)

    pharmacy.setPerPage(25)
    expect(pharmacy.meta.value.page).toBe(1)
    expect(pharmacy.paginatedOrders.value).toHaveLength(14)
  })

  it('menyaring berdasarkan NIK, No. RM dengan nol di depan, nama pasien, status, klinik, periode tanggal inklusif, dan reset filter', async () => {
    const pharmacy = usePharmacy({ referenceDate: fixedNow })
    await pharmacy.loadOrders()

    // Cari via NIK
    pharmacy.updateDraftFilter('search', '3273021903790004')
    pharmacy.applyFilters()
    expect(pharmacy.meta.value.total).toBe(1)
    expect(pharmacy.paginatedOrders.value[0].patientName).toBe('Rahmat Hidayatullah')

    // Cari via No. RM dengan nol di depan
    pharmacy.updateDraftFilter('search', '00-08-29')
    pharmacy.applyFilters()
    expect(pharmacy.meta.value.total).toBe(1)
    expect(pharmacy.paginatedOrders.value[0].patientName).toBe('Bambang Kurniawan')

    // Cari via nama pasien + kombinasi status & klinik
    pharmacy.updateDraftFilter('search', 'Siti Nurhaliza')
    pharmacy.updateDraftFilter('status', 'Selesai')
    pharmacy.updateDraftFilter('polyclinic', 'Poliklinik Mata')
    pharmacy.applyFilters()
    expect(pharmacy.meta.value.total).toBe(1)
    expect(pharmacy.paginatedOrders.value[0].id).toBe('RX-2026-0011')

    // Ubah periode tanggal admisi ke 10 hari lalu - hari ini (inklusif sampai akhir hari terakhir)
    pharmacy.resetFilters()
    pharmacy.updateDraftFilter('startDate', '2026-12-21')
    pharmacy.updateDraftFilter('endDate', '2026-12-31')
    pharmacy.applyFilters()
    expect(pharmacy.panelTitle.value).toBe('Daftar Pasien')
    expect(pharmacy.meta.value.total).toBe(18)

    // Reset mengembalikan ke hari ini dan judul Daftar Pasien Hari Ini
    pharmacy.resetFilters()
    expect(pharmacy.panelTitle.value).toBe('Daftar Pasien Hari Ini')
    expect(pharmacy.meta.value.total).toBe(14)
    expect(pharmacy.draftFilters.startDate).toBe('2026-12-31')
    expect(pharmacy.draftFilters.endDate).toBe('2026-12-31')
  })

  it('menampilkan validasi bila tanggal mulai melewati tanggal akhir dan tidak mengubah hasil aktif', async () => {
    const pharmacy = usePharmacy({ referenceDate: fixedNow })
    await pharmacy.loadOrders()

    pharmacy.updateDraftFilter('startDate', '2026-12-31')
    pharmacy.updateDraftFilter('endDate', '2026-12-25')
    const res = pharmacy.applyFilters()

    expect(res.ok).toBe(false)
    expect(pharmacy.dateRangeError.value).toContain('Tanggal mulai tidak boleh melewati tanggal akhir')
    expect(pharmacy.appliedFilters.endDate).toBe('2026-12-31')
    expect(pharmacy.meta.value.total).toBe(14)
  })

  it('mengurutkan waktu berdasarkan timestamp sebelum paginasi, bukan teks tanggal Indonesia', async () => {
    const dataset = [
      ...createMockPharmacyOrders(fixedNow).slice(0, 2),
      {
        ...createMockPharmacyOrders(fixedNow)[2],
        id: 'RX-JAN-NEXT',
        admissionDate: '2027-01-02',
        admissionTime: '08:00:00',
        orderDate: '2027-01-02',
        orderTime: '08:15:00',
      },
      {
        ...createMockPharmacyOrders(fixedNow)[3],
        id: 'RX-DEC-PREV',
        admissionDate: '2026-12-30',
        admissionTime: '23:50:00',
        orderDate: '2026-12-30',
        orderTime: '23:55:00',
      },
    ]

    const pharmacy = usePharmacy({
      referenceDate: fixedNow,
      loader: () => dataset,
    })
    await pharmacy.loadOrders()

    pharmacy.updateDraftFilter('startDate', '2026-12-30')
    pharmacy.updateDraftFilter('endDate', '2027-01-02')
    pharmacy.applyFilters()

    // Order terbaru (2 Januari 2027) harus berada di atas walaupun huruf 'J' < 'D' atau '02' < '30'
    expect(pharmacy.sortedOrders.value[0].id).toBe('RX-JAN-NEXT')
    expect(pharmacy.sortedOrders.value.at(-1).id).toBe('RX-DEC-PREV')

    // Urutkan Waktu Admisi ascending
    pharmacy.setSort('admissionAt') // default desc for time columns
    expect(pharmacy.sortedOrders.value[0].id).toBe('RX-JAN-NEXT')
    pharmacy.setSort('admissionAt') // toggle to asc
    expect(pharmacy.sortedOrders.value[0].id).toBe('RX-DEC-PREV')
    expect(pharmacy.sortedOrders.value.at(-1).id).toBe('RX-JAN-NEXT')
  })

  it('membedakan periode kosong, hasil pencarian kosong, dan kegagalan memuat data beserta retry', async () => {
    const loader = vi
      .fn()
      .mockRejectedValueOnce(new Error('Simulasi gagal memuat data resep'))
      .mockResolvedValueOnce(createMockPharmacyOrders(fixedNow))

    const pharmacy = usePharmacy({ referenceDate: fixedNow, loader })
    const failed = await pharmacy.loadOrders()
    expect(failed.ok).toBe(false)
    expect(pharmacy.error.value).toBe('Simulasi gagal memuat data resep')

    const retried = await pharmacy.retry()
    expect(retried.ok).toBe(true)
    expect(pharmacy.error.value).toBe('')

    // Periode kosong (tanpa kriteria pencarian)
    pharmacy.updateDraftFilter('startDate', '2027-02-01')
    pharmacy.updateDraftFilter('endDate', '2027-02-05')
    pharmacy.applyFilters()
    expect(pharmacy.meta.value.total).toBe(0)
    expect(pharmacy.hasSearchCriteria.value).toBe(false)

    // Hasil pencarian kosong (dengan kriteria pencarian)
    pharmacy.resetFilters()
    pharmacy.updateDraftFilter('search', 'Pasien Tidak Ada')
    pharmacy.applyFilters()
    expect(pharmacy.meta.value.total).toBe(0)
    expect(pharmacy.hasSearchCriteria.value).toBe(true)
  })
})
