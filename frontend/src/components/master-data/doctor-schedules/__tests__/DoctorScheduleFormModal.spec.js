import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import DoctorScheduleFormModal from '../DoctorScheduleFormModal.vue';
import lookupService from '@/services/lookup.service';
import axios from '@/utils/axios';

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

const mountModal = (props = {}) => mount(DoctorScheduleFormModal, {
  props: {
    isOpen: true,
    editData: null,
    loading: false,
    errors: {},
    ...props
  },
  global: {
    stubs: {
      Teleport: true
    }
  }
});

describe('DoctorScheduleFormModal.vue', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    axios.get.mockImplementation(async (path, { params } = {}) => {
      if (path === '/lookups/doctors') {
        if (params?.page === 2) {
          return {
            data: {
              data: [{ id: 102, name: 'dr. Halaman Dua, Sp.A', specialization_name: 'Anak', is_active: true }],
              meta: { current_page: 2, last_page: 2 }
            }
          };
        }
        return {
          data: {
            data: [{ id: 101, name: 'dr. Andi, Sp.PD', specialization_name: 'Penyakit Dalam', is_active: true }],
            meta: { current_page: 1, last_page: 2 }
          }
        };
      }
      if (path === '/lookups/polyclinics') {
        if (params?.page === 2) {
          return {
            data: {
              data: [{ id: 20, code: 'P-20', name: 'Poli Halaman Dua', is_active: true }],
              meta: { current_page: 2, last_page: 2 }
            }
          };
        }
        return {
          data: {
            data: [{ id: 10, code: 'P-10', name: 'Poli Penyakit Dalam', is_active: true }],
            meta: { current_page: 1, last_page: 2 }
          }
        };
      }
      return { data: { data: [] } };
    });
  });

  it('memuat dokter dan poliklinik melalui endpoint lookup termasuk opsi halaman berikutnya', async () => {
    const wrapper = mountModal();
    await flushPromises();

    expect(axios.get).toHaveBeenCalledWith('/lookups/doctors', { params: { per_page: 100, is_active: 1 } });
    expect(axios.get).toHaveBeenCalledWith('/lookups/doctors', { params: { per_page: 100, is_active: 1, page: 2 } });
    expect(axios.get).toHaveBeenCalledWith('/lookups/polyclinics', { params: { per_page: 100, is_active: 1 } });
    expect(axios.get).toHaveBeenCalledWith('/lookups/polyclinics', { params: { per_page: 100, is_active: 1, page: 2 } });
    expect(axios.get).not.toHaveBeenCalledWith('/master-data/polyclinics', expect.anything());

    expect(wrapper.vm.doctorOptions.map((o) => o.value)).toEqual([101, 102]);
    expect(wrapper.vm.polyclinicOptions.map((o) => o.value)).toEqual([10, 20]);
  });

  it('mengisi ulang data edit termasuk dokter/poliklinik nonaktif lama dan mengirim kuota kosong sebagai null', async () => {
    const wrapper = mountModal({
      editData: {
        id: 5,
        doctor_id: 999,
        doctor: { id: 999, name: 'dr. Nonaktif', specialization: 'Bedah' },
        polyclinic_id: 888,
        polyclinic: { id: 888, name: 'Poli Nonaktif' },
        day_of_week: 3,
        start_time: '08:00',
        end_time: '12:00',
        is_holiday: true,
        online_quota: ''
      }
    });

    await flushPromises();

    expect(wrapper.vm.doctorOptions.some((d) => d.value === 999 && d.label.includes('(Nonaktif)'))).toBe(true);
    expect(wrapper.vm.polyclinicOptions.some((p) => p.value === 888 && p.label.includes('(Nonaktif)'))).toBe(true);

    await wrapper.find('form').trigger('submit.prevent');
    const saved = wrapper.emitted('save')?.[0]?.[0];
    expect(saved).toEqual({
      doctor_id: 999,
      polyclinic_id: 888,
      day_of_week: 3,
      start_time: '08:00',
      end_time: '12:00',
      is_holiday: true,
      online_quota: null
    });
  });

  it('menampilkan pesan untuk pilihan wajib yang kosong tanpa mengirim jadwal', async () => {
    const wrapper = mountModal();
    await flushPromises();
    await wrapper.find('form').trigger('submit.prevent');

    expect(wrapper.emitted('save')).toBeUndefined();
    expect(wrapper.text()).toContain('Dokter wajib dipilih.');
    expect(wrapper.text()).toContain('Poliklinik wajib dipilih.');
    expect(wrapper.text()).toContain('Hari wajib dipilih.');
  });

  it('mengabaikan respons lookup lama yang datang terlambat', async () => {
    let resolveSlowDoctors;
    let callCount = 0;
    vi.spyOn(lookupService, 'getDoctors').mockImplementation(() => {
      callCount++;
      if (callCount === 1) {
        return new Promise((resolve) => {
          resolveSlowDoctors = resolve;
        });
      }
      return Promise.resolve({
        data: [{ id: 102, name: 'dr. Terbaru', specialization_name: 'Anak', is_active: true }]
      });
    });
    vi.spyOn(lookupService, 'getPolyclinics').mockResolvedValue([
      { id: 10, code: 'P-10', name: 'Poli Penyakit Dalam', is_active: true }
    ]);

    const wrapper = mountModal({ isOpen: true });
    await wrapper.setProps({ isOpen: false });
    await wrapper.setProps({ isOpen: true });
    await flushPromises();

    resolveSlowDoctors({
      data: [{ id: 101, name: 'dr. Terlambat', specialization_name: 'Lama', is_active: true }]
    });
    await flushPromises();

    expect(wrapper.vm.doctorOptions.map((o) => o.name)).toEqual(['dr. Terbaru']);
  });
});
