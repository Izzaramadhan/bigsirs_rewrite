import { mount, flushPromises } from '@vue/test-utils';
import { describe, it, expect, vi, beforeEach } from 'vitest';
import EmployeeFormModal from '../EmployeeFormModal.vue';
import employeeService from '../../../services/employee.service';
import lookupService from '../../../services/lookup.service';

vi.mock('../../../services/employee.service', () => ({
  default: {
    getEmployee: vi.fn(),
    getPositions: vi.fn().mockResolvedValue({ data: [] }),
    createEmployee: vi.fn().mockResolvedValue({ success: true }),
    updateEmployee: vi.fn().mockResolvedValue({ success: true })
  }
}));

vi.mock('../../../services/lookup.service', () => ({
  default: {
    getOccupations: vi.fn().mockResolvedValue([]),
    getEducations: vi.fn().mockResolvedValue([]),
    getProvinces: vi.fn().mockResolvedValue([]),
    getRegencies: vi.fn().mockResolvedValue([]),
    getDistricts: vi.fn().mockResolvedValue([]),
    getVillages: vi.fn().mockResolvedValue([])
  }
}));

describe('EmployeeFormModal.vue', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    employeeService.getPositions.mockResolvedValue({ data: [] });
    lookupService.getOccupations.mockResolvedValue([]);
    lookupService.getEducations.mockResolvedValue([]);
    lookupService.getProvinces.mockResolvedValue([]);
    lookupService.getRegencies.mockResolvedValue([]);
    lookupService.getDistricts.mockResolvedValue([]);
    lookupService.getVillages.mockResolvedValue([]);
    document.body.innerHTML = '';
  });

  const createWrapper = (props = {}) => {
    return mount(EmployeeFormModal, {
      props: {
        isOpen: true,
        employee: null,
        ...props
      },
      attachTo: document.body
    });
  };

  it('1. Modal tidak dirender ketika isOpen false', () => {
    mount(EmployeeFormModal, {
      props: { isOpen: false },
      attachTo: document.body
    });
    expect(document.body.querySelector('.modal-overlay')).toBeNull();
  });

  it('2. Modal dirender dan menampilkan judul Tambah Pegawai pada mode tambah', async () => {
    createWrapper({ isOpen: true, employee: null });
    await flushPromises();

    expect(document.body.querySelector('.modal-overlay')).not.toBeNull();
    expect(document.body.querySelector('.modal-header h3').textContent).toBe('Tambah Pegawai');
  });

  it('3. Menampilkan judul Edit Pegawai dan memuat detail pegawai', async () => {
    employeeService.getEmployee.mockResolvedValueOnce({
      data: {
        id: 1,
        name: 'Dr. John',
        code: 'NIP001',
        phone: '08123456789',
        signature_url: 'http://localhost/storage/signatures/ttd1.png',
        has_signature: true
      }
    });

    createWrapper({ isOpen: true, employee: { id: 1 } });
    await flushPromises();

    expect(document.body.querySelector('.modal-header h3').textContent).toBe('Edit Pegawai');
    expect(employeeService.getEmployee).toHaveBeenCalledWith(1);

    // Preview signature from loaded data
    const previewImg = document.body.querySelector('.signature-preview img');
    expect(previewImg).not.toBeNull();
    expect(previewImg.getAttribute('src')).toBe('http://localhost/storage/signatures/ttd1.png');
  });

  it('4. Memiliki field Tanda Tangan dengan petunjuk format dan ukuran', async () => {
    createWrapper({ isOpen: true, employee: null });
    await flushPromises();

    const fileInput = document.body.querySelector('input[type="file"]#signature');
    expect(fileInput).not.toBeNull();
    expect(fileInput.getAttribute('accept')).toBe('image/png, image/jpeg, image/jpg');

    const hint = document.body.querySelector('.file-hint');
    expect(hint).not.toBeNull();
    expect(hint.textContent).toContain('PNG, JPG, JPEG');
    expect(hint.textContent).toContain('2MB');
  });

  it('5. Menolak file dengan format tidak valid secara client-side', async () => {
    const wrapper = createWrapper({ isOpen: true, employee: null });
    await flushPromises();

    const invalidFile = new File(['dummy content'], 'document.pdf', { type: 'application/pdf' });
    wrapper.vm.handleFileChange({ target: { files: [invalidFile] } });
    await wrapper.vm.$nextTick();

    expect(wrapper.vm.fieldError('signature')).toContain('Format tanda tangan harus berupa jpeg, png, atau jpg.');
    expect(wrapper.vm.previewImage).toBeNull();
  });

  it('6. Menolak file yang melebihi batas ukuran 2MB', async () => {
    const wrapper = createWrapper({ isOpen: true, employee: null });
    await flushPromises();

    const largeFile = new File(['x'.repeat(2.5 * 1024 * 1024)], 'large.png', { type: 'image/png' });
    Object.defineProperty(largeFile, 'size', { value: 3 * 1024 * 1024 });

    wrapper.vm.handleFileChange({ target: { files: [largeFile] } });
    await wrapper.vm.$nextTick();

    expect(wrapper.vm.fieldError('signature')).toContain('Ukuran tanda tangan maksimal 2MB.');
    expect(wrapper.vm.previewImage).toBeNull();
  });

  it('7. Memilih file yang valid memperbarui preview dan form.signature', async () => {
    const wrapper = createWrapper({ isOpen: true, employee: null });
    await flushPromises();

    const validFile = new File(['valid-image-bytes'], 'ttd.png', { type: 'image/png' });
    wrapper.vm.handleFileChange({ target: { files: [validFile] } });
    await wrapper.vm.$nextTick();

    expect(wrapper.vm.form.signature).toBe(validFile);
    expect(wrapper.vm.form.remove_signature).toBe(false);
  });

  it('8. Membatalkan pilihan file baru pada mode edit mengembalikan preview tanda tangan tersimpan', async () => {
    employeeService.getEmployee.mockResolvedValueOnce({
      data: {
        id: 1,
        name: 'John',
        signature_url: 'http://localhost/storage/signatures/saved.png',
        has_signature: true
      }
    });

    const wrapper = createWrapper({ isOpen: true, employee: { id: 1 } });
    await flushPromises();

    expect(wrapper.vm.previewImage).toBe('http://localhost/storage/signatures/saved.png');

    // Simulate selecting a new file
    const newFile = new File(['new-bytes'], 'new.png', { type: 'image/png' });
    wrapper.vm.handleFileChange({ target: { files: [newFile] } });
    await wrapper.vm.$nextTick();

    expect(wrapper.vm.form.signature).toBe(newFile);

    // Click "Batalkan Pilihan"
    wrapper.vm.cancelNewFile();
    await wrapper.vm.$nextTick();

    expect(wrapper.vm.form.signature).toBeNull();
    expect(wrapper.vm.previewImage).toBe('http://localhost/storage/signatures/saved.png');
    expect(wrapper.vm.form.remove_signature).toBe(false);
  });

  it('9. Menghapus tanda tangan pada mode edit menyetel remove_signature true dan mengosongkan preview', async () => {
    employeeService.getEmployee.mockResolvedValueOnce({
      data: {
        id: 1,
        name: 'John',
        signature_url: 'http://localhost/storage/signatures/saved.png',
        has_signature: true
      }
    });

    const wrapper = createWrapper({ isOpen: true, employee: { id: 1 } });
    await flushPromises();

    wrapper.vm.removeSignature();
    await wrapper.vm.$nextTick();

    expect(wrapper.vm.form.signature).toBeNull();
    expect(wrapper.vm.form.remove_signature).toBe(true);
    expect(wrapper.vm.previewImage).toBeNull();
  });

  it('10. Tombol Batal dan Tutup memancarkan event close', async () => {
    const wrapper = createWrapper({ isOpen: true });
    await flushPromises();

    const btnBatal = Array.from(document.body.querySelectorAll('button')).find(el => el.textContent.includes('Batal'));
    if (btnBatal) await btnBatal.click();
    expect(wrapper.emitted('close')).toBeTruthy();

    const btnClose = document.body.querySelector('.btn-close');
    if (btnClose) await btnClose.click();
    expect(wrapper.emitted('close')).toBeTruthy();
  });

  it('11. Memilih Provinsi -> Kabupaten -> Kecamatan bertingkat mereset turunan dan mengabaikan respons lama', async () => {
    const deferred = () => {
      let resolve;
      const promise = new Promise((res) => {
        resolve = res;
      });
      return { promise, resolve };
    };

    employeeService.getPositions.mockResolvedValue({ data: [{ id: 1, name: 'Perawat' }] });
    lookupService.getProvinces.mockResolvedValue([
      { id: '01', name: 'Jawa Tengah' },
      { id: '02', name: 'DI Yogyakarta' }
    ]);

    const regSlow = deferred();
    const regFast = deferred();
    lookupService.getRegencies
      .mockReturnValueOnce(regSlow.promise)
      .mockReturnValueOnce(regFast.promise);

    lookupService.getDistricts.mockImplementation(async ({ regency_id }) => {
      if (regency_id === '0201') {
        return [{ id: '0201001', name: 'Kecamatan Kembar' }];
      }
      return [{ id: '0101001', name: 'Kecamatan Kembar' }];
    });
    lookupService.getVillages.mockResolvedValue([{ id: 201, name: 'Kelurahan Kembar' }]);

    const wrapper = mount(EmployeeFormModal, {
      props: { isOpen: true, employee: null },
      global: { stubs: { Teleport: true } },
      attachTo: document.body
    });
    await flushPromises();

    // Pilih provinsi 01 (lambat), lalu segera ganti ke provinsi 02 (cepat)
    await wrapper.find('#province').setValue('01');
    await wrapper.find('#province').setValue('02');

    regFast.resolve([{ id: '0201', name: 'Kota Yogyakarta' }]);
    await flushPromises();

    // Respons lama provinsi 01 tiba belakangan -> harus diabaikan
    regSlow.resolve([{ id: '0101', name: 'Kabupaten Jepara' }]);
    await flushPromises();

    const citySelect = wrapper.find('#city');
    expect(citySelect.text()).toContain('Kota Yogyakarta');
    expect(citySelect.text()).not.toContain('Kabupaten Jepara');

    // Pilih kabupaten & kecamatan -> kemudian ganti provinsi -> semua turunan harus ter-reset
    await wrapper.find('#city').setValue('0201');
    await flushPromises();
    expect(wrapper.find('#district').text()).toContain('Kecamatan Kembar');

    await wrapper.find('#district').setValue('0201001');
    await flushPromises();
    await wrapper.find('#village').setValue('201');
    await flushPromises();
    expect(wrapper.vm.form.village_id).toBe(201);

    lookupService.getRegencies.mockResolvedValueOnce([{ id: '0101', name: 'Kabupaten Jepara' }]);
    await wrapper.find('#province').setValue('01');
    await flushPromises();

    expect(wrapper.vm.form.regency_id).toBe('');
    expect(wrapper.vm.form.district_id).toBe('');
    expect(wrapper.vm.form.village_id).toBe('');
  });

  it('12. Mode edit mengisi opsi lama nonaktif serta mengabaikan respons edit lama saat berpindah pegawai', async () => {
    const deferred = () => {
      let resolve;
      const promise = new Promise((res) => {
        resolve = res;
      });
      return { promise, resolve };
    };

    employeeService.getPositions.mockResolvedValue({ data: [{ id: 1, name: 'Perawat' }] });
    lookupService.getProvinces.mockResolvedValue([{ id: '01', name: 'Jawa Tengah' }]);
    lookupService.getRegencies.mockResolvedValue([{ id: '0101', name: 'Kabupaten Jepara' }]);
    lookupService.getDistricts.mockResolvedValue([]);
    lookupService.getVillages.mockResolvedValue([{ id: 101, name: 'Kelurahan Satu' }]);

    const reqA = deferred();
    const reqB = deferred();
    employeeService.getEmployee.mockImplementation((id) => (id === 10 ? reqA.promise : reqB.promise));

    const wrapper = createWrapper({ isOpen: true, employee: { id: 10 } });
    // Tunggu initial lookups selesai agar getEmployee(10) sudah terkirim
    await new Promise((r) => setTimeout(r, 0));
    await wrapper.setProps({ employee: { id: 20 } });
    await new Promise((r) => setTimeout(r, 0));

    reqB.resolve({
      data: {
        id: 20,
        code: 'NIP-20',
        name: 'Pegawai B',
        position_id: 99,
        position: { id: 99, name: 'Jabatan Lama', is_active: false },
        province_id: '01',
        regency_id: '0101',
        district_id: '0101099',
        district: { id: '0101099', name: 'Kecamatan Lama', is_active: false },
        village_id: 202,
        village: { id: 202, name: 'Kelurahan Halaman Dua', is_active: true }
      }
    });
    await flushPromises();

    reqA.resolve({
      data: {
        id: 10,
        code: 'NIP-10',
        name: 'Pegawai A'
      }
    });
    await flushPromises();

    expect(wrapper.vm.form.name).toBe('Pegawai B');
    expect(document.body.querySelector('#position').textContent).toContain('Jabatan Lama');
    expect(document.body.querySelector('#district').textContent).toContain('Kecamatan Lama');
    expect(document.body.querySelector('#village').textContent).toContain('Kelurahan Halaman Dua');
    expect(wrapper.vm.form.village_id).toBe(202);
  });

  it('13. Menampilkan error validasi 422 per field saat simpan gagal', async () => {
    employeeService.createEmployee.mockRejectedValueOnce({
      response: {
        status: 422,
        data: {
          errors: {
            code: ['NIP pegawai sudah digunakan.'],
            national_id: ['Nomor KTP (NIK) sudah terdaftar pada data person lain.']
          }
        }
      }
    });

    const wrapper = createWrapper({ isOpen: true, employee: null });
    await flushPromises();

    wrapper.vm.form.name = 'Pegawai Uji';
    await wrapper.vm.handleSubmit();
    await flushPromises();

    expect(wrapper.vm.fieldError('code')).toBe('NIP pegawai sudah digunakan.');
    expect(wrapper.vm.fieldError('national_id')).toBe('Nomor KTP (NIK) sudah terdaftar pada data person lain.');
  });

  it('14. Mengosongkan form sebelumnya dan mengunci tombol Simpan ketika gagal memuat detail pegawai saat edit', async () => {
    employeeService.getEmployee
      .mockResolvedValueOnce({
        data: {
          id: 1,
          national_id: '3320010101850001',
          code: 'NIP-A',
          name: 'Pegawai A',
          address: 'Jl. Lama A'
        }
      })
      .mockRejectedValueOnce(new Error('Network error'));

    const wrapper = createWrapper({ isOpen: true, employee: { id: 1 } });
    await flushPromises();
    expect(wrapper.vm.form.name).toBe('Pegawai A');
    expect(wrapper.vm.form.address).toBe('Jl. Lama A');

    await wrapper.setProps({ isOpen: false });
    await flushPromises();

    await wrapper.setProps({ isOpen: true, employee: { id: 2 } });
    await flushPromises();

    expect(wrapper.vm.form.name).toBe('');
    expect(wrapper.vm.form.address).toBe('');
    expect(document.body.textContent).toContain('Gagal memuat detail pegawai.');

    const submitButton = document.body.querySelector('button[type="submit"]');
    expect(submitButton).not.toBeNull();
    expect(submitButton.disabled).toBe(true);

    await wrapper.vm.handleSubmit();
    await flushPromises();
    expect(employeeService.updateEmployee).not.toHaveBeenCalled();
  });
});
