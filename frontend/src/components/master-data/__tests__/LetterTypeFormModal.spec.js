import { flushPromises, mount } from '@vue/test-utils';
import { describe, it, expect } from 'vitest';
import LetterTypeFormModal from '../LetterTypeFormModal.vue';

describe('LetterTypeFormModal.vue', () => {
  it('renders correctly for add new mode', async () => {
    const wrapper = mount(LetterTypeFormModal, {
      props: {
        isOpen: false,
        letterTypeData: null
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    });

    await wrapper.setProps({ isOpen: true });

    expect(wrapper.find('h3').text()).toBe('Tambah Surat');
    expect(wrapper.find('input#name').element.value).toBe('');
    expect(wrapper.find('textarea#description').element.value).toBe('');
    expect(wrapper.find('input#legacy_resource').element.value).toBe('');
  });

  it('renders correctly for edit mode', async () => {
    const letterTypeData = {
      id: 1,
      name: 'Surat Edit',
      description: 'Test Edit',
      legacy_resource: 'test.php',
      is_active: true
    };

    const wrapper = mount(LetterTypeFormModal, {
      props: {
        isOpen: false,
        letterTypeData
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    });

    await wrapper.setProps({ isOpen: true });

    expect(wrapper.find('h3').text()).toBe('Edit Surat');
    expect(wrapper.find('input#name').element.value).toBe('Surat Edit');
    expect(wrapper.find('textarea#description').element.value).toBe('Test Edit');
    expect(wrapper.find('input#legacy_resource').element.value).toBe('test.php');
  });

  it('emits close event when cancel is clicked', async () => {
    const wrapper = mount(LetterTypeFormModal, {
      props: { isOpen: true },
      global: {
        stubs: {
          Teleport: true
        }
      }
    });

    await wrapper.find('.btn-cancel').trigger('click');
    expect(wrapper.emitted()).toHaveProperty('close');
  });

  it('validates required and max length before emitting submit', async () => {
    const wrapper = mount(LetterTypeFormModal, {
      props: { isOpen: true },
      global: {
        stubs: {
          Teleport: true
        }
      }
    });

    await wrapper.find('form').trigger('submit.prevent');
    expect(wrapper.text()).toContain('Nama surat wajib diisi');
    expect(wrapper.emitted('submit')).toBeFalsy();

    await wrapper.find('input#name').setValue('A'.repeat(51));
    await wrapper.find('form').trigger('submit.prevent');
    expect(wrapper.text()).toContain('Nama surat maksimal 50 karakter');
    expect(wrapper.emitted('submit')).toBeFalsy();
  });

  it('emits normalized submit event and renders server errors', async () => {
    const wrapper = mount(LetterTypeFormModal, {
      props: {
        isOpen: true,
        errors: {
          name: ['Nama surat sudah digunakan.']
        }
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    });

    expect(wrapper.text()).toContain('Nama surat sudah digunakan.');

    await wrapper.find('input#name').setValue('  Surat Submit  ');
    await wrapper.find('textarea#description').setValue('   ');
    await wrapper.find('input#legacy_resource').setValue('  surat_submit.php  ');
    await wrapper.find('form').trigger('submit.prevent');
    await flushPromises();

    expect(wrapper.emitted()).toHaveProperty('submit');
    expect(wrapper.emitted('submit')[0][0]).toEqual({
      name: 'Surat Submit',
      description: null,
      legacy_resource: 'surat_submit.php'
    });
  });
});
