import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import PharmacyView from '../PharmacyView.vue'
import router from '@/router'
import { todayIsoDate } from '@/composables/pharmacy/pharmacy.helpers'

describe('PharmacyView (Farmasi Pasien - Resep)', () => {
  const mountedWrappers = []

  function mountView() {
    const wrapper = mount(PharmacyView, {
      attachTo: document.body,
    })
    mountedWrappers.push(wrapper)
    return wrapper
  }

  beforeEach(() => {
    vi.clearAllMocks()
  })

  afterEach(() => {
    while (mountedWrappers.length > 0) {
      mountedWrappers.pop()?.unmount()
    }
    document.body.innerHTML = ''
  })

  it('mendaftarkan route /farmasi bernama clinical.pharmacy dengan requiresAuth dan lazy-load PharmacyView', () => {
    const routeRecord = router.getRoutes().find((r) => r.name === 'clinical.pharmacy')
    expect(routeRecord).toBeDefined()
    expect(routeRecord.path).toBe('/farmasi')
    expect(routeRecord.meta.requiresAuth).toBe(true)
    expect(typeof routeRecord.components.default).toBe('function')
  })

  it('menampilkan header, penanda Data simulasi, tepat 10 kolom, variasi status terpisah, dan paginasi default 10', async () => {
    const wrapper = mountView()
    await flushPromises()

    expect(wrapper.find('h1').text()).toBe('Farmasi Pasien (Resep)')
    expect(wrapper.text()).toContain('Daftar Pasien Hari Ini')
    expect(wrapper.text()).toContain('Data simulasi')

    const headers = wrapper.findAll('thead th').map((th) => th.text().trim())
    expect(headers).toEqual([
      'No',
      'No Antrian',
      'Waktu Admisi',
      'Waktu Order',
      'Nama',
      'Klinik',
      'Dokter Pengirim',
      'Penyerahan Obat',
      'Status',
      'Aksi',
    ])

    expect(wrapper.findAll('tbody tr')).toHaveLength(10)
    expect(wrapper.text()).toContain('Menampilkan 1–10 dari 14 data')

    // Contoh Selesai + Belum diserahkan pada baris pertama
    const firstRowText = wrapper.findAll('tbody tr')[0].text()
    expect(firstRowText).toContain('Siti Nurhaliza')
    expect(firstRowText).toContain('00-14-01')
    expect(firstRowText).toContain('Belum diserahkan')
    expect(firstRowText).toContain('Selesai')

    // Halaman 2 melanjutkan nomor urut 11..14 dan menampilkan No. Antrian 001 serta dokter kosong '—'
    await wrapper.find('button[aria-label="Halaman berikutnya"]').trigger('click')
    await flushPromises()
    const page2Rows = wrapper.findAll('tbody tr')
    expect(page2Rows).toHaveLength(4)
    expect(page2Rows[0].findAll('td')[0].text()).toBe('11')
    expect(wrapper.text()).toContain('001')
  })

  it('menerapkan pencarian NIK, RM, nama, filter status & klinik, rentang tanggal, validasi tanggal, dan reset', async () => {
    const wrapper = mountView()
    await flushPromises()

    const today = todayIsoDate()
    expect(wrapper.find('#pharmacy-start-date').element.value).toBe(today)
    expect(wrapper.find('#pharmacy-end-date').element.value).toBe(today)

    // Filter status = Proses + klinik Poliklinik Anak
    await wrapper.find('#pharmacy-status-filter').setValue('Proses')
    await wrapper.find('#pharmacy-clinic-filter').setValue('Poliklinik Anak')
    await wrapper.find('form').trigger('submit')
    await flushPromises()

    expect(wrapper.findAll('tbody tr')).toHaveLength(1)
    expect(wrapper.text()).toContain('Aulia Ramadhan')

    // Reset mengembalikan ke hari ini
    await wrapper.find('.btn-reset-pharmacy').trigger('click')
    await flushPromises()
    expect(wrapper.findAll('tbody tr')).toHaveLength(10)
    expect(wrapper.text()).toContain('Daftar Pasien Hari Ini')

    // Pencarian via NIK
    await wrapper.find('#pharmacy-search-input').setValue('3273041411820007')
    await wrapper.find('form').trigger('submit')
    await flushPromises()
    expect(wrapper.findAll('tbody tr')).toHaveLength(1)
    expect(wrapper.text()).toContain('Bambang Kurniawan')
    expect(wrapper.findAll('tbody tr')[0].findAll('td')[6].text().trim()).toBe('—')

    // Hasil pencarian kosong
    await wrapper.find('#pharmacy-search-input').setValue('Nama Fiktif Tidak Terdaftar')
    await wrapper.find('form').trigger('submit')
    await flushPromises()
    expect(wrapper.text()).toContain('Hasil pencarian resep tidak ditemukan.')

    // Validasi tanggal mulai > tanggal akhir
    await wrapper.find('.btn-empty-reset-pharmacy').trigger('click')
    await flushPromises()
    await wrapper.find('#pharmacy-start-date').setValue('2027-01-10')
    await wrapper.find('#pharmacy-end-date').setValue('2027-01-01')
    await wrapper.find('form').trigger('submit')
    await flushPromises()
    expect(wrapper.find('#pharmacy-date-range-error').text()).toContain('Tanggal mulai tidak boleh melewati tanggal akhir')

    // Periode tanggal di luar hari ini mengganti judul ke 'Daftar Pasien'
    await wrapper.find('#pharmacy-start-date').setValue('2026-01-01')
    await wrapper.find('#pharmacy-end-date').setValue('2026-01-05')
    await wrapper.find('form').trigger('submit')
    await flushPromises()
    expect(wrapper.text()).toContain('Daftar Pasien')
    expect(wrapper.text()).not.toContain('Daftar Pasien Hari Ini')
    expect(wrapper.text()).toContain('Belum ada resep pada periode tersebut.')
  })

  it('membuka 4 aksi sesuai urutan pada 2 order berbeda tanpa tertukar dan mengembalikan fokus saat Escape', async () => {
    const wrapper = mountView()
    await flushPromises()

    const actionButtons = wrapper.findAll('.btn-pharmacy-actions')
    expect(actionButtons.length).toBeGreaterThanOrEqual(4)

    // Order 1 (Siti Nurhaliza - RX-2026-0014 - Poliklinik Penyakit Dalam)
    const firstTrigger = actionButtons[0].element
    await actionButtons[0].trigger('click')
    await flushPromises()

    const menuItems = Array.from(document.body.querySelectorAll('.pharmacy-action-menu-portal [role="menuitem"]'))
    expect(menuItems.map((el) => el.textContent.trim())).toEqual([
      'Detail Pemeriksaan',
      'Panggil Antrian Pasien',
      'Penyerahan Obat',
      'Batal Selesai Farmasi',
    ])

    // Escape menutup menu dan mengembalikan fokus ke tombol pemicu
    menuItems[0].dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }))
    await flushPromises()
    expect(document.body.querySelector('.pharmacy-action-menu-portal')).toBeNull()
    expect(document.activeElement).toBe(firstTrigger)

    // Buka Detail Pemeriksaan pada order pertama (RX-2026-0014)
    await actionButtons[0].trigger('click')
    await flushPromises()
    document.body.querySelectorAll('.pharmacy-action-menu-portal [role="menuitem"]')[0].click()
    await flushPromises()

    expect(document.body.textContent).toContain('Detail Pemeriksaan & Resep')
    expect(document.body.textContent).toContain('RX-2026-0014')
    expect(document.body.textContent).toContain('Amlodipine 5 mg Tablet')

    // Tutup modal lewat Escape -> fokus kembali ke pemicu baris 1
    document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }))
    await flushPromises()
    expect(document.activeElement).toBe(firstTrigger)

    // Order 4 (Siti Nurhaliza - RX-2026-0011 - Poliklinik Mata, pasien sama tapi order berbeda!)
    const fourthTrigger = actionButtons[3].element
    await actionButtons[3].trigger('click')
    await flushPromises()
    document.body.querySelectorAll('.pharmacy-action-menu-portal [role="menuitem"]')[0].click()
    await flushPromises()

    expect(document.body.textContent).toContain('RX-2026-0011')
    expect(document.body.textContent).toContain('Cendo Lyteers Tetes Mata 15 ml')
    expect(document.body.textContent).not.toContain('Amlodipine 5 mg Tablet')

    document.body.querySelector('.btn-close-detail-modal').click()
    await flushPromises()
    expect(document.activeElement).toBe(fourthTrigger)

    // Uji 3 dialog pratinjau simulasi pada baris ke-2 (Rahmat Hidayatullah - RX-2026-0013)
    const secondTrigger = actionButtons[1].element
    for (const [menuIndex, expectedHeading] of [
      [1, 'Pratinjau: Panggil Antrian Pasien'],
      [2, 'Pratinjau: Penyerahan Obat'],
      [3, 'Pratinjau: Batal Selesai Farmasi'],
    ]) {
      await actionButtons[1].trigger('click')
      await flushPromises()
      document.body.querySelectorAll('.pharmacy-action-menu-portal [role="menuitem"]')[menuIndex].click()
      await flushPromises()

      expect(document.body.textContent).toContain(expectedHeading)
      expect(document.body.textContent).toContain('RX-2026-0013')
      expect(document.body.textContent).toContain('Rahmat Hidayatullah')
      expect(document.body.textContent).toContain('simulasi')

      document.body.querySelector('.btn-close-action-preview').click()
      await flushPromises()
      expect(document.activeElement).toBe(secondTrigger)
    }
  })
})
