import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import axios from '@/utils/axios'
import ActivityTypeView from '../ActivityTypeView.vue'

vi.mock('@/utils/axios', () => ({
  default: { get: vi.fn(), post: vi.fn(), put: vi.fn(), delete: vi.fn() },
}))

const route = '/master-data/activity-types'
const rows = [
  { id: 1, parent_id: null, parent: null, name: 'Radiologi', is_active: true },
  { id: 2, parent_id: 1, parent: { id: 1, name: 'Radiologi' }, name: 'Radiodiagnostik', is_active: true },
  { id: 3, parent_id: 2, parent: { id: 2, name: 'Radiodiagnostik' }, name: 'Lain-lain', is_active: true },
]

function paged(data, page = 1, lastPage = 1) {
  return {
    data: {
      data,
      meta: { current_page: page, last_page: lastPage, per_page: 10, total: data.length, from: 1, to: data.length },
    },
  }
}

describe('Jenis Kegiatan (integrasi composable + service + modal)', () => {
  let wrapper

  function button(label) {
    return wrapper.findAll('button').find((item) => item.text().trim() === label)
  }

  beforeEach(async () => {
    vi.resetAllMocks()
    axios.get.mockImplementation((url, config) => {
      if (url === `${route}/lookup`) {
        if (config?.params?.page === 2) {
          return Promise.resolve({
            data: {
              data: [{ id: 9, name: '-- Radiotherapi' }],
              meta: { current_page: 2, last_page: 2, per_page: 1, total: 2 },
            },
          })
        }
        return Promise.resolve({
          data: {
            data: [
              { id: 1, name: 'Radiologi' },
              { id: 2, name: '-- Radiodiagnostik' },
            ],
            meta: { current_page: 1, last_page: 2, per_page: 2, total: 3 },
          },
        })
      }
      return Promise.resolve(paged(rows))
    })
    wrapper = mount(ActivityTypeView, { global: { stubs: { Teleport: true } } })
    await flushPromises()
  })

  afterEach(() => wrapper.unmount())

  it('memuat daftar beserta konteks induk, mencari, dan mereset filter', async () => {
    expect(axios.get).toHaveBeenCalledWith(route, { params: { page: 1, per_page: 10, search: undefined } })
    expect(wrapper.get('tbody').text()).toContain('Radiologi')
    expect(wrapper.get('tbody').text()).toContain('Radiodiagnostik')
    expect(wrapper.get('tbody').text()).toContain('Lain-lain')

    axios.get.mockResolvedValueOnce(paged([]))
    await wrapper.get('input[placeholder="Cari Jenis Kegiatan atau Induk..."]').setValue('Kardiologi')
    await new Promise((resolve) => setTimeout(resolve, 350))
    await flushPromises()

    expect(axios.get).toHaveBeenLastCalledWith(route, { params: { page: 1, per_page: 10, search: 'Kardiologi' } })
    expect(wrapper.text()).toContain('Pencarian Tidak Ditemukan')

    axios.get.mockResolvedValueOnce(paged(rows))
    await button('Atur Ulang Filter').trigger('click')
    await flushPromises()
    expect(axios.get).toHaveBeenLastCalledWith(route, { params: { page: 1, per_page: 10, search: undefined } })
    expect(wrapper.get('tbody').text()).toContain('Radiologi')
  })

  it('menampilkan error API saat muat daftar dan dapat mencoba ulang', async () => {
    axios.get.mockRejectedValueOnce({ response: { data: { message: 'Koneksi ke server gagal.' } } })
    const failedWrapper = mount(ActivityTypeView, { global: { stubs: { Teleport: true } } })
    await flushPromises()
    expect(failedWrapper.text()).toContain('Koneksi ke server gagal.')

    axios.get.mockResolvedValueOnce(paged(rows))
    await failedWrapper.findAll('button').find((item) => item.text().includes('Coba Lagi')).trigger('click')
    await flushPromises()
    expect(failedWrapper.get('tbody').text()).toContain('Radiologi')
    failedWrapper.unmount()
  })

  it('memuat opsi induk multi-halaman, menampilkan validasi 422, dan mempertahankan induk saat edit', async () => {
    axios.post.mockRejectedValueOnce({
      response: { status: 422, data: { errors: { name: ['Nama jenis kegiatan sudah digunakan pada induk yang sama.'] } } },
    })
    axios.post.mockResolvedValueOnce({ data: { data: { id: 10, name: 'Lain-lain', parent_id: 9 } } })
    axios.put.mockResolvedValueOnce({ data: { data: rows[2] } })

    await button('Tambah Jenis Kegiatan').trigger('click')
    await flushPromises()

    // Halaman 2 lookup (-- Radiotherapi) ikut dimuat ke dropdown induk.
    expect(wrapper.get('#parent_id').text()).toContain('-- Radiotherapi')

    await wrapper.get('#name').setValue('  Lain-lain  ')
    await wrapper.get('#parent_id').setValue('9')
    await wrapper.get('form').trigger('submit')
    await flushPromises()
    expect(wrapper.text()).toContain('Nama jenis kegiatan sudah digunakan pada induk yang sama.')

    await wrapper.get('form').trigger('submit')
    await flushPromises()
    expect(axios.post).toHaveBeenLastCalledWith(route, { name: 'Lain-lain', parent_id: 9 })

    const editButtons = wrapper.findAll('button[aria-label="Edit"]')
    await editButtons[2].trigger('click')
    await flushPromises()
    expect(wrapper.get('#name').element.value).toBe('Lain-lain')
    expect(wrapper.get('#parent_id').element.value).toBe('2')
  })

  it('menampilkan penolakan arsip 422 tanpa menghilangkan tabel lalu mengarsipkan setelah bebas dependensi', async () => {
    axios.delete.mockRejectedValueOnce({
      response: { status: 422, data: { message: 'Jenis kegiatan masih memiliki sub-kegiatan aktif.' } },
    })
    axios.delete.mockResolvedValueOnce({})

    await wrapper.findAll('button[aria-label="Hapus"]')[0].trigger('click')
    await button('Ya, Arsipkan').trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('Jenis kegiatan masih memiliki sub-kegiatan aktif.')
    expect(wrapper.get('tbody').text()).toContain('Radiologi')

    await wrapper.findAll('button[aria-label="Hapus"]')[2].trigger('click')
    axios.get.mockResolvedValueOnce(paged([]))
    await button('Ya, Arsipkan').trigger('click')
    await flushPromises()
    expect(axios.delete).toHaveBeenLastCalledWith(route + '/3')
    expect(wrapper.text()).toContain('Belum ada jenis kegiatan')
  })
})
