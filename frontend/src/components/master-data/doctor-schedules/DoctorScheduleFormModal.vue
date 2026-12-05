<script setup>
import { ref, watch, computed } from 'vue';
import SearchableSelect from '@/components/common/SearchableSelect.vue';
import MasterDataFormModal from '@/components/master-data/shared/MasterDataFormModal.vue';
import lookupService from '@/services/lookup.service';

const props = defineProps({
  isOpen: Boolean,
  editData: Object,
  loading: Boolean,
  errors: Object
});

const emit = defineEmits(['close', 'save']);

const rawDoctors = ref([]);
const rawPolyclinics = ref([]);
const lookupLoading = ref(false);
const lookupError = ref('');
let latestLookupRequest = 0;

const doctorOptions = computed(() => {
  const mapped = rawDoctors.value
    .map(doctor => {
      const name = doctor.name;
      const specialization = doctor.specialization_name ?? doctor.specialization?.name ?? '';

      if (!doctor.id || !name) return null;

      return {
        value: Number(doctor.id),
        label: specialization ? `${name} — ${specialization}` : name,
        name,
        specialization,
        isActive: doctor.is_active === true || doctor.is_active === 1
      };
    })
    .filter(Boolean);

  const editDoctor = props.editData?.doctor;
  if (props.editData?.doctor_id && !mapped.some(d => d.value === Number(props.editData.doctor_id))) {
    const name = editDoctor?.name || `Dokter #${props.editData.doctor_id}`;
    const spec = editDoctor?.specialization_name ?? editDoctor?.specialization ?? '';
    mapped.push({
      value: Number(props.editData.doctor_id),
      label: spec ? `${name} — ${spec} (Nonaktif)` : `${name} (Nonaktif)`,
      name,
      specialization: spec,
      isActive: false
    });
  }

  return mapped;
});

const polyclinicOptions = computed(() => {
  const mapped = rawPolyclinics.value.map(p => ({
    value: Number(p.id),
    label: p.code ? `${p.code} — ${p.name}` : p.name
  }));

  const editPoly = props.editData?.polyclinic;
  if (props.editData?.polyclinic_id && !mapped.some(p => p.value === Number(props.editData.polyclinic_id))) {
    const name = editPoly?.name || `Poliklinik #${props.editData.polyclinic_id}`;
    mapped.push({
      value: Number(props.editData.polyclinic_id),
      label: `${name} (Nonaktif)`
    });
  }

  return mapped;
});

const formData = ref({
  doctor_id: '',
  polyclinic_id: '',
  day_of_week: '',
  start_time: '',
  end_time: '',
  is_holiday: false,
  online_quota: ''
});

const dayOptions = [
  { value: 1, label: 'Senin' },
  { value: 2, label: 'Selasa' },
  { value: 3, label: 'Rabu' },
  { value: 4, label: 'Kamis' },
  { value: 5, label: 'Jumat' },
  { value: 6, label: 'Sabtu' },
  { value: 7, label: 'Minggu' }
];

const isEdit = computed(() => !!props.editData);

const loadOptions = async () => {
  const requestId = ++latestLookupRequest;
  lookupLoading.value = true;
  lookupError.value = '';

  try {
    const docParams = { per_page: 100, is_active: 1 };
    const polyParams = { per_page: 100, is_active: 1 };

    if (props.editData?.doctor_id) {
      docParams.ids = String(props.editData.doctor_id);
    }
    if (props.editData?.polyclinic_id) {
      polyParams.ids = String(props.editData.polyclinic_id);
    }

    const [docRes, polyRes] = await Promise.all([
      lookupService.getDoctors(docParams),
      lookupService.getPolyclinics(polyParams)
    ]);

    if (requestId !== latestLookupRequest) return;

    rawDoctors.value = docRes?.data ?? (Array.isArray(docRes) ? docRes : []);
    rawPolyclinics.value = Array.isArray(polyRes) ? polyRes : (polyRes?.data ?? []);
  } catch (err) {
    if (requestId === latestLookupRequest) {
      lookupError.value = 'Gagal memuat pilihan dokter atau poliklinik.';
      console.error('Failed to fetch schedule options', err);
    }
  } finally {
    if (requestId === latestLookupRequest) {
      lookupLoading.value = false;
    }
  }
};

watch(() => props.isOpen, async (newVal) => {
  if (!newVal) return;

  if (props.editData) {
    formData.value = {
      doctor_id: props.editData.doctor_id || '',
      polyclinic_id: props.editData.polyclinic_id || '',
      day_of_week: props.editData.day_of_week || '',
      start_time: props.editData.start_time || '',
      end_time: props.editData.end_time || '',
      is_holiday: Boolean(props.editData.is_holiday),
      online_quota: props.editData.online_quota !== null && props.editData.online_quota !== undefined ? props.editData.online_quota : ''
    };
  } else {
    formData.value = {
      doctor_id: '',
      polyclinic_id: '',
      day_of_week: '',
      start_time: '',
      end_time: '',
      is_holiday: false,
      online_quota: ''
    };
  }

  await loadOptions();
}, { immediate: true });

const save = () => {
  const payload = { ...formData.value };
  if (payload.online_quota === '') payload.online_quota = null;
  emit('save', payload);
};
</script>

<template>
  <MasterDataFormModal
    :is-open="isOpen"
    :title="isEdit ? 'Edit Jadwal Dokter' : 'Tambah Jadwal Dokter'"
    :is-submitting="loading"
    size="md"
    @close="emit('close')"
    @submit="save"
  >
    <div class="modal-form-wrapper">
      <div v-if="lookupError" class="alert-error" style="margin-bottom: 1rem; color: #991b1b; background: #fef2f2; border: 1px solid #f87171; padding: 0.75rem; border-radius: 6px;">
        {{ lookupError }}
        <button type="button" class="btn-retry-inline" style="margin-left: 0.5rem; text-decoration: underline; background: none; border: none; color: inherit; cursor: pointer;" @click="loadOptions">
          Coba Lagi
        </button>
      </div>
      <div v-if="errors?.general" class="alert-error" style="margin-bottom: 1rem; color: #991b1b; background: #fef2f2; border: 1px solid #f87171; padding: 0.75rem; border-radius: 6px;">
        {{ errors.general }}
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label class="form-label required">Nama Dokter</label>
          <SearchableSelect
            v-model="formData.doctor_id"
            :options="doctorOptions"
            :loading="lookupLoading"
            placeholder="Pilih Dokter"
            :is-invalid="!!errors?.doctor_id"
          />
          <div class="error-message" v-if="errors?.doctor_id">{{ errors.doctor_id[0] }}</div>
        </div>

        <div class="form-group">
          <label class="form-label required">Poliklinik</label>
          <SearchableSelect
            v-model="formData.polyclinic_id"
            :options="polyclinicOptions"
            :loading="lookupLoading"
            placeholder="Pilih Poliklinik"
            :is-invalid="!!errors?.polyclinic_id"
          />
          <div class="error-message" v-if="errors?.polyclinic_id">{{ errors.polyclinic_id[0] }}</div>
        </div>

        <div class="form-group">
          <label class="form-label required">Hari Praktik</label>
          <SearchableSelect
            v-model="formData.day_of_week"
            :options="dayOptions"
            placeholder="Pilih Hari"
            :is-invalid="!!errors?.day_of_week"
          />
          <div class="error-message" v-if="errors?.day_of_week">{{ errors.day_of_week[0] }}</div>
        </div>

        <div class="form-row" style="display: flex; gap: 1rem;">
          <div class="form-group" style="flex: 1;">
            <label class="form-label required">Jam Mulai</label>
            <input autocomplete="off" 
              type="time" 
              v-model="formData.start_time" 
              class="form-input" 
              :class="{ 'has-error': !!errors?.start_time }"
            />
            <div class="error-message" v-if="errors?.start_time">{{ errors.start_time[0] }}</div>
          </div>
          
          <div class="form-group" style="flex: 1;">
            <label class="form-label required">Jam Selesai</label>
            <input autocomplete="off" 
              type="time" 
              v-model="formData.end_time" 
              class="form-input"
              :class="{ 'has-error': !!errors?.end_time }"
            />
            <div class="error-message" v-if="errors?.end_time">{{ errors.end_time[0] }}</div>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label required">Status (Libur)</label>
          <select 
            v-model="formData.is_holiday" 
            class="form-select"
            :class="{ 'has-error': !!errors?.is_holiday }"
          >
            <option :value="false">Praktik</option>
            <option :value="true">Libur</option>
          </select>
          <div class="error-message" v-if="errors?.is_holiday">{{ errors.is_holiday[0] }}</div>
        </div>

        <div class="form-group">
          <label class="form-label">Kuota Online</label>
          <input autocomplete="off" 
            type="number" 
            v-model="formData.online_quota" 
            class="form-input" 
            min="0" 
            placeholder="Kosongkan jika tidak ada batas kuota"
            :class="{ 'has-error': !!errors?.online_quota }"
          />
          <div class="error-message" v-if="errors?.online_quota">{{ errors.online_quota[0] }}</div>
        </div>
      </div>
    </div>
  </MasterDataFormModal>
</template>
