import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import axios from '@/utils/axios'
import EducationView from '../EducationView.vue'

vi.mock('@/utils/axios', () => ({
  default: { get: vi.fn(), post: vi.fn(), put: vi.fn(), delete: vi.fn() },
}))

const route = '/master-data/educations'
const education = { id: 7, name: 'S1 Kedokteran', is_active: true }

function response(rows, page = 1, lastPage = 1) {
  return {
    data: {
      data: rows,
      meta: { current_page: page, last_page: lastPage, per_page: 10, total: rows.length, from: 1, to: rows.length },
    },
  }
}

describe('Pendidikan', () => {
  let wrapper

  function button(label) {
    return wrapper.findAll('button').find((item) => item.text().trim() === label)
  }

  beforeEach(async () => {
    vi.resetAllMocks()
    axios.get.mockResolvedValue(response([education]))
    wrapper = mount(EducationView, { global: { stubs: { Teleport: true } } })
    await flushPromises()
  })

  afterEach(() => wrapper.unmount())

  it('memuat daftar pendidikan, menampilkan pencarian kosong, dan mereset pencarian', async () => {
    expect(axios.get).toHaveBeenCalledWith(route, { params: { page: 1, per_page: 10, search: undefined } })
    expect(wrapper.get('tbody').text()).toContain('S1 Kedokteran')

    axios.get.mockResolvedValueOnce(response([]))
    await wrapper.get('input[placeholder="Cari tingkat pendidikan..."]').setValue('Doktor')
    await new Promise((resolve) => setTimeout(resolve, 350))
    await flushPromises()

    expect(axios.get).toHaveBeenLastCalledWith(route, { params: { page: 1, per_page: 10, search: 'Doktor' } })
    expect(wrapper.text()).toContain('Pencarian Tidak Ditemukan')

    axios.get.mockResolvedValueOnce(response([education]))
    const resetBtn = wrapper.get('.empty-actions button')
    expect(resetBtn.text().trim()).toBe('Atur Ulang Filter')
    await resetBtn.trigger('click')
    await flushPromises()
    expect(axios.get.mock.calls.map((c) => c[1]?.params)).toEqual([
      { page: 1, per_page: 10, search: undefined },
      { page: 1, per_page: 10, search: 'Doktor' },
      { page: 1, per_page: 10, search: undefined },
    ])
    expect(wrapper.get('tbody').text()).toContain('S1 Kedokteran')
  })

  it('menampilkan error API saat muat daftar dan dapat mencoba ulang', async () => {
    axios.get.mockRejectedValueOnce({ response: { data: { message: 'Koneksi ke server gagal.' } } })
    const failedWrapper = mount(EducationView, { global: { stubs: { Teleport: true } } })
    await flushPromises()
    expect(failedWrapper.text()).toContain('Koneksi ke server gagal.')

    axios.get.mockResolvedValueOnce(response([education]))
    await failedWrapper.findAll('button').find((item) => item.text().includes('Coba Lagi')).trigger('click')
    await flushPromises()
    expect(failedWrapper.get('tbody').text()).toContain('S1 Kedokteran')
    failedWrapper.unmount()
  })

  it('menampilkan validasi per field saat tambah dan menjaga nilai awal saat edit', async () => {
    axios.post.mockRejectedValueOnce({ response: { status: 422, data: { errors: { name: ['Nama pendidikan sudah digunakan.'] } } } })
    axios.post.mockResolvedValueOnce({ data: { data: { id: 8, name: 'S2 Spesialis' } } })
    axios.put.mockResolvedValueOnce({ data: { data: { id: 7, name: 'S1 Profesi Dokter' } } })

    await button('Tambah Pendidikan').trigger('click')
    await wrapper.get('#name').setValue('  S1 Kedokteran  ')
    await wrapper.get('form').trigger('submit')
    await flushPromises()
    expect(wrapper.text()).toContain('Nama pendidikan sudah digunakan.')

    await wrapper.get('#name').setValue('  S2 Spesialis  ')
    await wrapper.get('form').trigger('submit')
    await flushPromises()
    expect(axios.post).toHaveBeenLastCalledWith(route, { name: 'S2 Spesialis' })

    await wrapper.get('button[aria-label="Edit"]').trigger('click')
    expect(wrapper.get('#name').element.value).toBe('S1 Kedokteran')
    await wrapper.get('#name').setValue('S1 Profesi Dokter')
    await wrapper.get('form').trigger('submit')
    await flushPromises()
    expect(axios.put).toHaveBeenCalledWith(route + '/7', { name: 'S1 Profesi Dokter' })
  })

  it('menampilkan penolakan arsip dari API tanpa menghapus tabel dan memuat ulang setelah arsip berhasil', async () => {
    axios.delete.mockRejectedValueOnce({
      response: { data: { message: 'Pendidikan masih digunakan pada data pasien, dokter, atau pegawai.' } },
    })
    axios.delete.mockResolvedValueOnce({})

    await wrapper.get('button[aria-label="Hapus"]').trigger('click')
    await button('Ya, Arsipkan').trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('Pendidikan masih digunakan pada data pasien, dokter, atau pegawai.')
    expect(wrapper.get('tbody').text()).toContain('S1 Kedokteran')

    await wrapper.get('button[aria-label="Hapus"]').trigger('click')
    axios.get.mockResolvedValueOnce(response([]))
    await button('Ya, Arsipkan').trigger('click')
    await flushPromises()
    expect(axios.delete).toHaveBeenLastCalledWith(route + '/7')
    expect(wrapper.text()).toContain('Belum ada pendidikan')
  })
})
