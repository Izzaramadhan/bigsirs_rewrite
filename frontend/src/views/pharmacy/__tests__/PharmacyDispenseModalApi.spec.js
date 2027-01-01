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
import { pharmacyService } from '@/services/pharmacy/pharmacy.service'
import lookupService from '@/services/lookup.service'
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/composables/core/useToast'
import { tokenStorage } from '@/utils/tokenStorage'

function makeListRow(overrides = {}) {
  return {
    id: '501',
    order_id: 501,
    visit_id: 401,
    admission_id: 301,
    queue_number: '005',
    admission_at: '2026-12-31 08:00:00',
    admission_date: '2026-12-31',
    admission_time: '08:00:00',
    order_at: '2026-12-31 08:30:00',
    order_date: '2026-12-31',
    order_time: '08:30:00',
    patient_id: 201,
    medical_record_number: '00-50-01',
    patient_name: 'Siti Nurhaliza',
    gender: 'P',
    birth_date: '1988-05-08',
    guarantor: 'BPJS Kesehatan',
    polyclinic_id: 12,
    polyclinic: 'Poliklinik Penyakit Dalam',
    doctor: 'dr. Hendra Wijaya, Sp.PD',
    dispensing_status_code: 'Belum',
    dispensing_status: 'Belum diserahkan',
    status_code: 'selesai',
    status: 'Selesai',
    ...overrides,
  }
}

function makeDispensingDetail(overrides = {}) {
  return {
    data: {
      id: '501',
      order_id: 501,
      visit_id: 401,
      version: 2,
      idempotent_replay: false,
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
      medical_record_number: '00-50-01',
      patient_name: 'Siti Nurhaliza',
      ...overrides,
    },
  }
}

describe('PharmacyDispenseModal Integrasi API (/api/v1/pharmacies)', () => {
  const mountedWrappers = []
  let activePinia = null

  async function mountView() {
    const wrapper = mount(PharmacyView, {
      attachTo: document.body,
      global: { plugins: [activePinia, router] },
    })
    mountedWrappers.push(wrapper)
    await flushPromises()
    return wrapper
  }

  async function openDispenseAt(wrapper, rowIdx) {
    await wrapper.findAll('.btn-pharmacy-actions')[rowIdx].trigger('click')
    await flushPromises()
    document.body.querySelectorAll('.pharmacy-action-menu-portal [role="menuitem"]')[2].click()
    await flushPromises()
  }

  beforeEach(async () => {
    vi.clearAllMocks()
    window.sessionStorage.clear()
    useToast().clear()
    activePinia = createPinia()
    setActivePinia(activePinia)
    tokenStorage.set('test-token')
    const authStore = useAuthStore()
    authStore.session = {
      user: { id: 1, name: 'Apoteker API', id_pegawai: 99 },
      menus: [{ link: 'farmasi/', title: 'Farmasi' }],
    }
    authStore.initialized = true

    await router.push('/farmasi')
    await router.isReady()

    lookupService.getPolyclinics.mockResolvedValue([{ id: 12, name: 'Poliklinik Penyakit Dalam' }])
    pharmacyService.list.mockResolvedValue({
      data: [
        makeListRow({ id: '501', order_id: 501, patient_name: 'Pasien A' }),
        makeListRow({ id: '502', order_id: 502, patient_name: 'Pasien B', status_code: 'proses', status: 'Proses' }),
      ],
      meta: { current_page: 1, per_page: 10, last_page: 1, total: 2, from: 1, to: 2 },
    })
    pharmacyService.getDispensingStaff.mockResolvedValue({
      data: [
        { id: 42, code: 'APT-42', name: 'apt. Dewi Anggraini, S.Farm.', profession: 'Apoteker' },
      ],
    })
  })

  afterEach(() => {
    while (mountedWrappers.length > 0) {
      mountedWrappers.pop()?.unmount()
    }
    useToast().clear()
    window.sessionStorage.clear()
    tokenStorage.clear()
    document.body.innerHTML = ''
  })

  it('tidak memakai mock saat gagal muat, mengabaikan respons order lama saat pindah cepat, dan mematuhi blocked_reason server', async () => {
    let resolveSlowA
    pharmacyService.getDispensing.mockReturnValueOnce(new Promise((r) => {
      resolveSlowA = r
    }))
    pharmacyService.getDispensingStaff.mockResolvedValueOnce({ data: [] })

    const wrapper = await mountView()

    // Buka order 501 (lambat), tutup, lalu langsung buka order 502 (cepat)
    await openDispenseAt(wrapper, 0)
    expect(document.body.textContent).toContain('Memuat status penyerahan obat terbaru...')
    document.body.querySelector('.btn-cancel-dispense').click()
    await flushPromises()

    pharmacyService.getDispensing.mockResolvedValueOnce(
      makeDispensingDetail({
        id: '502',
        order_id: 502,
        patient_name: 'Pasien B',
        status_code: 'proses',
        status: 'Proses',
        can_dispense: false,
        blocked_reason: 'Penyerahan obat hanya dapat dilakukan apabila status resep sudah Selesai (status saat ini: Proses).',
      }),
    )
    await openDispenseAt(wrapper, 1)

    // Respons order 501 tiba belakangan -> harus diabaikan
    resolveSlowA(makeDispensingDetail({ id: '501', order_id: 501, patient_name: 'Pasien A' }))
    await flushPromises()

    expect(document.body.textContent).toContain('Pasien B')
    expect(document.body.textContent).not.toContain('Data simulasi')
    expect(document.body.textContent).not.toContain('asumsi sementara')
    expect(document.body.textContent).toContain('Penyerahan obat hanya dapat dilakukan apabila status resep sudah Selesai')
    expect(document.body.querySelector('.btn-save-dispense').disabled).toBe(true)
    expect(document.body.textContent).not.toContain('Nadia Safitri')

    document.body.querySelector('.btn-cancel-dispense').click()
    await flushPromises()

    // Gagal muat dari API -> tampilkan Coba Lagi tanpa fallback ke mockPharmacyStaff
    pharmacyService.getDispensing.mockRejectedValueOnce({
      response: { status: 403, data: { message: 'Anda tidak berwenang.' } },
    })
    await openDispenseAt(wrapper, 0)
    expect(document.body.textContent).toContain('Anda tidak berwenang.')
    expect(document.body.querySelector('.btn-retry-load-dispense')).not.toBeNull()
  })

  it('mempertahankan kunci idempotensi saat retry timeout, menangani 422 field, 409 konflik, historis tanpa waktu, dan gagal refresh daftar terpisah', async () => {
    const wrapper = await mountView()
    pharmacyService.getDispensing.mockResolvedValueOnce(makeDispensingDetail())

    await openDispenseAt(wrapper, 0)

    document.body.querySelector('#dispense-staff-select').click()
    await flushPromises()
    document.body.querySelector('[aria-label="Daftar Petugas"] [role="option"]').click()
    await flushPromises()

    // 1. Timeout / jaringan gagal -> menyimpan kunci idempotensi yang sama + tampilkan Periksa Status Terbaru
    pharmacyService.dispenseOrder.mockRejectedValueOnce(new Error('Network Error'))
    document.body.querySelector('.btn-save-dispense').click()
    await flushPromises()

    expect(document.body.querySelector('.btn-check-latest-dispense')).not.toBeNull()
    const firstIdemKey = pharmacyService.dispenseOrder.mock.calls[0][1].idempotency_key

    // 2. Retry timeout mengirim idempotency_key identik -> jika menerima 422 staff_id, error muncul di field
    pharmacyService.dispenseOrder.mockRejectedValueOnce({
      response: {
        status: 422,
        data: { message: 'Validasi gagal.', errors: { staff_id: ['Petugas sudah nonaktif.'] } },
      },
    })
    document.body.querySelector('.btn-save-dispense').click()
    await flushPromises()
    expect(pharmacyService.dispenseOrder.mock.calls[1][1].idempotency_key).toBe(firstIdemKey)
    expect(document.body.querySelector('#dispense-staff-error').textContent).toContain('Petugas sudah nonaktif.')

    // 3. Konflik 409 dari petugas lain -> beralih ke mode baca saja petugas tercatat
    pharmacyService.dispenseOrder.mockRejectedValueOnce({
      response: {
        status: 409,
        data: {
          message: 'Penyerahan obat untuk order ini sudah tercatat oleh petugas lain.',
          current_version: 3,
          data: {
            id: '501',
            order_id: 501,
            visit_id: 401,
            version: 3,
            status_code: 'selesai',
            status: 'Selesai',
            dispensing_status_code: 'Sudah',
            dispensing_status: 'Sudah diserahkan',
            dispensing_staff_id: 42,
            dispensing_staff_name: 'apt. Dewi Anggraini, S.Farm.',
            dispensed_at: null,
            can_dispense: false,
            can_write: true,
            blocked_reason: 'Penyerahan obat sudah tercatat.',
          },
        },
      },
    })
    document.body.querySelector('.btn-save-dispense').click()
    await flushPromises()

    expect(document.body.textContent).toContain('Sudah diserahkan')
    expect(document.body.textContent).toContain('apt. Dewi Anggraini, S.Farm.')
    // Historis tanpa waktu penyerahan harus tampil '-' (bukan jam saat modal dibuka)
    expect(document.body.querySelector('.btn-close-dispense-modal')).not.toBeNull()
    expect(document.body.textContent).toContain('—')
    document.body.querySelector('.btn-close-dispense-modal').click()
    await flushPromises()

    // 4. Simpan sukses namun refresh daftar gagal -> status baris sudah diperbarui dan warning terpisah tampil
    pharmacyService.getDispensing.mockResolvedValueOnce(makeDispensingDetail())
    await openDispenseAt(wrapper, 0)
    document.body.querySelector('#dispense-staff-select').click()
    await flushPromises()
    document.body.querySelector('[aria-label="Daftar Petugas"] [role="option"]').click()
    await flushPromises()

    pharmacyService.dispenseOrder.mockResolvedValueOnce(
      makeDispensingDetail({
        version: 3,
        dispensing_status_code: 'Sudah',
        dispensing_status: 'Sudah diserahkan',
        dispensing_staff_id: 42,
        dispensing_staff_name: 'apt. Dewi Anggraini, S.Farm.',
        dispensed_at: '2026-12-31 11:00:00',
        can_dispense: false,
      }),
    )
    pharmacyService.list.mockRejectedValueOnce(new Error('List refresh timeout'))

    document.body.querySelector('.btn-save-dispense').click()
    await flushPromises()

    expect(useToast().toasts.value.some((t) => t.message.includes('Penyerahan obat berhasil dicatat'))).toBe(true)
    expect(useToast().toasts.value.some((t) => t.message.includes('daftar gagal diperbarui'))).toBe(true)
    expect(wrapper.find('tbody tr').text()).toContain('Sudah diserahkan')
  })
})
