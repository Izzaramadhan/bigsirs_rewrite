import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import BedView from '../bed/BedView.vue'
import BedFormModal from '@/components/master-data/beds/BedFormModal.vue'
import BaseConfirmDialog from '@/components/ui/BaseConfirmDialog.vue'
import { bedsService } from '@/services/master-data/beds.service'
import lookupService from '@/services/lookup.service'
import { useToast } from '@/composables/core/useToast'

vi.mock('@/services/master-data/beds.service', () => ({
  bedsService: {
    list: vi.fn(),
    get: vi.fn(),
    create: vi.fn(),
    update: vi.fn(),
    remove: vi.fn(),
  },
}))

vi.mock('@/services/lookup.service', () => ({
  default: { getRooms: vi.fn() },
}))

const rooms = [
  {
    id: 1,
    name: 'Kamar 1',
    ward: { id: 3, name: 'Bangsal Maternal Perinatal' },
    room_class: { id: 3, name: 'Kelas 3' },
    display_name: 'Kamar 1 - Bangsal Maternal Perinatal - Kelas 3',
  },
]

const beds = [
  {
    id: 1,
    room_id: 1,
    name: 'Bed 1',
    description: 'Bed dekat jendela',
    room: { id: 1, name: 'Kamar 1', room_class: { id: 3, name: 'Kelas 3' } },
    room_table_display_name: 'Kamar 1 - Bangsal Maternal Perinatal',
  },
  {
    id: 2,
    room_id: 2,
    name: 'Bed 2',
    description: null,
    room: { id: 2, name: 'Kamar 2', ward: { id: 1, name: 'Bangsal Melati' }, room_class: null },
  },
]

const listResponse = (data = beds) => ({
  data,
  meta: {
    current_page: 1,
    last_page: 1,
    per_page: 10,
    total: data.length,
    from: 1,
    to: data.length,
  },
})

const toast = useToast()
const toastMessages = () => toast.toasts.value.map((item) => item.message)

async function mountView() {
  const wrapper = mount(BedView, { global: { stubs: { teleport: true } } })
  await flushPromises()
  return wrapper
}

/** Ambil teks sel per baris: [['1', 'Kamar 1 - …', …], …] */
const tableCells = (wrapper) =>
  wrapper.findAll('tbody tr').map((row) => row.findAll('td').map((cell) => cell.text()))

describe('BedView', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    toast.clear()
    bedsService.list.mockResolvedValue(listResponse())
    lookupService.getRooms.mockResolvedValue(rooms)
  })

  afterEach(() => {
    document.body.innerHTML = ''
  })

  it('menampilkan judul dan deskripsi halaman', async () => {
    const wrapper = await mountView()

    expect(wrapper.find('h1').text()).toBe('Data Bed')
    expect(wrapper.text()).toContain(
      'Kelola data tempat tidur berdasarkan kamar, bangsal, dan kelas perawatan rumah sakit.',
    )
  })

  it('menampilkan 6 kolom sesuai urutan requirement', async () => {
    const wrapper = await mountView()

    expect(wrapper.findAll('thead th').map((th) => th.text())).toEqual([
      'No',
      'Nama Kamar',
      'Nama Kelas',
      'Nama Bed',
      'Deskripsi',
      'Aksi',
    ])
  })

  it('memformat kamar, kelas, dan deskripsi kosong', async () => {
    const wrapper = await mountView()
    const [first, second] = tableCells(wrapper)

    expect(first.slice(0, 5)).toEqual([
      '1',
      'Kamar 1 - Bangsal Maternal Perinatal',
      'Kelas 3',
      'Bed 1',
      'Bed dekat jendela',
    ])
    expect(second.slice(0, 5)).toEqual(['2', 'Kamar 2 - Bangsal Melati', '—', 'Bed 2', '—'])
  })

  it('menampilkan empty state bila belum ada data', async () => {
    bedsService.list.mockResolvedValue(listResponse([]))
    const wrapper = await mountView()

    expect(wrapper.text()).toContain('Belum ada data bed')
  })

  it('menampilkan error state dan bisa mencoba lagi bila daftar gagal dimuat', async () => {
    bedsService.list.mockRejectedValueOnce({ response: { status: 500, data: {} } })
    const wrapper = await mountView()

    expect(wrapper.text()).toContain('Data bed gagal dimuat.')

    await wrapper
      .findAll('button')
      .find((b) => b.text() === 'Coba lagi')
      .trigger('click')
    await flushPromises()

    expect(wrapper.findAll('tbody tr')).toHaveLength(2)
  })

  it('membuat bed baru lalu menampilkan toast sukses', async () => {
    bedsService.create.mockResolvedValue({ data: { id: 3 } })
    const wrapper = await mountView()

    await wrapper
      .findAll('button')
      .find((b) => b.text() === 'Tambah Bed')
      .trigger('click')
    await flushPromises()
    expect(lookupService.getRooms).toHaveBeenCalled()

    wrapper
      .findComponent(BedFormModal)
      .vm.$emit('submit', { room_id: 1, name: 'Bed 3', description: null })
    await flushPromises()

    expect(bedsService.create).toHaveBeenCalledWith({
      room_id: 1,
      name: 'Bed 3',
      description: null,
    })
    expect(toastMessages()).toContain('Data bed berhasil ditambahkan.')
    expect(wrapper.findComponent(BedFormModal).props('open')).toBe(false)
  })

  // Regresi bug: dulu error simpan ditulis ke state halaman → tabel hilang.
  it('validasi server gagal: tabel tetap tampil dan error diteruskan ke form', async () => {
    bedsService.create.mockRejectedValue({
      response: {
        status: 422,
        data: { message: 'Data tidak valid.', errors: { name: ['Nama sudah dipakai.'] } },
      },
    })
    const wrapper = await mountView()

    await wrapper
      .findAll('button')
      .find((b) => b.text() === 'Tambah Bed')
      .trigger('click')
    await flushPromises()
    wrapper
      .findComponent(BedFormModal)
      .vm.$emit('submit', { room_id: 1, name: 'Bed 1', description: null })
    await flushPromises()

    const modal = wrapper.findComponent(BedFormModal)
    expect(modal.props('open')).toBe(true)
    expect(modal.props('serverErrors')).toEqual({ name: 'Nama sudah dipakai.' })
    expect(wrapper.findAll('tbody tr')).toHaveLength(2)
    expect(toastMessages()).toContain('Data tidak valid.')
  })

  it('membuka form edit berisi data bed yang dipilih dan memanggil lookup kamar dengan ids', async () => {
    bedsService.get.mockResolvedValue({ data: beds[0] })
    const wrapper = await mountView()

    await wrapper.find('button[aria-label="Edit Bed 1"]').trigger('click')
    await flushPromises()

    const modal = wrapper.findComponent(BedFormModal)
    expect(bedsService.get).toHaveBeenCalledWith(1)
    expect(lookupService.getRooms).toHaveBeenCalledWith({ ids: '1' })
    expect(modal.props('open')).toBe(true)
    expect(modal.props('bed').name).toBe('Bed 1')
    expect(modal.find('input[placeholder="Contoh: Bed 01"]').element.value).toBe('Bed 1')
  })

  it('mendukung filter kamar dan retry saat lookup kamar gagal', async () => {
    const wrapper = await mountView()

    await wrapper.find('select[aria-label="Filter Kamar"]').setValue('1')
    await flushPromises()

    expect(bedsService.list).toHaveBeenLastCalledWith(
      expect.objectContaining({
        room_id: 1,
      }),
    )

    lookupService.getRooms.mockRejectedValueOnce(new Error('Network error'))
    lookupService.getRooms.mockResolvedValueOnce(rooms)

    await wrapper
      .findAll('button')
      .find((b) => b.text() === 'Tambah Bed')
      .trigger('click')
    await flushPromises()

    expect(wrapper.text()).toContain('Gagal memuat data kamar.')
    await wrapper
      .findAll('button')
      .find((b) => b.text() === 'Coba lagi')
      .trigger('click')
    await flushPromises()

    expect(wrapper.text()).not.toContain('Gagal memuat data kamar.')
  })

  it('menghapus bed setelah konfirmasi', async () => {
    bedsService.remove.mockResolvedValue({})
    const wrapper = await mountView()

    await wrapper.find('button[aria-label="Hapus Bed 1"]').trigger('click')
    const dialog = wrapper.findComponent(BaseConfirmDialog)
    expect(dialog.props('message')).toBe(
      'Apakah Anda yakin ingin menghapus “Bed 1” dari “Kamar 1 - Bangsal Maternal Perinatal”?',
    )

    dialog.vm.$emit('confirm')
    await flushPromises()

    expect(bedsService.remove).toHaveBeenCalledWith(1)
    expect(toastMessages()).toContain('Data bed berhasil dihapus.')
  })

  // Regresi bug: dulu prop `is-deleting` salah nama → tombol hapus tidak pernah
  // terkunci, klik ganda mengirim dua DELETE.
  it('mengunci tombol hapus selama request berjalan', async () => {
    let finishDelete
    bedsService.remove.mockReturnValue(new Promise((resolve) => (finishDelete = resolve)))
    const wrapper = await mountView()

    await wrapper.find('button[aria-label="Hapus Bed 1"]').trigger('click')
    wrapper.findComponent(BaseConfirmDialog).vm.$emit('confirm')
    await flushPromises()

    expect(wrapper.findComponent(BaseConfirmDialog).props('loading')).toBe(true)
    const confirmButton = wrapper.findAll('button').find((b) => b.text() === 'Hapus')
    expect(confirmButton.attributes('disabled')).toBeDefined()

    finishDelete({})
    await flushPromises()
    expect(bedsService.remove).toHaveBeenCalledTimes(1)
  })
})
