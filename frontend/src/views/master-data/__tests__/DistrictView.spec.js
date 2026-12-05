import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import axios from '@/utils/axios'
import DistrictView from '../DistrictView.vue'

vi.mock('@/utils/axios', () => ({
  default: { get: vi.fn(), post: vi.fn(), put: vi.fn(), delete: vi.fn() },
}))

const route = '/master-data/districts'
const district = { id: '0101001', code: 'KEC-1', name: 'Kecamatan Uji', regency_id: '0101', regency_name: 'Kabupaten Uji' }
const options = [{ id: '0101', name: 'Kabupaten Uji' }, { id: '0102', name: 'Kota Uji' }]

function response(rows) {
  return { data: { data: rows, meta: { current_page: 1, last_page: 1, per_page: 10, total: rows.length, from: 1, to: rows.length } } }
}

describe('Kecamatan', () => {
  let wrapper

  function button(label) {
    return wrapper.findAll('button').find((item) => item.text() === label)
  }

  beforeEach(async () => {
    vi.resetAllMocks()
    axios.get.mockImplementation((path) => Promise.resolve(path === '/lookups/regencies'
      ? { data: { data: options } }
      : response([district])))
    wrapper = mount(DistrictView, { global: { stubs: { Teleport: true } } })
    await flushPromises()
  })

  afterEach(() => wrapper.unmount())

  it('memuat pilihan dan memfilter daftar berdasarkan kabupaten/kota', async () => {
    expect(axios.get).toHaveBeenCalledWith('/lookups/regencies', { params: {} })
    expect(wrapper.get('tbody').text()).toContain('Kabupaten Uji')

    axios.get.mockResolvedValueOnce(response([]))
    await wrapper.get('[aria-label="Filter kabupaten/kota"]').setValue('0102')
    await flushPromises()
    expect(axios.get).toHaveBeenLastCalledWith(route, { params: expect.objectContaining({ regency_id: '0102' }) })
    expect(wrapper.text()).toContain('Pencarian Tidak Ditemukan')

    await button('Atur Ulang Filter').trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('Kecamatan Uji')
  })

  it('memakai kabupaten yang dipilih saat menambah dan menjaga nilai saat mengedit', async () => {
    axios.post.mockResolvedValue({})
    axios.put.mockResolvedValue({})
    await button('Tambah Kecamatan').trigger('click')
    await wrapper.get('#region-parent').setValue('0102')
    await wrapper.get('#region-name').setValue('Kecamatan Baru')
    await wrapper.get('form').trigger('submit')
    await flushPromises()
    expect(axios.post).toHaveBeenCalledWith(route, { regency_id: '0102', name: 'Kecamatan Baru', code: null })

    await wrapper.get('button[aria-label="Edit"]').trigger('click')
    expect(wrapper.get('#region-parent').element.value).toBe('0101')
    await wrapper.get('#region-name').setValue('Kecamatan Utara')
    await wrapper.get('form').trigger('submit')
    await flushPromises()
    expect(axios.put).toHaveBeenCalledWith(route + '/0101001', { regency_id: '0101', name: 'Kecamatan Utara', code: 'KEC-1' })
  })

  it('menampilkan penolakan arsip dari API dan memuat ulang setelah berhasil', async () => {
    axios.delete.mockRejectedValueOnce({ response: { data: { message: 'Kecamatan masih digunakan pada data kelurahan/desa.' } } })
    axios.delete.mockResolvedValueOnce({})

    await wrapper.get('button[aria-label="Hapus"]').trigger('click')
    await button('Ya, Arsipkan').trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('Kecamatan masih digunakan pada data kelurahan/desa.')

    await wrapper.get('button[aria-label="Hapus"]').trigger('click')
    axios.get.mockResolvedValueOnce(response([]))
    await button('Ya, Arsipkan').trigger('click')
    await flushPromises()
    expect(axios.delete).toHaveBeenLastCalledWith(route + '/0101001')
    expect(wrapper.text()).toContain('Belum ada kecamatan')
  })
})
