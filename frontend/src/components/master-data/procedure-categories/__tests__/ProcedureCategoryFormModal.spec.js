import { describe, it, expect, beforeEach } from 'vitest';
import { mount } from '@vue/test-utils';
import ProcedureCategoryFormModal from '../ProcedureCategoryFormModal.vue';

describe('ProcedureCategoryFormModal.vue', () => {
  beforeEach(() => {
    // No external service calls inside modal component
  });

  it('renders correctly with default title for new category', () => {
    const wrapper = mount(ProcedureCategoryFormModal, {
      props: {
        isOpen: true,
        category: null
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    });

    expect(wrapper.find('.modal-header h3').text()).toBe('Tambah Kategori Tindakan');
    expect(wrapper.find('#code').element.value).toBe('');
    expect(wrapper.find('#name').element.value).toBe('');
    expect(wrapper.find('#description').element.value).toBe('');
  });

  it('renders correctly with initial values when editing category', async () => {
    const wrapper = mount(ProcedureCategoryFormModal, {
      props: {
        isOpen: true,
        category: {
          id: 1,
          code: 'KGA',
          name: 'Tindakan Poliklinik',
          description: 'Testing',
          is_active: true
        }
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    });

    await wrapper.vm.$nextTick();

    expect(wrapper.find('.modal-header h3').text()).toBe('Edit Kategori Tindakan');
    expect(wrapper.find('#code').element.value).toBe('KGA');
    expect(wrapper.find('#name').element.value).toBe('Tindakan Poliklinik');
    expect(wrapper.find('#description').element.value).toBe('Testing');
  });

  it('transforms and trims inputs before emitting submit payload', async () => {
    const wrapper = mount(ProcedureCategoryFormModal, {
      props: {
        isOpen: true,
        category: null
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    });

    await wrapper.find('#code').setValue('  KGA ');
    await wrapper.find('#name').setValue('   Tindakan Gigi   ');
    await wrapper.find('#description').setValue('   ');

    await wrapper.find('form').trigger('submit.prevent');

    expect(wrapper.emitted('submit')).toEqual([
      [
        {
          code: 'KGA',
          name: 'Tindakan Gigi',
          description: null
        }
      ]
    ]);
  });

  it('maps validation errors to form fields', () => {
    const wrapper = mount(ProcedureCategoryFormModal, {
      props: {
        isOpen: true,
        category: null,
        errors: {
          code: ['Kode kategori tindakan maksimal 3 karakter.'],
          name: ['Nama kategori tindakan wajib diisi.']
        }
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    });

    const feedbacks = wrapper.findAll('.invalid-feedback').map((node) => node.text());
    expect(feedbacks).toEqual([
      'Kode kategori tindakan maksimal 3 karakter.',
      'Nama kategori tindakan wajib diisi.'
    ]);
    expect(wrapper.find('#code').classes()).toContain('is-invalid');
    expect(wrapper.find('#name').classes()).toContain('is-invalid');
  });
});
