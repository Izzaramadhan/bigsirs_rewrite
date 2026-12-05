import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import axios from '@/utils/axios'
import InsuranceTypeView from '../InsuranceTypeView.vue'

vi.mock('@/utils/axios', () => ({
  default: { get: vi.fn(), post: vi.fn(), put: vi.fn(), delete: vi.fn() },
}))

const route = '/master-data/guarantors'
const guarantor = {
  id: 2,
  name: 'BPJS KESEHATAN',
  is_government: true,
  inacbg_id: '3',
  code: 'JKN',
  type: 'BPJS',
  is_active: true,
}

function response(rows) {
  return {
    data: {
      data: rows,
      meta: { current_page: 1, last_page: 1, per_page: 10, total: rows.length, from: 1, to: rows.length },
    },
  }
}

describe('Jenis Asuransi (integrasi composable + service)', () => {
  let wrapper

  function button(label) {
    return wrapper.findAll('button').find((item) => item.text().trim() === label)
  }

  beforeEach(async () => {
    vi.resetAllMocks()
    axios.get.mockResolvedValue(response([guarantor]))
    wrapper = mount(InsuranceTypeView, { global: { stubs: { Teleport: true } } })
    await flushPromises()
  })

  afterEach(() => wrapper.unmount())

  it('memuat daftar, mencari, menampilkan pencarian kosong, dan mereset filter', async () => {
    expect(axios.get).toHaveBeenCalledWith(route, { params: { page: 1, per_page: 10, search: undefined } })
    expect(wrapper.get('tbody').text()).toContain('BPJS KESEHATAN')
    expect(wrapper.get('tbody').text()).toContain('Ya')
    expect(wrapper.get('tbody').text()).toContain('3')

    axios.get.mockResolvedValueOnce(response([]))
    await wrapper.get('input[placeholder="Cari jenis asuransi..."]').setValue('TidakAda')
    await new Promise((resolve) => setTimeout(resolve, 350))
    await flushPromises()
    expect(axios.get).toHaveBeenLastCalledWith(route, { params: { page: 1, per_page: 10, search: 'TidakAda' } })
    expect(wrapper.text()).toContain('Pencarian Tidak Ditemukan')

    axios.get.mockResolvedValueOnce(response([guarantor]))
    await button('Atur Ulang Filter').trigger('click')
    await flushPromises()
    expect(axios.get).toHaveBeenLastCalledWith(route, { params: { page: 1, per_page: 10, search: undefined } })
    expect(wrapper.get('tbody').text()).toContain('BPJS KESEHATAN')
  })

  it('menampilkan validasi per field 422 saat tambah dan mempertahankan code/type saat edit', async () => {
    axios.post.mockRejectedValueOnce({
      response: { status: 422, data: { errors: { name: ['Nama jenis asuransi sudah digunakan.'] } } },
    })
    axios.post.mockResolvedValueOnce({ data: { data: { id: 9, name: 'ASURANSI BARU', is_government: false, inacbg_id: null } } })
    axios.put.mockResolvedValueOnce({ data: { data: guarantor } })

    await button('Tambah Jenis Asuransi').trigger('click')
    await wrapper.get('#name').setValue('  BPJS KESEHATAN  ')
    await wrapper.get('form').trigger('submit')
    await flushPromises()
    expect(wrapper.text()).toContain('Nama jenis asuransi sudah digunakan.')

    await wrapper.get('#name').setValue('  ASURANSI BARU  ')
    await wrapper.get('form').trigger('submit')
    await flushPromises()
    expect(axios.post).toHaveBeenLastCalledWith(route, {
      name: 'ASURANSI BARU',
      is_government: false,
      inacbg_id: null,
    })

    await wrapper.get('button[aria-label="Edit"]').trigger('click')
    expect(wrapper.get('#name').element.value).toBe('BPJS KESEHATAN')
    expect(wrapper.get('#inacbg_id').element.value).toBe('3')
    await wrapper.get('#name').setValue('BPJS JKN')
    await wrapper.get('form').trigger('submit')
    await flushPromises()
    expect(axios.put).toHaveBeenCalledWith(route + '/2', {
      name: 'BPJS JKN',
      is_government: true,
      inacbg_id: '3',
      code: 'JKN',
      type: 'BPJS',
    })
  })

  it('menampilkan penolakan arsip 422 tanpa menghilangkan tabel lalu mengarsipkan saat bebas dependensi', async () => {
    axios.delete.mockRejectedValueOnce({
      response: { status: 422, data: { message: 'Jenis asuransi masih digunakan pada data pasien atau admisi.' } },
    })
    axios.delete.mockResolvedValueOnce({})

    await wrapper.get('button[aria-label="Hapus"]').trigger('click')
    await button('Ya, Arsipkan').trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('Jenis asuransi masih digunakan pada data pasien atau admisi.')
    expect(wrapper.get('tbody').text()).toContain('BPJS KESEHATAN')

    await wrapper.get('button[aria-label="Hapus"]').trigger('click')
    axios.get.mockResolvedValueOnce(response([]))
    await button('Ya, Arsipkan').trigger('click')
    await flushPromises()
    expect(axios.delete).toHaveBeenLastCalledWith(route + '/2')
    expect(wrapper.text()).toContain('Belum ada jenis asuransi')
  })
})
