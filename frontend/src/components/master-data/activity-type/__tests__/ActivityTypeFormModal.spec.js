import { describe, it, expect, vi, beforeEach } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import ActivityTypeFormModal from '../ActivityTypeFormModal.vue'
import { useActivityTypes } from '@/composables/useActivityTypes'

vi.mock('@/composables/useActivityTypes', () => ({
  useActivityTypes: vi.fn()
}))

describe('ActivityTypeFormModal', () => {
  const mockLookup = vi.fn().mockResolvedValue([])

  beforeEach(() => {
    vi.clearAllMocks()
    mockLookup.mockResolvedValue([
      { id: 1, name: 'Radiologi' },
      { id: 2, name: '-- Radiodiagnostik' }
    ])
    useActivityTypes.mockReturnValue({
      lookupActivityTypes: mockLookup
    })
  })

  it('renders correctly for add new and loads parent options', async () => {
    const wrapper = mount(ActivityTypeFormModal, {
      props: {
        isOpen: true,
        activityType: null
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    })
    await flushPromises()

    expect(wrapper.find('.modal-title').text()).toBe('Tambah Jenis Kegiatan')
    expect(mockLookup).toHaveBeenCalledWith(null)
    expect(wrapper.find('#parent_id').text()).toContain('-- Radiodiagnostik')
  })

  it('renders correctly for edit and preserves parent_id', async () => {
    const wrapper = mount(ActivityTypeFormModal, {
      props: {
        isOpen: false,
        activityType: {
          id: 5,
          name: 'C.T. Scan',
          parent_id: 2
        }
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    })

    await wrapper.setProps({ isOpen: true })
    await flushPromises()

    expect(wrapper.find('.modal-title').text()).toBe('Edit Jenis Kegiatan')
    expect(mockLookup).toHaveBeenCalledWith(5)
    expect(wrapper.find('input#name').element.value).toBe('C.T. Scan')
    expect(wrapper.find('select#parent_id').element.value).toBe('2')
  })

  it('validates empty and overly long name before emitting submit', async () => {
    const wrapper = mount(ActivityTypeFormModal, {
      props: {
        isOpen: true,
        activityType: null
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    })
    await flushPromises()

    await wrapper.find('form').trigger('submit.prevent')
    expect(wrapper.text()).toContain('Nama Jenis Kegiatan wajib diisi')
    expect(wrapper.emitted('submit')).toBeFalsy()

    await wrapper.find('input#name').setValue('A'.repeat(101))
    await wrapper.find('form').trigger('submit.prevent')
    expect(wrapper.text()).toContain('Nama Jenis Kegiatan maksimal 100 karakter')
    expect(wrapper.emitted('submit')).toBeFalsy()
  })

  it('emits sanitized submit payload and displays server errors', async () => {
    const wrapper = mount(ActivityTypeFormModal, {
      props: {
        isOpen: true,
        activityType: null,
        errors: {
          name: ['Nama jenis kegiatan sudah digunakan pada induk yang sama.']
        }
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    })
    await flushPromises()

    expect(wrapper.text()).toContain('Nama jenis kegiatan sudah digunakan pada induk yang sama.')

    await wrapper.find('input#name').setValue('  Lain-lain  ')
    await wrapper.find('select#parent_id').setValue(2)
    await wrapper.find('form').trigger('submit.prevent')

    expect(wrapper.emitted('submit')?.[0]?.[0]).toEqual({
      name: 'Lain-lain',
      parent_id: 2
    })
  })
})
