import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import ProcedurePackageFormModal from '../ProcedurePackageFormModal.vue';
import ProcedurePackageService from '@/services/master-data/procedure-packages.service';
import lookupService from '@/services/lookup.service';

vi.mock('@/services/master-data/procedure-packages.service', () => ({
  default: {
    getPackage: vi.fn(),
    createPackage: vi.fn(),
    updatePackage: vi.fn()
  }
}));

vi.mock('@/services/lookup.service', () => ({
  default: {
    getProceduresPage: vi.fn()
  }
}));

describe('ProcedurePackageFormModal.vue', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    lookupService.getProceduresPage.mockResolvedValue({
      data: [
        {
          id: 1,
          code: 'TND-01',
          name: 'Konsultasi Dokter',
          price: 150000,
          primary_tariff_type_id: 10,
          tariffs: [
            { id: 10, tariff_type_id: 10, total_amount: 150000, tariff_type: { id: 10, name: 'Tarif Umum' } }
          ]
        }
      ],
      meta: { current_page: 1, last_page: 1 }
    });
    ProcedurePackageService.createPackage.mockResolvedValue({ data: { id: 5 } });
    ProcedurePackageService.updatePackage.mockResolvedValue({ data: { id: 9 } });
  });

  it('loads edit package detail with eager tariffs without redundant lookup HTTP calls and submits update', async () => {
    ProcedurePackageService.getPackage.mockResolvedValue({
      data: {
        data: {
          id: 9,
          name: 'Paket Konsultasi',
          is_active: true,
          total_amount: 150000,
          items: [
            {
              id: 21,
              medical_procedure_id: 1,
              medical_procedure_tariff_id: 10,
              quantity: 1,
              unit_amount: 150000,
              subtotal_amount: 150000,
              sort_order: 1,
              procedure: {
                id: 1,
                code: 'TND-01',
                name: 'Konsultasi Dokter',
                price: 150000,
                primary_tariff_type_id: 10,
                tariffs: [
                  { id: 10, tariff_type_id: 10, total_amount: 150000, tariff_type: { id: 10, name: 'Tarif Umum' } }
                ]
              }
            }
          ]
        }
      }
    });

    const wrapper = mount(ProcedurePackageFormModal, {
      props: {
        modelValue: true,
        mode: 'edit',
        packageId: 9
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    });

    await flushPromises();

    expect(ProcedurePackageService.getPackage).toHaveBeenCalledWith(9);
    expect(lookupService.getProceduresPage).not.toHaveBeenCalled();
    expect(wrapper.find('#name').element.value).toBe('Paket Konsultasi');
    expect(wrapper.text()).toContain('150.000');

    await wrapper.find('#name').setValue('Paket Konsultasi Update');
    await wrapper.find('form').trigger('submit.prevent');
    await flushPromises();

    expect(ProcedurePackageService.updatePackage).toHaveBeenCalledWith(
      9,
      expect.objectContaining({
        name: 'Paket Konsultasi Update',
        items: [
          expect.objectContaining({
            id: 21,
            medical_procedure_id: 1
          })
        ]
      })
    );
    expect(wrapper.emitted('saved')).toBeTruthy();
  });

  it('shows general error alert when save fails with non-422 error', async () => {
    ProcedurePackageService.getPackage.mockResolvedValue({
      data: {
        data: {
          id: 9,
          name: 'Paket Uji',
          items: [
            {
              id: 21,
              medical_procedure_id: 1,
              procedure: { id: 1, code: 'TND-01', name: 'Konsultasi', price: 150000, tariffs: [{ id: 10, total_amount: 150000, tariff_type: { name: 'Umum' } }] }
            }
          ]
        }
      }
    });
    ProcedurePackageService.updatePackage.mockRejectedValueOnce({
      response: {
        status: 403,
        data: { message: 'Anda tidak memiliki izin.' }
      }
    });

    const wrapper = mount(ProcedurePackageFormModal, {
      props: {
        modelValue: true,
        mode: 'edit',
        packageId: 9
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    });

    await flushPromises();
    await wrapper.find('form').trigger('submit.prevent');
    await flushPromises();

    expect(wrapper.text()).toContain('Anda tidak memiliki izin.');
    expect(wrapper.emitted('saved')).toBeFalsy();
  });
});
