import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import TariffTypeView from '../TariffTypeView.vue';
import tariffTypeService from '@/services/tariffType';
import lookupService from '@/services/lookup.service';

vi.mock('@/services/tariffType', () => ({
  default: {
    getTariffTypes: vi.fn(),
    getTariffType: vi.fn(),
    createTariffType: vi.fn(),
    updateTariffType: vi.fn(),
    updateTariffTypeStatus: vi.fn(),
    deleteTariffType: vi.fn()
  }
}));

vi.mock('@/services/lookup.service', () => ({
  default: {
    getTariffComponentsPage: vi.fn()
  }
}));

const sampleA = {
  id: 1,
  code: 'UMU',
  name: 'Tarif Umum',
  description: 'Pelayanan umum',
  is_active: true,
  components: [
    { id: 10, tariff_component_id: 1, percentage: 60, component: { id: 1, name: 'Jasa Medis' } },
    { id: 11, tariff_component_id: 2, percentage: 40, component: { id: 2, name: 'Sarana Prasarana' } }
  ]
};

const sampleB = {
  id: 2,
  code: 'JKN',
  name: 'Tarif BPJS',
  description: 'Peserta JKN',
  is_active: false,
  components: []
};

describe('TariffTypeView.vue', () => {
  beforeEach(() => {
    vi.useFakeTimers();
    vi.clearAllMocks();

    tariffTypeService.getTariffTypes.mockResolvedValue({
      data: {
        data: [sampleA, sampleB],
        meta: { current_page: 1, last_page: 2, per_page: 15, total: 20 }
      }
    });
    tariffTypeService.getTariffType.mockResolvedValue({ data: { data: sampleA } });
    lookupService.getTariffComponentsPage.mockResolvedValue({
      data: [{ id: 1, code: 'JMD', name: 'Jasa Medis', is_active: true }],
      meta: { current_page: 1, last_page: 1, per_page: 20, total: 1 }
    });
  });

  const mountView = () => mount(TariffTypeView, {
    global: { stubs: { Teleport: true } }
  });

  it('memuat daftar jenis tarif beserta komponen pembentuk, filter status, dan reset filter', async () => {
    const wrapper = mountView();
    expect(wrapper.find('.page-title').text()).toBe('Jenis Tarif');

    await flushPromises();

    expect(tariffTypeService.getTariffTypes).toHaveBeenCalledWith({
      page: 1,
      per_page: 15,
      sort: 'name',
      direction: 'asc'
    });
    expect(wrapper.text()).toContain('UMU');
    expect(wrapper.text()).toContain('Tarif Umum');
    expect(wrapper.text()).toContain('Jasa Medis');
    expect(wrapper.text()).toContain('100%');

    await wrapper.find('[aria-label="Filter status"]').setValue('false');
    await flushPromises();
    expect(tariffTypeService.getTariffTypes).toHaveBeenLastCalledWith(
      expect.objectContaining({ is_active: 'false', page: 1 })
    );

    const resetBtn = wrapper.findAll('button').find((b) => b.text().includes('Atur Ulang Filter'));
    expect(resetBtn).toBeTruthy();
    await resetBtn.trigger('click');
    await flushPromises();
    expect(tariffTypeService.getTariffTypes).toHaveBeenLastCalledWith({
      page: 1,
      per_page: 15,
      sort: 'name',
      direction: 'asc'
    });
  });

  it('menambah, mengubah status, dan mengarsipkan jenis tarif melalui alur normal', async () => {
    tariffTypeService.createTariffType.mockResolvedValue({ data: { data: sampleA } });
    tariffTypeService.updateTariffTypeStatus.mockResolvedValue({
      data: { data: { ...sampleA, is_active: false } }
    });
    tariffTypeService.deleteTariffType.mockResolvedValue({});

    const wrapper = mountView();
    await flushPromises();

    await wrapper.find('.btn-primary').trigger('click');
    expect(wrapper.find('.modal-header h3').text()).toBe('Tambah Jenis Tarif');

    await wrapper.find('#name').setValue('Tarif VIP');
    await wrapper.find('#code').setValue('vip');

    const compSearch = wrapper.find('input[placeholder="Ketik nama komponen tarif..."]');
    await compSearch.setValue('Jasa');
    vi.advanceTimersByTime(300);
    await flushPromises();

    await wrapper.find('.dropdown-item').trigger('mousedown');
    await wrapper.find('.percentage-input input').setValue('100');
    await wrapper.find('form').trigger('submit.prevent');
    await flushPromises();

    expect(tariffTypeService.createTariffType).toHaveBeenCalledWith({
      name: 'Tarif VIP',
      code: 'VIP',
      description: null,
      components: [{ tariff_component_id: 1, percentage: 100 }]
    });

    await wrapper.findAll('.status-pill')[0].trigger('click');
    await flushPromises();
    expect(tariffTypeService.updateTariffTypeStatus).toHaveBeenCalledWith(1, false);

    await wrapper.findAll('button[title="Hapus"]')[0].trigger('click');
    expect(wrapper.find('.modal-header h3').text()).toBe('Hapus Jenis Tarif?');
    await wrapper.find('.btn-danger').trigger('click');
    await flushPromises();
    expect(tariffTypeService.deleteTariffType).toHaveBeenCalledWith(1);
  });
});
