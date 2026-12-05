import { describe, it, expect, vi, beforeEach } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import ServiceTypeFormModal from '../ServiceTypeFormModal.vue'
import { useServiceTypes } from '@/composables/useServiceTypes'

vi.mock('@/composables/useServiceTypes', () => ({
  useServiceTypes: vi.fn()
}))

describe('ServiceTypeFormModal', () => {
  const mockCreate = vi.fn()
  const mockUpdate = vi.fn()
  const mockSubmitting = { value: false }

  beforeEach(() => {
    vi.clearAllMocks()
    mockSubmitting.value = false
    useServiceTypes.mockReturnValue({
      createServiceType: mockCreate,
      updateServiceType: mockUpdate,
      submitting: mockSubmitting,
      loading: mockSubmitting
    })
  })

  it('renders correctly for add new', async () => {
    const wrapper = mount(ServiceTypeFormModal, {
      props: {
        isOpen: true,
        serviceType: null
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    })

    expect(wrapper.find('.modal-title').text()).toBe('Tambah Jenis Layanan')
  })

  it('renders correctly for edit', async () => {
    const wrapper = mount(ServiceTypeFormModal, {
      props: {
        isOpen: false,
        serviceType: {
          id: 1,
          name: 'Penyakit Dalam'
        }
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    })

    await wrapper.setProps({ isOpen: true })

    expect(wrapper.find('.modal-title').text()).toBe('Edit Jenis Layanan')
    expect(wrapper.find('input#name').element.value).toBe('Penyakit Dalam')
  })

  it('validates empty and overly long name', async () => {
    const wrapper = mount(ServiceTypeFormModal, {
      props: {
        isOpen: true,
        serviceType: null
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    })

    await wrapper.find('form').trigger('submit.prevent')
    expect(wrapper.text()).toContain('Nama jenis layanan wajib diisi')
    expect(mockCreate).not.toHaveBeenCalled()

    await wrapper.find('input#name').setValue('A'.repeat(46))
    await wrapper.find('form').trigger('submit.prevent')
    expect(wrapper.text()).toContain('Nama jenis layanan maksimal 45 karakter')
    expect(mockCreate).not.toHaveBeenCalled()
  })

  it('submits form successfully for create and edit', async () => {
    mockCreate.mockResolvedValueOnce({ data: { id: 1 } })
    mockUpdate.mockResolvedValueOnce({ data: { id: 1 } })

    const wrapper = mount(ServiceTypeFormModal, {
      props: {
        isOpen: true,
        serviceType: null
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    })

    await wrapper.find('input#name').setValue('  Kesehatan Anak  ')
    await wrapper.find('form').trigger('submit.prevent')
    await flushPromises()

    expect(mockCreate).toHaveBeenCalledWith({
      name: 'Kesehatan Anak'
    })
    expect(wrapper.emitted('success')).toBeTruthy()

    await wrapper.setProps({
      isOpen: true,
      serviceType: { id: 1, name: 'Kesehatan Anak' }
    })
    await wrapper.find('input#name').setValue('Kesehatan Anak & Remaja')
    await wrapper.find('form').trigger('submit.prevent')
    await flushPromises()

    expect(mockUpdate).toHaveBeenCalledWith(1, {
      name: 'Kesehatan Anak & Remaja'
    })
  })

  it('displays server 422 field errors and general fallback errors', async () => {
    mockCreate
      .mockRejectedValueOnce({
        response: { status: 422, data: { errors: { name: ['Nama jenis layanan sudah digunakan.'] } } }
      })
      .mockRejectedValueOnce({
        response: { status: 500, data: { message: 'Gagal menghubungi server.' } }
      })

    const wrapper = mount(ServiceTypeFormModal, {
      props: {
        isOpen: true,
        serviceType: null
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    })

    await wrapper.find('input#name').setValue('Umum')
    await wrapper.find('form').trigger('submit.prevent')
    await flushPromises()

    expect(wrapper.text()).toContain('Nama jenis layanan sudah digunakan.')

    await wrapper.find('input#name').setValue('Umum Baru')
    expect(wrapper.text()).not.toContain('Nama jenis layanan sudah digunakan.')

    await wrapper.find('form').trigger('submit.prevent')
    await flushPromises()

    expect(wrapper.text()).toContain('Gagal menghubungi server.')
  })
})
