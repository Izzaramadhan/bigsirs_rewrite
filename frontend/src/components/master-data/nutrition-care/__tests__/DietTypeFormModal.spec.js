import { describe, it, expect, vi, beforeEach } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import DietTypeFormModal from '../DietTypeFormModal.vue'
import { useDietTypes } from '@/composables/useDietTypes'

vi.mock('@/composables/useDietTypes', () => ({
  useDietTypes: vi.fn()
}))

describe('DietTypeFormModal', () => {
  const mockCreate = vi.fn()
  const mockUpdate = vi.fn()
  const mockSubmitting = { value: false }

  beforeEach(() => {
    vi.clearAllMocks()
    mockSubmitting.value = false
    useDietTypes.mockReturnValue({
      createDietType: mockCreate,
      updateDietType: mockUpdate,
      submitting: mockSubmitting,
      loading: mockSubmitting
    })
  })

  it('renders correctly for add new', async () => {
    const wrapper = mount(DietTypeFormModal, {
      props: {
        isOpen: true,
        dietType: null
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    })

    expect(wrapper.find('.modal-title').text()).toBe('Tambah Asuhan Gizi')
  })

  it('renders correctly for edit', async () => {
    const wrapper = mount(DietTypeFormModal, {
      props: {
        isOpen: false,
        dietType: {
          id: 1,
          name: 'Diet Rendah Garam',
          description: 'Pembatasan natrium'
        }
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    })

    await wrapper.setProps({ isOpen: true })

    expect(wrapper.find('.modal-title').text()).toBe('Edit Asuhan Gizi')
    expect(wrapper.find('input#name').element.value).toBe('Diet Rendah Garam')
    expect(wrapper.find('textarea#description').element.value).toBe('Pembatasan natrium')
  })

  it('validates empty and overly long fields', async () => {
    const wrapper = mount(DietTypeFormModal, {
      props: {
        isOpen: true,
        dietType: null
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    })

    await wrapper.find('form').trigger('submit.prevent')
    expect(wrapper.text()).toContain('Nama Asuhan Gizi wajib diisi')
    expect(mockCreate).not.toHaveBeenCalled()

    await wrapper.find('input#name').setValue('A'.repeat(51))
    await wrapper.find('textarea#description').setValue('B'.repeat(256))
    await wrapper.find('form').trigger('submit.prevent')
    expect(wrapper.text()).toContain('Nama Asuhan Gizi maksimal 50 karakter')
    expect(wrapper.text()).toContain('Deskripsi asuhan gizi maksimal 255 karakter')
    expect(mockCreate).not.toHaveBeenCalled()
  })

  it('submits form successfully for create and edit', async () => {
    mockCreate.mockResolvedValueOnce({ data: { id: 1 } })
    mockUpdate.mockResolvedValueOnce({ data: { id: 1 } })

    const wrapper = mount(DietTypeFormModal, {
      props: {
        isOpen: true,
        dietType: null
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    })

    await wrapper.find('input#name').setValue('  Diet Jantung  ')
    await wrapper.find('form').trigger('submit.prevent')
    await flushPromises()

    expect(mockCreate).toHaveBeenCalledWith({
      name: 'Diet Jantung',
      description: null
    })
    expect(wrapper.emitted('success')).toBeTruthy()

    await wrapper.setProps({
      isOpen: true,
      dietType: { id: 1, name: 'Diet Jantung', description: 'Lama' }
    })
    await wrapper.find('input#name').setValue('Diet Jantung Koroner')
    await wrapper.find('textarea#description').setValue('  Rendah kolesterol  ')
    await wrapper.find('form').trigger('submit.prevent')
    await flushPromises()

    expect(mockUpdate).toHaveBeenCalledWith(1, {
      name: 'Diet Jantung Koroner',
      description: 'Rendah kolesterol'
    })
  })

  it('displays server 422 field errors and general fallback errors', async () => {
    mockCreate
      .mockRejectedValueOnce({
        response: { status: 422, data: { errors: { name: ['Nama asuhan gizi sudah digunakan.'] } } }
      })
      .mockRejectedValueOnce({
        response: { status: 500, data: { message: 'Gagal menghubungi server.' } }
      })

    const wrapper = mount(DietTypeFormModal, {
      props: {
        isOpen: true,
        dietType: null
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    })

    await wrapper.find('input#name').setValue('Diet Biasa')
    await wrapper.find('form').trigger('submit.prevent')
    await flushPromises()

    expect(wrapper.text()).toContain('Nama asuhan gizi sudah digunakan.')

    await wrapper.find('input#name').setValue('Diet Baru')
    expect(wrapper.text()).not.toContain('Nama asuhan gizi sudah digunakan.')

    await wrapper.find('form').trigger('submit.prevent')
    await flushPromises()

    expect(wrapper.text()).toContain('Gagal menghubungi server.')
  })
})
