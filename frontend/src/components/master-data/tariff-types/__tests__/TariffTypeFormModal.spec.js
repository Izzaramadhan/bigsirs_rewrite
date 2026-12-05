import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import TariffTypeFormModal from '../TariffTypeFormModal.vue';
import lookupService from '@/services/lookup.service';

vi.mock('@/services/lookup.service', () => ({
  default: {
    getTariffComponentsPage: vi.fn()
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

  it('memakai endpoint lookup komponen, membuang respons usang, dan dapat memuat halaman lookup berikutnya', async () => {
    let resolveFirst;
    const firstPromise = new Promise((resolve) => {
      resolveFirst = resolve;
    });

    lookupService.getTariffComponentsPage
      .mockReturnValueOnce(firstPromise)
      .mockResolvedValueOnce({
        data: [
          { id: 10, code: 'KMP-01', name: 'Jasa Medis', is_active: true }
        ],
        meta: { current_page: 1, last_page: 2, per_page: 20, total: 2 }
      })
      .mockResolvedValueOnce({
        data: [
          { id: 20, code: 'KMP-02', name: 'Sarana Prasarana', is_active: true }
        ],
        meta: { current_page: 2, last_page: 2, per_page: 20, total: 2 }
      });

    const wrapper = mount(TariffTypeFormModal, {
      props: {
        isOpen: true,
        editData: null
      },
      global: {
        stubs: { Teleport: true }
      }
    });

    const searchInput = wrapper.find('input[placeholder="Ketik nama komponen tarif..."]');

    // Ketikan pertama (lambat)
    await searchInput.setValue('lama');
    vi.advanceTimersByTime(300);

    // Ketikan kedua (cepat selesai)
    await searchInput.setValue('baru');
    vi.advanceTimersByTime(300);
    await flushPromises();

    // Respons lama datang terlambat -> harus diabaikan
    resolveFirst({
      data: [{ id: 99, code: 'OLD', name: 'Komponen Usang', is_active: true }],
      meta: { current_page: 1, last_page: 1, per_page: 20, total: 1 }
    });
    await flushPromises();

    expect(wrapper.text()).not.toContain('Komponen Usang');
    expect(wrapper.text()).toContain('Jasa Medis');

    // Muat halaman lookup berikutnya dan pilih komponen dari halaman 2
    const loadMoreBtn = wrapper.findAll('button').find((b) => b.text().includes('Muat lebih banyak'));
    expect(loadMoreBtn).toBeTruthy();
    await loadMoreBtn.trigger('mousedown');
    await flushPromises();

    expect(lookupService.getTariffComponentsPage).toHaveBeenLastCalledWith({
      search: 'baru',
      is_active: true,
      page: 2,
      per_page: 20
    });
    expect(wrapper.text()).toContain('Sarana Prasarana');

    const secondOption = wrapper.findAll('.dropdown-item').find((el) => el.text().includes('Sarana Prasarana'));
    await secondOption.trigger('mousedown');

    expect(wrapper.find('.components-table tbody').text()).toContain('Sarana Prasarana');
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
