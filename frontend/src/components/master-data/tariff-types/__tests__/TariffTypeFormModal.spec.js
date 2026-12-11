import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import TariffTypeFormModal from '../TariffTypeFormModal.vue';
import lookupService from '@/services/lookup.service';

vi.mock('@/services/lookup.service', () => ({
  default: {
    getTariffComponents: vi.fn()
  }
}));

describe('TariffTypeFormModal.vue (Komponen lookup consumer)', () => {
  beforeEach(() => {
    vi.useFakeTimers();
    vi.clearAllMocks();
  });

  afterEach(() => {
    vi.useRealTimers();
  });

  it('memakai lookup bersama, mengabaikan respons usang, dan menambahkan opsi tarif', async () => {
    let resolveFirst;
    const firstPromise = new Promise((resolve) => {
      resolveFirst = resolve;
    });
    lookupService.getTariffComponents
      .mockReturnValueOnce(firstPromise)
      .mockResolvedValueOnce([{ id: 20, code: 'KMP-02', name: 'Sarana Prasarana' }]);

    const wrapper = mount(TariffTypeFormModal, {
      props: { isOpen: true },
      global: { stubs: { Teleport: true } }
    });

    await wrapper.find('.selected-box').trigger('click');
    await wrapper.find('input[placeholder="Ketik nama komponen tarif..."]').setValue('sarana');
    vi.advanceTimersByTime(300);
    await flushPromises();

    resolveFirst([{ id: 99, code: 'OLD', name: 'Komponen Usang' }]);
    await flushPromises();

    expect(lookupService.getTariffComponents).toHaveBeenLastCalledWith({
      search: 'sarana', is_active: true, per_page: 100
    });
    expect(wrapper.text()).not.toContain('Komponen Usang');
    const option = wrapper.findAll('.option-item').find(element => element.text().includes('Sarana Prasarana'));
    await option.trigger('click');

    expect(wrapper.find('.components-table tbody').text()).toContain('Sarana Prasarana');

    await wrapper.find('#name').setValue('Jenis Tarif Uji');
    await wrapper.find('.percentage-input input').setValue(80);
    await wrapper.find('form').trigger('submit.prevent');
    expect(wrapper.emitted('submit')).toBeUndefined();
    expect(wrapper.get('[role="alert"]').text()).toBe('Total persentase komponen harus 100%.');
  });

  it('memvalidasi batas panjang kode dan mengirim payload komponen bersih termasuk id pivot saat edit', async () => {
    const wrapper = mount(TariffTypeFormModal, {
      props: {
        isOpen: true,
        editData: {
          id: 5,
          code: 'UMU',
          name: 'Umum',
          description: 'Layanan umum',
          components: [
            { id: 91, tariff_component_id: 10, percentage: 100, component: { id: 10, name: 'Jasa Medis' } }
          ]
        }
      },
      global: {
        stubs: { Teleport: true }
      }
    });

    expect(wrapper.find('#code').attributes('maxlength')).toBe('10');
    expect(wrapper.find('#name').element.value).toBe('Umum');

    await wrapper.find('#code').setValue(' umu ');
    await wrapper.find('#name').setValue(' Umum Baru ');
    await wrapper.find('#description').setValue('   ');
    await wrapper.find('form').trigger('submit.prevent');

    expect(wrapper.emitted('submit')).toEqual([
      [
        {
          name: 'Umum Baru',
          code: 'UMU',
          description: null,
          components: [{ id: 91, tariff_component_id: 10, percentage: 100 }]
        }
      ]
    ]);
  });
});
