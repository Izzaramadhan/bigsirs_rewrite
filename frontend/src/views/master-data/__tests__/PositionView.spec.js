import { mount, flushPromises } from '@vue/test-utils';
import { describe, it, expect, vi, beforeEach } from 'vitest';
import PositionView from '../PositionView.vue';
import { positionsService } from '@/services/master-data/positions.service';

vi.mock('@/services/master-data/positions.service', () => ({
  positionsService: {
    getPositions: vi.fn(),
    getPosition: vi.fn(),
    createPosition: vi.fn(),
    updatePosition: vi.fn(),
    updateStatus: vi.fn(),
    deletePosition: vi.fn()
  }
}));

const samplePositionA = {
  id: 1,
  code: 'JBT-PRW',
  name: 'Perawat',
  description: 'Tenaga keperawatan',
  is_active: true
};

const samplePositionB = {
  id: 2,
  code: 'JBT-APT',
  name: 'Apoteker',
  description: 'Tenaga kefarmasian',
  is_active: false
};

describe('PositionView.vue', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    positionsService.getPositions.mockResolvedValue({
      data: [samplePositionA, samplePositionB],
      meta: { current_page: 1, last_page: 2, per_page: 15, total: 20 }
    });
    positionsService.getPosition.mockResolvedValue({ data: samplePositionA });
  });

  const mountView = () => mount(PositionView, {
    global: {
      stubs: { Teleport: true }
    }
  });

  it('memuat daftar jabatan dengan kontrak sort/filter standar dan mendukung filter status serta reset', async () => {
    const wrapper = mountView();
    await flushPromises();

    expect(positionsService.getPositions).toHaveBeenCalledWith({
      page: 1,
      per_page: 15,
      sort: 'name',
      direction: 'asc'
    });
    expect(wrapper.text()).toContain('JBT-PRW');
    expect(wrapper.text()).toContain('Perawat');
    expect(wrapper.text()).toContain('Tenaga keperawatan');

    await wrapper.find('[aria-label="Filter status"]').setValue('false');
    await flushPromises();
    expect(positionsService.getPositions).toHaveBeenLastCalledWith(
      expect.objectContaining({ is_active: 'false', page: 1 })
    );

    const resetBtn = wrapper.findAll('button').find((b) => b.text().includes('Atur Ulang Filter'));
    expect(resetBtn).toBeTruthy();
    await resetBtn.trigger('click');
    await flushPromises();
    expect(positionsService.getPositions).toHaveBeenLastCalledWith({
      page: 1,
      per_page: 15,
      sort: 'name',
      direction: 'asc'
    });
  });

  it('menambah jabatan, menampilkan validasi 422 per field, dan mengabaikan respons edit lama saat berpindah baris', async () => {
    positionsService.createPosition.mockRejectedValueOnce({
      response: {
        status: 422,
        data: {
          errors: {
            code: ['Kode jabatan sudah digunakan.'],
            name: ['Nama jabatan sudah digunakan.']
          }
        }
      }
    });

    const wrapper = mountView();
    await flushPromises();

    await wrapper.findAll('button').find((b) => b.text().includes('Tambah Jabatan')).trigger('click');
    await flushPromises();

    await wrapper.find('#code').setValue('JBT-PRW');
    await wrapper.find('#name').setValue('Perawat');
    await wrapper.find('form').trigger('submit.prevent');
    await flushPromises();

    expect(wrapper.text()).toContain('Kode jabatan sudah digunakan.');
    expect(wrapper.text()).toContain('Nama jabatan sudah digunakan.');

    // Tutup form lalu uji race condition klik edit A -> edit B
    await wrapper.find('.btn-close').trigger('click');
    await flushPromises();

    const deferred = () => {
      let resolve;
      const promise = new Promise((res) => {
        resolve = res;
      });
      return { promise, resolve };
    };
    const reqA = deferred();
    const reqB = deferred();
    positionsService.getPosition
      .mockReturnValueOnce(reqA.promise)
      .mockReturnValueOnce(reqB.promise);

    const editButtons = wrapper.findAll('button[title="Edit"]');
    await editButtons[0].trigger('click');
    await editButtons[1].trigger('click');

    reqB.resolve({ data: samplePositionB });
    await flushPromises();
    expect(wrapper.find('#name').element.value).toBe('Apoteker');

    reqA.resolve({ data: samplePositionA });
    await flushPromises();
    expect(wrapper.find('#name').element.value).toBe('Apoteker');
  });

  it('mendukung toggle status, paginasi, dan menampilkan pesan error saat arsip ditolak', async () => {
    positionsService.updateStatus.mockResolvedValueOnce({ data: { ...samplePositionA, is_active: false } });
    positionsService.deletePosition.mockRejectedValueOnce({
      response: {
        status: 422,
        data: {
          message: 'Jabatan masih digunakan oleh data pegawai. Gunakan fitur nonaktifkan status.'
        }
      }
    });

    const wrapper = mountView();
    await flushPromises();

    const page2Btn = wrapper.findAll('button').find((b) => b.text().trim() === '2');
    await page2Btn.trigger('click');
    await flushPromises();
    expect(positionsService.getPositions).toHaveBeenLastCalledWith(expect.objectContaining({ page: 2 }));

    await wrapper.find('button.status-pill').trigger('click');
    await flushPromises();
    expect(positionsService.updateStatus).toHaveBeenCalledWith(1, false);

    await wrapper.find('button[title="Hapus"]').trigger('click');
    await flushPromises();
    await wrapper.vm.handleDeleteConfirm();
    await flushPromises();
    expect(wrapper.text()).toContain('Jabatan masih digunakan oleh data pegawai.');
  });
});
