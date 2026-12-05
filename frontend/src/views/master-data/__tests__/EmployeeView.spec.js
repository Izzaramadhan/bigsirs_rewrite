import { mount, flushPromises } from '@vue/test-utils';
import { describe, it, expect, vi, beforeEach } from 'vitest';
import EmployeeView from '../EmployeeView.vue';
import employeeService from '@/services/employee.service';

vi.mock('@/services/employee.service', () => ({
  default: {
    getEmployees: vi.fn(),
    getEmployee: vi.fn(),
    createEmployee: vi.fn(),
    updateEmployee: vi.fn(),
    updateStatus: vi.fn(),
    deleteEmployee: vi.fn(),
    getPositions: vi.fn()
  }
}));

const sampleEmployee = {
  id: 11,
  code: 'NIP-011',
  name: 'Siti Aminah, S.Kep',
  position_id: 2,
  position: { id: 2, name: 'Perawat', is_active: true },
  is_active: true
};

describe('EmployeeView.vue', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    employeeService.getPositions.mockResolvedValue({
      data: [
        { id: 2, name: 'Perawat' },
        { id: 3, name: 'Apoteker' }
      ]
    });
    employeeService.getEmployees.mockResolvedValue({
      data: [sampleEmployee],
      meta: { current_page: 1, last_page: 3, per_page: 15, total: 42 }
    });
  });

  const mountView = () => mount(EmployeeView, {
    global: {
      stubs: {
        EmployeeFormModal: true,
        Teleport: true
      }
    }
  });

  it('memuat daftar pegawai dengan kontrak sort/filter standar dan menampilkan kolom tabel', async () => {
    const wrapper = mountView();
    await flushPromises();

    expect(employeeService.getEmployees).toHaveBeenCalledWith({
      page: 1,
      per_page: 15,
      sort: 'name',
      direction: 'asc'
    });

    expect(wrapper.text()).toContain('NIP-011');
    expect(wrapper.text()).toContain('Siti Aminah, S.Kep');
    expect(wrapper.text()).toContain('Perawat');

    await wrapper.find('[aria-label="Filter jabatan"]').setValue('3');
    await flushPromises();
    expect(employeeService.getEmployees).toHaveBeenLastCalledWith(
      expect.objectContaining({ position_id: 3, page: 1 })
    );

    await wrapper.find('[aria-label="Filter status"]').setValue('false');
    await flushPromises();
    expect(employeeService.getEmployees).toHaveBeenLastCalledWith(
      expect.objectContaining({ is_active: 'false', page: 1 })
    );
  });

  it('mendukung paginasi, toggle status, dan menampilkan pesan error backend saat arsip ditolak', async () => {
    employeeService.updateStatus.mockResolvedValueOnce({ data: { ...sampleEmployee, is_active: false } });
    employeeService.deleteEmployee.mockRejectedValueOnce({
      response: {
        data: {
          message: 'Pegawai masih memiliki akun pengguna, catatan pelayanan, atau transaksi terkait. Gunakan fitur nonaktifkan status.'
        }
      }
    });

    const wrapper = mountView();
    await flushPromises();

    // Pindah ke halaman 2
    const page2Btn = wrapper.findAll('button').find((b) => b.text().trim() === '2');
    expect(page2Btn).toBeTruthy();
    await page2Btn.trigger('click');
    await flushPromises();
    expect(employeeService.getEmployees).toHaveBeenLastCalledWith(
      expect.objectContaining({ page: 2 })
    );

    // Toggle status pegawai
    await wrapper.find('button.status-pill').trigger('click');
    await flushPromises();
    expect(employeeService.updateStatus).toHaveBeenCalledWith(11, false);

    // Arsip ditolak backend 422 -> tampilkan pesan error
    await wrapper.find('button[title="Hapus"]').trigger('click');
    await flushPromises();
    await wrapper.vm.handleDeleteConfirm();
    await flushPromises();
    expect(wrapper.text()).toContain('Pegawai masih memiliki akun pengguna, catatan pelayanan, atau transaksi terkait.');
  });

  it('menampilkan state error saat API daftar gagal dan empty state saat data kosong', async () => {
    employeeService.getEmployees.mockRejectedValueOnce({
      response: { data: { message: 'Server error' } }
    });

    const errorWrapper = mountView();
    await flushPromises();
    expect(errorWrapper.text()).toContain('Server error');

    employeeService.getEmployees.mockResolvedValueOnce({
      data: [],
      meta: { current_page: 1, last_page: 1, per_page: 15, total: 0 }
    });
    const emptyWrapper = mountView();
    await flushPromises();
    expect(emptyWrapper.text()).toContain('Tambah Pegawai');
  });
});
