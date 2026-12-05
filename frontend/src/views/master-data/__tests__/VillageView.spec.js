import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import axios from '@/utils/axios'
import VillageView from '../VillageView.vue'

vi.mock('@/utils/axios', () => ({
  default: { get: vi.fn(), post: vi.fn(), put: vi.fn(), delete: vi.fn() },
}))

const route = '/master-data/villages'
const village = {
  id: 101,
  code: 'KEL-1',
  name: 'Kelurahan Uji',
  district_id: '0101001',
  district_name: 'Kecamatan Uji',
  regency_id: '0101',
  regency_name: 'Kabupaten Uji',
}
const regencies = [
  { id: '0101', name: 'Kabupaten Uji' },
  { id: '0102', name: 'Kota Uji' },
]
const districts = {
  '0101': [{ id: '0101001', name: 'Kecamatan Uji' }],
  '0102': [{ id: '0102001', name: 'Kecamatan Uji' }],
}

function response(rows) {
  return {
    data: {
      data: rows,
      meta: { current_page: 1, last_page: 1, per_page: 10, total: rows.length, from: 1, to: rows.length },
    },
  }
}

describe('Kelurahan', () => {
  let wrapper

  function button(label) {
    return wrapper.findAll('button').find((item) => item.text() === label)
  }

  beforeEach(async () => {
    vi.resetAllMocks()
    axios.get.mockImplementation(async (path, { params }) => {
      if (path === '/lookups/regencies') return { data: { data: regencies } }
      if (path === '/lookups/districts') return { data: { data: districts[params.regency_id] ?? [] } }
      if (params.regency_id === '0102') return response([])
      return response([village])
    })
    wrapper = mount(VillageView, { global: { stubs: { Teleport: true } } })
    await flushPromises()
  })

  afterEach(() => wrapper.unmount())

  it('menampilkan kabupaten dan memfilter kecamatan dalam kabupaten yang dipilih', async () => {
    const regencyFilter = wrapper.get('[aria-label="Filter kabupaten/kota"]')
    const districtFilter = wrapper.get('[aria-label="Filter kecamatan"]')
    expect(axios.get).toHaveBeenCalledWith('/lookups/regencies', { params: {} })
    expect(axios.get).not.toHaveBeenCalledWith('/lookups/districts', expect.anything())
    expect(districtFilter.element.disabled).toBe(true)
    expect(wrapper.get('tbody').text()).toContain('Kecamatan Uji')
    expect(wrapper.get('tbody').text()).toContain('Kabupaten Uji')

    await regencyFilter.setValue('0102')
    await flushPromises()
    expect(axios.get).toHaveBeenCalledWith('/lookups/districts', { params: { regency_id: '0102' } })
    expect(districtFilter.findAll('option').map((option) => option.element.value)).toEqual(['', '0102001'])
    await districtFilter.setValue('0102001')
    await flushPromises()
    expect(axios.get).toHaveBeenLastCalledWith(route, {
      params: expect.objectContaining({ regency_id: '0102', district_id: '0102001' }),
    })
    expect(wrapper.text()).toContain('Pencarian Tidak Ditemukan')

    await button('Atur Ulang Filter').trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('Kelurahan Uji')
    expect(districtFilter.element.disabled).toBe(true)
  })

  it('menampilkan error API dan memvalidasi field formulir saat tambah dan edit', async () => {
    axios.post.mockRejectedValueOnce({ response: { data: { errors: { code: ['Kode kelurahan sudah digunakan.'] } } } })
    axios.post.mockResolvedValueOnce({})
    axios.put.mockResolvedValue({})

    await button('Tambah Kelurahan').trigger('click')
    expect(wrapper.get('#region-parent').element.disabled).toBe(true)
    await wrapper.get('#region-group').setValue('0102')
    await flushPromises()
    expect(wrapper.get('#region-parent').findAll('option').map((option) => option.element.value)).toEqual(['', '0102001'])
    await wrapper.get('#region-parent').setValue('0102001')
    await wrapper.get('#region-name').setValue('  Kelurahan Baru  ')
    await wrapper.get('#region-code').setValue('KEL-1')
    await wrapper.get('form').trigger('submit')
    await flushPromises()
    expect(wrapper.text()).toContain('Kode kelurahan sudah digunakan.')

    await wrapper.get('#region-code').setValue('')
    await wrapper.get('form').trigger('submit')
    await flushPromises()
    expect(axios.post).toHaveBeenLastCalledWith(route, {
      district_id: '0102001',
      name: 'Kelurahan Baru',
      code: null,
    })

    await wrapper.get('button[aria-label="Edit"]').trigger('click')
    await flushPromises()
    expect(wrapper.get('#region-group').element.value).toBe('0101')
    expect(wrapper.get('#region-parent').element.value).toBe('0101001')
    await wrapper.get('#region-group').setValue('0102')
    await flushPromises()
    expect(wrapper.get('#region-parent').element.value).toBe('')
    expect(button('Simpan').element.disabled).toBe(true)
    await wrapper.get('#region-parent').setValue('0102001')
    await wrapper.get('#region-name').setValue('Kelurahan Utara')
    await wrapper.get('form').trigger('submit')
    await flushPromises()
    expect(axios.put).toHaveBeenCalledWith(route + '/101', {
      district_id: '0102001',
      name: 'Kelurahan Utara',
      code: 'KEL-1',
    })
  })

  it('mengabaikan respons terlambat dan menampilkan seluruh halaman kecamatan untuk kabupaten terpilih', async () => {
    const load = axios.get.getMockImplementation()
    let completeOldRequest
    axios.get.mockImplementation((path, config) => {
      const { regency_id: regencyId, page } = config.params
      if (path !== '/lookups/districts') return load(path, config)
      if (regencyId === '0101') {
        return new Promise((resolve) => { completeOldRequest = resolve })
      }
      return Promise.resolve({
        data: {
          data: page === 2 ? [{ id: '0102002', name: 'Kecamatan Lain' }] : districts['0102'],
          meta: { current_page: page ?? 1, last_page: 2 },
        },
      })
    })

    await button('Tambah Kelurahan').trigger('click')
    await wrapper.get('#region-group').setValue('0101')
    await wrapper.get('#region-group').setValue('0102')
    await flushPromises()
    completeOldRequest({ data: { data: districts['0101'] } })
    await flushPromises()

    expect(axios.get).toHaveBeenCalledWith('/lookups/districts', { params: { regency_id: '0102', page: 2 } })
    expect(wrapper.get('#region-parent').findAll('option').map((option) => option.element.value))
      .toEqual(['', '0102001', '0102002'])
  })

  it('menampilkan penolakan arsip dari API dan memuat ulang setelah berhasil', async () => {
    axios.delete.mockRejectedValueOnce({
      response: { data: { message: 'Kelurahan masih digunakan pada data pasien atau data SIMRS terkait.' } },
    })
    axios.delete.mockResolvedValueOnce({})

    await wrapper.get('button[aria-label="Hapus"]').trigger('click')
    await button('Ya, Arsipkan').trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('Kelurahan masih digunakan pada data pasien atau data SIMRS terkait.')

    await wrapper.get('button[aria-label="Hapus"]').trigger('click')
    axios.get.mockResolvedValueOnce(response([]))
    await button('Ya, Arsipkan').trigger('click')
    await flushPromises()
    expect(axios.delete).toHaveBeenLastCalledWith(route + '/101')
    expect(wrapper.text()).toContain('Belum ada kelurahan')
  })
})
