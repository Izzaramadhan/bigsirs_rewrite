import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import ProcedureTable from '../ProcedureTable.vue';

describe('ProcedureTable.vue', () => {
  const sampleItem = {
    id: 1,
    code: 'TND-KON-01',
    name: 'Konsultasi Dokter Spesialis',
    is_visible: true,
    category: { id: 1, name: 'Konsultasi' },
    icd9_cm: { id: 2, code: '89.52', name: 'Electrocardiogram' },
    polyclinics: [{ id: 1, name: 'Poliklinik Umum' }],
    tariffs: [
      {
        id: 10,
        tariff_type_id: 10,
        total_amount: 150000,
        tariff_type: { id: 10, name: 'Tarif Umum' }
      }
    ]
  };

  it('renders code in KODE column and name in TINDAKAN column', () => {
    const wrapper = mount(ProcedureTable, {
      props: {
        items: [sampleItem],
        loading: false,
        sortConfig: { column: 'created_at', direction: 'desc' },
        pagination: { current_page: 1, per_page: 10, total: 1 }
      }
    });

    expect(wrapper.find('td.col-code').text()).toBe('TND-KON-01');
    expect(wrapper.find('td.col-name').text()).toBe('Konsultasi Dokter Spesialis');
    expect(wrapper.find('td.col-icd9').text()).toBe('89.52');
    expect(wrapper.find('td.col-category').text()).toBe('Konsultasi');
    expect(wrapper.find('td.col-tariff-type').text()).toContain('Tarif Umum');
    expect(wrapper.find('td.col-tariff-price').text()).toContain('150.000');
    expect(wrapper.find('td.col-polyclinic').text()).toContain('Poliklinik Umum');
  });

  it('emits sort with code when KODE header is clicked and name when TINDAKAN header is clicked', async () => {
    const wrapper = mount(ProcedureTable, {
      props: {
        items: [sampleItem],
        loading: false,
        sortConfig: { column: 'created_at', direction: 'desc' },
        pagination: { current_page: 1, per_page: 10, total: 1 }
      }
    });

    await wrapper.find('th.col-code').trigger('click');
    expect(wrapper.emitted('sort')[0]).toEqual([{ column: 'code', direction: 'asc' }]);

    await wrapper.find('th.col-name').trigger('click');
    expect(wrapper.emitted('sort')[1]).toEqual([{ column: 'name', direction: 'asc' }]);
  });
});
