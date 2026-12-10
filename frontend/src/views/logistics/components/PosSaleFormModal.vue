<script setup>
import { computed, nextTick, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { useLookupOptions } from '@/composables/useLookupOptions';
import posSalesService from '@/services/logistics/posSales.service';

const props = defineProps({
  isOpen: { type: Boolean, required: true },
  saleToEdit: { type: Object, default: null },
  isSubmitting: { type: Boolean, default: false },
  apiErrors: { type: Object, default: () => ({}) },
  errorMessage: { type: String, default: '' }
});

const emit = defineEmits(['close', 'submit']);
const errors = ref({});
const formData = reactive({ date: '', customerId: null });
const customerSearch = ref('');
const customerProfession = ref('');
const isCustomerDropdownOpen = ref(false);
const searchPending = ref(false);
const activeIndex = ref(-1);
let searchTimer;

const { options, loading, error, search, reset } = useLookupOptions(async ({ search: term }) => {
  const result = await posSalesService.getEmployeesLookup({ search: term, is_active: 1, per_page: 50 });
  return (result.data ?? []).filter((employee) => employee.id && employee.name?.trim());
});

const customerError = computed(() => errors.value.customer || props.apiErrors.customer_id?.[0]);
const activeOption = computed(() => isCustomerDropdownOpen.value ? options.value[activeIndex.value] : null);
const optionId = (id) => 'pos-customer-option-' + id;

const getTodayDate = () => new Intl.DateTimeFormat('sv-SE', { timeZone: 'Asia/Jakarta' }).format(new Date());

function resetLookup() {
  clearTimeout(searchTimer);
  searchPending.value = false;
  isCustomerDropdownOpen.value = false;
  activeIndex.value = -1;
  reset();
}

function handleCustomerInput(event) {
  resetLookup();
  customerSearch.value = event.target.value;
  formData.customerId = null;
  customerProfession.value = '';
  errors.value.customer = '';
  isCustomerDropdownOpen.value = true;
  if (customerSearch.value.trim().length < 2) return;

  searchPending.value = true;
  searchTimer = setTimeout(() => {
    searchPending.value = false;
    search(customerSearch.value);
  }, 250);
}

function selectCustomer(employee) {
  formData.customerId = employee.id;
  customerSearch.value = employee.name;
  customerProfession.value = employee.profession || '';
  errors.value.customer = '';
  resetLookup();
}

function handleCustomerFocus() {
  if (formData.customerId) return;
  isCustomerDropdownOpen.value = true;
  if (customerSearch.value.trim().length >= 2 && !searchPending.value && !loading.value && !options.value.length && !error.value) {
    search(customerSearch.value);
  }
}

function handleCustomerBlur(event) {
  if (!event.currentTarget.contains(event.relatedTarget)) {
    isCustomerDropdownOpen.value = false;
    activeIndex.value = -1;
  }
}

function handleCustomerKeys(event) {
  if (event.key === 'Escape' && isCustomerDropdownOpen.value) {
    event.preventDefault();
    isCustomerDropdownOpen.value = false;
    activeIndex.value = -1;
  } else if (event.key === 'Enter' && activeOption.value) {
    event.preventDefault();
    selectCustomer(activeOption.value);
  } else if (['ArrowDown', 'ArrowUp'].includes(event.key) && options.value.length) {
    event.preventDefault();
    isCustomerDropdownOpen.value = true;
    const last = options.value.length - 1;
    activeIndex.value = event.key === 'ArrowDown'
      ? Math.min(activeIndex.value + 1, last)
      : (activeIndex.value < 0 ? last : Math.max(activeIndex.value - 1, 0));
    nextTick(() => document.getElementById(optionId(activeOption.value?.id))?.scrollIntoView?.({ block: 'nearest' }));
  }
}

watch(() => props.isOpen, (open) => {
  resetLookup();
  if (!open) return;
  errors.value = {};
  formData.date = props.saleToEdit?.sale_date?.slice(0, 10) || getTodayDate();
  formData.customerId = props.saleToEdit?.customer_id ?? null;
  customerSearch.value = props.saleToEdit?.buyer_name || '';
  customerProfession.value = props.saleToEdit?.customer?.profession || '';
}, { immediate: true });

onBeforeUnmount(() => clearTimeout(searchTimer));

function handleSubmit() {
  if (props.isSubmitting) return;
  errors.value = {};
  if (!formData.date) errors.value.date = 'Tanggal transaksi wajib diisi.';
  if (!formData.customerId) errors.value.customer = 'Pilih pembeli dari hasil pencarian pegawai.';
  if (Object.keys(errors.value).length) return;
  emit('submit', { transaction_date: formData.date, customer_id: formData.customerId });
}

function handleClose() {
  if (!props.isSubmitting) emit('close');
}
</script>

<template>
  <Teleport to="body">
    <div
      v-if="isOpen"
      class="modal-overlay"
      @click.self="handleClose"
    >
      <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="pos-sale-form-title">
        <!-- Modal Header -->
        <div class="modal-header">
          <div class="header-title-box">
            <span class="header-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="8.5" cy="7" r="4"></circle>
                <line x1="20" y1="8" x2="20" y2="14"></line>
                <line x1="23" y1="11" x2="17" y2="11"></line>
              </svg>
            </span>
            <h3 id="pos-sale-form-title" class="modal-title">
              {{ saleToEdit ? 'Edit Penjualan Bebas' : 'Tambah Penjualan Bebas' }}
            </h3>
          </div>
          <button
            type="button"
            class="btn-close"
            aria-label="Tutup modal"
            @click="handleClose"
          >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="18" y1="6" x2="6" y2="18"></line>
              <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
          </button>
        </div>

        <!-- Modal Form Body -->
        <form @submit.prevent="handleSubmit">
          <div class="modal-body">
            <p v-if="errorMessage" class="invalid-feedback" role="alert">{{ errorMessage }}</p>
            <!-- 1. Tanggal -->
            <div class="form-group">
              <label for="input-pos-sale-date" class="form-label">
                Tanggal <span class="text-danger">*</span>
              </label>
              <input
                id="input-pos-sale-date"
                v-model="formData.date"
                type="date"
                class="form-control"
                :class="{ 'is-invalid': errors.date || apiErrors.transaction_date }"
                required
              />
              <span v-if="errors.date || apiErrors.transaction_date" class="invalid-feedback">
                {{ errors.date || apiErrors.transaction_date?.[0] }}
              </span>
            </div>

            <div class="form-group" @focusout="handleCustomerBlur">
              <label for="input-pos-sale-customer" class="form-label">
                Pembeli <span class="text-danger">*</span>
              </label>
              <input
                id="input-pos-sale-customer"
                type="text"
                role="combobox"
                class="form-control"
                :class="{ 'is-invalid': customerError }"
                :value="customerSearch"
                :aria-expanded="isCustomerDropdownOpen"
                :aria-controls="isCustomerDropdownOpen ? 'pos-customer-options' : undefined"
                :aria-activedescendant="activeOption ? optionId(activeOption.id) : undefined"
                :aria-invalid="Boolean(customerError)"
                :aria-describedby="customerError ? 'pos-customer-error' : 'pos-customer-help'"
                aria-autocomplete="list"
                placeholder="Cari nama atau NIP pegawai"
                autocomplete="off"
                maxlength="100"
                :disabled="isSubmitting"
                required
                @input="handleCustomerInput"
                @focus="handleCustomerFocus"
                @keydown="handleCustomerKeys"
              />
              <div v-if="isCustomerDropdownOpen" class="customer-dropdown-menu">
                <p v-if="customerSearch.trim().length < 2" class="dropdown-empty-item" role="status">
                  Ketik minimal 2 karakter untuk mencari.
                </p>
                <p v-else-if="searchPending || loading" class="dropdown-empty-item" role="status">
                  Mencari pegawai...
                </p>
                <div v-else-if="error" class="dropdown-empty-item" role="alert">
                  Referensi pembeli gagal dimuat.
                  <button type="button" class="lookup-retry" @click="search(customerSearch)">Coba Lagi</button>
                </div>
                <p v-else-if="!options.length" class="dropdown-empty-item" role="status">
                  Pegawai aktif tidak ditemukan.
                </p>
                <ul id="pos-customer-options" class="customer-options" role="listbox" aria-label="Hasil pencarian pembeli">
                  <li
                    v-for="(employee, index) in options"
                    :id="optionId(employee.id)"
                    :key="employee.id"
                    role="option"
                    :aria-selected="index === activeIndex"
                    class="dropdown-item"
                    @pointerdown.prevent
                    @click="selectCustomer(employee)"
                  >
                    <span class="cust-name">{{ employee.name }}</span>
                    <span class="cust-meta">
                      {{ employee.profession || 'Jabatan belum tercatat' }}<template v-if="employee.code"> ? NIP {{ employee.code }}</template>
                    </span>
                  </li>
                </ul>
              </div>
              <span v-if="customerError" id="pos-customer-error" class="invalid-feedback" role="alert">{{ customerError }}</span>
              <span v-else id="pos-customer-help" class="cust-meta">
                {{ formData.customerId ? (customerProfession || 'Pembeli terhubung ke data pegawai.') : 'Pilih pembeli dari daftar pegawai aktif.' }}
              </span>
            </div>
          </div>

          <!-- Modal Footer -->
          <div class="modal-footer">
            <button
              type="button"
              class="btn-cancel"
              :disabled="isSubmitting"
              @click="handleClose"
            >
              Batal
            </button>
            <button
              type="submit"
              class="btn-primary"
              :disabled="isSubmitting"
            >
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                <polyline points="17 21 17 13 7 13 7 21"></polyline>
                <polyline points="7 3 7 8 15 8"></polyline>
              </svg>
              <span>{{ isSubmitting ? 'Menyimpan...' : (saleToEdit ? 'Simpan Perubahan' : 'Buat Draf') }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </Teleport>
</template>

<style scoped>
.modal-overlay {
  position: fixed;
  inset: 0;
  background-color: rgba(15, 23, 42, 0.45);
  backdrop-filter: blur(2px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 9999;
  padding: 1.25rem;
}

.modal-card {
  background: #ffffff;
  border-radius: 12px;
  width: 100%;
  max-width: 480px;
  max-height: calc(100dvh - 2.5rem);
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
  display: flex;
  flex-direction: column;
  overflow-y: auto;
  animation: modalScale 0.2s ease-out;
}

@keyframes modalScale {
  from {
    opacity: 0;
    transform: scale(0.96);
  }
  to {
    opacity: 1;
    transform: scale(1);
  }
}

.modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 1.15rem 1.5rem;
  border-bottom: 1px solid #f1f5f9;
  background: #f8fafc;
  border-top-left-radius: 12px;
  border-top-right-radius: 12px;
}

.header-title-box {
  display: flex;
  align-items: center;
  gap: 0.6rem;
}

.header-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  border-radius: 8px;
  background: var(--color-primary-light, #dff7f4);
  color: var(--color-primary, #087f78);
}

.header-icon svg {
  width: 18px;
  height: 18px;
}

.modal-title {
  margin: 0;
  font-size: 1.125rem;
  font-weight: 700;
  color: var(--color-text-navy, #17243d);
}

.btn-close {
  background: transparent;
  border: none;
  color: #94a3b8;
  cursor: pointer;
  padding: 0.35rem;
  border-radius: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.15s ease;
}

.btn-close:hover {
  background: #e2e8f0;
  color: #1e293b;
}

.btn-close svg {
  width: 18px;
  height: 18px;
}

.modal-body {
  padding: 1.5rem;
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
  position: relative;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
  position: relative;
}

.form-label {
  font-size: 0.85rem;
  font-weight: 600;
  color: #334155;
}

.customer-dropdown-menu {
  max-height: 12rem;
  overflow-y: auto;
  background: var(--color-card-bg, #ffffff);
  border: 1px solid var(--color-border, #cbd5e1);
  border-radius: 8px;
}

.customer-options {
  padding: 0;
  margin: 0;
  list-style: none;
}

.dropdown-item {
  padding: 0.6rem 0.85rem;
  display: grid;
  gap: 0.2rem;
  cursor: pointer;
}

.dropdown-item:hover,
.dropdown-item[aria-selected='true'] {
  background: var(--color-primary-light, #dff7f4);
}

.cust-name {
  font-size: 0.875rem;
  font-weight: 600;
}

.cust-meta,
.dropdown-empty-item {
  font-size: 0.8rem;
  color: var(--color-text-secondary, #64748b);
}

.dropdown-empty-item {
  margin: 0;
  padding: 0.6rem 0.85rem;
}

.lookup-retry {
  margin-left: 0.25rem;
  color: var(--color-primary, #087f78);
  text-decoration: underline;
  cursor: pointer;
}

.form-control {
  width: 100%;
  padding: 0.6rem 0.85rem;
  font-size: 0.875rem;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  background-color: #ffffff;
  color: #1e293b;
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
  box-sizing: border-box;
}

.form-control:focus {
  outline: none;
  border-color: var(--color-primary, #087f78);
  box-shadow: 0 0 0 3px rgba(8, 127, 120, 0.15);
}

.is-invalid {
  border-color: #ef4444 !important;
}

.invalid-feedback {
  font-size: 0.78rem;
  color: #ef4444;
}

.text-danger {
  color: #ef4444;
}

.text-navy {
  color: #0f172a;
}

.text-muted {
  color: #64748b;
}

.text-xs {
  font-size: 0.75rem;
}

.font-semibold {
  font-weight: 600;
}

.modal-footer {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 0.75rem;
  padding: 1.15rem 1.5rem;
  border-top: 1px solid #f1f5f9;
  background: #f8fafc;
  border-bottom-left-radius: 12px;
  border-bottom-right-radius: 12px;
}

.btn-cancel {
  padding: 0.55rem 1.15rem;
  font-size: 0.875rem;
  font-weight: 500;
  border-radius: 6px;
  background: #ffffff;
  border: 1px solid #cbd5e1;
  color: #475569;
  cursor: pointer;
  transition: all 0.15s ease;
}

.btn-cancel:hover {
  background: #f1f5f9;
  color: #1e293b;
}

.btn-primary {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.55rem 1.25rem;
  font-size: 0.875rem;
  font-weight: 600;
  border-radius: 6px;
  background-color: var(--color-primary, #087f78);
  border: 1px solid transparent;
  color: #ffffff;
  cursor: pointer;
  transition: all 0.15s ease;
}

.btn-primary:hover:not(:disabled) {
  background-color: #066660;
}

.btn-primary:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.btn-primary svg {
  width: 16px;
  height: 16px;
}
</style>
