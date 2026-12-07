import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import RadiologyGroupModal from '../RadiologyGroupModal.vue';
import axios from '@/utils/axios';

vi.mock('@/utils/axios', () => ({
  default: {
    get: vi.fn((url) => {
      if (url.includes('radiology-categories')) {
        return Promise.resolve({ data: [{ id: 1, name: 'Radiografi Konvensional' }] });
      }
      if (url.includes('radiology-types')) {
        return Promise.resolve({ data: [{ id: 2, name: 'Foto Polos' }] });
      }
      if (url.includes('activity-types')) {
        return Promise.resolve({ data: [{ id: 3, name: 'Kegiatan Radiologi' }] });
      }
      if (url.includes('radiology-item-groups')) {
        return Promise.resolve({ data: [{ id: 4, name: 'Thorax' }] });
      }
      return Promise.resolve({ data: [] });
    })
  }
}));

describe('RadiologyGroupModal.vue', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  const mountModal = (propsData = {}) => {
    return mount(RadiologyGroupModal, {
      props: {
        isOpen: true,
        group: null,
        isSubmitting: false,
        errors: {},
        ...propsData
      },
      global: {
        stubs: {
          teleport: true
        }
      }
    });
  };

  it('renders correctly with default title for new group and contains all 10 fields in order', async () => {
    const wrapper = mountModal();
    await flushPromises();

    expect(wrapper.text()).toContain('Tambah Grup Radiologi');

    // 1. Nama Grup Radiologi
    expect(wrapper.find('input#name').exists()).toBe(true);
    // 2. Kategori Radiologi
    expect(wrapper.find('select#radiology_category_id').exists()).toBe(true);
    // 3. Tipe Radiologi
    expect(wrapper.find('select#radiology_type_id').exists()).toBe(true);
    // 4. Jenis Kegiatan
    expect(wrapper.find('select#activity_type_id').exists()).toBe(true);
    // 5. Kelompok Pemeriksaan
    expect(wrapper.text()).toContain('Kelompok Pemeriksaan');
    // 6. Harga
    expect(wrapper.find('input#price').exists()).toBe(true);
    // 7. Harga Interpretasi
    expect(wrapper.find('input#interpretation_price').exists()).toBe(true);
    // 8. Status Tampil
    expect(wrapper.find('input#status_active').exists()).toBe(true);
    expect(wrapper.find('input#status_inactive').exists()).toBe(true);
    // 9. Loinc Code
    expect(wrapper.find('input#loinc_code').exists()).toBe(true);
    // 10. Loinc Url
    expect(wrapper.find('input#loinc_url').exists()).toBe(true);

    // Default status is Aktif
    expect(wrapper.find('input#status_active').element.checked).toBe(true);
  });

  it('populates fields when group prop is provided for editing', async () => {
    const group = {
      id: 1,
      name: 'Rontgen Thorax Standar',
      radiology_category_id: 1,
      radiology_type_id: 2,
      activity_type_id: 3,
      radiology_item_group_ids: [4],
      price: 150000,
      interpretation_price: 50000,
      is_active: false,
      loinc_code: '24606-6',
      loinc_url: 'https://loinc.org/24606-6/'
    };

    const wrapper = mountModal({ group });
    await flushPromises();

    expect(wrapper.text()).toContain('Edit Grup Radiologi');
    expect(wrapper.find('input#name').element.value).toBe('Rontgen Thorax Standar');
    expect(wrapper.find('select#radiology_category_id').element.value).toBe('1');
    expect(wrapper.find('select#radiology_type_id').element.value).toBe('2');
    expect(wrapper.find('select#activity_type_id').element.value).toBe('3');
    expect(Number(wrapper.find('input#price').element.value)).toBe(150000);
    expect(Number(wrapper.find('input#interpretation_price').element.value)).toBe(50000);
    expect(wrapper.find('input#status_inactive').element.checked).toBe(true);
    expect(wrapper.find('input#loinc_code').element.value).toBe('24606-6');
    expect(wrapper.find('input#loinc_url').element.value).toBe('https://loinc.org/24606-6/');
  });

  it('validates required fields before submitting', async () => {
    const wrapper = mountModal();
    await flushPromises();

    await wrapper.find('form').trigger('submit');
    await flushPromises();

    expect(wrapper.emitted('submit')).toBeFalsy();
    expect(wrapper.text()).toContain('Nama grup radiologi wajib diisi.');
  });

  it('emits submit event with proper payload when valid data is entered', async () => {
    const wrapper = mountModal();
    await flushPromises();

    await wrapper.find('input#name').setValue('Rontgen Baru');
    await wrapper.find('select#radiology_category_id').setValue('1');
    await wrapper.find('select#radiology_type_id').setValue('2');
    await wrapper.find('select#activity_type_id').setValue('3');
    await wrapper.find('input#price').setValue(200000);
    await wrapper.find('input#interpretation_price').setValue(75000);
    await wrapper.find('input#loinc_code').setValue('1234-5');
    await wrapper.find('input#loinc_url').setValue('https://loinc.org/1234-5');

    await wrapper.find('form').trigger('submit');
    await flushPromises();

    expect(wrapper.emitted('submit')).toBeTruthy();
    const payload = wrapper.emitted('submit')[0][0];
    expect(payload.name).toBe('Rontgen Baru');
    expect(payload.radiology_category_id).toBe(1);
    expect(payload.radiology_type_id).toBe(2);
    expect(payload.activity_type_id).toBe(3);
    expect(payload.price).toBe(200000);
    expect(payload.interpretation_price).toBe(75000);
    expect(payload.is_active).toBe(true);
    expect(payload.loinc_code).toBe('1234-5');
    expect(payload.loinc_url).toBe('https://loinc.org/1234-5');
  });

  it('loads next pages from activity-types lookup so multi-page options remain selectable', async () => {
    axios.get.mockImplementation((url, config) => {
      if (url === '/master-data/activity-types/lookup') {
        if (config?.params?.page === 2) {
          return Promise.resolve({
            data: {
              data: [{ id: 8, name: '-- C.T. Scan' }],
              meta: { current_page: 2, last_page: 2, per_page: 1, total: 2 },
            },
          });
        }
        return Promise.resolve({
          data: {
            data: [{ id: 3, name: 'Kegiatan Radiologi' }],
            meta: { current_page: 1, last_page: 2, per_page: 1, total: 2 },
          },
        });
      }
      if (url.includes('radiology-categories')) {
        return Promise.resolve({ data: [{ id: 1, name: 'Radiografi Konvensional' }] });
      }
      if (url.includes('radiology-types')) {
        return Promise.resolve({ data: [{ id: 2, name: 'Foto Polos' }] });
      }
      if (url.includes('radiology-item-groups')) {
        return Promise.resolve({ data: [{ id: 4, name: 'Thorax' }] });
      }
      return Promise.resolve({ data: [] });
    });

    const wrapper = mountModal();
    await flushPromises();

    expect(wrapper.find('select#activity_type_id').text()).toContain('-- C.T. Scan');
  });

  it('memuat semua halaman lookup kategori, tipe, dan kelompok item serta mempertahankan relasi nonaktif saat edit', async () => {
    axios.get.mockImplementation((url, config) => {
      if (url === '/lookups/radiology-categories') {
        if (config?.params?.page === 2) {
          return Promise.resolve({
            data: {
              data: [{ id: 12, name: 'Kategori Halaman 2', is_active: true }],
              meta: { current_page: 2, last_page: 2, per_page: 1, total: 2 },
            },
          });
        }
        return Promise.resolve({
          data: {
            data: [{ id: 1, name: 'Radiografi Konvensional', is_active: true }],
            meta: { current_page: 1, last_page: 2, per_page: 1, total: 2 },
          },
        });
      }
      if (url === '/lookups/radiology-types') {
        if (config?.params?.page === 2) {
          return Promise.resolve({
            data: {
              data: [{ id: 22, name: 'Tipe Halaman 2', is_active: true }],
              meta: { current_page: 2, last_page: 2, per_page: 1, total: 2 },
            },
          });
        }
        return Promise.resolve({
          data: {
            data: [{ id: 2, name: 'Foto Polos', is_active: true }],
            meta: { current_page: 1, last_page: 2, per_page: 1, total: 2 },
          },
        });
      }
      if (url === '/master-data/activity-types/lookup') {
        return Promise.resolve({ data: [{ id: 3, name: 'Kegiatan Radiologi' }] });
      }
      if (url === '/lookups/radiology-item-groups') {
        if (config?.params?.page === 2) {
          return Promise.resolve({
            data: {
              data: [{ id: 42, name: 'Kelompok Halaman 2', is_active: true }],
              meta: { current_page: 2, last_page: 2, per_page: 1, total: 2 },
            },
          });
        }
        return Promise.resolve({
          data: {
            data: [{ id: 4, name: 'Thorax', is_active: true }],
            meta: { current_page: 1, last_page: 2, per_page: 1, total: 2 },
          },
        });
      }
      return Promise.resolve({ data: [] });
    });

    const editGroup = {
      id: 9,
      name: 'Grup Warisan',
      radiology_category_id: 91,
      radiology_type_id: 92,
      activity_type_id: 93,
      radiology_item_group_ids: [94],
      category: { id: 91, name: 'Kategori Nonaktif Tersimpan', is_active: false },
      type: { id: 92, name: 'Tipe Nonaktif Tersimpan', is_active: false },
      activity_type: { id: 93, name: 'Kegiatan Nonaktif Tersimpan', is_active: false },
      item_groups: [{ id: 94, name: 'Kelompok Nonaktif Tersimpan', is_active: false }],
      price: 100000,
      interpretation_price: 25000,
      is_active: true,
    };

    const wrapper = mountModal({ group: editGroup });
    await flushPromises();

    expect(wrapper.find('select#radiology_category_id').text()).toContain('Kategori Halaman 2');
    expect(wrapper.find('select#radiology_category_id').text()).toContain('Kategori Nonaktif Tersimpan');
    expect(wrapper.find('select#radiology_type_id').text()).toContain('Tipe Halaman 2');
    expect(wrapper.find('select#activity_type_id').text()).toContain('Kegiatan Nonaktif Tersimpan');
    expect(wrapper.text()).toContain('Kelompok Nonaktif Tersimpan');

    expect(wrapper.find('select#radiology_category_id').element.value).toBe('91');
    expect(wrapper.find('select#radiology_type_id').element.value).toBe('92');
    expect(wrapper.find('select#activity_type_id').element.value).toBe('93');

    await wrapper.setProps({ isLoadingDetail: true });
    expect(wrapper.text()).toContain('Memuat detail grup radiologi...');
    await wrapper.find('form').trigger('submit');
    expect(wrapper.emitted('submit')).toBeFalsy();

    await wrapper.setProps({ isLoadingDetail: false, detailError: 'Gagal memuat detail grup radiologi.' });
    expect(wrapper.text()).toContain('Gagal memuat detail grup radiologi.');
    await wrapper.find('form').trigger('submit');
    expect(wrapper.emitted('submit')).toBeFalsy();
  });

  it('mempertahankan tarif NULL dan tidak mengirim ulang tarif maupun kelompok item yang tidak diubah saat edit', async () => {
    const groupWithNullTariffs = {
      id: 7,
      name: 'Grup Tarif Kosong',
      radiology_category_id: 1,
      radiology_type_id: 2,
      activity_type_id: 3,
      radiology_item_group_ids: [4],
      item_groups: [{ id: 4, name: 'Thorax', is_active: true }],
      price: null,
      interpretation_price: null,
      is_active: true,
    };

    const wrapper = mountModal({ group: groupWithNullTariffs });
    await flushPromises();

    expect(wrapper.find('input#price').element.value).toBe('');
    expect(wrapper.find('input#interpretation_price').element.value).toBe('');

    await wrapper.find('input#name').setValue('Grup Tarif Kosong Revisi');
    await wrapper.find('form').trigger('submit');
    await flushPromises();

    expect(wrapper.emitted('submit')).toBeTruthy();
    const firstPayload = wrapper.emitted('submit')[0][0];
    expect(firstPayload.name).toBe('Grup Tarif Kosong Revisi');
    expect(firstPayload).not.toHaveProperty('price');
    expect(firstPayload).not.toHaveProperty('interpretation_price');
    expect(firstPayload).not.toHaveProperty('radiology_item_group_ids');

    await wrapper.find('input#price').setValue('125000');
    await wrapper.find('form').trigger('submit');
    await flushPromises();

    const secondPayload = wrapper.emitted('submit')[1][0];
    expect(secondPayload.price).toBe(125000);
    expect(secondPayload).not.toHaveProperty('interpretation_price');
  });

  it('menampilkan pesan kegagalan lookup dan menyediakan tombol Coba Lagi saat lookup 503', async () => {
    axios.get.mockImplementation((url) => {
      if (url === '/master-data/activity-types/lookup') {
        return Promise.reject({ response: { status: 503, data: { message: 'Service Unavailable' } } });
      }
      if (url.includes('radiology-categories')) {
        return Promise.resolve({ data: [{ id: 1, name: 'Radiografi Konvensional' }] });
      }
      if (url.includes('radiology-types')) {
        return Promise.resolve({ data: [{ id: 2, name: 'Foto Polos' }] });
      }
      if (url.includes('radiology-item-groups')) {
        return Promise.resolve({ data: [{ id: 4, name: 'Thorax' }] });
      }
      return Promise.resolve({ data: [] });
    });

    const wrapper = mountModal();
    await flushPromises();

    const alertBox = wrapper.find('.alert-error--with-action');
    expect(alertBox.exists()).toBe(true);
    expect(alertBox.text()).toContain('Jenis Kegiatan');

    const retryBtn = wrapper.find('.btn-retry-lookup');
    expect(retryBtn.exists()).toBe(true);
    expect(retryBtn.text()).toContain('Coba Lagi');

    axios.get.mockImplementation((url) => {
      if (url === '/master-data/activity-types/lookup') {
        return Promise.resolve({ data: [{ id: 3, name: 'Kegiatan Radiologi Pulih' }] });
      }
      if (url.includes('radiology-categories')) {
        return Promise.resolve({ data: [{ id: 1, name: 'Radiografi Konvensional' }] });
      }
      if (url.includes('radiology-types')) {
        return Promise.resolve({ data: [{ id: 2, name: 'Foto Polos' }] });
      }
      if (url.includes('radiology-item-groups')) {
        return Promise.resolve({ data: [{ id: 4, name: 'Thorax' }] });
      }
      return Promise.resolve({ data: [] });
    });

    await retryBtn.trigger('click');
    await flushPromises();

    expect(wrapper.find('.alert-error--with-action').exists()).toBe(false);
    expect(wrapper.find('select#activity_type_id').text()).toContain('Kegiatan Radiologi Pulih');
  });
});
