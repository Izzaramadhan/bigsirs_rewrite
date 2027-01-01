import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { flushPromises, mount } from '@vue/test-utils'

vi.mock('@/services/pharmacy/pharmacy.service', () => ({
  pharmacyService: {
    list: vi.fn(),
    getExamination: vi.fn(),
    updateExamination: vi.fn(),
    completeExamination: vi.fn(),
    getHistory: vi.fn(),
  },
  default: {
    list: vi.fn(),
    getExamination: vi.fn(),
    updateExamination: vi.fn(),
    completeExamination: vi.fn(),
    getHistory: vi.fn(),
  },
}))

vi.mock('@/services/lookup.service', () => ({
  default: {
    getPolyclinics: vi.fn(),
    getWarehouses: vi.fn(),
    getEmployees: vi.fn(),
    getDoctors: vi.fn(),
    getMedicationSignas: vi.fn(),
    getMedicineUnits: vi.fn(),
    getWarehouseStocks: vi.fn(),
  },
}))

import PharmacyExaminationView from '../PharmacyExaminationView.vue'
import router from '@/router'
import { pharmacyService } from '@/services/pharmacy/pharmacy.service'
import lookupService from '@/services/lookup.service'
import { useAuthStore } from '@/stores/auth'
import { tokenStorage } from '@/utils/tokenStorage'
import { useToast } from '@/composables/core/useToast'

function makeExamPayload(overrides = {}) {
  return {
    data: {
      id: '501',
      order_id: 501,
      visit_id: 401,
      admission_id: 301,
      version: 1,
      idempotent_replay: false,
      status_code: 'order',
      status: 'Order',
      dispensing_status_code: 'Belum',
      dispensing_status: 'Belum diserahkan',
      can_edit: true,
      can_write: true,
      can_complete: true,
      can_edit_doctor: false,
      is_read_only: false,
      edit_block_reason: null,
      billing_locked: false,
      has_integration: false,
      patient: {
        id: 201,
        medical_record_number: '00-14-01',
        name: 'Siti Nurhaliza',
        gender: 'P',
        birth_place: 'Bandung',
        birth_date: '1988-05-08',
        address: 'Jl. Asia Afrika No. 10, Bandung',
        guarantor: 'BPJS Kesehatan',
        member_number: '0002053694452',
        sep_number: '0101R0141226V000001',
      },
      allergy: {
        status: 'recorded',
        text: 'Amoxicillin',
      },
      header: {
        clinic_id: 12,
        clinic: 'Poliklinik Penyakit Dalam',
        admission_at: '2026-12-31 08:15:00',
        order_at: '2026-12-31 09:00:00',
        order_date: '2026-12-31',
        order_time: '09:00:00',
        doctor_id: 11,
        doctor: 'dr. Hendra Wijaya, Sp.PD',
        pharmacist_id: null,
        pharmacist_name: null,
        assistant_pharmacist_id: null,
        assistant_pharmacist_name: null,
      },
      items: [
        {
          id: 701,
          stock_log_id: 1001,
          medicine_id: 10,
          code: 'OBT-PCT',
          medicine_name: 'Paracetamol 500 mg Tablet',
          strength: '',
          unit_id: 2,
          unit: 'Tablet',
          warehouse_id: 1,
          warehouse_name: 'Gudang Utama',
          available_stock: 20,
          doctor_qty: 10,
          pharmacy_qty: 0,
          qty: 10,
          price: 500,
          subtotal: 5000,
          signa: '3 x 1 sehari',
          usage_rule: 'Sesudah Makan',
          notes: '',
          order_date: '2026-12-31',
          type: 'satuan',
          is_bpjs: true,
          is_chronic: false,
          is_cancelled: false,
          has_integration: false,
          can_delete: true,
        },
      ],
      compounds: [],
      total_calculable: true,
      grand_total: 5000,
      usage_rule_options: ['Sebelum Makan', 'Sesudah Makan'],
      ...overrides,
    },
  }
}

describe('PharmacyExaminationView Integrasi API (/farmasi/:orderId/pemeriksaan)', () => {
  const mountedWrappers = []
  let activePinia = null

  async function mountExam(orderId = '501') {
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

  beforeEach(() => {
    vi.clearAllMocks()
    window.sessionStorage.clear()
    useToast().clear()
    activePinia = createPinia()
    setActivePinia(activePinia)
    tokenStorage.set('test-token')
    const authStore = useAuthStore()
    authStore.session = {
      user: { id: 1, name: 'Apoteker API' },
      menus: [{ link: 'farmasi/', title: 'Farmasi' }],
    }
    authStore.initialized = true

    lookupService.getWarehouses.mockResolvedValue([
      { id: 1, code: 'GD-UTAMA', name: 'Gudang Utama' },
    ])
    lookupService.getEmployees.mockImplementation(async (params) => {
      if (params?.role === 'pharmacist') {
        return {
          data: [{ id: 21, code: 'APT-01', name: 'apt. Rina Wulandari, S.Farm.', profession: 'Apoteker' }],
        }
      }
      return {
        data: [{ id: 22, code: 'AA-01', name: 'Taufik Hidayat, A.Md.Farm.', profession: 'Asisten Apoteker' }],
      }
    })
    lookupService.getMedicationSignas.mockResolvedValue([
      { id: 1, name: '3 x 1 sehari', is_active: true },
      { id: 2, name: '2 x 1 sehari', is_active: true },
    ])
    lookupService.getMedicineUnits.mockResolvedValue([
      { id: 2, name: 'Tablet', is_active: true },
    ])
    lookupService.getWarehouseStocks.mockResolvedValue([
      {
        id: 1002,
        warehouse_id: 1,
        warehouse_name: 'Gudang Utama',
        medicine_id: 11,
        medicine_code: 'OBT-AMX',
        medicine_name: 'Amoxicillin 500 mg',
        unit: 'Tablet',
        available_stock: 15,
        selling_price: 1250,
      },
    ])
    pharmacyService.getExamination.mockResolvedValue(makeExamPayload())
  })

  afterEach(() => {
    while (mountedWrappers.length > 0) {
      mountedWrappers.pop()?.unmount()
    }
    window.sessionStorage.clear()
    tokenStorage.clear()
    document.body.innerHTML = ''
  })

  it('memuat data pasien, alergi, dokter terkunci, riwayat lazy server, dan menyembunyikan penanda simulasi', async () => {
    pharmacyService.getHistory.mockResolvedValueOnce({
      data: [
        {
          id: '490',
          date: '2026-12-10',
          clinic: 'Poliklinik Umum',
          doctor: 'dr. Adi',
          status_code: 'selesai',
          status: 'Selesai',
          items: [{ name: 'Cetirizine 10 mg', qty: 5, unit: 'Tablet', signa: '1 x 1 sehari', usage_rule: 'Malam' }],
        },
      ],
      meta: { current_page: 1, last_page: 1, total: 1 },
    })

    const wrapper = await mountExam('501')

    expect(pharmacyService.getExamination).toHaveBeenCalledWith('501', expect.anything())
    expect(wrapper.text()).not.toContain('Data simulasi')
    expect(wrapper.text()).toContain('Siti Nurhaliza')
    expect(wrapper.text()).toContain('00-14-01')
    expect(wrapper.text()).toContain('0101R0141226V000001')
    expect(wrapper.find('[data-testid="allergy-panel"]').text()).toContain('Amoxicillin')
    expect(wrapper.text()).toContain('Paracetamol 500 mg Tablet')
    expect(wrapper.find('button#exam-doctor-select').attributes('disabled')).toBeDefined()

    // Riwayat dimuat hanya saat dibuka dan tidak mengirim patient_id
    expect(pharmacyService.getHistory).not.toHaveBeenCalled()
    await wrapper.find('.btn-toggle-history').trigger('click')
    await flushPromises()
    expect(pharmacyService.getHistory).toHaveBeenCalledWith('501', { page: 1, per_page: 10 })
    expect(wrapper.find('[data-testid="patient-history-panel"]').text()).toContain('Cetirizine 10 mg')
  })

  it('menyimpan draf hanya dengan ID & jumlah ke PUT /examination tanpa sessionStorage, lalu menyelesaikan ke POST /complete', async () => {
    const setItemSpy = vi.spyOn(Storage.prototype, 'setItem')
    const pushSpy = vi.spyOn(router, 'push')

    const wrapper = await mountExam('501')

    // Pilih apoteker dari lookup resmi
    await wrapper.find('button#exam-pharmacist-select').trigger('click')
    await flushPromises()
    await wrapper.findAll('[role="listbox"] [role="option"]')[0].trigger('click')
    await flushPromises()

    // Ubah jumlah menjadi 8 dan tambah racikan
    await wrapper.find('input[aria-label="Jumlah Paracetamol 500 mg Tablet"]').setValue('8')
    await flushPromises()

    pharmacyService.updateExamination.mockResolvedValueOnce(
      makeExamPayload({
        version: 2,
        status_code: 'proses',
        status: 'Proses',
        header: {
          clinic_id: 12,
          clinic: 'Poliklinik Penyakit Dalam',
          order_date: '2026-12-31',
          order_time: '09:00:00',
          doctor_id: 11,
          doctor: 'dr. Hendra Wijaya, Sp.PD',
          pharmacist_id: 21,
          pharmacist_name: 'apt. Rina Wulandari, S.Farm.',
          assistant_pharmacist_id: null,
          assistant_pharmacist_name: null,
        },
        items: [
          {
            ...makeExamPayload().data.items[0],
            doctor_qty: 10,
            pharmacy_qty: 8,
            qty: 8,
            subtotal: 4000,
          },
        ],
        grand_total: 4000,
      }),
    )

    await wrapper.find('.btn-save-draft').trigger('click')
    await flushPromises()

    expect(setItemSpy).not.toHaveBeenCalled()
    expect(pharmacyService.updateExamination).toHaveBeenCalledTimes(1)
    const sentPayload = pharmacyService.updateExamination.mock.calls[0][1]
    expect(sentPayload).toMatchObject({
      expected_version: 1,
      pharmacist_id: 21,
      items: [{ id: 701, stock_log_id: 1001, qty: 8, signa: '3 x 1 sehari' }],
    })
    expect(sentPayload.items[0].price).toBeUndefined()
    expect(sentPayload.items[0].subtotal).toBeUndefined()
    expect(wrapper.find('[data-testid="grand-total"]').text()).toContain('4.000')
    expect(wrapper.text()).toContain('Permintaan dokter: 10')

    // Selesai -> POST /complete -> kembali ke daftar /farmasi
    pharmacyService.completeExamination.mockResolvedValueOnce(
      makeExamPayload({
        version: 3,
        status_code: 'selesai',
        status: 'Selesai',
        can_edit: false,
        is_read_only: true,
      }),
    )
    await wrapper.find('.btn-complete-exam').trigger('click')
    await flushPromises()
    Array.from(document.body.querySelectorAll('button'))
      .find((btn) => btn.textContent?.includes('Ya, Selesaikan'))
      ?.click()
    await flushPromises()

    expect(pharmacyService.completeExamination).toHaveBeenCalledWith(
      '501',
      expect.objectContaining({ expected_version: 2, pharmacist_id: 21 }),
    )
    expect(pushSpy).toHaveBeenCalledWith({ name: 'clinical.pharmacy' })
  })

  it('menangani konflik 409 tanpa menghapus draf petugas serta menampilkan error 422 per baris dan 404/order Selesai baca-saja', async () => {
    const wrapper = await mountExam('501')

    await wrapper.find('button#exam-pharmacist-select').trigger('click')
    await flushPromises()
    await wrapper.findAll('[role="listbox"] [role="option"]')[0].trigger('click')
    await wrapper.find('input[aria-label="Jumlah Paracetamol 500 mg Tablet"]').setValue('7')
    await flushPromises()

    // Konflik 409 -> input qty 7 tetap terjaga, tombol Muat Ulang Data Terbaru tampil
    pharmacyService.updateExamination.mockRejectedValueOnce({
      response: {
        status: 409,
        data: {
          message: 'Data pemeriksaan telah diperbarui oleh petugas lain.',
          current_version: 2,
        },
      },
    })
    await wrapper.find('.btn-save-draft').trigger('click')
    await flushPromises()

    expect(wrapper.text()).toContain('Data pemeriksaan telah diperbarui oleh petugas lain.')
    expect(wrapper.find('.btn-reload-latest-exam').exists()).toBe(true)
    expect(wrapper.find('input[aria-label="Jumlah Paracetamol 500 mg Tablet"]').element.value).toBe('7')

    // Validasi 422 per baris
    pharmacyService.updateExamination.mockRejectedValueOnce({
      response: {
        status: 422,
        data: {
          message: 'Validasi gagal.',
          errors: { 'items.0.qty': ['Stok aktif Paracetamol tidak mencukupi.'] },
        },
      },
    })
    await wrapper.find('.btn-save-draft').trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('Stok aktif Paracetamol tidak mencukupi.')
    wrapper.unmount()

    // Order Selesai -> Detail Pemeriksaan baca-saja tanpa fallback ke mock
    pharmacyService.getExamination.mockResolvedValueOnce(
      makeExamPayload({
        status_code: 'selesai',
        status: 'Selesai',
        can_edit: false,
        is_read_only: true,
        edit_block_reason: 'Order resep sudah berstatus Selesai dan ditampilkan dalam mode baca saja.',
      }),
    )
    const readonlyWrapper = await mountExam('501')
    expect(readonlyWrapper.find('h1').text()).toBe('Detail Pemeriksaan')
    expect(readonlyWrapper.find('.btn-save-draft').exists()).toBe(false)
    expect(readonlyWrapper.find('.btn-complete-exam').exists()).toBe(false)
    readonlyWrapper.unmount()

    // 404 Not Found
    pharmacyService.getExamination.mockRejectedValueOnce({ response: { status: 404 } })
    const notFoundWrapper = await mountExam('999999')
    expect(notFoundWrapper.text()).toContain('Order resep tidak ditemukan')
  })
})
