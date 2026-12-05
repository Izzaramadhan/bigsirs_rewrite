import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import axios from '@/utils/axios'
import ServiceTypeView from '../ServiceTypeView.vue'

vi.mock('@/utils/axios', () => ({
  default: { get: vi.fn(), post: vi.fn(), put: vi.fn(), patch: vi.fn(), delete: vi.fn() },
}))

const route = '/master-data/service-types'
const serviceType = { id: 2, name: 'Penyakit Dalam', type: 'RL 3.1', is_active: true }

function response(rows, page = 1, lastPage = 1) {
  return {
    data: {
      data: rows,
      meta: { current_page: page, last_page: lastPage, per_page: 10, total: rows.length, from: 1, to: rows.length },
    },
  }
}

describe('Jenis Layanan (integrasi composable + service)', () => {
  let wrapper

  function button(label) {
    return wrapper.findAll('button').find((item) => item.text().trim() === label)
  }

  beforeEach(async () => {
    vi.resetAllMocks()
    axios.get.mockResolvedValue(response([serviceType]))
    wrapper = mount(ServiceTypeView, { global: { stubs: { Teleport: true } } })
    await flushPromises()
  })

  afterEach(() => wrapper.unmount())

  it('memuat daftar jenis layanan, mencari, menampilkan pencarian kosong, dan mereset filter', async () => {
    expect(axios.get).toHaveBeenCalledWith(route, { params: { page: 1, per_page: 10, search: undefined } })
    expect(wrapper.get('tbody').text()).toContain('Penyakit Dalam')

    axios.get.mockResolvedValueOnce(response([]))
    await wrapper.get('input[placeholder="Cari jenis layanan..."]').setValue('Kardiologi')
    await new Promise((resolve) => setTimeout(resolve, 350))
    await flushPromises()

    expect(axios.get).toHaveBeenLastCalledWith(route, { params: { page: 1, per_page: 10, search: 'Kardiologi' } })
    expect(wrapper.text()).toContain('Pencarian Tidak Ditemukan')

    axios.get.mockResolvedValueOnce(response([serviceType]))
    await button('Atur Ulang Filter').trigger('click')
    await flushPromises()
    expect(axios.get).toHaveBeenLastCalledWith(route, { params: { page: 1, per_page: 10, search: undefined } })
    expect(wrapper.get('tbody').text()).toContain('Penyakit Dalam')
  })

  it('menampilkan error API saat muat daftar dan dapat mencoba ulang', async () => {
    axios.get.mockRejectedValueOnce({ response: { data: { message: 'Koneksi ke server gagal.' } } })
    const failedWrapper = mount(ServiceTypeView, { global: { stubs: { Teleport: true } } })
    await flushPromises()
    expect(failedWrapper.text()).toContain('Koneksi ke server gagal.')

    axios.get.mockResolvedValueOnce(response([serviceType]))
    await failedWrapper.findAll('button').find((item) => item.text().includes('Coba Lagi')).trigger('click')
    await flushPromises()
    expect(failedWrapper.get('tbody').text()).toContain('Penyakit Dalam')
    failedWrapper.unmount()
  })

  it('menampilkan validasi per field 422 saat tambah dan menjaga nilai awal saat edit', async () => {
    axios.post.mockRejectedValueOnce({
      response: { status: 422, data: { errors: { name: ['Nama jenis layanan sudah digunakan.'] } } },
    })
    axios.post.mockResolvedValueOnce({ data: { data: { id: 4, name: 'Kesehatan Anak' } } })
    axios.put.mockResolvedValueOnce({ data: { data: { id: 2, name: 'Penyakit Dalam Umum' } } })

    await button('Tambah Jenis Layanan').trigger('click')
    await wrapper.get('#name').setValue('  Penyakit Dalam  ')
    await wrapper.get('form').trigger('submit')
    await flushPromises()
    expect(wrapper.text()).toContain('Nama jenis layanan sudah digunakan.')

    await wrapper.get('#name').setValue('  Kesehatan Anak  ')
    await wrapper.get('form').trigger('submit')
    await flushPromises()
    expect(axios.post).toHaveBeenLastCalledWith(route, { name: 'Kesehatan Anak' })

    await wrapper.get('button[aria-label="Edit"]').trigger('click')
    expect(wrapper.get('#name').element.value).toBe('Penyakit Dalam')
    await wrapper.get('#name').setValue('Penyakit Dalam Umum')
    await wrapper.get('form').trigger('submit')
    await flushPromises()
    expect(axios.put).toHaveBeenCalledWith(route + '/2', { name: 'Penyakit Dalam Umum' })
  })

  it('menampilkan penolakan arsip 422 tanpa menghapus tabel dan memuat ulang setelah arsip berhasil', async () => {
    axios.delete.mockRejectedValueOnce({
      response: { status: 422, data: { message: 'Jenis layanan masih digunakan pada data kunjungan.' } },
    })
    axios.delete.mockResolvedValueOnce({})

    await wrapper.get('button[aria-label="Hapus"]').trigger('click')
    await button('Ya, Arsipkan').trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('Jenis layanan masih digunakan pada data kunjungan.')
    expect(wrapper.get('tbody').text()).toContain('Penyakit Dalam')

    await wrapper.get('button[aria-label="Hapus"]').trigger('click')
    axios.get.mockResolvedValueOnce(response([]))
    await button('Ya, Arsipkan').trigger('click')
    await flushPromises()
    expect(axios.delete).toHaveBeenLastCalledWith(route + '/2')
    expect(wrapper.text()).toContain('Belum ada jenis layanan')
  })
})
