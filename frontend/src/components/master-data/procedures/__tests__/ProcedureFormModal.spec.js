import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import ProcedureFormModal from '../ProcedureFormModal.vue';
import lookupService from '@/services/lookup.service';

vi.mock('@/services/lookup.service', () => ({
  default: {
    getProcedureCategories: vi.fn(),
    getPolyclinics: vi.fn(),
    getTariffTypes: vi.fn(),
    getIcd9Cms: vi.fn(),
    getReportGroups: vi.fn()
  }
}));

describe('ProcedureFormModal.vue', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    lookupService.getProcedureCategories.mockResolvedValue([
      { id: 1, name: 'Konsultasi', code: 'KON' }
    ]);
    lookupService.getPolyclinics.mockResolvedValue([
      { id: 5, name: 'Poliklinik Umum', code: 'UMUM' }
    ]);
    lookupService.getTariffTypes.mockResolvedValue([
      {
        id: 10,
        name: 'Tarif Umum',
        components: [
          { tariff_component_id: 100, percentage: 60, component: { id: 100, name: 'Jasa Medis' } },
          { tariff_component_id: 101, percentage: 40, component: { id: 101, name: 'Sarana' } }
        ]
      }
    ]);
    lookupService.getIcd9Cms.mockResolvedValue([
      { id: 2, code: '89.52', name: 'Electrocardiogram' }
    ]);
    lookupService.getReportGroups.mockResolvedValue([
      { id: 3, name: 'Rawat Jalan' }
    ]);
  });

  it('loads all form options via lookupService with existing ids on edit and emits formatted payload', async () => {
    const wrapper = mount(ProcedureFormModal, {
      props: {
        isOpen: true,
        editData: {
          id: 9,
          code: 'TND-01',
          name: 'Konsultasi',
          procedure_category_id: 1,
          icd9_cm_id: 2,
          icd9_cm: { id: 2, code: '89.52', name: 'Electrocardiogram', is_active: false },
          is_visible: true,
          polyclinics: [{ id: 5, name: 'Poliklinik Umum' }],
          report_groups: [{ id: 3, name: 'Rawat Jalan' }],
          tariffs: [
            {
              id: 10,
              tariff_type_id: 10,
              tariff_type: { id: 10, name: 'Tarif Umum' },
              components: [
                { id: 701, tariff_component_id: 100, percentage_snapshot: 60, amount: 60000, tariff_component: { name: 'Jasa Medis' } },
                { id: 702, tariff_component_id: 101, percentage_snapshot: 40, amount: 40000, tariff_component: { name: 'Sarana' } }
              ]
            }
          ]
        }
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    });

    await flushPromises();

    expect(lookupService.getProcedureCategories).toHaveBeenCalledWith({ is_active: true, ids: '1' });
    expect(lookupService.getPolyclinics).toHaveBeenCalledWith({ is_active: true, ids: '5' });
    expect(lookupService.getTariffTypes).toHaveBeenCalledWith({ is_active: true, ids: '10' });
    expect(lookupService.getIcd9Cms).not.toHaveBeenCalled();
    const icd9 = wrapper.find('#procedure-icd9').element.parentElement;
    expect(icd9.textContent).toContain('Electrocardiogram');
    icd9.querySelector('.selected-box').click();
    await flushPromises();
    expect(lookupService.getIcd9Cms).toHaveBeenCalledWith({ search: '' });
    expect(wrapper.findAll('.option-item').some(option => option.text().includes('89.52'))).toBe(true);
    expect(lookupService.getReportGroups).toHaveBeenCalledWith({ is_active: true, ids: '3' });

    await wrapper.find('form').trigger('submit.prevent');

    expect(wrapper.emitted('submit')).toBeTruthy();
    expect(wrapper.emitted('submit')[0][0]).toEqual({
      code: 'TND-01',
      name: 'Konsultasi',
      procedure_category_id: 1,
      icd9_cm_id: 2,
      is_visible: true,
      polyclinics: [5],
      report_groups: [3],
      tariffs: [
        {
          id: 10,
          tariff_type_id: 10,
          components: [
            { id: 701, tariff_component_id: 100, amount: 60000 },
            { id: 702, tariff_component_id: 101, amount: 40000 }
          ]
        }
      ]
    });
  });

  it('disables submit and shows alert when lookup loading fails', async () => {
    lookupService.getPolyclinics.mockRejectedValueOnce(new Error('403 Forbidden'));

    const wrapper = mount(ProcedureFormModal, {
      props: {
        isOpen: true,
        editData: null
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    });

    await flushPromises();

    expect(wrapper.text()).toContain('Gagal memuat data referensi formulir.');
    const submitBtn = wrapper.find('button[type="submit"]');
    expect(submitBtn.attributes('disabled')).toBeDefined();
  });
});
