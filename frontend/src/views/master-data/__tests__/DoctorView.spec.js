import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import DoctorView from '@/views/master-data/DoctorView.vue';
import DoctorFormModal from '@/components/master-data/doctors/DoctorFormModal.vue';
import doctorService from '@/services/master-data/doctors.service';
import LookupService from '@/services/lookup.service';
import axios from '@/utils/axios';

vi.mock('@/services/master-data/doctors.service', () => ({
  default: {
    getDoctors: vi.fn(),
    getDoctor: vi.fn(),
    createDoctor: vi.fn(),
    updateDoctor: vi.fn(),
    updateStatus: vi.fn(),
    deleteDoctor: vi.fn()
  }
}));

vi.mock('@/services/lookup.service', async (importOriginal) => {
  const actual = await importOriginal();
  return {
    default: actual.default
  };
});

vi.mock('@/utils/axios', () => ({
  default: {
    get: vi.fn(),
    post: vi.fn(),
    put: vi.fn(),
    patch: vi.fn(),
    delete: vi.fn()
  }
}));

const sampleDoctor = {
  id: 11,
  name: 'dr. Budi, Sp.A',
  specialization_id: 2,
  specialization: { id: 2, name: 'Anak' },
  is_active: true,
  person: {
    id: 50,
    national_id: '3320010101850001',
    name: 'dr. Budi, Sp.A',
    gender: 'L',
    province_id: '01',
    province: { id: '01', name: 'Jawa Tengah' },
    regency_id: '0101',
    regency: { id: '0101', name: 'Kabupaten Jepara' },
    district_id: '0101001',
    district: { id: '0101001', name: 'Kecamatan Kembar' },
    village_id: 201,
    village: { id: 201, name: 'Kelurahan Halaman Dua' }
  }
};

describe('DoctorView', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    doctorService.getDoctors.mockResolvedValue({
      data: [sampleDoctor],
      meta: { current_page: 1, last_page: 1, per_page: 15, total: 1 }
    });
    axios.get.mockImplementation(async (path, { params } = {}) => {
      if (path === '/lookups/specializations') {
        return { data: { data: [{ id: 2, name: 'Anak' }], meta: { current_page: 1, last_page: 1 } } };
      }
      if (path === '/lookups/provinces') {
        return { data: { data: [{ id: '01', name: 'Jawa Tengah' }] } };
      }
      if (path === '/lookups/regencies') {
        return { data: { data: [{ id: '0101', name: 'Kabupaten Jepara' }] } };
      }
      if (path === '/lookups/districts') {
        return { data: { data: [{ id: '0101001', name: 'Kecamatan Kembar' }], meta: { current_page: 1, last_page: 1 } } };
      }
      if (path === '/lookups/villages') {
        if (params?.page === 2) {
          return { data: { data: [{ id: 201, name: 'Kelurahan Halaman Dua' }], meta: { current_page: 2, last_page: 2 } } };
        }
        return { data: { data: [{ id: 101, name: 'Kelurahan Halaman Satu' }], meta: { current_page: 1, last_page: 2 } } };
      }
      return { data: { data: [] } };
    });
  });

  it('memuat daftar dokter dengan kontrak sort/filter standar dan memilih kelurahan halaman berikutnya saat edit', async () => {
    doctorService.getDoctor.mockResolvedValueOnce({ data: sampleDoctor });

    const wrapper = mount(DoctorView, {
      global: { stubs: { Teleport: true } }
    });
    await flushPromises();

    expect(doctorService.getDoctors).toHaveBeenCalledWith({
      page: 1,
      per_page: 15,
      sort: 'name',
      direction: 'asc'
    });
    expect(wrapper.text()).toContain('dr. Budi, Sp.A');
    expect(wrapper.text()).toContain('Anak');

    await wrapper.find('[aria-label="Filter spesialisasi"]').setValue('2');
    await flushPromises();
    expect(doctorService.getDoctors).toHaveBeenLastCalledWith(
      expect.objectContaining({ specialization_id: 2 })
    );

    await wrapper.find('button[title="Edit"]').trigger('click');
    await flushPromises();

    expect(axios.get).toHaveBeenCalledWith('/lookups/villages', { params: { district_id: '0101001' } });
    expect(axios.get).toHaveBeenCalledWith('/lookups/villages', { params: { district_id: '0101001', page: 2 } });
    expect(wrapper.find('#village').element.value).toBe('201');
    expect(wrapper.find('#village').text()).toContain('Kelurahan Halaman Dua');
  });

  it('mendukung toggle status dan menampilkan pesan error backend saat arsip dokter ditolak', async () => {
    doctorService.updateStatus.mockResolvedValueOnce({ data: { ...sampleDoctor, is_active: false } });
    doctorService.deleteDoctor.mockRejectedValueOnce({
      response: {
        data: {
          message: 'Dokter masih memiliki jadwal, antrian, kunjungan, atau rekam medis terkait. Gunakan fitur nonaktifkan status.'
        }
      }
    });

    const wrapper = mount(DoctorView, {
      global: { stubs: { Teleport: true } }
    });
    await flushPromises();

    await wrapper.find('button.status-pill').trigger('click');
    await flushPromises();
    expect(doctorService.updateStatus).toHaveBeenCalledWith(11, false);

    await wrapper.find('button[title="Hapus"]').trigger('click');
    await flushPromises();
    const confirmBtn = wrapper.findAll('button').find((b) => b.text().includes('Ya') || b.text().includes('Hapus'));
    expect(confirmBtn).toBeTruthy();

    await wrapper.vm.handleDeleteConfirm();
    await flushPromises();
    expect(wrapper.text()).toContain('Dokter masih memiliki jadwal, antrian, kunjungan, atau rekam medis terkait.');
  });

  it('LookupService memuat seluruh halaman opsi bertingkat saat memilih kabupaten/kecamatan/spesialisasi', async () => {
    const villages = await LookupService.getVillages({ district_id: '0101001' });
    expect(villages.map((v) => v.id)).toEqual([101, 201]);
  });

  it('mengabaikan respons edit lama ketika pengguna cepat berpindah memilih dokter lain', async () => {
    const secondDoctor = {
      ...sampleDoctor,
      id: 22,
      name: 'dr. Clara, Sp.A',
      person: {
        ...sampleDoctor.person,
        id: 51,
        name: 'dr. Clara, Sp.A'
      }
    };

    const deferred = () => {
      let resolve;
      const promise = new Promise((res) => {
        resolve = res;
      });
      return { promise, resolve };
    };

    const firstRequest = deferred();
    const secondRequest = deferred();

    doctorService.getDoctors.mockResolvedValueOnce({
      data: [sampleDoctor, secondDoctor],
      meta: { current_page: 1, last_page: 1, per_page: 15, total: 2 }
    });
    doctorService.getDoctor
      .mockReturnValueOnce(firstRequest.promise)
      .mockReturnValueOnce(secondRequest.promise);

    const wrapper = mount(DoctorView, {
      global: { stubs: { Teleport: true } }
    });
    await flushPromises();

    const editButtons = wrapper.findAll('button[title="Edit"]');
    await editButtons[0].trigger('click');
    await editButtons[1].trigger('click');

    secondRequest.resolve({ data: secondDoctor });
    await flushPromises();

    expect(wrapper.findComponent(DoctorFormModal).props('initialData')?.id).toBe(22);

    firstRequest.resolve({ data: sampleDoctor });
    await flushPromises();

    expect(wrapper.findComponent(DoctorFormModal).props('initialData')?.id).toBe(22);
    expect(wrapper.findComponent(DoctorFormModal).props('initialData')?.name).toBe('dr. Clara, Sp.A');
  });
});
