import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { reactive } from 'vue'
import { createPinia, setActivePinia } from 'pinia'
import { flushPromises, mount } from '@vue/test-utils'
import PharmacyView from '../PharmacyView.vue'
import PharmacyListCard from '../components/PharmacyListCard.vue'
import router from '@/router'
import { useAuthStore } from '@/stores/auth'
import { tokenStorage } from '@/utils/tokenStorage'
import { getPharmacyRowActions, PHARMACY_STATUS, todayIsoDate } from '@/composables/pharmacy/pharmacy.helpers'
import { resetPharmacySimulationStore } from '@/composables/pharmacy/pharmacy.store'

describe('PharmacyView (Farmasi Pasien - Resep)', () => {
  const mountedWrappers = []
  let activePinia = null

  function mountView() {
    const wrapper = mount(PharmacyView, {
      attachTo: document.body,
      props: { mode: 'mock' },
      global: {
        plugins: [activePinia, router],
      },
    })
    mountedWrappers.push(wrapper)
    return wrapper
  }

  beforeEach(() => {
    vi.clearAllMocks()
    resetPharmacySimulationStore()
    activePinia = createPinia()
    setActivePinia(activePinia)
    tokenStorage.set('test-token')
    const authStore = useAuthStore()
    authStore.session = { user: { id: 1, name: 'Apoteker Uji' }, menus: [] }
    authStore.initialized = true
  })

  afterEach(() => {
    while (mountedWrappers.length > 0) {
      mountedWrappers.pop()?.unmount()
    }
    resetPharmacySimulationStore()
    tokenStorage.clear()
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

  it('menampilkan menu Aksi sesuai Status Resep (Proses, Menunggu Bayar, Selesai) dan mengembalikan fokus saat Escape', async () => {
    const wrapper = mountView()
    await flushPromises()

    const actionButtons = wrapper.findAll('.btn-pharmacy-actions')
    expect(actionButtons.length).toBeGreaterThanOrEqual(4)

    const getMenuLabels = () =>
      Array.from(document.body.querySelectorAll('.pharmacy-action-menu-portal [role="menuitem"]')).map((el) =>
        el.textContent.trim(),
      )

    // 1. Selesai + Belum diserahkan (Baris 1: RX-2026-0014 - Siti Nurhaliza) -> tepat 4 aksi
    const row1Trigger = actionButtons[0].element
    await actionButtons[0].trigger('click')
    await flushPromises()
    expect(getMenuLabels()).toEqual([
      'Detail Pemeriksaan',
      'Panggil Antrian Pasien',
      'Penyerahan Obat',
      'Batal Selesai Farmasi',
    ])
    const detailIconHtml = document.body.querySelector('.pharmacy-action-menu-portal [role="menuitem"] svg')?.outerHTML

    // Escape menutup menu dan mengembalikan fokus ke tombol pemicu
    document.body
      .querySelector('.pharmacy-action-menu-portal [role="menuitem"]')
      .dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }))
    await flushPromises()
    expect(document.body.querySelector('.pharmacy-action-menu-portal')).toBeNull()
    expect(document.activeElement).toBe(row1Trigger)

    // 2. Buka menu baris Selesai (Row 1), lalu langsung buka menu baris Proses (Row 2: RX-2026-0013 - Rahmat Hidayatullah)
    await actionButtons[0].trigger('click')
    await flushPromises()
    expect(getMenuLabels()).toHaveLength(4)

    await actionButtons[1].trigger('click')
    await flushPromises()
    expect(getMenuLabels()).toEqual([
      'Lakukan Pemeriksaan',
      'Panggil Antrian Pasien',
      'Penyerahan Obat',
    ])
    expect(document.body.textContent).not.toContain('Batal Selesai Farmasi')
    const examineIconHtml = document.body.querySelector('.pharmacy-action-menu-portal [role="menuitem"] svg')?.outerHTML
    expect(examineIconHtml).not.toBe(detailIconHtml)

    // Navigasi keyboard ArrowDown dari item terakhir kembali ke item pertama (hanya 3 item, Batal Selesai Farmasi tidak ada)
    const menuItemsProses = Array.from(
      document.body.querySelectorAll('.pharmacy-action-menu-portal [role="menuitem"]'),
    )
    menuItemsProses[2].focus()
    menuItemsProses[2].dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowDown', bubbles: true }))
    await flushPromises()
    expect(document.activeElement).toBe(menuItemsProses[0])

    // 3. Menunggu Bayar (Baris 3: RX-2026-0012 - Dewi Lestari Anggraini) -> tepat 3 aksi diawali Lakukan Pemeriksaan
    await actionButtons[2].trigger('click')
    await flushPromises()
    expect(getMenuLabels()).toEqual([
      'Lakukan Pemeriksaan',
      'Panggil Antrian Pasien',
      'Penyerahan Obat',
    ])

    // 4. Selesai + Sudah diserahkan (Baris 4: RX-2026-0011 - Siti Nurhaliza) -> tepat 4 aksi sama seperti Selesai + Belum diserahkan
    await actionButtons[3].trigger('click')
    await flushPromises()
    expect(getMenuLabels()).toEqual([
      'Detail Pemeriksaan',
      'Panggil Antrian Pasien',
      'Penyerahan Obat',
      'Batal Selesai Farmasi',
    ])

    // Klik aksi pertama pada order Selesai (RX-2026-0011) -> navigasi ke halaman penuh Detail Pemeriksaan
    const pushSpy = vi.spyOn(router, 'push').mockResolvedValue(undefined)
    document.body.querySelectorAll('.pharmacy-action-menu-portal [role="menuitem"]')[0].click()
    await flushPromises()
    expect(pushSpy).toHaveBeenCalledWith({
      name: 'clinical.pharmacy-examination',
      params: { orderId: 'RX-2026-0011' },
    })

    // Klik aksi pertama pada order Proses (Baris 2: RX-2026-0013 - Rahmat Hidayatullah) -> navigasi ke halaman Lakukan Pemeriksaan
    await actionButtons[1].trigger('click')
    await flushPromises()
    document.body.querySelectorAll('.pharmacy-action-menu-portal [role="menuitem"]')[0].click()
    await flushPromises()
    expect(pushSpy).toHaveBeenCalledWith({
      name: 'clinical.pharmacy-examination',
      params: { orderId: 'RX-2026-0013' },
    })

    // Klik aksi pertama pada order Menunggu Bayar (Baris 3: RX-2026-0012 - Dewi Lestari Anggraini) -> navigasi ke order yang tepat
    await actionButtons[2].trigger('click')
    await flushPromises()
    document.body.querySelectorAll('.pharmacy-action-menu-portal [role="menuitem"]')[0].click()
    await flushPromises()
    expect(pushSpy).toHaveBeenCalledWith({
      name: 'clinical.pharmacy-examination',
      params: { orderId: 'RX-2026-0012' },
    })
    pushSpy.mockRestore()

    // Uji 2 aksi pratinjau yang masih memakai modal pratinjau pada baris Selesai (Baris 1: RX-2026-0014)
    for (const [menuIndex, expectedHeading] of [
      [1, 'Pratinjau: Panggil Antrian Pasien'],
      [3, 'Pratinjau: Batal Selesai Farmasi'],
    ]) {
      await actionButtons[0].trigger('click')
      await flushPromises()
      document.body.querySelectorAll('.pharmacy-action-menu-portal [role="menuitem"]')[menuIndex].click()
      await flushPromises()

      expect(document.body.textContent).toContain(expectedHeading)
      expect(document.body.textContent).toContain('RX-2026-0014')
      expect(document.body.textContent).toContain('Siti Nurhaliza')
      expect(document.body.textContent).toContain('simulasi')

      document.body.querySelector('.btn-close-action-preview').click()
      await flushPromises()
      expect(document.activeElement).toBe(row1Trigger)
    }

    // Uji aksi Penyerahan Obat pada baris Selesai (Baris 1: RX-2026-0014) -> membuka modal Penyerahan Obat
    await actionButtons[0].trigger('click')
    await flushPromises()
    document.body.querySelectorAll('.pharmacy-action-menu-portal [role="menuitem"]')[2].click()
    await flushPromises()

    expect(document.body.textContent).toContain('Penyerahan Obat')
    expect(document.body.textContent).toContain('RX-2026-0014')
    expect(document.body.textContent).toContain('Pilih petugas')
    expect(document.body.querySelector('.btn-save-dispense')).not.toBeNull()
    expect(document.body.querySelector('.btn-cancel-dispense')).not.toBeNull()

    document.body.querySelector('.btn-cancel-dispense').click()
    await flushPromises()
    expect(document.activeElement).toBe(row1Trigger)
  })

  it('memperbarui daftar aksi secara reaktif saat status baris berubah tanpa reload dan membedakan dua order pasien yang sama', async () => {
    const reactiveOrders = reactive([
      {
        id: 'RX-SAME-01',
        queueNumber: '001',
        admissionDate: '2026-12-31',
        admissionTime: '08:00:00',
        orderDate: '2026-12-31',
        orderTime: '08:15:00',
        patientName: 'Siti Nurhaliza',
        nik: '3273014805880001',
        medicalRecordNumber: '00-14-01',
        gender: 'P',
        birthDate: '1988-05-08',
        guarantor: 'BPJS Kesehatan',
        clinic: 'Poliklinik Penyakit Dalam',
        doctor: 'dr. Hendra Wijaya, Sp.PD',
        dispensingStatus: 'Sudah diserahkan',
        prescriptionStatus: PHARMACY_STATUS.PROSES,
      },
      {
        id: 'RX-SAME-02',
        queueNumber: '002',
        admissionDate: '2026-12-31',
        admissionTime: '08:30:00',
        orderDate: '2026-12-31',
        orderTime: '09:00:00',
        patientName: 'Siti Nurhaliza',
        nik: '3273014805880001',
        medicalRecordNumber: '00-14-01',
        gender: 'P',
        birthDate: '1988-05-08',
        guarantor: 'BPJS Kesehatan',
        clinic: 'Poliklinik Mata',
        doctor: 'dr. Nabila Larasati, Sp.M',
        dispensingStatus: 'Belum diserahkan',
        prescriptionStatus: PHARMACY_STATUS.SELESAI,
      },
    ])

    const wrapper = mount(PharmacyListCard, {
      attachTo: document.body,
      props: {
        panelTitle: 'Daftar Pasien Hari Ini',
        orders: reactiveOrders,
        meta: { page: 1, perPage: 10, lastPage: 1, total: 2, from: 1, to: 2 },
        filters: {
          search: '',
          startDate: '2026-12-31',
          endDate: '2026-12-31',
          status: 'Semua Status',
          polyclinic: 'Semua Klinik',
        },
        clinics: ['Poliklinik Penyakit Dalam', 'Poliklinik Mata'],
      },
    })
    mountedWrappers.push(wrapper)
    await flushPromises()

    const getMenuLabels = () =>
      Array.from(document.body.querySelectorAll('.pharmacy-action-menu-portal [role="menuitem"]')).map((el) =>
        el.textContent.trim(),
      )

    const triggers = wrapper.findAll('.btn-pharmacy-actions')

    // Pasien sama order 1 (Proses, meski Penyerahan = Sudah diserahkan) -> 3 aksi
    await triggers[0].trigger('click')
    await flushPromises()
    expect(getMenuLabels()).toEqual([
      'Lakukan Pemeriksaan',
      'Panggil Antrian Pasien',
      'Penyerahan Obat',
    ])

    // Ubah status order 1 secara reaktif menjadi Selesai tanpa reload -> daftar aksi langsung menjadi 4
    reactiveOrders[0].prescriptionStatus = PHARMACY_STATUS.SELESAI
    await flushPromises()
    expect(getMenuLabels()).toEqual([
      'Detail Pemeriksaan',
      'Panggil Antrian Pasien',
      'Penyerahan Obat',
      'Batal Selesai Farmasi',
    ])

    // Klik aksi pertama setelah status berubah ke Selesai -> emit detail untuk RX-SAME-01
    document.body.querySelectorAll('.pharmacy-action-menu-portal [role="menuitem"]')[0].click()
    await flushPromises()
    expect(wrapper.emitted('select-action')[0][0]).toMatchObject({
      actionType: 'detail',
      order: expect.objectContaining({ id: 'RX-SAME-01' }),
    })

    // Ubah order 2 menjadi Menunggu Bayar -> emit examine untuk RX-SAME-02
    reactiveOrders[1].prescriptionStatus = PHARMACY_STATUS.MENUNGGU_BAYAR
    await triggers[1].trigger('click')
    await flushPromises()
    expect(getMenuLabels()).toEqual([
      'Lakukan Pemeriksaan',
      'Panggil Antrian Pasien',
      'Penyerahan Obat',
    ])
    document.body.querySelectorAll('.pharmacy-action-menu-portal [role="menuitem"]')[0].click()
    await flushPromises()
    expect(wrapper.emitted('select-action')[1][0]).toMatchObject({
      actionType: 'examine',
      order: expect.objectContaining({ id: 'RX-SAME-02' }),
    })

    expect(getPharmacyRowActions({ prescriptionStatus: 'Proses', dispensingStatus: 'Sudah diserahkan' })).toHaveLength(3)
    expect(getPharmacyRowActions({ prescriptionStatus: 'Selesai', dispensingStatus: 'Belum diserahkan' })).toHaveLength(4)
  })
})
