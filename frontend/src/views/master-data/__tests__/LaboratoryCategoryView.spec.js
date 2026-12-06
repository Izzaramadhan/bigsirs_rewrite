import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import LaboratoryCategoryView from '../LaboratoryCategoryView.vue';
import { laboratoryCategoriesService } from '@/services/master-data/laboratoryCategories.service';

vi.mock('@/services/master-data/laboratoryCategories.service', () => ({
  laboratoryCategoriesService: {
    getLaboratoryCategories: vi.fn(),
    getLaboratoryCategory: vi.fn(),
    createLaboratoryCategory: vi.fn(),
    updateLaboratoryCategory: vi.fn(),
    deleteLaboratoryCategory: vi.fn()
  }
}));

const createDeferred = () => {
  let resolve;
  let reject;
  const promise = new Promise((res, rej) => {
    resolve = res;
    reject = rej;
  });
  return { promise, resolve, reject };
};

const listResponse = {
  data: [
    {
      id: 1,
      name: 'Hematologi Rutin',
      description: 'Pemeriksaan darah lengkap',
      type: 'lab klinik',
      is_active: true,
      loinc_code: '58410-2',
      loinc_url: 'https://loinc.org/58410-2/',
      snomed_code: '26604007',
      snomed_url: 'https://snomed.info/id/26604007'
    },
    {
      id: 2,
      name: 'Diagnostik Gigi',
      description: null,
      type: 'lab gigi',
      is_active: false,
      loinc_code: null,
      loinc_url: null,
      snomed_code: null,
      snomed_url: null
    }
  ],
  meta: {
    current_page: 1,
    last_page: 1,
    per_page: 15,
    total: 2,
    from: 1,
    to: 2
  }
};

describe('LaboratoryCategoryView.vue', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    laboratoryCategoriesService.getLaboratoryCategories.mockResolvedValue(listResponse);
  });

  const mountView = () => mount(LaboratoryCategoryView, {
    global: {
      stubs: {
        Teleport: true
      }
    }
  });

  it('memuat daftar kategori lab dan mendukung filter tipe serta status serta mengabaikan respons lama', async () => {
    const firstList = createDeferred();
    const filteredList = createDeferred();

    laboratoryCategoriesService.getLaboratoryCategories
      .mockReturnValueOnce(firstList.promise)
      .mockReturnValueOnce(filteredList.promise);

    const wrapper = mountView();
    await wrapper.find('select[aria-label="Filter tipe lab"]').setValue('lab gigi');

    // Respons kedua datang lebih dulu
    filteredList.resolve({
      data: [listResponse.data[1]],
      meta: { current_page: 1, last_page: 1, per_page: 15, total: 1, from: 1, to: 1 }
    });
    await flushPromises();

    // Respons pertama terlambat tidak boleh menimpa hasil terbaru
    firstList.resolve(listResponse);
    await flushPromises();

    expect(wrapper.text()).toContain('Diagnostik Gigi');
    expect(wrapper.text()).not.toContain('Hematologi Rutin');
    expect(laboratoryCategoriesService.getLaboratoryCategories).toHaveBeenLastCalledWith(
      expect.objectContaining({ type: 'lab gigi', sort: 'name', direction: 'asc' })
    );
  });

  it('menambah kategori lab dan menampilkan error validasi 422 per field', async () => {
    laboratoryCategoriesService.createLaboratoryCategory
      .mockRejectedValueOnce({
        response: {
          status: 422,
          data: {
            message: 'Data tidak valid.',
            errors: { name: ['Nama kategori lab sudah digunakan.'] }
          }
        }
      })
      .mockResolvedValueOnce({ data: { id: 3, name: 'Urinalisa' } });

    const wrapper = mountView();
    await flushPromises();

    await wrapper.find('.header-actions .btn-primary').trigger('click');
    await wrapper.find('input#name').setValue('Hematologi Rutin');
    await wrapper.find('form').trigger('submit.prevent');
    await flushPromises();

    expect(wrapper.text()).toContain('Nama kategori lab sudah digunakan.');
    expect(wrapper.find('input#name').classes()).toContain('is-invalid');

    await wrapper.find('input#name').setValue('Urinalisa');
    await wrapper.find('form').trigger('submit.prevent');
    await flushPromises();

    expect(laboratoryCategoriesService.createLaboratoryCategory).toHaveBeenLastCalledWith(
      expect.objectContaining({ name: 'Urinalisa', is_active: true })
    );
    expect(wrapper.text()).toContain('Kategori lab berhasil ditambahkan.');
  });

  it('mengambil detail saat edit dan mengunci penyimpanan bila permintaan detail gagal', async () => {
    laboratoryCategoriesService.getLaboratoryCategory
      .mockResolvedValueOnce({ data: listResponse.data[0] })
      .mockRejectedValueOnce({
        response: { status: 500, data: { message: 'Server gagal memuat detail.' } }
      });

    const wrapper = mountView();
    await flushPromises();

    // Buka edit record 1 (sukses)
    const editButtons = wrapper.findAll('.btn-action.edit');
    await editButtons[0].trigger('click');
    await flushPromises();

    expect(wrapper.find('input#name').element.value).toBe('Hematologi Rutin');
    await wrapper.find('.btn-cancel').trigger('click');

    // Buka edit record 2 (gagal) -> form tetap kosong dan tombol Simpan terkunci
    await editButtons[1].trigger('click');
    await flushPromises();

    expect(wrapper.find('input#name').element.value).toBe('');
    expect(wrapper.text()).toContain('Server gagal memuat detail.');
    await wrapper.find('form').trigger('submit.prevent');
    expect(laboratoryCategoriesService.updateLaboratoryCategory).not.toHaveBeenCalled();
  });

  it('mengarsipkan kategori lab dan menampilkan pesan 422 jika masih dipakai referensi', async () => {
    laboratoryCategoriesService.deleteLaboratoryCategory
      .mockRejectedValueOnce({
        response: {
          status: 422,
          data: { message: 'Kategori lab masih digunakan oleh grup atau master lab.' }
        }
      })
      .mockResolvedValueOnce(undefined);

    const wrapper = mountView();
    await flushPromises();

    const deleteButtons = wrapper.findAll('.btn-action.delete');
    await deleteButtons[0].trigger('click');
    await wrapper.find('.modal-footer .btn-danger').trigger('click');
    await flushPromises();

    expect(wrapper.text()).toContain('Kategori lab masih digunakan oleh grup atau master lab.');

    await deleteButtons[1].trigger('click');
    await wrapper.find('.modal-footer .btn-danger').trigger('click');
    await flushPromises();

    expect(laboratoryCategoriesService.deleteLaboratoryCategory).toHaveBeenCalledWith(2);
    expect(wrapper.text()).toContain('Kategori lab berhasil diarsipkan.');
  });

  it('menampilkan state error saat daftar gagal dimuat dan empty state saat hasil filter kosong', async () => {
    laboratoryCategoriesService.getLaboratoryCategories.mockRejectedValueOnce({
      response: { data: { message: 'Akses ditolak.' } }
    });

    const wrapper = mountView();
    await flushPromises();

    expect(wrapper.text()).toContain('Akses ditolak.');

    laboratoryCategoriesService.getLaboratoryCategories.mockResolvedValueOnce({
      data: [],
      meta: { current_page: 1, last_page: 1, per_page: 15, total: 0 }
    });

    await wrapper.find('.error-retry-btn, button').trigger('click');
    await flushPromises();

    // Retry jika ada atau klik filter status
    await wrapper.find('select[aria-label="Filter status aktif"]').setValue('true');
    await flushPromises();

    expect(wrapper.text()).toContain('Atur Ulang Filter');
  });
});
