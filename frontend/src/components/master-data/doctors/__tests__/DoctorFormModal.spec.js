import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import DoctorFormModal from '@/components/master-data/doctors/DoctorFormModal.vue';
import doctorService from '@/services/master-data/doctors.service';
import LookupService from '@/services/lookup.service';

vi.mock('@/services/master-data/doctors.service', () => ({
  default: {
    createDoctor: vi.fn().mockResolvedValue({ success: true }),
    updateDoctor: vi.fn().mockResolvedValue({ success: true })
  }
}));

vi.mock('@/services/lookup.service', () => ({
  default: {
    getEducations: vi.fn().mockResolvedValue([]),
    getOccupations: vi.fn().mockResolvedValue([]),
    getProvinces: vi.fn().mockResolvedValue([]),
    getRegencies: vi.fn().mockResolvedValue([]),
    getDistricts: vi.fn().mockResolvedValue([]),
    getVillages: vi.fn().mockResolvedValue([]),
    getSpecializations: vi.fn().mockResolvedValue([])
  }
}));

const mountModal = (props = {}) => mount(DoctorFormModal, {
  props: {
    open: true,
    mode: 'create',
    ...props
  },
  global: {
    stubs: {
      Teleport: true
    }
  }
});

describe('DoctorFormModal', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    document.body.innerHTML = '';
    LookupService.getEducations.mockResolvedValue([]);
    LookupService.getOccupations.mockResolvedValue([]);
    LookupService.getProvinces.mockResolvedValue([
      { id: '01', name: 'Jawa Tengah' },
      { id: '02', name: 'DI Yogyakarta' }
    ]);
    LookupService.getRegencies.mockResolvedValue([]);
    LookupService.getDistricts.mockResolvedValue([]);
    LookupService.getVillages.mockResolvedValue([]);
    LookupService.getSpecializations.mockResolvedValue([
      { id: 1, name: 'Anak' }
    ]);
  });

  it('payload create berisi person.gender dan mempertahankan ID wilayah nol di depan', async () => {
    LookupService.getRegencies.mockResolvedValueOnce([{ id: '0101', name: 'Kabupaten Jepara' }]);
    LookupService.getDistricts.mockResolvedValueOnce([{ id: '0101001', name: 'Kecamatan Kembar' }]);
    LookupService.getVillages.mockResolvedValueOnce([{ id: 105, name: 'Kelurahan Kembar' }]);

    const wrapper = mountModal();
    await flushPromises();

    await wrapper.find('#doctor-national-id').setValue('1234567890123456');
    await wrapper.find('#doctor-name').setValue('dr. Budi');
    await wrapper.find('#doctor-gender').setValue('L');
    await wrapper.find('#doctor-blood-type').setValue('-');
    await wrapper.find('#specialization').setValue('1');

    await wrapper.find('#province').setValue('01');
    await flushPromises();
    await wrapper.find('#city').setValue('0101');
    await flushPromises();
    await wrapper.find('#district').setValue('0101001');
    await flushPromises();
    await wrapper.find('#village').setValue('105');

    await wrapper.vm.handleSubmit();

    expect(doctorService.createDoctor).toHaveBeenCalled();
    const payload = doctorService.createDoctor.mock.calls[0][0];
    expect(payload.person).toBeDefined();
    expect(payload.person.gender).toBe('L');
    expect(payload.person.blood_type).toBe('-');
    expect(payload.person.province_id).toBe('01');
    expect(payload.person.regency_id).toBe('0101');
    expect(payload.person.district_id).toBe('0101001');
    expect(payload.person.village_id).toBe(105);
  });

  it('payload update berisi person.gender serta me-rehidrasi induk bertingkat dan opsi nonaktif lama', async () => {
    LookupService.getRegencies.mockResolvedValueOnce([{ id: '0201', name: 'Kota Yogyakarta' }]);
    LookupService.getDistricts.mockResolvedValueOnce([{ id: '0201001', name: 'Kecamatan Kembar' }]);
    LookupService.getVillages.mockResolvedValueOnce([{ id: 205, name: 'Kelurahan Halaman 2' }]);

    const wrapper = mountModal({
      mode: 'edit',
      initialData: {
        id: 1,
        specialization_id: 99,
        specialization: { id: 99, name: 'Spesialis Nonaktif', is_active: false },
        person: {
          id: 10,
          national_id: '1234567890123456',
          name: 'dr. Siti',
          gender: 'P',
          province_id: '02',
          regency_id: '0201',
          district_id: '0201001',
          village_id: 205
        }
      }
    });

    await flushPromises();

    expect(wrapper.find('#province').element.value).toBe('02');
    expect(wrapper.find('#city').element.value).toBe('0201');
    expect(wrapper.find('#district').element.value).toBe('0201001');
    expect(wrapper.find('#village').element.value).toBe('205');
    expect(wrapper.find('#specialization').element.value).toBe('99');
    expect(wrapper.find('#specialization').text()).toContain('Spesialis Nonaktif (Nonaktif)');

    await wrapper.vm.handleSubmit();

    expect(doctorService.updateDoctor).toHaveBeenCalled();
    const payload = doctorService.updateDoctor.mock.calls[0][1];
    expect(payload.person.gender).toBe('P');
    expect(payload.person.province_id).toBe('02');
    expect(payload.person.regency_id).toBe('0201');
    expect(payload.person.district_id).toBe('0201001');
    expect(payload.person.village_id).toBe(205);
  });

  it('mereset pilihan turunan saat induk berganti dan mengabaikan respons lama yang datang terlambat', async () => {
    let resolveSlowProvince;
    LookupService.getRegencies.mockImplementation(({ province_id }) => {
      if (province_id === '01') {
        return new Promise((resolve) => {
          resolveSlowProvince = resolve;
        });
      }
      return Promise.resolve([{ id: '0201', name: 'Kota Yogyakarta' }]);
    });
    LookupService.getDistricts.mockResolvedValueOnce([{ id: '0201001', name: 'Kecamatan Kembar' }]);
    LookupService.getVillages.mockResolvedValueOnce([{ id: 205, name: 'Kelurahan Kembar' }]);

    const wrapper = mountModal();
    await flushPromises();

    // Pilih provinsi pertama yang responsnya lambat
    await wrapper.find('#province').setValue('01');
    // Sebelum provinsi pertama selesai, ganti ke provinsi kedua yang cepat
    await wrapper.find('#province').setValue('02');
    await flushPromises();

    expect(wrapper.find('#city').text()).toContain('Kota Yogyakarta');
    await wrapper.find('#city').setValue('0201');
    await flushPromises();
    await wrapper.find('#district').setValue('0201001');
    await flushPromises();
    await wrapper.find('#village').setValue('205');
    expect(wrapper.find('#village').element.value).toBe('205');

    // Respons lambat provinsi pertama tiba belakangan -> harus diabaikan
    resolveSlowProvince([{ id: '0101', name: 'Kabupaten Jepara' }]);
    await flushPromises();
    expect(wrapper.find('#city').text()).toContain('Kota Yogyakarta');
    expect(wrapper.find('#city').text()).not.toContain('Kabupaten Jepara');

    // Ganti kabupaten -> kecamatan & kelurahan harus langsung direset
    LookupService.getDistricts.mockResolvedValueOnce([{ id: '0201002', name: 'Kecamatan Baru' }]);
    await wrapper.find('#city').setValue('0201');
    // Simulasi ubah provinsi kembali ke 01 (opsi lambat) -> seluruh turunan kosong
    LookupService.getRegencies.mockResolvedValueOnce([{ id: '0101', name: 'Kabupaten Jepara' }]);
    await wrapper.find('#province').setValue('01');
    expect(wrapper.find('#city').element.value).toBe('');
    expect(wrapper.find('#district').element.value).toBe('');
    expect(wrapper.find('#village').element.value).toBe('');
    await flushPromises();
    expect(wrapper.find('#city').text()).toContain('Kabupaten Jepara');
  });

  it('label Laki-laki menghasilkan value backend yang valid', async () => {
    const wrapper = mountModal();
    await flushPromises();

    const options = wrapper.findAll('#doctor-gender option');
    const lakiLakiOption = options.find(o => o.text() === 'Laki-laki');
    expect(lakiLakiOption.element.value).toBe('L');
  });

  it('error person.gender tampil pada field Jenis Kelamin', async () => {
    const wrapper = mountModal();
    await flushPromises();

    wrapper.vm.errors = {
      'person.gender': ['The person.gender field is required.']
    };

    await wrapper.vm.$nextTick();

    const select = wrapper.find('#doctor-gender.has-error');
    expect(select.exists()).toBe(true);

    const errorMessage = wrapper.find('.error-message');
    expect(errorMessage.exists()).toBe(true);
    expect(errorMessage.text()).toBe('The person.gender field is required.');
  });
});
