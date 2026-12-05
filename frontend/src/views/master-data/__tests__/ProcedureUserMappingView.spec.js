import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import ProcedureUserMappingView from '../ProcedureUserMappingView.vue';
import ProcedureUserMappingService from '@/services/master-data/procedure-user-mappings.service';

vi.mock('@/services/master-data/procedure-user-mappings.service', () => ({
  default: {
    getMappings: vi.fn(),
    getMapping: vi.fn(),
    createMapping: vi.fn(),
    updateMapping: vi.fn(),
    deleteMapping: vi.fn()
  }
}));

describe('ProcedureUserMappingView.vue', () => {
  const mockListResponse = {
    data: [
      {
        id: 1,
        procedure: { id: 1, code: 'TND-01', name: 'Konsultasi Dokter' },
        employees: [
          { id: 10, code: 'EMP-01', name: 'dr. Budi', profession: 'Dokter Umum', is_active: true }
        ]
      }
    ],
    meta: {
      current_page: 1,
      last_page: 1,
      per_page: 10,
      total: 1
    }
  };

  beforeEach(() => {
    vi.clearAllMocks();
    ProcedureUserMappingService.getMappings.mockResolvedValue(mockListResponse);
    ProcedureUserMappingService.deleteMapping.mockResolvedValue({});
  });

  it('loads mappings on mount and renders procedure and employees', async () => {
    const wrapper = mount(ProcedureUserMappingView, {
      global: {
        stubs: {
          ProcedureUserMappingFormModal: true,
          MasterDataDeleteDialog: true,
          Teleport: true
        }
      }
    });

    await flushPromises();

    expect(ProcedureUserMappingService.getMappings).toHaveBeenCalledTimes(1);
    expect(wrapper.text()).toContain('Konsultasi Dokter');
    expect(wrapper.text()).toContain('dr. Budi');
  });

  it('sorts and deletes mapping via confirmation dialog', async () => {
    const wrapper = mount(ProcedureUserMappingView, {
      global: {
        stubs: {
          ProcedureUserMappingFormModal: true,
          MasterDataDeleteDialog: true,
          Teleport: true
        }
      }
    });

    await flushPromises();

    const table = wrapper.findComponent({ name: 'ProcedureUserMappingTable' });
    await table.vm.$emit('sort', { column: 'name', direction: 'asc' });
    await flushPromises();

    expect(ProcedureUserMappingService.getMappings).toHaveBeenLastCalledWith(
      expect.objectContaining({
        sort_by: 'name',
        sort_dir: 'asc'
      })
    );

    await table.vm.$emit('delete', mockListResponse.data[0]);
    const dialog = wrapper.findComponent({ name: 'MasterDataDeleteDialog' });
    await dialog.vm.$emit('confirm');
    await flushPromises();

    expect(ProcedureUserMappingService.deleteMapping).toHaveBeenCalledWith(1);
    const toast = wrapper.findComponent({ name: 'AppToast' });
    expect(toast.props('type')).toBe('success');
  });
});
