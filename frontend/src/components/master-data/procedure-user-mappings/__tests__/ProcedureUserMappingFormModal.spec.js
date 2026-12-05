import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import ProcedureUserMappingFormModal from '../ProcedureUserMappingFormModal.vue';
import ProcedureUserMappingService from '@/services/master-data/procedure-user-mappings.service';
import lookupService from '@/services/lookup.service';

vi.mock('@/services/master-data/procedure-user-mappings.service', () => ({
  default: {
    getMapping: vi.fn(),
    createMapping: vi.fn(),
    updateMapping: vi.fn()
  }
}));

vi.mock('@/services/lookup.service', () => ({
  default: {
    getProceduresPage: vi.fn(),
    getEmployees: vi.fn()
  }
}));

describe('ProcedureUserMappingFormModal.vue', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    lookupService.getProceduresPage.mockResolvedValue({
      data: [{ id: 1, code: 'TND-01', name: 'Konsultasi Dokter' }],
      meta: { current_page: 1, last_page: 1 }
    });
    lookupService.getEmployees.mockResolvedValue({
      data: [
        { id: 10, code: 'EMP-01', name: 'dr. Budi', profession: 'Dokter Umum', is_active: true },
        { id: 11, code: 'EMP-02', name: 'Siti Aminah', profession: 'Perawat', is_active: true }
      ],
      meta: { current_page: 1, last_page: 1 }
    });
  });

  it('loads mapping detail on edit and submits updated employees', async () => {
    ProcedureUserMappingService.getMapping.mockResolvedValue({
      id: 1,
      procedure: { id: 1, code: 'TND-01', name: 'Konsultasi Dokter' },
      employees: [
        { id: 10, code: 'EMP-01', name: 'dr. Budi', profession: 'Dokter Umum', is_active: true }
      ]
    });
    ProcedureUserMappingService.updateMapping.mockResolvedValue({ data: { id: 1 } });

    const wrapper = mount(ProcedureUserMappingFormModal, {
      props: {
        modelValue: true,
        id: 1,
        item: {
          id: 1,
          procedure: { id: 1, code: 'TND-01', name: 'Konsultasi Dokter' },
          employees: [{ id: 10, name: 'dr. Budi', profession: 'Dokter Umum' }]
        }
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    });

    await flushPromises();

    expect(ProcedureUserMappingService.getMapping).toHaveBeenCalledWith(1);
    expect(wrapper.text()).toContain('TND-01 — Konsultasi Dokter');
    expect(wrapper.text()).toContain('dr. Budi — Dokter Umum');

    await wrapper.find('form').trigger('submit.prevent');
    await flushPromises();

    expect(ProcedureUserMappingService.updateMapping).toHaveBeenCalledWith(1, {
      procedure_id: 1,
      employee_ids: [10]
    });
    expect(wrapper.emitted('saved')).toEqual([['edit']]);
  });

  it('clears form and disables submit when edit detail fetch fails', async () => {
    ProcedureUserMappingService.getMapping.mockRejectedValueOnce({
      response: { data: { message: 'Detail tidak ditemukan.' } }
    });

    const wrapper = mount(ProcedureUserMappingFormModal, {
      props: {
        modelValue: true,
        id: 99,
        item: {
          id: 99,
          procedure: { id: 99, code: 'STALE', name: 'Stale Procedure' },
          employees: [{ id: 88, name: 'Stale Employee' }]
        }
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    });

    await flushPromises();

    expect(wrapper.text()).toContain('Detail tidak ditemukan.');
    expect(wrapper.text()).not.toContain('Stale Procedure');
    const submitBtn = wrapper.find('button[type="submit"]');
    expect(submitBtn.attributes('disabled')).toBeDefined();
  });
});
