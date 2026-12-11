<script setup>
import ExaminationSliceBidan from './ExaminationSliceBidan.vue'
import ExaminationSliceDokter from './ExaminationSliceDokter.vue'
import ExaminationSliceHais from './ExaminationSliceHais.vue'
import ExaminationSlicePerawat from './ExaminationSlicePerawat.vue'

defineProps({
  subTab: {
    type: String,
    default: 'dokter',
  },
  patient: {
    type: Object,
    required: true,
  },
  clinicalForm: {
    type: Object,
    required: true,
  },
  surgeries: {
    type: Object,
    default: () => ({ requests: [] }),
  },
  doctors: {
    type: Array,
    default: () => [],
  },
  nurses: {
    type: Array,
    default: () => [],
  },
  midwives: {
    type: Array,
    default: () => [],
  },
  physicalHistory: {
    type: Array,
    default: () => [],
  },
  saving: {
    type: Boolean,
    default: false,
  },
  disabled: {
    type: Boolean,
    default: false,
  },
  canUseDoctor: {
    type: Boolean,
    default: true,
  },
  canUseNurse: {
    type: Boolean,
    default: false,
  },
  canUseBidan: {
    type: Boolean,
    default: false,
  },
  haisMapping: {
    type: Object,
    default: null,
  },
  doctorUnavailableReason: {
    type: String,
    default: '',
  },
  nurseUnavailableReason: {
    type: String,
    default: '',
  },
  bidanUnavailableReason: {
    type: String,
    default: '',
  },
})

const emit = defineEmits(['save-clinical'])
</script>

<template>
  <div class="clinical-workspace-panel">
    <ExaminationSliceBidan
      v-if="subTab === 'bidan'"
      :bidan="clinicalForm.bidan"
      :midwives="midwives"
      :physical-history="physicalHistory"
      :can-save="canUseBidan"
      :unavailable-reason="bidanUnavailableReason"
      @save="emit('save-clinical', 'bidan')"
    />

    <ExaminationSliceDokter
      v-else-if="subTab === 'dokter'"
      :dokter="clinicalForm.dokter"
      :vitals="clinicalForm.vitals"
      :soap="clinicalForm.soap"
      :doctors="doctors"
      :saving="saving"
      :disabled="disabled"
      :can-save="canUseDoctor"
      :unavailable-reason="doctorUnavailableReason"
      @save="emit('save-clinical', 'dokter')"
    />

    <ExaminationSlicePerawat
      v-else-if="subTab === 'perawat'"
      :patient="patient"
      :vitals="clinicalForm.vitals"
      :nursing="clinicalForm.nursing"
      :nurses="nurses"
      :saving="saving"
      :disabled="disabled"
      :can-save="canUseNurse"
      :unavailable-reason="nurseUnavailableReason"
      @save="emit('save-clinical', 'perawat')"
    />

    <ExaminationSliceHais
      v-else
      :hais="clinicalForm.hais"
      :surgeries="surgeries"
      :can-save="false"
      :unavailable-reason="haisMapping?.status_note || 'Monitor HAIs dalam mode baca-saja karena pemetaan field alur rawat jalan dan log evaluasi bertanggal belum terbukti.'"
    />
  </div>
</template>
