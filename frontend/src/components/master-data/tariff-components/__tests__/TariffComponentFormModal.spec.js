import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import TariffComponentFormModal from '../TariffComponentFormModal.vue';

describe('TariffComponentFormModal.vue', () => {
  it('renders correctly when open for adding', () => {
    const wrapper = mount(TariffComponentFormModal, {
      props: {
        isOpen: true,
        editData: null
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    });

    expect(wrapper.text()).toContain('Tambah Komponen Tindakan');
    expect(wrapper.find('#code').element.value).toBe('');
    expect(wrapper.find('#name').element.value).toBe('');
    expect(wrapper.find('#description').element.value).toBe('');
  });

  it('renders correctly when open for editing', () => {
    const editData = {
      id: 1,
      code: 'KMP-JMD',
      name: 'Test Component',
      description: 'Test Description',
      is_active: false
    };

    const wrapper = mount(TariffComponentFormModal, {
      props: {
        isOpen: true,
        editData
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    });

    expect(wrapper.text()).toContain('Edit Komponen Tindakan');
    expect(wrapper.find('#code').element.value).toBe('KMP-JMD');
    expect(wrapper.find('#name').element.value).toBe('Test Component');
    expect(wrapper.find('#description').element.value).toBe('Test Description');
  });

  it('emits submit event with trimmed payload and null for blank optional fields', async () => {
    const wrapper = mount(TariffComponentFormModal, {
      props: {
        isOpen: true,
        editData: null
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    });

    await wrapper.find('#code').setValue('  KMP-01  ');
    await wrapper.find('#name').setValue(' New Component ');
    await wrapper.find('#description').setValue('   ');

    await wrapper.find('form').trigger('submit.prevent');

    expect(wrapper.emitted('submit')).toEqual([
      [
        {
          code: 'KMP-01',
          name: 'New Component',
          description: null
        }
      ]
    ]);
  });

  it('maps validation errors to form fields and emits close on batal', async () => {
    const wrapper = mount(TariffComponentFormModal, {
      props: {
        isOpen: true,
        editData: null,
        errors: {
          code: ['Kode komponen maksimal 50 karakter.'],
          name: ['Nama komponen tindakan wajib diisi.']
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
      'Kode komponen maksimal 50 karakter.',
      'Nama komponen tindakan wajib diisi.'
    ]);
    expect(wrapper.find('#code').classes()).toContain('is-invalid');
    expect(wrapper.find('#name').classes()).toContain('is-invalid');

    await wrapper.findAll('button').find((b) => b.text() === 'Batal').trigger('click');
    expect(wrapper.emitted('close')).toBeTruthy();
  });
});
