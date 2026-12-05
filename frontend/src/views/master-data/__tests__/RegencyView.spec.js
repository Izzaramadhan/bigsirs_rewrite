import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import axios from '@/utils/axios'
import RegencyView from '../RegencyView.vue'

vi.mock('@/utils/axios', () => ({
  default: { get: vi.fn(), post: vi.fn(), put: vi.fn(), delete: vi.fn() },
}))

const regency = { id: '0101', code: 'UJI', name: 'Kabupaten Uji', province_id: '01', province_name: 'Provinsi Uji' }
const url = '/master-data/regencies'

function list(rows) {
  return { data: { data: rows, meta: { current_page: 1, last_page: 1, per_page: 10, total: rows.length, from: 1, to: rows.length } } }
}

describe('Kabupaten/Kota', () => {
  let wrapper

  function button(label) {
    return wrapper.findAll('button').find((item) => item.text() === label)
  }

  beforeEach(async () => {
    vi.resetAllMocks()
    axios.get.mockImplementation((path) => Promise.resolve(path === '/lookups/provinces'
      ? { data: { data: [{ id: '01', name: 'Provinsi Uji' }] } }
      : list([regency])))
    wrapper = mount(RegencyView, { global: { stubs: { Teleport: true } } })
    await flushPromises()
  })

  afterEach(() => wrapper.unmount())

  it('menampilkan nama provinsi dan memulihkan daftar setelah filter kosong', async () => {
    expect(wrapper.text()).toContain('Kabupaten Uji')
    expect(wrapper.get('tbody').text()).toContain('Provinsi Uji')

    axios.get.mockResolvedValueOnce(list([]))
    await wrapper.get('[aria-label="Filter provinsi"]').setValue('01')
    await flushPromises()
    expect(axios.get).toHaveBeenLastCalledWith(url, { params: expect.objectContaining({ province_id: '01', page: 1 }) })
    expect(wrapper.text()).toContain('Pencarian Tidak Ditemukan')

    await button('Atur Ulang Filter').trigger('click')
    await flushPromises()
    expect(wrapper.get('[aria-label="Filter provinsi"]').element.value).toBe('')
    expect(wrapper.text()).toContain('Kabupaten Uji')
  })

  it('membuat data dari formulir dan menampilkan validasi kode dari API', async () => {
    axios.post.mockRejectedValueOnce({ response: { data: { errors: { code: ['Kode sudah digunakan.'] } } } })
    axios.post.mockResolvedValueOnce({})
    await button('Tambah Kabupaten/Kota').trigger('click')
    await wrapper.get('#region-parent').setValue('01')
    await wrapper.get('#region-name').setValue('  Kabupaten Baru  ')
    await wrapper.get('#region-code').setValue('UJI')
    await wrapper.get('form').trigger('submit')
    await flushPromises()
    expect(wrapper.text()).toContain('Kode sudah digunakan.')

    await wrapper.get('#region-code').setValue('')
    await wrapper.get('form').trigger('submit')
    await flushPromises()
    expect(axios.post).toHaveBeenLastCalledWith(url, { province_id: '01', name: 'Kabupaten Baru', code: null })
    expect(wrapper.text()).toContain('Kabupaten/kota ditambahkan.')
  })

  it('mengubah dan mengarsipkan data memakai ID teks dari API', async () => {
    axios.put.mockResolvedValue({})
    axios.delete.mockResolvedValue({})
    await wrapper.get('button[aria-label="Edit"]').trigger('click')
    expect(wrapper.get('#region-parent').element.value).toBe('01')
    await wrapper.get('#region-name').setValue('Kota Uji')
    await wrapper.get('form').trigger('submit')
    await flushPromises()
    expect(axios.put).toHaveBeenCalledWith(url + '/0101', { province_id: '01', name: 'Kota Uji', code: 'UJI' })

    await wrapper.get('button[aria-label="Hapus"]').trigger('click')
    axios.get.mockResolvedValueOnce(list([]))
    await button('Ya, Arsipkan').trigger('click')
    await flushPromises()
    expect(axios.delete).toHaveBeenCalledWith(url + '/0101')
    expect(wrapper.text()).toContain('Belum ada kabupaten/kota')
  })
})
