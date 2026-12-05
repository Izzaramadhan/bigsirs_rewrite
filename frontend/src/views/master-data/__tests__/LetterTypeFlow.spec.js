import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import axios from '@/utils/axios';
import LetterTypeView from '../LetterTypeView.vue';

vi.mock('@/utils/axios', () => ({
  default: { get: vi.fn(), post: vi.fn(), put: vi.fn(), delete: vi.fn() },
}));

const route = '/master-data/letter-types';
const letterType = {
  id: 1,
  name: 'Surat Sehat',
  description: 'Keterangan sehat',
  legacy_resource: 'surat_sehat.php',
  is_active: true,
};

function paged(rows, page = 1, lastPage = 1) {
  return {
    data: {
      data: rows,
      meta: { current_page: page, last_page: lastPage, per_page: 10, total: rows.length, from: 1, to: rows.length },
    },
  };
}

describe('Surat-Surat (integrasi composable + service + modal)', () => {
  let wrapper;

  function button(label) {
    return wrapper.findAll('button').find((item) => item.text().trim() === label);
  }

  beforeEach(async () => {
    vi.resetAllMocks();
    axios.get.mockResolvedValue(paged([letterType]));
    wrapper = mount(LetterTypeView, { global: { stubs: { Teleport: true } } });
    await flushPromises();
  });

  afterEach(() => wrapper.unmount());

  it('memuat daftar surat, mencari, dan mereset filter', async () => {
    expect(axios.get).toHaveBeenCalledWith(route, { params: { page: 1, per_page: 10, search: undefined } });
    expect(wrapper.get('tbody').text()).toContain('Surat Sehat');
    expect(wrapper.get('tbody').text()).toContain('surat_sehat.php');

    axios.get.mockResolvedValueOnce(paged([]));
    await wrapper.get('input[placeholder="Cari nama, deskripsi, atau resource..."]').setValue('Narkoba');
    await new Promise((resolve) => setTimeout(resolve, 350));
    await flushPromises();

    expect(axios.get).toHaveBeenLastCalledWith(route, { params: { page: 1, per_page: 10, search: 'Narkoba' } });
    expect(wrapper.text()).toContain('Pencarian Tidak Ditemukan');

    axios.get.mockResolvedValueOnce(paged([letterType]));
    await button('Atur Ulang Filter').trigger('click');
    await flushPromises();
    expect(axios.get).toHaveBeenLastCalledWith(route, { params: { page: 1, per_page: 10, search: undefined } });
    expect(wrapper.get('tbody').text()).toContain('Surat Sehat');
  });

  it('menampilkan error API saat muat daftar dan dapat mencoba ulang', async () => {
    axios.get.mockRejectedValueOnce({ response: { data: { message: 'Koneksi ke server gagal.' } } });
    const failedWrapper = mount(LetterTypeView, { global: { stubs: { Teleport: true } } });
    await flushPromises();
    expect(failedWrapper.text()).toContain('Koneksi ke server gagal.');

    axios.get.mockResolvedValueOnce(paged([letterType]));
    await failedWrapper.findAll('button').find((item) => item.text().includes('Coba Lagi')).trigger('click');
    await flushPromises();
    expect(failedWrapper.get('tbody').text()).toContain('Surat Sehat');
    failedWrapper.unmount();
  });

  it('menampilkan validasi 422 per field saat tambah dan mempertahankan nilai awal saat edit', async () => {
    axios.post.mockRejectedValueOnce({
      response: { status: 422, data: { errors: { name: ['Nama surat sudah digunakan.'] } } },
    });
    axios.post.mockResolvedValueOnce({
      data: { data: { id: 2, name: 'Surat Sakit', description: null, legacy_resource: 'surat_sakit.php' } },
    });
    axios.put.mockResolvedValueOnce({ data: { data: letterType } });

    await button('Tambah Surat').trigger('click');
    await wrapper.get('#name').setValue('  Surat Sehat  ');
    await wrapper.get('form').trigger('submit');
    await flushPromises();
    expect(wrapper.text()).toContain('Nama surat sudah digunakan.');

    await wrapper.get('#name').setValue('  Surat Sakit  ');
    await wrapper.get('#legacy_resource').setValue('surat_sakit.php');
    await wrapper.get('form').trigger('submit');
    await flushPromises();
    expect(axios.post).toHaveBeenLastCalledWith(route, {
      name: 'Surat Sakit',
      description: null,
      legacy_resource: 'surat_sakit.php',
    });

    await wrapper.get('button[aria-label="Edit"]').trigger('click');
    expect(wrapper.get('#name').element.value).toBe('Surat Sehat');
    expect(wrapper.get('#description').element.value).toBe('Keterangan sehat');
    expect(wrapper.get('#legacy_resource').element.value).toBe('surat_sehat.php');
    await wrapper.get('#name').setValue('Surat Keterangan Sehat');
    await wrapper.get('form').trigger('submit');
    await flushPromises();
    expect(axios.put).toHaveBeenCalledWith(route + '/1', {
      name: 'Surat Keterangan Sehat',
      description: 'Keterangan sehat',
      legacy_resource: 'surat_sehat.php',
    });
  });

  it('menampilkan penolakan arsip tanpa menghapus tabel lalu mengarsipkan saat berhasil', async () => {
    axios.delete.mockRejectedValueOnce({
      response: { status: 422, data: { message: 'Surat masih digunakan.' } },
    });
    axios.delete.mockResolvedValueOnce({});

    await wrapper.get('button[aria-label="Hapus"]').trigger('click');
    await button('Ya, Arsipkan').trigger('click');
    await flushPromises();
    expect(wrapper.text()).toContain('Surat masih digunakan.');
    expect(wrapper.get('tbody').text()).toContain('Surat Sehat');

    await wrapper.get('button[aria-label="Hapus"]').trigger('click');
    axios.get.mockResolvedValueOnce(paged([]));
    await button('Ya, Arsipkan').trigger('click');
    await flushPromises();
    expect(axios.delete).toHaveBeenLastCalledWith(route + '/1');
    expect(wrapper.text()).toContain('Data tidak ditemukan');
  });
});
