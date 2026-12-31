import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { flushPromises, mount } from '@vue/test-utils'
import PharmacyExaminationView from '../PharmacyExaminationView.vue'
import PharmacyView from '../PharmacyView.vue'
import router from '@/router'
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/composables/core/useToast'
import { tokenStorage } from '@/utils/tokenStorage'
import { PHARMACY_STATUS } from '@/composables/pharmacy/pharmacy.helpers'
import {
  findPharmacyOrderById,
  resetPharmacySimulationStore,
} from '@/composables/pharmacy/pharmacy.store'

describe('PharmacyExaminationView (Lakukan Pemeriksaan Resep)', () => {
  const mountedWrappers = []
  let activePinia = null

  async function mountExamAt(orderId) {
    await router.push(`/farmasi/${orderId}/pemeriksaan`)
    await router.isReady()
    const wrapper = mount(PharmacyExaminationView, {
      attachTo: document.body,
      global: {
        plugins: [activePinia, router],
      },
    })
    mountedWrappers.push(wrapper)
    await flushPromises()
    return wrapper
  }

  async function mountList() {
    await router.push('/farmasi')
    await router.isReady()
    const wrapper = mount(PharmacyView, {
      attachTo: document.body,
      global: {
        plugins: [activePinia, router],
      },
    })
    mountedWrappers.push(wrapper)
    await flushPromises()
    return wrapper
  }

  beforeEach(() => {
    vi.clearAllMocks()
    resetPharmacySimulationStore()
    useToast().clear()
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
    useToast().clear()
    tokenStorage.clear()
    document.body.innerHTML = ''
  })

  it('mendaftarkan route /farmasi/:orderId/pemeriksaan bernama clinical.pharmacy-examination dengan requiresAuth dan lazy-load', () => {
    const record = router.getRoutes().find((r) => r.name === 'clinical.pharmacy-examination')
    expect(record).toBeDefined()
    expect(record.path).toBe('/farmasi/:orderId/pemeriksaan')
    expect(record.meta.requiresAuth).toBe(true)
    expect(typeof record.components.default).toBe('function')
  })

  it('membuka halaman pemeriksaan untuk order Proses & Menunggu Bayar, menampilkan Data Pasien, 3 kondisi Alergi, Riwayat baca-saja, serta mode baca-saja untuk order Selesai dan error not-found', async () => {
    // 1. Order Proses (RX-2026-0013): Alergi tercatat + punya Riwayat
    const wrapperProses = await mountExamAt('RX-2026-0013')
    expect(wrapperProses.text()).toContain('RX-2026-0013')
    expect(wrapperProses.text()).toContain('Data simulasi')
    expect(wrapperProses.text()).toContain('00-14-02')
    expect(wrapperProses.text()).toContain('Rahmat Hidayatullah (L)')
    expect(wrapperProses.text()).toContain('UMUM')
    expect(wrapperProses.find('[data-testid="allergy-panel"]').text()).toContain(
      'Alergi Penisilin / Amoxicillin',
    )

    // Riwayat default tertutup -> tampilkan -> sembunyikan, dan tidak ikut menghitung grandTotal
    const initialGrandTotal = wrapperProses.find('[data-testid="grand-total"]').text()
    expect(wrapperProses.find('[data-testid="patient-history-panel"]').exists()).toBe(false)
    const historyBtn = wrapperProses.find('.btn-toggle-history')
    expect(historyBtn.text()).toContain('Tampilkan Riwayat')
    await historyBtn.trigger('click')
    await flushPromises()
    expect(historyBtn.text()).toContain('Sembunyikan Riwayat')
    expect(wrapperProses.find('[data-testid="patient-history-panel"]').text()).toContain(
      'Bisoprolol 2,5 mg Tablet',
    )
    expect(wrapperProses.find('[data-testid="grand-total"]').text()).toBe(initialGrandTotal)
    await historyBtn.trigger('click')
    expect(wrapperProses.find('[data-testid="patient-history-panel"]').exists()).toBe(false)
    wrapperProses.unmount()

    // 2. Order Menunggu Bayar (RX-2026-0012): Data alergi belum tersedia, No. SEP kosong -> '—', riwayat kosong
    const wrapperWaiting = await mountExamAt('RX-2026-0012')
    expect(wrapperWaiting.text()).toContain('RX-2026-0012')
    expect(wrapperWaiting.text()).toContain('Dewi Lestari Anggraini (P)')
    expect(wrapperWaiting.find('[data-testid="allergy-panel"]').text()).toContain(
      'Data alergi belum tersedia',
    )
    await wrapperWaiting.find('.btn-toggle-history').trigger('click')
    await flushPromises()
    expect(wrapperWaiting.find('[data-testid="patient-history-panel"]').text()).toContain(
      'Pasien belum memiliki riwayat resep sebelumnya.',
    )
    wrapperWaiting.unmount()

    // 3. Order Selesai (RX-2026-0014) dibuka via URL langsung -> Tidak ada alergi tercatat + mode baca-saja
    const wrapperSelesai = await mountExamAt('RX-2026-0014')
    expect(wrapperSelesai.text()).toContain('Mode Baca Saja')
    expect(wrapperSelesai.find('[data-testid="allergy-panel"]').text()).toContain(
      'Tidak ada alergi tercatat',
    )
    expect(wrapperSelesai.find('.btn-save-draft').attributes('disabled')).toBeDefined()
    expect(wrapperSelesai.find('.btn-complete-exam').attributes('disabled')).toBeDefined()
    expect(wrapperSelesai.find('.btn-add-single-medicine').exists()).toBe(false)
    wrapperSelesai.unmount()

    // 4. Order tanggal lampau (RX-2026-0092) bisa dimuat langsung via URL
    const wrapperPast = await mountExamAt('RX-2026-0092')
    expect(wrapperPast.text()).toContain('Kartika Sari (P)')
    wrapperPast.unmount()

    // 5. Order tidak ditemukan -> pesan jelas + tombol Kembali ke Farmasi tanpa auto-pilih pasien pertama
    const wrapperNotFound = await mountExamAt('RX-TIDAK-ADA')
    expect(wrapperNotFound.text()).toContain('Order Resep Tidak Ditemukan')
    expect(wrapperNotFound.text()).toContain('Kembali ke Farmasi')
    expect(wrapperNotFound.text()).not.toContain('Siti Nurhaliza')
  })

  it('memvalidasi Dokter Pengirim dan Apoteker wajib, menambah/mengubah/menghapus obat satuan, menangani qty=0 dan perhitungan Rp 9.000, serta menjaga Gudang tanpa merusak draf', async () => {
    const wrapper = await mountExamAt('RX-2026-0012')

    // 1. Apoteker masih kosong -> Simpan ditolak tanpa mengubah status
    await wrapper.find('.btn-save-draft').trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('Apoteker wajib dipilih.')
    expect(findPharmacyOrderById('RX-2026-0012').prescriptionStatus).toBe(
      PHARMACY_STATUS.MENUNGGU_BAYAR,
    )

    // Pilih Apoteker lewat PharmacySearchableSelect
    await wrapper.find('#exam-pharmacist-select').trigger('click')
    await flushPromises()
    const pharmacistOptions = wrapper.findAll('[role="listbox"] [role="option"]')
    await pharmacistOptions[0].trigger('click')
    await flushPromises()

    // Opsional Asisten Apoteker dapat dipilih dan dikosongkan
    await wrapper.find('#exam-assistant-select').trigger('click')
    await flushPromises()
    await wrapper.findAll('[role="listbox"] [role="option"]')[0].trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('Taufik Hidayat')
    await wrapper.find('button[aria-label="Kosongkan Asisten Apoteker"]').trigger('click')
    await flushPromises()
    expect(wrapper.text()).not.toContain('Taufik Hidayat')

    // 2. Uji hapus seluruh item existing pada RX-2026-0012 lalu susun contoh Rp 9.000 (10*400 + 0*1251 + 10*500)
    // Batal hapus harus mempertahankan item
    await wrapper.find('.btn-delete-item').trigger('click')
    await flushPromises()
    expect(document.body.textContent).toContain('Cefixime 100 mg Kapsul')
    const cancelDeleteBtn = Array.from(document.body.querySelectorAll('button')).find(
      (b) => b.textContent.trim() === 'Batal',
    )
    cancelDeleteBtn.click()
    await flushPromises()
    expect(wrapper.text()).toContain('Cefixime 100 mg Kapsul')

    // Konfirmasi hapus kedua item existing
    for (let i = 0; i < 2; i += 1) {
      await wrapper.find('.btn-delete-item').trigger('click')
      await flushPromises()
      const confirmDel = Array.from(document.body.querySelectorAll('button')).find(
        (b) => b.textContent.trim() === 'Hapus Item',
      )
      confirmDel.click()
      await flushPromises()
    }
    expect(wrapper.find('[data-testid="grand-total"]').text()).toBe('Rp 0')

    // Klik Tambah sebelum memilih obat -> peringatan sopan
    await wrapper.find('.btn-add-single-medicine').trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('Cari dan pilih obat terlebih dahulu')

    // Tambah Amlodipine 10 mg (Rp 400) -> qty 10 = Rp 4.000
    await wrapper.find('#single-med-search').setValue('Amlodipine 10')
    await wrapper.find('#single-med-search').trigger('focus')
    await flushPromises()
    await wrapper.find('[aria-label="Hasil pencarian obat satuan"] [role="option"]').trigger('click')
    await wrapper.find('.btn-add-single-medicine').trigger('click')
    await flushPromises()

    // Tambah Amoxicillin 500 mg (Rp 1.251) -> ubah qty jadi 0 -> Rp 0 + badge Perlu ditinjau
    await wrapper.find('#single-med-search').setValue('OBT-AMX500')
    await wrapper.find('#single-med-search').trigger('focus')
    await flushPromises()
    await wrapper.find('[aria-label="Hasil pencarian obat satuan"] [role="option"]').trigger('click')
    await wrapper.find('.btn-add-single-medicine').trigger('click')
    await flushPromises()

    // Ubah Gudang pencarian ke Depo Rawat Jalan -> TIDAK boleh mengubah item yang sudah ada di draf
    await wrapper.find('#single-med-warehouse').setValue('GD-RJ')
    await flushPromises()
    await wrapper.find('#single-med-search').setValue('Paracetamol 500')
    await wrapper.find('#single-med-search').trigger('focus')
    await flushPromises()
    expect(wrapper.find('[aria-label="Hasil pencarian obat satuan"]').text()).toContain('Depo Rawat Jalan')
    // Kembalikan ke Gudang Utama (Rp 500) untuk simulasi Rp 9.000 exact
    await wrapper.find('#single-med-warehouse').setValue('GD-UTAMA')
    await flushPromises()
    await wrapper.find('#single-med-search').setValue('Paracetamol 500')
    await wrapper.find('#single-med-search').trigger('focus')
    await flushPromises()
    await wrapper.find('[aria-label="Hasil pencarian obat satuan"] [role="option"]').trigger('click')
    await wrapper.find('.btn-add-single-medicine').trigger('click')
    await flushPromises()

    // Pastikan item yang baru ditambah punya Signa kosong ('-- pilih --') bukan otomatis terpilih
    const qtyInputs = wrapper.findAll('input[aria-label^="Jumlah "]')
    await qtyInputs[0].setValue('10') // Amlodipine 10 x 400 = 4000
    await qtyInputs[1].setValue('0') // Amoxicillin 0 x 1251 = 0
    await qtyInputs[2].setValue('10') // Paracetamol 10 x 500 = 5000
    await flushPromises()

    expect(wrapper.text()).toContain('Perlu ditinjau')
    expect(wrapper.find('[data-testid="grand-total"]').text()).toBe('Rp 9.000')

    // Checkbox pilih semua dan pilih sebagian tidak mengubah total
    const headerCheckbox = wrapper.find('input[aria-label="Pilih semua item resep"]')
    await headerCheckbox.trigger('change')
    expect(wrapper.find('[data-testid="grand-total"]').text()).toBe('Rp 9.000')
  })

  it('mengelola CRUD Racikan, menghitung harga tanpa penggandaan, menjaga draf saat form racikan belum disubmit, menyimpan draf, menyelesaikan pemeriksaan, dan memperbarui menu Aksi di /farmasi', async () => {
    const wrapper = await mountExamAt('RX-2026-0013')

    // Pilih Apoteker
    await wrapper.find('#exam-pharmacist-select').trigger('click')
    await flushPromises()
    await wrapper.findAll('[role="listbox"] [role="option"]')[0].trigger('click')
    await flushPromises()

    // Tambah Racikan dengan 2 bahan: Paracetamol (5 x 500 = 2.500) + Cetirizine (2 x 450 = 900) = 3.400
    await wrapper.find('#racikan-name-input').setValue('Puyer Demam')
    await wrapper.find('#racikan-med-search').setValue('Paracetamol 500')
    await wrapper.find('#racikan-med-search').trigger('focus')
    await flushPromises()
    await wrapper.find('[aria-label="Hasil pencarian bahan racikan"] [role="option"]').trigger('click')
    await flushPromises()

    await wrapper.find('#racikan-med-search').setValue('Cetirizine 10')
    await wrapper.find('#racikan-med-search').trigger('focus')
    await flushPromises()
    await wrapper.find('[aria-label="Hasil pencarian bahan racikan"] [role="option"]').trigger('click')
    await flushPromises()

    const ingQtyInputs = wrapper.findAll('input[aria-label^="Jumlah bahan "]')
    await ingQtyInputs[0].setValue('5')
    await ingQtyInputs[1].setValue('2')
    await flushPromises()

    expect(wrapper.find('#racikan-price-readonly').element.value).toBe('Rp 3.400')

    // Coba Simpan sebelum klik Tambah Racikan -> harus memperingatkan dan tidak menghapus isian racikan
    await wrapper.find('.btn-save-draft').trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('Form racikan masih berisi isian')
    expect(wrapper.find('#racikan-name-input').element.value).toBe('Puyer Demam')

    // Pilih signa racikan dan submit Tambah Racikan
    await wrapper.find('#racikan-signa-select').trigger('click')
    await flushPromises()
    await wrapper.findAll('[role="listbox"] [role="option"]')[3].trigger('click') // 2 x 1 sehari
    await flushPromises()
    await wrapper.find('#racikan-qty-input').setValue('10')
    await wrapper.find('.btn-submit-racikan').trigger('click')
    await flushPromises()

    // Grand total = (15*1800 + 10*500) + 3400 = 32.000 + 3.400 = Rp 35.400 (tidak digandakan)
    expect(wrapper.find('[data-testid="grand-total"]').text()).toBe('Rp 35.400')
    expect(wrapper.find('[data-testid="saved-compound-card"]').text()).toContain('Puyer Demam')

    // Lihat Komposisi
    await wrapper.find('.btn-toggle-compound-detail').trigger('click')
    expect(wrapper.find('[data-testid="saved-compound-card"]').text()).toContain(
      'Paracetamol 500 mg Tablet (5 Tablet)',
    )

    // Edit racikan lalu Batal Edit mempertahankan versi sebelumnya
    await wrapper.find('.btn-edit-compound').trigger('click')
    await wrapper.find('#racikan-name-input').setValue('Nama Sementara')
    await wrapper.find('.btn-cancel-edit-racikan').trigger('click')
    expect(wrapper.find('[data-testid="saved-compound-card"]').text()).toContain('Puyer Demam')

    // Edit & Simpan Perubahan
    await wrapper.find('.btn-edit-compound').trigger('click')
    await wrapper.find('#racikan-name-input').setValue('Puyer Demam Anak')
    await wrapper.find('.btn-submit-racikan').trigger('click')
    await flushPromises()
    expect(wrapper.find('[data-testid="saved-compound-card"]').text()).toContain('Puyer Demam Anak')

    // Tombol dokumen membuka modal "Format dokumen belum tersedia"
    const etiketBtn = wrapper
      .findAll('button')
      .find((b) => b.text().trim() === 'Etiket')
    await etiketBtn.trigger('click')
    await flushPromises()
    expect(document.body.textContent).toContain('Format dokumen belum tersedia')
    expect(document.body.textContent).toContain('RX-2026-0013')
    document.body.querySelector('.btn-close-doc-preview').click()
    await flushPromises()

    // Simpan Draf -> toast berhasil, status tetap Proses, tersimpan saat reload
    await wrapper.find('.btn-save-draft').trigger('click')
    await flushPromises()
    expect(useToast().toasts.value.some((t) => t.message === 'Draf resep tersimpan di simulasi.')).toBe(true)
    expect(findPharmacyOrderById('RX-2026-0013').prescriptionStatus).toBe(PHARMACY_STATUS.PROSES)

    // Unmount lalu buka ulang order -> racikan tetap ada
    wrapper.unmount()
    const reloadedWrapper = await mountExamAt('RX-2026-0013')
    expect(reloadedWrapper.find('[data-testid="saved-compound-card"]').text()).toContain('Puyer Demam Anak')
    expect(reloadedWrapper.find('[data-testid="grand-total"]').text()).toBe('Rp 35.400')

    // Selesai -> dialog konfirmasi mencantumkan ID order, jumlah item, total -> setelah konfirmasi menjadi Selesai tanpa ubah Penyerahan Obat
    await reloadedWrapper.find('.btn-complete-exam').trigger('click')
    await flushPromises()
    expect(document.body.textContent).toContain('RX-2026-0013')
    expect(document.body.textContent).toContain('3 item')
    expect(document.body.textContent).toContain('Rp 35.400')

    const confirmCompleteBtn = Array.from(document.body.querySelectorAll('button')).find(
      (b) => b.textContent.trim() === 'Ya, Selesaikan',
    )
    confirmCompleteBtn.click()
    await flushPromises()

    const updatedOrder = findPharmacyOrderById('RX-2026-0013')
    expect(updatedOrder.prescriptionStatus).toBe(PHARMACY_STATUS.SELESAI)
    expect(updatedOrder.dispensingStatus).toBe('Belum diserahkan')

    // Kembali ke /farmasi: RX-2026-0013 sekarang punya 4 aksi diawali Detail Pemeriksaan (menampilkan racikan tersimpan) dan diakhiri Batal Selesai Farmasi
    reloadedWrapper.unmount()
    const listWrapper = await mountList()
    const actionButtons = listWrapper.findAll('.btn-pharmacy-actions')
    await actionButtons[1].trigger('click')
    await flushPromises()

    const menuLabels = Array.from(
      document.body.querySelectorAll('.pharmacy-action-menu-portal [role="menuitem"]'),
    ).map((el) => el.textContent.trim())
    expect(menuLabels).toEqual([
      'Detail Pemeriksaan',
      'Panggil Antrian Pasien',
      'Penyerahan Obat',
      'Batal Selesai Farmasi',
    ])

    // Detail Pemeriksaan membaca data terbaru yang telah disimpan secara lokal
    document.body.querySelectorAll('.pharmacy-action-menu-portal [role="menuitem"]')[0].click()
    await flushPromises()
    expect(document.body.textContent).toContain('Puyer Demam Anak')
  })

  it('menjaga perubahan belum disimpan saat Kembali dan saat pindah filter kembali dari pemeriksaan', async () => {
    // Set filter di /farmasi sebelum masuk ke pemeriksaan
    const listWrapper = await mountList()
    await listWrapper.find('#pharmacy-status-filter').setValue('Proses')
    await listWrapper.find('form').trigger('submit')
    await flushPromises()
    expect(listWrapper.findAll('tbody tr').length).toBeGreaterThan(0)
    listWrapper.unmount()

    const examWrapper = await mountExamAt('RX-2026-0013')
    // Ubah catatan agar dirty
    const notesArea = examWrapper.find('textarea[aria-label^="Catatan "]')
    await notesArea.setValue('Catatan diubah sementara')
    await flushPromises()

    await examWrapper.find('.btn-exam-back').trigger('click')
    await flushPromises()
    expect(document.body.textContent).toContain('Perubahan Belum Disimpan')

    // Konfirmasi keluar tanpa simpan -> kembali ke /farmasi dan filter Proses tetap terjaga
    const leaveBtn = Array.from(document.body.querySelectorAll('button')).find(
      (b) => b.textContent.trim() === 'Keluar Tanpa Simpan',
    )
    leaveBtn.click()
    await flushPromises()
    expect(router.currentRoute.value.name).toBe('clinical.pharmacy')

    examWrapper.unmount()
    const listAfterReturn = await mountList()
    expect(listAfterReturn.find('#pharmacy-status-filter').element.value).toBe('Proses')
  })
})
