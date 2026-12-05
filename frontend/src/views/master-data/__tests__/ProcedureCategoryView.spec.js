import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import ProcedureCategoryView from '../ProcedureCategoryView.vue';
import { procedureCategoryService } from '@/services/procedureCategory';

vi.mock('@/services/procedureCategory', () => ({
  procedureCategoryService: {
    getProcedureCategories: vi.fn(),
    getProcedureCategory: vi.fn(),
    createProcedureCategory: vi.fn(),
    updateProcedureCategory: vi.fn(),
    updateProcedureCategoryStatus: vi.fn(),
    archiveProcedureCategory: vi.fn()
  }
}));

const sampleA = {
  id: 1,
  code: 'KGA',
  name: 'Tindakan Poliklinik',
  description: 'KGA Desc',
  is_active: true
};

const sampleB = {
  id: 2,
  code: 'IPM',
  name: 'Tindakan Keperawatan',
  description: 'IPM Desc',
  is_active: false
};

describe('ProcedureCategoryView.vue', () => {
  beforeEach(() => {
    vi.clearAllMocks();

    procedureCategoryService.getProcedureCategories.mockResolvedValue({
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
    procedureCategoryService.getProcedureCategory.mockResolvedValue({
      data: { data: sampleA }
    });
  });

  const mountView = () => mount(ProcedureCategoryView, {
    global: {
      stubs: {
        Teleport: true
      }
    }
  });

  it('memuat daftar kategori tindakan dengan filter status dan reset filter', async () => {
    const wrapper = mountView();

    expect(wrapper.find('.page-title').text()).toBe('Kategori Tindakan');
    await flushPromises();

    expect(procedureCategoryService.getProcedureCategories).toHaveBeenCalledWith({
      page: 1,
      per_page: 15,
      sort: 'name',
      direction: 'asc'
    });

    const rows = wrapper.findAll('tbody tr');
    expect(rows.length).toBe(2);
    expect(rows[0].text()).toContain('KGA');
    expect(rows[0].text()).toContain('Tindakan Poliklinik');
    expect(rows[1].text()).toContain('IPM');

    await wrapper.find('[aria-label="Filter status"]').setValue('false');
    await flushPromises();
    expect(procedureCategoryService.getProcedureCategories).toHaveBeenLastCalledWith(
      expect.objectContaining({ is_active: 'false', page: 1 })
    );

    const resetBtn = wrapper.findAll('button').find((b) => b.text().includes('Atur Ulang Filter'));
    expect(resetBtn).toBeTruthy();
    await resetBtn.trigger('click');
    await flushPromises();
    expect(procedureCategoryService.getProcedureCategories).toHaveBeenLastCalledWith({
      page: 1,
      per_page: 15,
      sort: 'name',
      direction: 'asc'
    });
  });

  it('membuka dan menutup modal tambah kategori tindakan serta mengirim payload', async () => {
    procedureCategoryService.createProcedureCategory.mockResolvedValue({ data: { data: sampleA } });
    const wrapper = mountView();
    await flushPromises();

    expect(wrapper.find('.modal-content').exists()).toBe(false);

    await wrapper.find('.btn-primary').trigger('click');
    expect(wrapper.find('.modal-content').exists()).toBe(true);
    expect(wrapper.find('.modal-header h3').text()).toBe('Tambah Kategori Tindakan');

    await wrapper.find('#code').setValue('PRO');
    await wrapper.find('#name').setValue('Tindakan Bedah');
    await wrapper.find('#description').setValue('Pelayanan bedah');
    await wrapper.find('form').trigger('submit.prevent');
    await flushPromises();

    expect(procedureCategoryService.createProcedureCategory).toHaveBeenCalledWith({
      code: 'PRO',
      name: 'Tindakan Bedah',
      description: 'Pelayanan bedah'
    });
    expect(wrapper.find('.modal-content').exists()).toBe(false);
  });

  it('membuka dialog arsip dan memanggil endpoint delete saat dikonfirmasi', async () => {
    procedureCategoryService.archiveProcedureCategory.mockResolvedValue({});
    const wrapper = mountView();
    await flushPromises();

    const deleteBtns = wrapper.findAll('button[title="Hapus"]');
    await deleteBtns[0].trigger('click');

    expect(wrapper.find('.modal-header h3').text()).toBe('Hapus Kategori Tindakan?');
    await wrapper.find('.btn-danger').trigger('click');
    await flushPromises();

    expect(procedureCategoryService.archiveProcedureCategory).toHaveBeenCalledWith(1);
  });

  it('mengubah status aktif/nonaktif lewat status pill', async () => {
    procedureCategoryService.updateProcedureCategoryStatus.mockResolvedValue({
      data: { data: { ...sampleA, is_active: false } }
    });

    const wrapper = mountView();
    await flushPromises();

    const statusBtns = wrapper.findAll('.status-pill');
    await statusBtns[0].trigger('click');
    await flushPromises();

    expect(procedureCategoryService.updateProcedureCategoryStatus).toHaveBeenCalledWith(1, false);
    expect(procedureCategoryService.getProcedureCategories).toHaveBeenCalledTimes(2);
  });
});
