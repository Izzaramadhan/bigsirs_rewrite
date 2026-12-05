import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import axios from '@/utils/axios'
import DietTypeView from '../DietTypeView.vue'

vi.mock('@/utils/axios', () => ({
  default: { get: vi.fn(), post: vi.fn(), put: vi.fn(), patch: vi.fn(), delete: vi.fn() },
}))

const route = '/master-data/diet-types'
const dietType = { id: 3, name: 'Diet Jantung', description: 'Porsi mudah cerna', is_active: true }

function response(rows, page = 1, lastPage = 1) {
  return {
    data: {
      data: rows,
      meta: { current_page: page, last_page: lastPage, per_page: 10, total: rows.length, from: 1, to: rows.length },
    },
  }
}

describe('Asuhan Gizi (integrasi composable + service)', () => {
  let wrapper

  function button(label) {
    return wrapper.findAll('button').find((item) => item.text().trim() === label)
  }

  beforeEach(async () => {
    vi.resetAllMocks()
    axios.get.mockResolvedValue(response([dietType]))
    wrapper = mount(DietTypeView, { global: { stubs: { Teleport: true } } })
    await flushPromises()
  })

  afterEach(() => wrapper.unmount())

  it('memuat daftar asuhan gizi, mencari, menampilkan pencarian kosong, dan mereset filter', async () => {
    expect(axios.get).toHaveBeenCalledWith(route, { params: { page: 1, per_page: 10, search: undefined } })
    expect(wrapper.get('tbody').text()).toContain('Diet Jantung')
    expect(wrapper.get('tbody').text()).toContain('Porsi mudah cerna')

    axios.get.mockResolvedValueOnce(response([]))
    await wrapper.get('input[placeholder="Cari Asuhan Gizi..."]').setValue('Keto')
    await new Promise((resolve) => setTimeout(resolve, 350))
    await flushPromises()

    expect(axios.get).toHaveBeenLastCalledWith(route, { params: { page: 1, per_page: 10, search: 'Keto' } })
    expect(wrapper.text()).toContain('Pencarian Tidak Ditemukan')

    axios.get.mockResolvedValueOnce(response([dietType]))
    await button('Atur Ulang Filter').trigger('click')
    await flushPromises()
    expect(axios.get).toHaveBeenLastCalledWith(route, { params: { page: 1, per_page: 10, search: undefined } })
    expect(wrapper.get('tbody').text()).toContain('Diet Jantung')
  })

  it('menampilkan error API saat muat daftar dan dapat mencoba ulang', async () => {
    axios.get.mockRejectedValueOnce({ response: { data: { message: 'Koneksi ke server gagal.' } } })
    const failedWrapper = mount(DietTypeView, { global: { stubs: { Teleport: true } } })
    await flushPromises()
    expect(failedWrapper.text()).toContain('Koneksi ke server gagal.')

    axios.get.mockResolvedValueOnce(response([dietType]))
    await failedWrapper.findAll('button').find((item) => item.text().includes('Coba Lagi')).trigger('click')
    await flushPromises()
    expect(failedWrapper.get('tbody').text()).toContain('Diet Jantung')
    failedWrapper.unmount()
  })

  it('menampilkan validasi per field 422 saat tambah dan menjaga nilai awal saat edit', async () => {
    axios.post.mockRejectedValueOnce({
      response: { status: 422, data: { errors: { name: ['Nama asuhan gizi sudah digunakan.'] } } },
    })
    axios.post.mockResolvedValueOnce({ data: { data: { id: 5, name: 'Diet Biasa', description: null } } })
    axios.put.mockResolvedValueOnce({ data: { data: { id: 3, name: 'Diet Jantung Aktif', description: 'Baru' } } })

    await button('Tambah Asuhan Gizi').trigger('click')
    await wrapper.get('#name').setValue('  Diet Jantung  ')
    await wrapper.get('form').trigger('submit')
    await flushPromises()
    expect(wrapper.text()).toContain('Nama asuhan gizi sudah digunakan.')

    await wrapper.get('#name').setValue('  Diet Biasa  ')
    await wrapper.get('form').trigger('submit')
    await flushPromises()
    expect(axios.post).toHaveBeenLastCalledWith(route, { name: 'Diet Biasa', description: null })

    await wrapper.get('button[aria-label="Edit"]').trigger('click')
    expect(wrapper.get('#name').element.value).toBe('Diet Jantung')
    expect(wrapper.get('#description').element.value).toBe('Porsi mudah cerna')
    await wrapper.get('#name').setValue('Diet Jantung Aktif')
    await wrapper.get('#description').setValue('  Baru  ')
    await wrapper.get('form').trigger('submit')
    await flushPromises()
    expect(axios.put).toHaveBeenCalledWith(route + '/3', { name: 'Diet Jantung Aktif', description: 'Baru' })
  })

  it('menampilkan penolakan arsip 422 tanpa menghapus tabel dan memuat ulang setelah arsip berhasil', async () => {
    axios.delete.mockRejectedValueOnce({
      response: { status: 422, data: { message: 'Asuhan gizi masih digunakan pada data diet pasien.' } },
    })
    axios.delete.mockResolvedValueOnce({})

    await wrapper.get('button[aria-label="Hapus"]').trigger('click')
    await button('Ya, Arsipkan').trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('Asuhan gizi masih digunakan pada data diet pasien.')
    expect(wrapper.get('tbody').text()).toContain('Diet Jantung')

    await wrapper.get('button[aria-label="Hapus"]').trigger('click')
    axios.get.mockResolvedValueOnce(response([]))
    await button('Ya, Arsipkan').trigger('click')
    await flushPromises()
    expect(axios.delete).toHaveBeenLastCalledWith(route + '/3')
    expect(wrapper.text()).toContain('Belum ada asuhan gizi')
  })
})
