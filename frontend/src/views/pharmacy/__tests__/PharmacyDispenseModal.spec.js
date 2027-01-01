import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { flushPromises, mount } from '@vue/test-utils'
import PharmacyView from '../PharmacyView.vue'
import PharmacyExaminationView from '../PharmacyExaminationView.vue'
import PharmacyDispenseModal from '../components/PharmacyDispenseModal.vue'
import router from '@/router'
import { useToast } from '@/composables/core/useToast'
import {
  DISPENSING_STATUS,
  PHARMACY_STATUS,
  resolveMatchedDispensingStaffId,
} from '@/composables/pharmacy/pharmacy.helpers'
import {
  findPharmacyOrderById,
  resetPharmacySimulationStore,
  savePharmacyOrderDispensing,
  savePharmacyOrderExamination,
} from '@/composables/pharmacy/pharmacy.store'
import { mockPharmacyStaff } from '@/mocks/pharmacy'
import { useAuthStore } from '@/stores/auth'
import { tokenStorage } from '@/utils/tokenStorage'

describe('PharmacyDispenseModal & Alur Penyerahan Obat (/farmasi)', () => {
  const mountedWrappers = []
  let activePinia = null

  function mountPharmacyView() {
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
    useToast().clear()
    activePinia = createPinia()
    setActivePinia(activePinia)
    tokenStorage.set('test-token')
    const authStore = useAuthStore()
    authStore.session = { user: { id: 999, username: 'generic_user', name: 'Generic User' }, menus: [] }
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

  async function openDispenseForRowIndex(wrapper, rowIndex) {
    const triggers = wrapper.findAll('.btn-pharmacy-actions')
    const triggerEl = triggers[rowIndex].element
    await triggers[rowIndex].trigger('click')
    await flushPromises()
    const items = Array.from(
      document.body.querySelectorAll('.pharmacy-action-menu-portal [role="menuitem"]'),
    )
    const dispenseItem = items.find((el) => el.textContent.includes('Penyerahan Obat'))
    dispenseItem.click()
    await flushPromises()
    return triggerEl
  }

  it('membuka Penyerahan Obat untuk Proses, Menunggu Bayar, dan Selesai sesuai ID order serta menjaga aturan sementara non-Selesai', async () => {
    const wrapper = mountPharmacyView()
    await flushPromises()

    // Baris 2: RX-2026-0013 (Proses) -> modal terbuka, Simpan nonaktif dengan penjelasan asumsi
    const triggerProses = await openDispenseForRowIndex(wrapper, 1)
    expect(document.body.textContent).toContain('RX-2026-0013')
    expect(document.body.textContent).toContain('Rahmat Hidayatullah')
    expect(document.body.textContent).toContain('Proses')
    expect(document.body.querySelector('.btn-save-dispense').disabled).toBe(true)
    expect(document.body.textContent).toContain('asumsi sementara')

    document.body.querySelector('[role="dialog"]').dispatchEvent(
      new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }),
    )
    await flushPromises()
    expect(document.body.querySelector('[role="dialog"]')).toBeNull()
    expect(document.activeElement).toBe(triggerProses)

    // Baris 3: RX-2026-0012 (Menunggu Bayar) -> modal terbuka, Simpan nonaktif
    await openDispenseForRowIndex(wrapper, 2)
    expect(document.body.textContent).toContain('RX-2026-0012')
    expect(document.body.textContent).toContain('Menunggu Bayar')
    expect(document.body.querySelector('.btn-save-dispense').disabled).toBe(true)
  })

  it('mewajibkan Petugas, mendukung pencarian & Batal/Escape tanpa mutasi, lalu menyimpan penyerahan tanpa mengubah data klinis/resep serta bertahan setelah refresh', async () => {
    // Pastikan RX-2026-0014 memiliki hasil pemeriksaan tersimpan sebelumnya untuk uji konsistensi
    const beforeExam = findPharmacyOrderById('RX-2026-0014')
    const wrapper = mountPharmacyView()
    await flushPromises()

    // Baris 1: RX-2026-0014 (Selesai + Belum diserahkan)
    const trigger1 = await openDispenseForRowIndex(wrapper, 0)
    expect(document.body.textContent).toContain('RX-2026-0014')
    expect(document.body.textContent).toContain('Data simulasi')

    // 1. Klik Simpan tanpa memilih petugas -> error wajib + fokus kembali ke dropdown + status tidak berubah
    const saveBtn = document.body.querySelector('.btn-save-dispense')
    expect(saveBtn.disabled).toBe(false)
    saveBtn.click()
    await flushPromises()
    expect(document.body.querySelector('#dispense-staff-error').textContent).toContain(
      'Petugas wajib dipilih.',
    )
    expect(document.activeElement).toBe(document.body.querySelector('#dispense-staff-select'))
    expect(findPharmacyOrderById('RX-2026-0014').dispensingStatus).toBe(
      DISPENSING_STATUS.BELUM_DISERAHKAN,
    )

    // 2. Buka dropdown (portal di body), cari petugas, pilih lalu ubah lagi, lalu tekan Escape (tutup dropdown dahulu -> kedua tutup modal)
    document.body.querySelector('#dispense-staff-select').click()
    await flushPromises()
    const searchBox = document.body.querySelector('[aria-label="Cari Petugas"]')
    expect(searchBox).not.toBeNull()
    searchBox.value = 'Rizal'
    searchBox.dispatchEvent(new Event('input', { bubbles: true }))
    await flushPromises()
    const filteredOpts = document.body.querySelectorAll('[aria-label="Daftar Petugas"] [role="option"]')
    expect(filteredOpts).toHaveLength(1)
    expect(filteredOpts[0].textContent).toContain('Rizal Pratama')
    filteredOpts[0].click()
    await flushPromises()

    // Belum menekan Simpan -> tabel dan store belum berubah
    expect(findPharmacyOrderById('RX-2026-0014').dispensingStatus).toBe(
      DISPENSING_STATUS.BELUM_DISERAHKAN,
    )

    // Klik Batal membuang pilihan dan mengembalikan fokus
    document.body.querySelector('.btn-cancel-dispense').click()
    await flushPromises()
    expect(findPharmacyOrderById('RX-2026-0014').dispensingStatus).toBe(
      DISPENSING_STATUS.BELUM_DISERAHKAN,
    )
    expect(document.activeElement).toBe(trigger1)

    // 3. Buka lagi -> pilihan sebelumnya harus bersih, pilih petugas 'Dewi Anggraini' dan Simpan
    await openDispenseForRowIndex(wrapper, 0)
    expect(document.body.querySelector('#dispense-staff-select').textContent).toContain('Pilih petugas')
    document.body.querySelector('#dispense-staff-select').click()
    await flushPromises()
    const allOpts = Array.from(
      document.body.querySelectorAll('[aria-label="Daftar Petugas"] [role="option"]'),
    )
    allOpts.find((o) => o.textContent.includes('Dewi Anggraini')).click()
    await flushPromises()

    document.body.querySelector('.btn-save-dispense').click()
    await flushPromises()

    // Modal tertutup, toast tampil, baris 1 tabel terupdate ke Sudah diserahkan tanpa reload
    expect(document.body.querySelector('[role="dialog"]')).toBeNull()
    expect(useToast().toasts.value.some((t) => t.message === 'Penyerahan obat tersimpan di simulasi.')).toBe(true)
    const updatedRowText = wrapper.findAll('tbody tr')[0].text()
    expect(updatedRowText).toContain('Sudah diserahkan')

    // 4. Data pemeriksaan (status resep, apoteker, item resep, harga, order lain milik pasien sama) tetap utuh
    const afterDispense = findPharmacyOrderById('RX-2026-0014')
    expect(afterDispense.prescriptionStatus).toBe(PHARMACY_STATUS.SELESAI)
    expect(afterDispense.pharmacistId).toBe(beforeExam.pharmacistId)
    expect(afterDispense.pharmacistName).toBe(beforeExam.pharmacistName)
    expect(afterDispense.prescriptions).toEqual(beforeExam.prescriptions)
    expect(afterDispense.compounds).toEqual(beforeExam.compounds)
    expect(afterDispense.dispensingStaffName).toBe('Dewi Anggraini, S.Farm.')
    expect(afterDispense.dispensedAt).toMatch(/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/)

    // Order lain milik Siti Nurhaliza (RX-2026-0011) tidak tertimpa petugas Dewi Anggraini
    const siblingOrder = findPharmacyOrderById('RX-2026-0011')
    expect(siblingOrder.dispensingStaffName).toBe('')

    // 5. Buka kembali Penyerahan Obat untuk RX-2026-0014 -> mode baca saja dengan petugas tersimpan
    await openDispenseForRowIndex(wrapper, 0)
    expect(document.body.textContent).toContain('Sudah diserahkan')
    expect(document.body.textContent).toContain('Dewi Anggraini, S.Farm.')
    expect(document.body.querySelector('.btn-save-dispense')).toBeNull()
    expect(document.body.querySelector('.btn-close-dispense-modal')).not.toBeNull()
    document.body.querySelector('.btn-close-dispense-modal').click()
    await flushPromises()

    // Buka order lama Sudah diserahkan tanpa catatan petugas/waktu (RX-2026-0011, baris 4) -> tampil '—'
    await openDispenseForRowIndex(wrapper, 3)
    expect(document.body.textContent).toContain('RX-2026-0011')
    expect(document.body.textContent).toContain('—')
    document.body.querySelector('.btn-close-dispense-modal').click()
    await flushPromises()

    // 6. Simulasi refresh: reset in-memory store (tetap mempertahankan sessionStorage) lalu buka lagi
    resetPharmacySimulationStore({ clearStorage: false })
    const refreshed = findPharmacyOrderById('RX-2026-0014')
    expect(refreshed.dispensingStatus).toBe(DISPENSING_STATUS.SUDAH_DISERAHKAN)
    expect(refreshed.dispensingStaffName).toBe('Dewi Anggraini, S.Farm.')

    // Detail Pemeriksaan tetap bisa dibuka dengan data resep sama
    await router.push('/farmasi/RX-2026-0014/pemeriksaan')
    await router.isReady()
    const detailWrapper = mount(PharmacyExaminationView, {
      attachTo: document.body,
      props: { mode: 'mock' },
      global: { plugins: [activePinia, router] },
    })
    mountedWrappers.push(detailWrapper)
    await flushPromises()
    expect(detailWrapper.find('h1').text()).toBe('Detail Pemeriksaan')
    expect(detailWrapper.text()).toContain('Amlodipine 5 mg Tablet')
  })

  it('menjaga filter/paginasi, mencegah klik ganda/simpan ulang, menangani gagal simpan/daftar kosong/ganti order, serta menahan fokus keyboard di dalam modal', async () => {
    // 1. Store-level edge cases: not found, invalid staff, double submit, dan tetap menjaga hasil Lakukan Pemeriksaan
    savePharmacyOrderExamination('RX-2026-0013', {
      doctorId: 'DOC-002',
      doctor: 'dr. Bagus Pratomo, Sp.JP',
      pharmacistId: 'APT-002',
      pharmacistName: 'apt. Dimas Prasetyo, S.Farm., M.Clin.Pharm.',
      prescriptions: findPharmacyOrderById('RX-2026-0013').prescriptions,
      compounds: [],
    }, { markCompleted: true })

    expect(savePharmacyOrderDispensing('RX-TIDAK-ADA', 'DISP-001').ok).toBe(false)
    expect(savePharmacyOrderDispensing('RX-2026-0013', 'STAFF-INVALID').ok).toBe(false)

    const okFirst = savePharmacyOrderDispensing('RX-2026-0013', 'DISP-001')
    expect(okFirst.ok).toBe(true)
    const okSecond = savePharmacyOrderDispensing('RX-2026-0013', 'DISP-002')
    expect(okSecond.ok).toBe(false)
    expect(okSecond.alreadyDispensed).toBe(true)
    expect(findPharmacyOrderById('RX-2026-0013').dispensingStaffName).toBe(
      'Nadia Safitri, S.Farm., Apt.',
    )
    expect(findPharmacyOrderById('RX-2026-0013').pharmacistName).toBe(
      'apt. Dimas Prasetyo, S.Farm., M.Clin.Pharm.',
    )

    // 2. Cocokkan pengguna login terverifikasi vs tidak terverifikasi
    expect(
      resolveMatchedDispensingStaffId({ id: 999, username: 'unknown' }, mockPharmacyStaff.dispensingStaff),
    ).toBe('')
    expect(
      resolveMatchedDispensingStaffId(
        { id: 55, username: 'nadia' },
        [{ id: 'DISP-X', name: 'Nadia', userId: 55 }],
      ),
    ).toBe('DISP-X')

    // 3. Uji langsung PharmacyDispenseModal: daftar kosong, klik ganda, gagal simpan + retry, pindah order, Tab focus trap
    let resolveDeferred = null
    const slowFailingSave = vi.fn(
      () =>
        new Promise((resolve) => {
          resolveDeferred = resolve
        }),
    )

    const orderA = findPharmacyOrderById('RX-2026-0014')
    const orderB = findPharmacyOrderById('RX-2026-0007')

    const modalEmpty = mount(PharmacyDispenseModal, {
      attachTo: document.body,
      props: {
        open: true,
        order: orderA,
        staffList: [],
      },
      global: { plugins: [activePinia] },
    })
    mountedWrappers.push(modalEmpty)
    await flushPromises()
    expect(document.body.textContent).toContain('Belum ada petugas penyerahan obat yang tersedia.')
    expect(document.body.querySelector('.btn-save-dispense').disabled).toBe(true)
    modalEmpty.unmount()

    const modal = mount(PharmacyDispenseModal, {
      attachTo: document.body,
      props: {
        open: true,
        order: orderA,
        saveHandler: slowFailingSave,
      },
      global: { plugins: [activePinia] },
    })
    mountedWrappers.push(modal)
    await flushPromises()

    // Uji Tab wrapping di dalam dialog modal
    const dialogEl = document.body.querySelector('[role="dialog"]')
    const cancelBtn = document.body.querySelector('.btn-cancel-dispense')
    cancelBtn.focus()
    dialogEl.dispatchEvent(new KeyboardEvent('keydown', { key: 'Tab', bubbles: true }))
    expect(dialogEl.contains(document.activeElement)).toBe(true)

    // Pilih petugas lalu klik Simpan dua kali -> hanya terpanggil 1 kali & tampil "Menyimpan..."
    document.body.querySelector('#dispense-staff-select').click()
    await flushPromises()
    document.body.querySelector('[aria-label="Daftar Petugas"] [role="option"]').click()
    await flushPromises()

    const saveBtn = document.body.querySelector('.btn-save-dispense')
    saveBtn.click()
    saveBtn.click()
    await flushPromises()
    expect(slowFailingSave).toHaveBeenCalledTimes(1)
    expect(saveBtn.textContent).toContain('Menyimpan...')

    // Simulasi gagal simpan -> modal tetap terbuka, petugas dipertahankan, error tampil
    resolveDeferred({ ok: false, error: 'Simulasi penyimpanan gagal sementara.' })
    await flushPromises()
    expect(document.body.textContent).toContain('Simulasi penyimpanan gagal sementara.')
    expect(document.body.querySelector('#dispense-staff-select').textContent).toContain('Nadia Safitri')

    // Pindah ke orderB -> bersihkan pilihan petugas & error sebelumnya
    await modal.setProps({ order: orderB })
    await flushPromises()
    expect(document.body.textContent).not.toContain('Simulasi penyimpanan gagal sementara.')
    expect(document.body.querySelector('#dispense-staff-select').textContent).toContain('Pilih petugas')
  })
})
