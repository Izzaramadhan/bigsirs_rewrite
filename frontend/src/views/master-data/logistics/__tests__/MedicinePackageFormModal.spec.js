import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import MedicinePackageFormModal from '../components/MedicinePackageFormModal.vue';
import lookupService from '@/services/lookup.service';

vi.mock('@/services/lookup.service', () => ({
  default: {
    getMedicinesPage: vi.fn()
  }
}));

describe('MedicinePackageFormModal.vue', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    lookupService.getMedicinesPage.mockResolvedValue({
      data: [
        { id: 1, name: 'Paracetamol 500mg', code: 'MED001', selling_price_per_unit: 5000, unit: 'Tablet' },
        { id: 2, name: 'Amoxicillin 500mg', code: 'MED002', selling_price_per_unit: 10000, unit: 'Kapsul' }
      ],
      meta: { current_page: 1, last_page: 1, per_page: 8, total: 2 }
    });
  });

  const mountModal = (props = {}) =>
    mount(MedicinePackageFormModal, {
      props: {
        isOpen: true,
        packageData: null,
        isSubmitting: false,
        errors: {},
        ...props
      },
      global: {
        stubs: {
          Teleport: true
        }
      }
    });

  it('renders "Tambah Paket Obat" title and "Simpan" button when packageData is null', () => {
    const wrapper = mountModal({ packageData: null });
    expect(wrapper.text()).toContain('Tambah Paket Obat');
    expect(wrapper.find('button[type="submit"]').text()).toBe('Simpan');
  });

  it('renders "Edit Paket Obat" title and "Perbarui" button when editing', () => {
    const wrapper = mountModal({
      packageData: {
        id: 10,
        name: 'Paket Anak Sehat',
        price: 25000,
        quantity: 5,
        description: 'Paket multivitamin anak',
        items: [
          {
            medicine_id: 1,
            medicine: { id: 1, name: 'Paracetamol Drop', unit: { name: 'Botol' } },
            quantity: 2,
            unit_price: 12500,
            subtotal: 25000
          }
        ]
      }
    });

    expect(wrapper.text()).toContain('Edit Paket Obat');
    expect(wrapper.find('button[type="submit"]').text()).toBe('Perbarui');

    expect(wrapper.find('input#name').element.value).toBe('Paket Anak Sehat');
    expect(wrapper.find('input#price').element.value).toBe('25000');
    expect(wrapper.find('input#quantity').element.value).toBe('5');
    expect(wrapper.find('textarea#description').element.value).toBe('Paket multivitamin anak');
    expect(wrapper.text()).toContain('Paracetamol Drop');
  });

  it('validates required name field before submitting', async () => {
    const wrapper = mountModal();

    await wrapper.find('input#name').setValue('');
    await wrapper.find('form').trigger('submit');
    await flushPromises();

    expect(wrapper.emitted('submit')).toBeFalsy();
    expect(wrapper.text()).toContain('Nama paket obat wajib diisi.');
  });

  it('validates that package must have at least one medicine item', async () => {
    const wrapper = mountModal();

    await wrapper.find('input#name').setValue('Paket Tanpa Obat');
    await wrapper.find('form').trigger('submit');
    await flushPromises();

    expect(wrapper.emitted('submit')).toBeFalsy();
    expect(wrapper.text()).toContain('Paket obat harus memiliki minimal satu item obat.');
  });

  it('calculates subtotal and package price when item quantity or price changes', async () => {
    const wrapper = mountModal({
      packageData: {
        id: 1,
        name: 'Paket Test',
        price: 5000,
        quantity: 1,
        items: [
          {
            medicine_id: 1,
            medicine: { id: 1, name: 'Paracetamol' },
            quantity: 1,
            unit_price: 5000,
            subtotal: 5000
          }
        ]
      }
    });

    const qtyInput = wrapper.find('.col-item-qty input');
    await qtyInput.setValue(3);

    // subtotal should be 3 * 5000 = 15000
    expect(wrapper.text()).toContain('15.000');
    expect(wrapper.find('input#price').element.value).toBe('15000');
  });

  it('removes item from list and recalculates package total', async () => {
    const wrapper = mountModal({
      packageData: {
        id: 1,
        name: 'Paket Test',
        price: 15000,
        quantity: 1,
        items: [
          {
            medicine_id: 1,
            medicine: { id: 1, name: 'Paracetamol' },
            quantity: 1,
            unit_price: 5000,
            subtotal: 5000
          },
          {
            medicine_id: 2,
            medicine: { id: 2, name: 'Amoxicillin' },
            quantity: 1,
            unit_price: 10000,
            subtotal: 10000
          }
        ]
      }
    });

    const removeBtns = wrapper.findAll('.btn-remove-item');
    expect(removeBtns).toHaveLength(2);

    // Remove first item
    await removeBtns[0].trigger('click');

    expect(wrapper.findAll('.items-table tbody tr')).toHaveLength(1);
    expect(wrapper.find('input#price').element.value).toBe('10000');
  });

  it('emits submit with clean payload when valid', async () => {
    const wrapper = mountModal();

    await wrapper.find('input#name').setValue('  Paket Bersih  ');
    await wrapper.find('textarea#description').setValue('  Deskripsi singkat  ');
    wrapper.vm.form.items.push({
      medicine_id: 1,
      medicine_name: 'Paracetamol',
      quantity: 2,
      unit_price: 5000,
      subtotal: 10000
    });
    wrapper.vm.form.price = 10000;
    wrapper.vm.form.quantity = 2;

    await wrapper.find('form').trigger('submit');
    await flushPromises();

    expect(wrapper.emitted('submit')).toBeTruthy();
    expect(wrapper.emitted('submit')[0][0]).toEqual({
      name: 'Paket Bersih',
      price: 10000,
      quantity: 2,
      description: 'Deskripsi singkat',
      items: [
        {
          medicine_id: 1,
          quantity: 2,
          unit_price: 5000,
          subtotal: 10000
        }
      ]
    });
  });

  it('displays backend validation errors when provided in props', () => {
    const wrapper = mountModal({
      errors: {
        name: ['Nama paket obat sudah digunakan.'],
        price: ['Harga paket tidak valid.'],
        general: ['Terjadi kesalahan data.']
      }
    });

    expect(wrapper.text()).toContain('Nama paket obat sudah digunakan.');
    expect(wrapper.text()).toContain('Harga paket tidak valid.');
    expect(wrapper.text()).toContain('Terjadi kesalahan data.');
  });

  it('disables submit button when isSubmitting is true', () => {
    const wrapper = mountModal({
      isSubmitting: true
    });

    const submitBtn = wrapper.find('button[type="submit"]');
    expect(submitBtn.attributes('disabled')).toBeDefined();
  });

  it('emits close event when cancel button is clicked', async () => {
    const wrapper = mountModal();

    const cancelBtn = wrapper.find('button.btn-cancel');
    await cancelBtn.trigger('click');

    expect(wrapper.emitted('close')).toBeTruthy();
  });

  it('automatically fills unit price and calculates subtotal when medicine with price (e.g. Amoxan Drop) is selected', async () => {
    lookupService.getMedicinesPage.mockResolvedValue({
      data: [
        {
          id: 303,
          name: 'Amoxan Drop',
          code: 'DRG000002151',
          selling_price_per_unit: 2251.7,
          unit: 'Botol 15 ml'
        }
      ],
      meta: { current_page: 1, last_page: 1, per_page: 8, total: 1 }
    });

    const wrapper = mountModal();

    // Type query to search
    const searchInput = wrapper.find('input#medicine_search');
    await searchInput.setValue('Amoxan');
    await searchInput.trigger('input');
    await new Promise((resolve) => setTimeout(resolve, 400));
    await flushPromises();

    // Autocomplete item should show price tag
    const autocompleteBtn = wrapper.find('.autocomplete-item');
    expect(autocompleteBtn.exists()).toBe(true);
    expect(autocompleteBtn.text()).toContain('Amoxan Drop');
    expect(autocompleteBtn.text()).toContain('2.251,7');

    // Click to add medicine
    await autocompleteBtn.trigger('click');
    await flushPromises();

    // Table row should be populated
    const rows = wrapper.findAll('.items-table tbody tr');
    expect(rows).toHaveLength(1);
    expect(rows[0].text()).toContain('Amoxan Drop');
    expect(rows[0].text()).toContain('Satuan: Botol 15 ml');

    // Unit price should be 2251.7 and subtotal 2251.7
    const priceInput = rows[0].find('.col-item-price input');
    expect(Number(priceInput.element.value)).toBe(2251.7);
    expect(rows[0].find('.col-item-subtotal').text()).toContain('2.251,7');
    expect(wrapper.find('input#price').element.value).toBe('2251.7');

    // Change quantity to 2
    const qtyInput = wrapper.find('.col-item-qty input');
    await qtyInput.setValue(2);
    await flushPromises();

    // Subtotal should be 4503.4 and total 4503.4
    expect(wrapper.find('tbody .col-item-subtotal').text()).toContain('4.503,4');
    expect(wrapper.find('input#price').element.value).toBe('4503.4');
  });

  it('handles medicine with missing price by showing warning indicator and blocking submit until price entered', async () => {
    lookupService.getMedicinesPage.mockResolvedValue({
      data: [
        {
          id: 99,
          name: 'Obat Tanpa Harga',
          code: 'MED-NOL',
          selling_price_per_unit: null,
          unit: 'Vial'
        }
      ],
      meta: { current_page: 1, last_page: 1, per_page: 8, total: 1 }
    });

    const wrapper = mountModal();
    const searchInput = wrapper.find('input#medicine_search');
    await searchInput.setValue('Obat');
    await searchInput.trigger('input');
    await new Promise((resolve) => setTimeout(resolve, 400));
    await flushPromises();

    // Dropdown shows warning
    expect(wrapper.find('.no-price-tag').text()).toContain('Harga belum tersedia');

    // Add medicine
    await wrapper.find('.autocomplete-item').trigger('click');
    await flushPromises();

    // Row should show warning
    expect(wrapper.text()).toContain('Harga belum tersedia');

    // Fill package name and attempt submit
    await wrapper.find('input#name').setValue('Paket Baru');
    await wrapper.find('form').trigger('submit');
    await flushPromises();

    // Should block submission with error
    expect(wrapper.emitted('submit')).toBeFalsy();
    expect(wrapper.text()).toContain('Harga satuan obat belum tersedia atau wajib diisi.');

    // User manually enters price 5000
    const priceInput = wrapper.find('.col-item-price input');
    await priceInput.setValue(5000);
    await flushPromises();

    expect(wrapper.find('tbody .col-item-subtotal').text()).toContain('5.000');
    expect(wrapper.find('input#price').element.value).toBe('5000');

    // Submit should now succeed
    await wrapper.find('form').trigger('submit');
    await flushPromises();

    expect(wrapper.emitted('submit')).toBeTruthy();
    expect(wrapper.emitted('submit')[0][0].items[0].unit_price).toBe(5000);
  });

  it('enforces maxlength 45 on description and rejects > 45 chars on submit', async () => {
    const wrapper = mountModal({
      packageData: {
        id: 1,
        name: 'Paket Valid',
        price: 5000,
        items: [{ medicine_id: 1, medicine: { id: 1, name: 'Paracetamol' }, quantity: 1, unit_price: 5000, subtotal: 5000 }]
      }
    });

    const descInput = wrapper.find('textarea#description');
    expect(descInput.attributes('maxlength')).toBe('45');
    await descInput.setValue('A'.repeat(46));

    await wrapper.find('form').trigger('submit');
    await flushPromises();

    expect(wrapper.emitted('submit')).toBeFalsy();
    expect(wrapper.text()).toContain('Deskripsi paket obat maksimal 45 karakter.');
  });

  it('loads additional lookup pages when clicking "Muat lebih banyak obat"', async () => {
    lookupService.getMedicinesPage
      .mockResolvedValueOnce({
        data: [{ id: 1, name: 'Paracetamol 500mg', code: 'MED001', selling_price_per_unit: 5000, unit: 'Tablet' }],
        meta: { current_page: 1, last_page: 2, per_page: 8, total: 2 }
      })
      .mockResolvedValueOnce({
        data: [{ id: 2, name: 'Paracetamol Syrup', code: 'MED002', selling_price_per_unit: 12000, unit: 'Botol' }],
        meta: { current_page: 2, last_page: 2, per_page: 8, total: 2 }
      });

    const wrapper = mountModal();
    const searchInput = wrapper.find('input#medicine_search');
    await searchInput.setValue('Paracetamol');
    await searchInput.trigger('input');
    await new Promise((resolve) => setTimeout(resolve, 400));
    await flushPromises();

    const loadMoreBtn = wrapper.find('button.autocomplete-load-more');
    expect(loadMoreBtn.exists()).toBe(true);
    await loadMoreBtn.trigger('click');
    await flushPromises();

    expect(lookupService.getMedicinesPage).toHaveBeenLastCalledWith({ search: 'Paracetamol', per_page: 8, page: 2 });
    expect(wrapper.text()).toContain('Paracetamol Syrup');
  });

  it('shows detail loading and error banners and blocks submission', async () => {
    const loadingWrapper = mountModal({
      isLoadingDetail: true
    });
    expect(loadingWrapper.text()).toContain('Memuat detail paket obat...');
    expect(loadingWrapper.find('button[type="submit"]').attributes('disabled')).toBeDefined();

    const errorWrapper = mountModal({
      detailError: 'Gagal memuat detail paket obat.',
      packageData: { id: 1, name: 'Paket Demo', price: 5000, items: [] }
    });
    expect(errorWrapper.text()).toContain('Gagal memuat detail paket obat.');
    expect(errorWrapper.find('input#name').attributes('disabled')).toBeDefined();
    await errorWrapper.find('form').trigger('submit');
    expect(errorWrapper.emitted('submit')).toBeFalsy();
  });

  it('emits only changed package name in edit mode while preserving untouched legacy items and null/zero values', async () => {
    const wrapper = mountModal({
      packageData: {
        id: 12,
        name: 'Paket Awal',
        price: null,
        quantity: null,
        description: null,
        items: [
          {
            id: 77,
            medicine_id: 1,
            medicine: { id: 1, name: 'Paracetamol', selling_price_per_unit: 12000 },
            quantity: 0,
            unit_price: 12000,
            subtotal: 0,
            is_active: false
          }
        ]
      }
    });

    expect(wrapper.find('input#quantity').element.value).toBe('');
    expect(wrapper.find('input#price').element.value).toBe('');
    expect(wrapper.find('.col-item-qty input').element.value).toBe('0');
    expect(wrapper.find('.col-item-qty input').element.checkValidity()).toBe(true);

    await wrapper.find('input#name').setValue('Paket Diubah');
    await wrapper.find('form').trigger('submit');
    await flushPromises();

    expect(wrapper.emitted('submit')).toBeTruthy();
    expect(wrapper.emitted('submit')[0][0]).toEqual({
      name: 'Paket Diubah'
    });

    // Updating item quantity emits per-item diff without touching untouched fields
    const qtyInput = wrapper.find('.col-item-qty input');
    await qtyInput.setValue(2);
    await flushPromises();

    await wrapper.find('form').trigger('submit');
    await flushPromises();

    expect(wrapper.emitted('submit')).toHaveLength(2);
    expect(wrapper.emitted('submit')[1][0]).toEqual({
      name: 'Paket Diubah',
      item_changes: {
        upsert: [
          {
            id: 77,
            medicine_id: 1,
            quantity: 2,
            unit_price: 12000,
            subtotal: 24000,
            expected_quantity: 0,
            expected_subtotal: 0
          }
        ],
        remove_ids: []
      }
    });
  });

  it('preserves null subtotal without coercing null price/subtotal to zero when editing name', async () => {
    const wrapper = mountModal({
      packageData: {
        id: 15,
        name: 'Paket Kosong',
        price: null,
        quantity: null,
        description: null,
        items: [
          {
            id: 88,
            medicine_id: 2,
            medicine: { id: 2, name: 'Amoxicillin' },
            quantity: 1,
            unit_price: null,
            subtotal: null
          }
        ]
      }
    });

    expect(wrapper.find('input#price').element.value).toBe('');
    expect(wrapper.find('tbody .col-item-subtotal').text()).toContain('-');

    await wrapper.find('input#name').setValue('Paket Kosong Revisi');
    await wrapper.find('form').trigger('submit');
    await flushPromises();

    expect(wrapper.emitted('submit')).toBeTruthy();
    expect(wrapper.emitted('submit')[0][0]).toEqual({
      name: 'Paket Kosong Revisi'
    });
  });

  it('displays backend subtotal overflow validation error per item row', () => {
    const wrapper = mountModal({
      packageData: {
        id: 1,
        name: 'Paket Besar',
        price: 10000,
        quantity: null,
        items: [
          {
            id: 5,
            medicine_id: 1,
            medicine: { id: 1, name: 'Paracetamol' },
            quantity: 100000,
            unit_price: 30000,
            subtotal: 3000000000
          }
        ]
      },
      errors: {
        'items.0.subtotal': ['Subtotal item melebihi batas maksimum kapasitas kolom.']
      }
    });

    expect(wrapper.text()).toContain('Subtotal item melebihi batas maksimum kapasitas kolom.');
  });

  it('allows editing item B without being blocked by untouched legacy item A having zero quantity or null price/subtotal', async () => {
    const wrapper = mountModal({
      packageData: {
        id: 21,
        name: 'Paket Campuran Legacy',
        price: 5000,
        quantity: 1,
        description: null,
        items: [
          {
            id: 101,
            medicine_id: 1,
            medicine: { id: 1, name: 'Paracetamol', selling_price_per_unit: 12000 },
            quantity: 0,
            unit_price: 0,
            subtotal: 0
          },
          {
            id: 102,
            medicine_id: 2,
            medicine: { id: 2, name: 'Amoxicillin', selling_price_per_unit: 12000 },
            quantity: 1,
            unit_price: null,
            subtotal: null
          },
          {
            id: 103,
            medicine_id: 3,
            medicine: { id: 3, name: 'Vitamin C', selling_price_per_unit: 5000 },
            quantity: 1,
            unit_price: 5000,
            subtotal: 5000
          }
        ]
      }
    });

    const rows = wrapper.findAll('.items-table tbody tr');
    expect(rows).toHaveLength(3);
    // Row 2 has null unit_price & null subtotal — must not be replaced by selling_price_per_unit (12000)
    expect(rows[1].find('.col-item-subtotal').text()).toContain('-');

    // Edit ONLY item 3 quantity (1 -> 2)
    await rows[2].find('.col-item-qty input').setValue(2);
    await flushPromises();

    await wrapper.find('form').trigger('submit');
    await flushPromises();

    expect(wrapper.emitted('submit')).toBeTruthy();
    expect(wrapper.emitted('submit')[0][0]).toEqual({
      item_changes: {
        upsert: [
          {
            id: 103,
            medicine_id: 3,
            quantity: 2,
            unit_price: 5000,
            subtotal: 10000,
            expected_quantity: 1,
            expected_subtotal: 5000
          }
        ],
        remove_ids: []
      }
    });
  });

  it('restores saved non-divisible subtotal and package price when quantity is changed and reverted back to initial', async () => {
    const wrapper = mountModal({
      packageData: {
        id: 31,
        name: 'Paket Pecahan Revert',
        price: 100,
        quantity: 1,
        description: null,
        items: [
          {
            id: 201,
            medicine_id: 1,
            medicine: { id: 1, name: 'Paracetamol' },
            quantity: 3,
            unit_price: 33,
            subtotal: 100
          }
        ]
      }
    });

    const qtyInput = wrapper.find('.col-item-qty input');
    await qtyInput.setValue(4);
    await flushPromises();
    expect(wrapper.find('tbody .col-item-subtotal').text()).toContain('132');
    expect(wrapper.find('input#price').element.value).toBe('132');

    // Revert quantity 4 -> 3: restores original subtotal 100 and package price 100 instead of 3*33 = 99
    await qtyInput.setValue(3);
    await flushPromises();
    expect(wrapper.find('tbody .col-item-subtotal').text()).toContain('100');
    expect(wrapper.find('input#price').element.value).toBe('100');

    await wrapper.find('input#name').setValue('Paket Pecahan Revert Revisi');
    await wrapper.find('form').trigger('submit');
    await flushPromises();

    expect(wrapper.emitted('submit')).toBeTruthy();
    expect(wrapper.emitted('submit')[0][0]).toEqual({
      name: 'Paket Pecahan Revert Revisi'
    });
  });
});
