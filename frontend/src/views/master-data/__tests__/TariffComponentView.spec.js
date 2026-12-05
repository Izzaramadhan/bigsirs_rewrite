import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import TariffComponentView from '../TariffComponentView.vue';
import tariffComponentService from '@/services/tariffComponent';

vi.mock('@/services/tariffComponent', () => ({
  default: {
    getTariffComponents: vi.fn(),
    getTariffComponent: vi.fn(),
    createTariffComponent: vi.fn(),
    updateTariffComponent: vi.fn(),
    updateTariffComponentStatus: vi.fn(),
    deleteTariffComponent: vi.fn()
  }
}));

const sampleA = {
  id: 1,
  code: 'KMP-JMD',
  name: 'Jasa Medis',
  description: 'Imbalan jasa tenaga medis',
  is_active: true
};

const sampleB = {
  id: 2,
  code: 'KMP-BHP',
  name: 'Bahan Habis Pakai',
  description: 'Pemakaian BMHP',
  is_active: false
};

describe('TariffComponentView.vue', () => {
  beforeEach(() => {
    vi.clearAllMocks();

    tariffComponentService.getTariffComponents.mockResolvedValue({
      data: {
        data: [sampleA, sampleB],
        meta: {
          current_page: 1,
          last_page: 2,
          per_page: 15,
          total: 20
        }
      }
    });
    tariffComponentService.getTariffComponent.mockResolvedValue({
      data: { data: sampleA }
    });
  });

  const mountView = () => mount(TariffComponentView, {
    global: {
      stubs: { Teleport: true }
    }
  });

  it('memuat daftar komponen dengan filter status dan reset filter', async () => {
    const wrapper = mountView();
    expect(wrapper.find('.page-title').text()).toBe('Komponen Tindakan');

    await flushPromises();

    expect(tariffComponentService.getTariffComponents).toHaveBeenCalledWith({
      page: 1,
      per_page: 15,
      sort: 'name',
      direction: 'asc'
    });
    expect(wrapper.text()).toContain('KMP-JMD');
    expect(wrapper.text()).toContain('Jasa Medis');
    expect(wrapper.text()).toContain('Bahan Habis Pakai');

    await wrapper.find('[aria-label="Filter status"]').setValue('false');
    await flushPromises();
    expect(tariffComponentService.getTariffComponents).toHaveBeenLastCalledWith(
      expect.objectContaining({ is_active: 'false', page: 1 })
    );

    const resetBtn = wrapper.findAll('button').find((b) => b.text().includes('Atur Ulang Filter'));
    expect(resetBtn).toBeTruthy();
    await resetBtn.trigger('click');
    await flushPromises();
    expect(tariffComponentService.getTariffComponents).toHaveBeenLastCalledWith({
      page: 1,
      per_page: 15,
      sort: 'name',
      direction: 'asc'
    });
  });

  it('membuka modal tambah dan mengirim payload saat submit', async () => {
    tariffComponentService.createTariffComponent.mockResolvedValue({ data: { data: sampleA } });
    const wrapper = mountView();
    await flushPromises();

    await wrapper.find('.btn-primary').trigger('click');
    expect(wrapper.find('.modal-header h3').text()).toBe('Tambah Komponen Tindakan');

    await wrapper.find('#code').setValue('KMP-SRP');
    await wrapper.find('#name').setValue('Sarana Prasarana');
    await wrapper.find('#description').setValue('Fasilitas tindakan');
    await wrapper.find('form').trigger('submit.prevent');
    await flushPromises();

    expect(tariffComponentService.createTariffComponent).toHaveBeenCalledWith({
      code: 'KMP-SRP',
      name: 'Sarana Prasarana',
      description: 'Fasilitas tindakan'
    });
    expect(wrapper.find('.modal-content').exists()).toBe(false);
  });

  it('mengubah status aktif/nonaktif lewat status pill dan menghapus lewat dialog konfirmasi', async () => {
    tariffComponentService.updateTariffComponentStatus.mockResolvedValue({
      data: { data: { ...sampleA, is_active: false } }
    });
    tariffComponentService.deleteTariffComponent.mockResolvedValue({});

    const wrapper = mountView();
    await flushPromises();

    await wrapper.findAll('.status-pill')[0].trigger('click');
    await flushPromises();

    expect(tariffComponentService.updateTariffComponentStatus).toHaveBeenCalledWith(1, false);
    expect(tariffComponentService.getTariffComponents).toHaveBeenCalledTimes(2);

    await wrapper.findAll('button[title="Hapus"]')[0].trigger('click');
    expect(wrapper.find('.modal-header h3').text()).toBe('Hapus Komponen Tindakan?');
    await wrapper.find('.btn-danger').trigger('click');
    await flushPromises();

    expect(tariffComponentService.deleteTariffComponent).toHaveBeenCalledWith(1);
  });
});
