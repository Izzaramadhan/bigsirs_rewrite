import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import ProcedurePackageView from '../ProcedurePackageView.vue';
import ProcedurePackageService from '@/services/master-data/procedure-packages.service';

vi.mock('@/services/master-data/procedure-packages.service', () => ({
  default: {
    getPackages: vi.fn(),
    getPackage: vi.fn(),
    createPackage: vi.fn(),
    updatePackage: vi.fn(),
    updateStatus: vi.fn(),
    deletePackage: vi.fn()
  }
}));

describe('ProcedurePackageView.vue', () => {
  const mockListResponse = {
    data: {
      data: [
        {
          id: 1,
          name: 'Paket MCU Dasar',
          is_active: true,
          total_amount: 350000,
          items_count: 2,
          items_summary: [
            { id: 10, medical_procedure_id: 1, procedure_name: 'Konsultasi Dokter' },
            { id: 11, medical_procedure_id: 2, procedure_name: 'Scaling Gigi' }
          ]
        }
      ],
      meta: {
        current_page: 1,
        last_page: 1,
        per_page: 10,
        total: 1,
        from: 1,
        to: 1
      }
    }
  };

  beforeEach(() => {
    vi.clearAllMocks();
    ProcedurePackageService.getPackages.mockResolvedValue(mockListResponse);
    ProcedurePackageService.deletePackage.mockResolvedValue({});
  });

  it('loads package list on mount and renders columns', async () => {
    const wrapper = mount(ProcedurePackageView, {
      global: {
        stubs: {
          ProcedurePackageFormModal: true,
          MasterDataDeleteDialog: true,
          Teleport: true
        }
      }
    });

    await flushPromises();

    expect(ProcedurePackageService.getPackages).toHaveBeenCalledTimes(1);
    expect(wrapper.text()).toContain('Paket MCU Dasar');
    expect(wrapper.text()).toContain('2 item:');
    expect(wrapper.text()).toContain('Konsultasi Dokter');
    expect(wrapper.text()).toContain('350.000');
  });

  it('sorts by total_amount and reloads when table emits sort', async () => {
    const wrapper = mount(ProcedurePackageView, {
      global: {
        stubs: {
          ProcedurePackageFormModal: true,
          MasterDataDeleteDialog: true,
          Teleport: true
        }
      }
    });

    await flushPromises();

    const table = wrapper.findComponent({ name: 'ProcedurePackageTable' });
    await table.vm.$emit('sort', { column: 'total_amount', direction: 'asc' });
    await flushPromises();

    expect(ProcedurePackageService.getPackages).toHaveBeenLastCalledWith(
      expect.objectContaining({
        sort_by: 'total_amount',
        sort_dir: 'asc'
      })
    );
  });

  it('shows 422 business rule error toast when delete is rejected', async () => {
    ProcedurePackageService.deletePackage.mockRejectedValueOnce({
      response: {
        status: 422,
        data: { message: 'Paket tindakan masih digunakan pada transaksi pelayanan.' }
      }
    });

    const wrapper = mount(ProcedurePackageView, {
      global: {
        stubs: {
          ProcedurePackageFormModal: true,
          MasterDataDeleteDialog: true,
          Teleport: true
        }
      }
    });

    await flushPromises();

    const table = wrapper.findComponent({ name: 'ProcedurePackageTable' });
    await table.vm.$emit('delete', mockListResponse.data.data[0]);

    const deleteDialog = wrapper.findComponent({ name: 'MasterDataDeleteDialog' });
    await deleteDialog.vm.$emit('confirm');
    await flushPromises();

    const toast = wrapper.findComponent({ name: 'AppToast' });
    expect(toast.props('type')).toBe('error');
    expect(toast.props('message')).toBe('Paket tindakan masih digunakan pada transaksi pelayanan.');
  });
});
