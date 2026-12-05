import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import axios from '@/utils/axios'
import OccupationView from '../OccupationView.vue'

vi.mock('@/utils/axios', () => ({
  default: { get: vi.fn(), post: vi.fn(), put: vi.fn(), delete: vi.fn() },
}))

const route = '/master-data/occupations'
const occupation = { id: 12, name: 'Pegawai Swasta', is_active: true }

function response(rows, page = 1, lastPage = 1) {
  return {
    data: {
      data: rows,
      meta: { current_page: page, last_page: lastPage, per_page: 10, total: rows.length, from: 1, to: rows.length },
    },
  }
}

describe('Pekerjaan', () => {
  let wrapper

  function button(label) {
    return wrapper.findAll('button').find((item) => item.text().trim() === label)
  }

  beforeEach(async () => {
    vi.resetAllMocks()
    axios.get.mockResolvedValue(response([occupation]))
    wrapper = mount(OccupationView, { global: { stubs: { Teleport: true } } })
    await flushPromises()
  })

  afterEach(() => wrapper.unmount())

  it('memuat daftar pekerjaan, menampilkan pencarian kosong, dan mereset pencarian', async () => {
    expect(axios.get).toHaveBeenCalledWith(route, { params: { page: 1, per_page: 10, search: undefined } })
    expect(wrapper.get('tbody').text()).toContain('Pegawai Swasta')

    axios.get.mockResolvedValueOnce(response([]))
    await wrapper.get('input[placeholder="Cari pekerjaan..."]').setValue('Nelayan')
    await new Promise((resolve) => setTimeout(resolve, 350))
    await flushPromises()

    expect(axios.get).toHaveBeenLastCalledWith(route, { params: { page: 1, per_page: 10, search: 'Nelayan' } })
    expect(wrapper.text()).toContain('Pencarian Tidak Ditemukan')

    axios.get.mockResolvedValueOnce(response([occupation]))
    await button('Atur Ulang Filter').trigger('click')
    await flushPromises()
    expect(axios.get).toHaveBeenLastCalledWith(route, { params: { page: 1, per_page: 10, search: undefined } })
    expect(wrapper.get('tbody').text()).toContain('Pegawai Swasta')
  })

  it('menampilkan error API saat muat daftar dan dapat mencoba ulang', async () => {
    axios.get.mockRejectedValueOnce({ response: { data: { message: 'Koneksi ke server gagal.' } } })
    const failedWrapper = mount(OccupationView, { global: { stubs: { Teleport: true } } })
    await flushPromises()
    expect(failedWrapper.text()).toContain('Koneksi ke server gagal.')

    axios.get.mockResolvedValueOnce(response([occupation]))
    await failedWrapper.findAll('button').find((item) => item.text().includes('Coba Lagi')).trigger('click')
    await flushPromises()
    expect(failedWrapper.get('tbody').text()).toContain('Pegawai Swasta')
    failedWrapper.unmount()
  })

  it('menampilkan validasi per field saat tambah dan menjaga nilai awal saat edit', async () => {
    axios.post.mockRejectedValueOnce({ response: { status: 422, data: { errors: { name: ['Nama pekerjaan sudah digunakan.'] } } } })
    axios.post.mockResolvedValueOnce({ data: { data: { id: 13, name: 'Wiraswasta' } } })
    axios.put.mockResolvedValueOnce({ data: { data: { id: 12, name: 'Karyawan Swasta' } } })

    await button('Tambah Pekerjaan').trigger('click')
    await wrapper.get('#name').setValue('  Pegawai Swasta  ')
    await wrapper.get('form').trigger('submit')
    await flushPromises()
    expect(wrapper.text()).toContain('Nama pekerjaan sudah digunakan.')

    await wrapper.get('#name').setValue('  Wiraswasta  ')
    await wrapper.get('form').trigger('submit')
    await flushPromises()
    expect(axios.post).toHaveBeenLastCalledWith(route, { name: 'Wiraswasta' })

    await wrapper.get('button[aria-label="Edit"]').trigger('click')
    expect(wrapper.get('#name').element.value).toBe('Pegawai Swasta')
    await wrapper.get('#name').setValue('Karyawan Swasta')
    await wrapper.get('form').trigger('submit')
    await flushPromises()
    expect(axios.put).toHaveBeenCalledWith(route + '/12', { name: 'Karyawan Swasta' })
  })

  it('menampilkan penolakan arsip dari API tanpa menghapus tabel dan memuat ulang setelah arsip berhasil', async () => {
    axios.delete.mockRejectedValueOnce({
      response: { data: { message: 'Pekerjaan masih digunakan pada data pasien, dokter, atau pegawai.' } },
    })
    axios.delete.mockResolvedValueOnce({})

    await wrapper.get('button[aria-label="Hapus"]').trigger('click')
    await button('Ya, Arsipkan').trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('Pekerjaan masih digunakan pada data pasien, dokter, atau pegawai.')
    expect(wrapper.get('tbody').text()).toContain('Pegawai Swasta')

    await wrapper.get('button[aria-label="Hapus"]').trigger('click')
    axios.get.mockResolvedValueOnce(response([]))
    await button('Ya, Arsipkan').trigger('click')
    await flushPromises()
    expect(axios.delete).toHaveBeenLastCalledWith(route + '/12')
    expect(wrapper.text()).toContain('Belum ada pekerjaan')
  })
})
