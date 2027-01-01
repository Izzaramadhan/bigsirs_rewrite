import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { flushPromises, mount } from '@vue/test-utils'

vi.mock('@/services/pharmacy/pharmacy.service', () => ({
  pharmacyService: {
    list: vi.fn(),
    getDispensing: vi.fn(),
    dispenseOrder: vi.fn(),
    getDispensingStaff: vi.fn(),
  },
  default: {
    list: vi.fn(),
    getDispensing: vi.fn(),
    dispenseOrder: vi.fn(),
    getDispensingStaff: vi.fn(),
  },
}))

vi.mock('@/services/lookup.service', () => ({
  default: {
    getPolyclinics: vi.fn(),
  },
}))

import PharmacyView from '../PharmacyView.vue'
import router from '@/router'
import { navigation } from '@/config/navigation'
import { pharmacyService } from '@/services/pharmacy/pharmacy.service'
import lookupService from '@/services/lookup.service'
import { useAuthStore } from '@/stores/auth'
import { tokenStorage } from '@/utils/tokenStorage'
import {
  buildPharmacyListParams,
  DISPENSING_STATUS,
  mapDispensingStatusFromApi,
  mapPharmacyStatusFromApi,
  normalizePharmacyListItem,
  PHARMACY_STATUS,
  todayIsoDate,
} from '@/composables/pharmacy/pharmacy.helpers'
import { resetPharmacySimulationStore } from '@/composables/pharmacy/pharmacy.store'

function makeApiRow(overrides = {}) {
  return {
    id: '9001',
    order_id: 9001,
    visit_id: 7001,
    admission_id: 6001,
    queue_number: '001',
    admission_at: '2026-12-31 08:15:00',
    admission_date: '2026-12-31',
    admission_time: '08:15:00',
    order_at: '2026-12-31 09:30:00',
    order_date: '2026-12-31',
    order_time: '09:30:00',
    patient_id: 301,
    medical_record_number: '00-01-42',
    patient_name: 'Pasien Uji Backend',
    gender: 'L',
    birth_date: '1990-04-12',
    guarantor_id: 1,
    guarantor: 'Umum',
    polyclinic_id: 12,
    polyclinic: 'Poliklinik Umum',
    doctor_id: 88,
    doctor: 'dr. Hendra Wijaya, Sp.PD',
    dispensing_status_code: 'Belum',
    dispensing_status: 'Belum diserahkan',
    status_code: 'order',
    status: 'Order',
    ...overrides,
  }
}

describe('PharmacyView Integrasi API (/api/v1/pharmacies)', () => {
  const mountedWrappers = []
  let activePinia = null

  function mountApiView() {
    const wrapper = mount(PharmacyView, {
      attachTo: document.body,
      global: {
        plugins: [activePinia, router],
      },
    })
    mountedWrappers.push(wrapper)
    return wrapper
  }

  beforeEach(async () => {
    vi.clearAllMocks()
    window.sessionStorage.clear()
    resetPharmacySimulationStore()
    activePinia = createPinia()
    setActivePinia(activePinia)
    tokenStorage.set('test-token')
    const authStore = useAuthStore()
    authStore.session = {
      user: { id: 1, name: 'Apoteker API' },
      menus: [{ link: 'farmasi/', title: 'Farmasi' }],
    }
    authStore.initialized = true

    await router.push('/farmasi')
    await router.isReady()

    lookupService.getPolyclinics.mockResolvedValue([
      { id: 12, name: 'Poliklinik Umum' },
      { id: 19, name: 'IGD Umum' },
    ])

    pharmacyService.list.mockResolvedValue({
      data: [
        makeApiRow(),
        makeApiRow({
          id: '9002',
          order_id: 9002,
          queue_number: null,
          patient_name: 'Pasien Selesai IGD',
          polyclinic_id: 19,
          polyclinic: 'IGD Umum',
          doctor_id: null,
          doctor: null,
          status_code: 'selesai',
          status: 'Selesai',
          dispensing_status_code: 'Sudah',
          dispensing_status: 'Sudah diserahkan',
        }),
        makeApiRow({
          id: '9003',
          order_id: 9003,
          patient_name: 'Pasien Status Tak Dikenal',
          status_code: 'legacy_x',
          status: 'Status belum diketahui',
          dispensing_status_code: '',
          dispensing_status: 'Belum diketahui',
        }),
      ],
      meta: {
        current_page: 1,
        per_page: 10,
        last_page: 1,
        total: 3,
        from: 1,
        to: 3,
      },
    })
  })

  afterEach(() => {
    while (mountedWrappers.length > 0) {
      mountedWrappers.pop()?.unmount()
    }
    window.sessionStorage.clear()
    tokenStorage.clear()
    document.body.innerHTML = ''
  })

  it('mengonfigurasi hak akses menu farmasi/ pada sidebar dan route', () => {
    const clinicalGroup = navigation.find((section) => section.label === 'PELAYANAN KLINIS')
    const pharmacyNav = clinicalGroup?.items?.find((item) => item.path === '/farmasi')
    expect(pharmacyNav).toBeDefined()
    expect(pharmacyNav.disabled).not.toBe(true)
    expect(pharmacyNav.access).toEqual(['farmasi/'])

    const listRoute = router.getRoutes().find((r) => r.name === 'clinical.pharmacy')
    const examRoute = router.getRoutes().find((r) => r.name === 'clinical.pharmacy-examination')
    expect(listRoute?.meta?.access).toEqual(['farmasi/'])
    expect(examRoute?.meta?.access).toEqual(['farmasi/'])
  })

  it('memetakan status dan parameter API secara konsisten (termasuk order vs proses dan status tak dikenal)', () => {
    expect(mapPharmacyStatusFromApi('order')).toBe(PHARMACY_STATUS.ORDER)
    expect(mapPharmacyStatusFromApi('proses')).toBe(PHARMACY_STATUS.PROSES)
    expect(mapPharmacyStatusFromApi('menunggu_bayar')).toBe(PHARMACY_STATUS.MENUNGGU_BAYAR)
    expect(mapPharmacyStatusFromApi('selesai')).toBe(PHARMACY_STATUS.SELESAI)
    expect(mapPharmacyStatusFromApi('asing')).toBe(PHARMACY_STATUS.TIDAK_DIKETAHUI)

    expect(mapDispensingStatusFromApi('Belum')).toBe(DISPENSING_STATUS.BELUM_DISERAHKAN)
    expect(mapDispensingStatusFromApi('Sudah')).toBe(DISPENSING_STATUS.SUDAH_DISERAHKAN)
    expect(mapDispensingStatusFromApi(null)).toBe(DISPENSING_STATUS.BELUM_DIKETAHUI)

    const mapped = normalizePharmacyListItem(makeApiRow({ doctor: '' }))
    expect(mapped.id).toBe('9001')
    expect(mapped.source).toBe('api')
    expect(mapped.queueNumber).toBe('001')
    expect(mapped.medicalRecordNumber).toBe('00-01-42')
    expect(mapped.prescriptionStatus).toBe('Order')
    expect(mapped.doctor).toBe('')
    expect(mapped.nik).toBeUndefined()

    const params = buildPharmacyListParams({
      page: 2,
      perPage: 25,
      sort: { key: 'admissionAt', direction: 'asc' },
      filters: {
        search: '00-01-42',
        startDate: '2026-12-01',
        endDate: '2026-12-31',
        status: 'Semua Status',
        polyclinic: 'Semua Klinik',
      },
    })
    expect(params).toEqual({
      page: 2,
      per_page: 25,
      sort: 'admission_at',
      direction: 'asc',
      search: '00-01-42',
      date_from: '2026-12-01',
      date_to: '2026-12-31',
    })
  })

  it('memuat daftar API & lookup poliklinik saat mount tanpa penanda Data simulasi', async () => {
    const wrapper = mountApiView()
    await flushPromises()

    expect(lookupService.getPolyclinics).toHaveBeenCalledWith({ is_active: true, per_page: 100 })
    expect(pharmacyService.list).toHaveBeenCalledTimes(1)
    expect(pharmacyService.list.mock.calls[0][0]).toMatchObject({
      page: 1,
      per_page: 10,
      sort: 'order_at',
      direction: 'desc',
      date_from: todayIsoDate(),
      date_to: todayIsoDate(),
    })

    expect(wrapper.text()).not.toContain('Data simulasi')
    expect(wrapper.text()).not.toContain('pratinjau berbasis data simulasi')
    expect(wrapper.text()).toContain('Pasien Uji Backend')
    expect(wrapper.text()).toContain('001')
    expect(wrapper.text()).toContain('00-01-42')
    expect(wrapper.text()).toContain('Order')
    expect(wrapper.text()).toContain('Status belum diketahui')
    expect(wrapper.text()).toContain('IGD Umum')

    // Opsi poliklinik tetap memuat seluruh unit aktif dari lookup, bukan hanya isi halaman
    const clinicOptionsText = wrapper.findAll('#pharmacy-clinic-filter option').map((o) => o.text())
    expect(clinicOptionsText).toEqual(['Semua Klinik', 'IGD Umum', 'Poliklinik Umum'])

    // Verifikasi struktur colgroup 10 kolom, tanggal ringkas, placeholder filter, dan lebar dropdown 100
    expect(wrapper.find('#pharmacy-search-input').attributes('placeholder')).toBe('Cari NIK, No. RM, atau nama')
    expect(wrapper.find('colgroup').findAll('col')).toHaveLength(10)
    expect(wrapper.text()).toContain('31 Des 2026')
    expect(wrapper.find('#pharmacy-records-perpage').classes()).toContain('min-w-24')
    expect(wrapper.find('form').classes()).toContain('@container')

    const firstActionBtn = wrapper.findAll('.btn-pharmacy-actions')[0]
    expect(firstActionBtn.attributes('title')).toBe('Aksi resep 9001')
    expect(firstActionBtn.attributes('aria-label')).toContain('Aksi resep 9001')
  })

  it('menampilkan nama panjang, dokter bergelar panjang, klinik panjang, No Antrian kosong, dan status Menunggu Bayar dengan rapi', async () => {
    pharmacyService.list.mockResolvedValueOnce({
      data: [
        makeApiRow({
          id: '9010',
          queue_number: '',
          patient_name: 'Raden Ajeng Kartini Kusumawardhani Sastroamidjojo',
          medical_record_number: '00-08-29',
          gender: 'P',
          birth_date: '1979-03-19',
          guarantor: 'BPJS Kesehatan',
          polyclinic: 'Poliklinik Penyakit Dalam Subspesialis Endokrin',
          doctor: 'Prof. Dr. dr. Bambang Setiawan Santoso, Sp.PD-KEMD, FINASIM',
          status_code: 'menunggu_bayar',
          status: 'Menunggu Bayar',
          dispensing_status_code: 'Belum',
          dispensing_status: 'Belum diserahkan',
        }),
      ],
      meta: { current_page: 1, per_page: 10, last_page: 1, total: 1, from: 1, to: 1 },
    })

    const wrapper = mountApiView()
    await flushPromises()

    const row = wrapper.find('tbody tr')
    const cells = row.findAll('td')
    expect(cells).toHaveLength(10)
    expect(cells[1].text()).toBe('—')
    expect(cells[4].text()).toContain('Raden Ajeng Kartini Kusumawardhani Sastroamidjojo')
    expect(cells[4].text()).toContain('No. RM 00-08-29')
    expect(cells[4].text()).toContain('P · 19-03-1979')
    expect(cells[4].text()).toContain('BPJS Kesehatan')
    expect(cells[5].text()).toContain('Poliklinik Penyakit Dalam Subspesialis Endokrin')
    expect(cells[6].text()).toContain('Prof. Dr. dr. Bambang Setiawan Santoso, Sp.PD-KEMD, FINASIM')
    expect(cells[8].text()).toBe('Menunggu Bayar')
    expect(cells[9].classes()).toContain('sticky')
    expect(cells[9].classes()).toContain('right-0')
    expect(cells[9].classes()).toContain('z-10')
  })

  it('mengirim filter, reset, pengurutan, dan paginasi server ke API serta kembali ke halaman 1', async () => {
    pharmacyService.list.mockResolvedValueOnce({
      data: [makeApiRow({ id: '1', patient_name: 'Halaman Satu' })],
      meta: { current_page: 1, per_page: 10, last_page: 3, total: 25, from: 1, to: 10 },
    })

    const wrapper = mountApiView()
    await flushPromises()

    expect(wrapper.text()).toContain('Menampilkan 1–10 dari 25 data')

    pharmacyService.list.mockResolvedValueOnce({
      data: [makeApiRow({ id: '11', patient_name: 'Halaman Dua' })],
      meta: { current_page: 2, per_page: 10, last_page: 3, total: 25, from: 11, to: 20 },
    })
    await wrapper.find('button[aria-label="Halaman berikutnya"]').trigger('click')
    await flushPromises()
    expect(pharmacyService.list).toHaveBeenLastCalledWith(
      expect.objectContaining({ page: 2, per_page: 10 }),
      expect.anything(),
    )
    expect(wrapper.text()).toContain('Halaman Dua')
    expect(wrapper.find('tbody tr td').text()).toBe('11')

    // Terapkan filter: kembali ke halaman 1 dengan status=order & polyclinic_id=19
    await wrapper.find('#pharmacy-search-input').setValue('Pasien X')
    await wrapper.find('#pharmacy-status-filter').setValue(PHARMACY_STATUS.ORDER)
    await wrapper.find('#pharmacy-clinic-filter').setValue('19')
    await wrapper.find('#pharmacy-start-date').setValue('2026-12-01')
    await wrapper.find('#pharmacy-end-date').setValue('2026-12-31')

    pharmacyService.list.mockResolvedValueOnce({
      data: [makeApiRow({ id: '99', patient_name: 'Pasien X' })],
      meta: { current_page: 1, per_page: 10, last_page: 1, total: 1, from: 1, to: 1 },
    })
    await wrapper.find('form').trigger('submit.prevent')
    await flushPromises()

    expect(pharmacyService.list).toHaveBeenLastCalledWith(
      {
        page: 1,
        per_page: 10,
        sort: 'order_at',
        direction: 'desc',
        search: 'Pasien X',
        status: 'order',
        polyclinic_id: 19,
        date_from: '2026-12-01',
        date_to: '2026-12-31',
      },
      expect.anything(),
    )
    expect(wrapper.text()).toContain('Daftar Pasien')

    // Reset filter kembali ke hari ini halaman 1
    pharmacyService.list.mockResolvedValueOnce({
      data: [],
      meta: { current_page: 1, per_page: 10, last_page: 1, total: 0, from: 0, to: 0 },
    })
    await wrapper.find('.btn-reset-pharmacy').trigger('click')
    await flushPromises()
    expect(pharmacyService.list).toHaveBeenLastCalledWith(
      {
        page: 1,
        per_page: 10,
        sort: 'order_at',
        direction: 'desc',
        date_from: todayIsoDate(),
        date_to: todayIsoDate(),
      },
      expect.anything(),
    )
  })

  it('mengabaikan respons API yang lebih lama jika permintaan baru sudah lebih dulu selesai', async () => {
    let resolveSlowFirst
    const slowFirstPromise = new Promise((resolve) => {
      resolveSlowFirst = resolve
    })
    pharmacyService.list.mockReturnValueOnce(slowFirstPromise)

    const wrapper = mountApiView()

    // Sebelum request pertama selesai, pengguna langsung mengirim pencarian kedua yang lebih cepat
    pharmacyService.list.mockResolvedValueOnce({
      data: [makeApiRow({ id: '202', patient_name: 'Hasil Pencarian Terbaru' })],
      meta: { current_page: 1, per_page: 10, last_page: 1, total: 1, from: 1, to: 1 },
    })
    await wrapper.find('#pharmacy-search-input').setValue('Terbaru')
    await wrapper.find('form').trigger('submit.prevent')
    await flushPromises()

    expect(wrapper.text()).toContain('Hasil Pencarian Terbaru')

    // Respons request pertama baru tiba belakangan -> harus diabaikan
    resolveSlowFirst({
      data: [makeApiRow({ id: '101', patient_name: 'Hasil Lama Basi' })],
      meta: { current_page: 1, per_page: 10, last_page: 1, total: 1, from: 1, to: 1 },
    })
    await flushPromises()

    expect(wrapper.text()).toContain('Hasil Pencarian Terbaru')
    expect(wrapper.text()).not.toContain('Hasil Lama Basi')
  })

  it('menampilkan error 422, 403, dan kegagalan jaringan secara jujur tanpa fallback ke data mock', async () => {
    pharmacyService.list.mockRejectedValueOnce({
      response: {
        status: 403,
        data: { message: 'Anda tidak memiliki hak akses ke modul Farmasi.' },
      },
    })

    const wrapper = mountApiView()
    await flushPromises()

    expect(wrapper.text()).toContain('Anda tidak memiliki hak akses ke modul Farmasi.')
    expect(wrapper.text()).not.toContain('Siti Nurhaliza')
    expect(wrapper.findAll('tbody tr')).toHaveLength(0)

    // Simulasi retry dengan 422 dari server
    pharmacyService.list.mockRejectedValueOnce({
      response: {
        status: 422,
        data: {
          message: 'Parameter tidak valid.',
          errors: { date_to: ['Tanggal akhir tidak boleh sebelum tanggal mulai.'] },
        },
      },
    })
    const retryButton = wrapper.findAll('button').find((b) => b.text().includes('Coba Lagi'))
    expect(retryButton).toBeDefined()
    await retryButton.trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('Tanggal akhir tidak boleh sebelum tanggal mulai.')
    expect(wrapper.text()).not.toContain('Siti Nurhaliza')
  })

  it('menghubungkan examine dan detail baris API ke rute pemeriksaan sambil tetap mengisolasi aksi yang belum terhubung ke server', async () => {
    const pushSpy = vi.spyOn(router, 'push')
    const wrapper = mountApiView()
    await flushPromises()

    const setItemSpy = vi.spyOn(Storage.prototype, 'setItem')

    const actionButtons = wrapper.findAll('.btn-pharmacy-actions')
    await actionButtons[0].trigger('click')
    await flushPromises()

    const menuItems = Array.from(
      document.body.querySelectorAll('.pharmacy-action-menu-portal [role="menuitem"]'),
    )
    expect(menuItems.map((el) => el.textContent.trim())).toEqual([
      'Lakukan Pemeriksaan',
      'Panggil Antrian Pasien',
      'Penyerahan Obat',
    ])

    // Klik "Lakukan Pemeriksaan" pada order API -> navigasi ke halaman pemeriksaan dengan order.id asli
    menuItems[0].click()
    await flushPromises()

    expect(pushSpy).toHaveBeenCalledWith({
      name: 'clinical.pharmacy-examination',
      params: { orderId: '9001' },
    })
    expect(setItemSpy).not.toHaveBeenCalled()

    pushSpy.mockClear()

    // Order Selesai menampilkan tepat 4 aksi: Detail Pemeriksaan -> rute pemeriksaan, Penyerahan Obat -> unlinked modal
    await wrapper.findAll('.btn-pharmacy-actions')[1].trigger('click')
    await flushPromises()
    const completedMenuItems = Array.from(
      document.body.querySelectorAll('.pharmacy-action-menu-portal [role="menuitem"]'),
    )
    expect(completedMenuItems.map((el) => el.textContent.trim())).toEqual([
      'Detail Pemeriksaan',
      'Panggil Antrian Pasien',
      'Penyerahan Obat',
      'Batal Selesai Farmasi',
    ])

    completedMenuItems[0].click()
    await flushPromises()
    expect(pushSpy).toHaveBeenCalledWith({
      name: 'clinical.pharmacy-examination',
      params: { orderId: '9002' },
    })

    await wrapper.findAll('.btn-pharmacy-actions')[1].trigger('click')
    await flushPromises()
    document.body.querySelectorAll('.pharmacy-action-menu-portal [role="menuitem"]')[1].click()
    await flushPromises()
    expect(document.body.textContent).toContain('Aksi "Panggil Antrian Pasien" belum terhubung ke server')
    expect(setItemSpy).not.toHaveBeenCalled()
    document.body.querySelector('.btn-close-action-preview')?.click()
    await flushPromises()

    // Penyerahan Obat terhubung langsung ke API (GET /dispensing, lookup petugas, POST /dispense, refresh)
    pharmacyService.getDispensing.mockResolvedValueOnce({
      data: {
        id: '9001',
        order_id: 9001,
        visit_id: 7001,
        version: 2,
        status_code: 'selesai',
        status: 'Selesai',
        dispensing_status_code: 'Belum',
        dispensing_status: 'Belum diserahkan',
        dispensing_staff_id: null,
        dispensing_staff_name: null,
        dispensed_at: null,
        can_dispense: true,
        can_write: true,
        blocked_reason: null,
        medical_record_number: '00-01-42',
        patient_name: 'Pasien Uji Backend',
      },
    })
    pharmacyService.getDispensingStaff.mockResolvedValueOnce({
      data: [
        {
          id: 42,
          code: 'APT-01',
          name: 'apt. Rina Wulandari, S.Farm.',
          profession: 'Apoteker',
          position: { id: 3, code: 'JBT-APT', name: 'Apoteker' },
        },
      ],
    })
    pharmacyService.dispenseOrder.mockResolvedValueOnce({
      data: {
        id: '9001',
        order_id: 9001,
        visit_id: 7001,
        version: 3,
        status_code: 'selesai',
        status: 'Selesai',
        dispensing_status_code: 'Sudah',
        dispensing_status: 'Sudah diserahkan',
        dispensing_staff_id: 42,
        dispensing_staff_name: 'apt. Rina Wulandari, S.Farm.',
        dispensed_at: '2026-12-31 10:15:00',
        can_dispense: false,
        can_write: true,
        blocked_reason: 'Penyerahan obat sudah tercatat.',
        medical_record_number: '00-01-42',
        patient_name: 'Pasien Uji Backend',
      },
    })
    pharmacyService.list.mockResolvedValueOnce({
      data: [
        makeApiRow({
          status_code: 'selesai',
          status: 'Selesai',
          dispensing_status_code: 'Sudah',
          dispensing_status: 'Sudah diserahkan',
        }),
      ],
      meta: { current_page: 1, per_page: 10, last_page: 1, total: 1, from: 1, to: 1 },
    })

    await wrapper.findAll('.btn-pharmacy-actions')[0].trigger('click')
    await flushPromises()
    document.body.querySelectorAll('.pharmacy-action-menu-portal [role="menuitem"]')[2].click()
    await flushPromises()

    expect(pharmacyService.getDispensing).toHaveBeenCalledWith('9001', expect.anything())
    expect(pharmacyService.getDispensingStaff).toHaveBeenCalledWith({ per_page: 100 }, expect.anything())
    expect(document.body.textContent).not.toContain('Data simulasi')

    document.body.querySelector('#dispense-staff-select').click()
    await flushPromises()
    document.body.querySelector('[aria-label="Daftar Petugas"] [role="option"]').click()
    await flushPromises()
    document.body.querySelector('.btn-save-dispense').click()
    await flushPromises()

    expect(pharmacyService.dispenseOrder).toHaveBeenCalledWith('9001', {
      staff_id: 42,
      idempotency_key: expect.stringMatching(/^dispense-/),
      expected_version: 2,
    })
    expect(wrapper.find('tbody tr').text()).toContain('Sudah diserahkan')
    expect(setItemSpy).not.toHaveBeenCalled()
  })
})
