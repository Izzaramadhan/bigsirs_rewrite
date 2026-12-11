<script setup>
import { ref, computed, watch } from 'vue'
import ClinicalSelect from './ClinicalSelect.vue'

const props = defineProps({
  reports: {
    type: Array,
    default: () => [],
  },
  doctors: {
    type: Array,
    default: () => [],
  },
  employees: {
    type: Array,
    default: () => [],
  },
  defaultDoctorId: {
    type: [Number, String],
    default: null,
  },
  saving: {
    type: Boolean,
    default: false,
  },
  disabled: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['save-surgery-report', 'delete-surgery-report'])

const surgeryGrades = [
  { value: 'khusus', label: 'Khusus' },
  { value: 'besar', label: 'Besar' },
  { value: 'sedang', label: 'Sedang' },
  { value: 'kecil', label: 'Kecil' },
  { value: 'elective', label: 'Elective' },
  { value: 'emergency', label: 'Emergency' },
]

const editingId = ref(null)
const localErr = ref('')

const draft = ref({
  surgeonId: '',
  anesthetistId: '',
  dpjpId: '',
  assistantId: '',
  anesthesiaNurseId: '',
  nurseId: '',
  operationDate: new Date().toISOString().slice(0, 10),
  startTime: '',
  endTime: '',
  durationMinutes: '',
  anesthesiaType: '',
  surgeryGrade: '',
  surgeryName: '',
  preOpDiagnosis: '',
  postOpDiagnosis: '',
  complications: '',
  bleedingAmount: '',
  excisedTissue: '',
  sentToPa: 'tidak',
  findings: '',
})

const doctorOptions = computed(() =>
  (Array.isArray(props.doctors) ? props.doctors : [])
    .filter((d) => d && d.id)
    .map((d) => ({ value: String(d.id), label: d.name || `Dokter #${d.id}` })),
)

const employeeOptions = computed(() =>
  (Array.isArray(props.employees) ? props.employees : [])
    .filter((e) => e && e.id)
    .map((e) => ({
      value: String(e.id),
      label: e.position_name ? `${e.name} (${e.position_name})` : e.name,
    })),
)

watch(
  [() => props.defaultDoctorId, doctorOptions],
  ([defId, opts]) => {
    if (!draft.value.surgeonId && defId && opts.some((o) => o.value === String(defId))) {
      draft.value.surgeonId = String(defId)
      draft.value.dpjpId = String(defId)
    } else if (!draft.value.surgeonId && opts.length > 0) {
      draft.value.surgeonId = opts[0].value
    }
  },
  { immediate: true },
)

const resetDraft = () => {
  editingId.value = null
  localErr.value = ''
  draft.value = {
    surgeonId: props.defaultDoctorId ? String(props.defaultDoctorId) : doctorOptions.value[0]?.value || '',
    anesthetistId: '',
    dpjpId: props.defaultDoctorId ? String(props.defaultDoctorId) : '',
    assistantId: '',
    anesthesiaNurseId: '',
    nurseId: '',
    operationDate: new Date().toISOString().slice(0, 10),
    startTime: '',
    endTime: '',
    durationMinutes: '',
    anesthesiaType: '',
    surgeryGrade: '',
    surgeryName: '',
    preOpDiagnosis: '',
    postOpDiagnosis: '',
    complications: '',
    bleedingAmount: '',
    excisedTissue: '',
    sentToPa: 'tidak',
    findings: '',
  }
}

const loadReportIntoDraft = (row) => {
  if (props.disabled || props.saving) return
  editingId.value = row.id
  localErr.value = ''
  draft.value = {
    surgeonId: row.surgeon_id ? String(row.surgeon_id) : '',
    anesthetistId: row.anesthetist_id ? String(row.anesthetist_id) : '',
    dpjpId: row.dpjp_id ? String(row.dpjp_id) : '',
    assistantId: row.assistant_id ? String(row.assistant_id) : '',
    anesthesiaNurseId: row.anesthesia_nurse_id ? String(row.anesthesia_nurse_id) : '',
    nurseId: row.nurse_id ? String(row.nurse_id) : '',
    operationDate: row.operation_date || new Date().toISOString().slice(0, 10),
    startTime: row.start_time ? String(row.start_time).slice(0, 5) : '',
    endTime: row.end_time ? String(row.end_time).slice(0, 5) : '',
    durationMinutes: row.duration_minutes ?? '',
    anesthesiaType: row.anesthesia_type || '',
    surgeryGrade: row.surgery_grade || '',
    surgeryName: row.surgery_name || '',
    preOpDiagnosis: row.pre_op_diagnosis || '',
    postOpDiagnosis: row.post_op_diagnosis || '',
    complications: row.complications || '',
    bleedingAmount: row.bleeding_amount || '',
    excisedTissue: row.excised_tissue || '',
    sentToPa: row.sent_to_pa || 'tidak',
    findings: row.findings || '',
  }
}

const handleSave = () => {
  if (props.disabled || props.saving) return
  if (!draft.value.surgeonId) {
    localErr.value = 'Ahli bedah / operator wajib dipilih.'
    return
  }
  if (!draft.value.findings.trim()) {
    localErr.value = 'Isi laporan operasi dan temuan klinis wajib diisi.'
    return
  }
  localErr.value = ''

  emit('save-surgery-report', {
    reportId: editingId.value,
    payload: {
      surgeon_id: Number(draft.value.surgeonId),
      anesthetist_id: draft.value.anesthetistId ? Number(draft.value.anesthetistId) : null,
      dpjp_id: draft.value.dpjpId ? Number(draft.value.dpjpId) : Number(draft.value.surgeonId),
      assistant_id: draft.value.assistantId ? Number(draft.value.assistantId) : null,
      anesthesia_nurse_id: draft.value.anesthesiaNurseId ? Number(draft.value.anesthesiaNurseId) : null,
      nurse_id: draft.value.nurseId ? Number(draft.value.nurseId) : null,
      operation_date: draft.value.operationDate || null,
      start_time: draft.value.startTime || null,
      end_time: draft.value.endTime || null,
      duration_minutes: draft.value.durationMinutes !== '' ? Number(draft.value.durationMinutes) : null,
      anesthesia_type: draft.value.anesthesiaType.trim() || null,
      surgery_grade: draft.value.surgeryGrade || null,
      surgery_name: draft.value.surgeryName.trim() || null,
      pre_op_diagnosis: draft.value.preOpDiagnosis.trim() || null,
      post_op_diagnosis: draft.value.postOpDiagnosis.trim() || null,
      complications: draft.value.complications.trim() || null,
      bleeding_amount: draft.value.bleedingAmount.trim() || null,
      excised_tissue: draft.value.excisedTissue.trim() || null,
      sent_to_pa: draft.value.sentToPa || 'tidak',
      findings: draft.value.findings.trim(),
    },
    onSuccess: resetDraft,
  })
}
</script>

<template>
  <div class="clinical-workspace-panel oprep-page-wrap">
    <div v-if="reports.length > 0" class="oprep-card">
      <div class="oprep-card-header">
        <span class="oprep-card-title">LAPORAN OPERASI TERSIMPAN ({{ reports.length }})</span>
      </div>
      <div class="oprep-card-body">
        <div v-for="rep in reports" :key="rep.id" class="saved-report-box">
          <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
            <div>
              <strong>#{{ rep.id }} &bull; {{ rep.surgery_name || 'Laporan Operasi' }}</strong>
              <span class="font-mono" style="margin-left: 0.5rem; font-size: 0.82rem; color: #475569;">
                {{ rep.operation_date || '-' }} &bull; Bedah: {{ rep.surgeon_name || '-' }}
              </span>
            </div>
            <div style="display: flex; gap: 0.45rem;">
              <button type="button" class="cw-btn-secondary" :disabled="disabled || saving" @click="loadReportIntoDraft(rep)">
                Ubah
              </button>
              <button type="button" class="cw-btn-danger-icon" :disabled="disabled || saving" @click="emit('delete-surgery-report', rep.id)">
                Hapus
              </button>
            </div>
          </div>
          <p style="margin: 0.45rem 0 0; font-size: 0.86rem; color: #334155;">{{ rep.findings }}</p>
        </div>
      </div>
    </div>

    <div class="oprep-card">
      <div class="oprep-card-header" style="justify-content: space-between;">
        <span class="oprep-card-title">
          {{ editingId ? `UBAH LAPORAN OPERASI #${editingId}` : 'LAPORAN OPERASI BARU' }}
        </span>
        <button v-if="editingId" type="button" class="cw-btn-secondary" :disabled="saving" @click="resetDraft">
          Batal Edit
        </button>
      </div>

      <div class="oprep-card-body">
        <div class="oprep-grid">
          <div class="oprep-field">
            <label class="cw-label" for="rep-surgeon">Ahli Bedah <span class="cw-req">*</span></label>
            <ClinicalSelect id="rep-surgeon" v-model="draft.surgeonId" :options="doctorOptions" placeholder="-- pilih ahli bedah --" />
          </div>
          <div class="oprep-field">
            <label class="cw-label" for="rep-anest">Ahli Anestesi</label>
            <ClinicalSelect id="rep-anest" v-model="draft.anesthetistId" :options="doctorOptions" placeholder="-- opsional --" />
          </div>
          <div class="oprep-field">
            <label class="cw-label" for="rep-assist">Asisten Operasi</label>
            <ClinicalSelect id="rep-assist" v-model="draft.assistantId" :options="employeeOptions" placeholder="-- opsional --" />
          </div>
          <div class="oprep-field">
            <label class="cw-label" for="rep-date">Tanggal Operasi</label>
            <input id="rep-date" v-model="draft.operationDate" type="date" class="cw-input font-mono" :disabled="disabled || saving" />
          </div>
          <div class="oprep-field">
            <label class="cw-label" for="rep-start">Jam Mulai</label>
            <input id="rep-start" v-model="draft.startTime" type="time" class="cw-input font-mono" :disabled="disabled || saving" />
          </div>
          <div class="oprep-field">
            <label class="cw-label" for="rep-end">Jam Selesai</label>
            <input id="rep-end" v-model="draft.endTime" type="time" class="cw-input font-mono" :disabled="disabled || saving" />
          </div>
          <div class="oprep-field">
            <label class="cw-label" for="rep-grade">Macam Pembedahan</label>
            <select id="rep-grade" v-model="draft.surgeryGrade" class="cw-select" :disabled="disabled || saving">
              <option value="">-- opsional --</option>
              <option v-for="g in surgeryGrades" :key="g.value" :value="g.value">{{ g.label }}</option>
            </select>
          </div>
          <div class="oprep-field">
            <label class="cw-label" for="rep-name">Macam Operasi</label>
            <input id="rep-name" v-model="draft.surgeryName" type="text" class="cw-input" placeholder="Nama operasi..." :disabled="disabled || saving" />
          </div>
          <div class="oprep-field">
            <label class="cw-label" for="rep-anest-type">Jenis Anestesi</label>
            <input id="rep-anest-type" v-model="draft.anesthesiaType" type="text" class="cw-input" placeholder="Umum / Spinal / Lokal..." :disabled="disabled || saving" />
          </div>
          <div class="oprep-field">
            <label class="cw-label" for="rep-preop">Diagnosa Pre-Operasi</label>
            <input id="rep-preop" v-model="draft.preOpDiagnosis" type="text" class="cw-input" :disabled="disabled || saving" />
          </div>
          <div class="oprep-field">
            <label class="cw-label" for="rep-postop">Diagnosa Pasca-Operasi</label>
            <input id="rep-postop" v-model="draft.postOpDiagnosis" type="text" class="cw-input" :disabled="disabled || saving" />
          </div>
          <div class="oprep-field">
            <label class="cw-label" for="rep-pa">Dikirim untuk PA</label>
            <select id="rep-pa" v-model="draft.sentToPa" class="cw-select" :disabled="disabled || saving">
              <option value="tidak">Tidak</option>
              <option value="ya">Ya</option>
            </select>
          </div>
        </div>

        <label class="cw-label" for="laporan-operasi-text" style="display: block; margin-top: 0.75rem; margin-bottom: 0.35rem;">
          Laporan &amp; Temuan Operasi <span class="cw-req">*</span>
        </label>
        <textarea
          id="laporan-operasi-text"
          v-model="draft.findings"
          rows="8"
          class="cw-textarea oprep-textarea"
          aria-label="Laporan Operasi"
          placeholder="Tuliskan ringkasan laporan tindakan operasi, prosedur, dan temuan klinis..."
          :disabled="disabled || saving"
        ></textarea>

        <p v-if="localErr" style="color: #dc2626; font-size: 0.84rem; font-weight: 600; margin-top: 0.5rem;">
          {{ localErr }}
        </p>
      </div>
    </div>

    <div class="oprep-submit-footer">
      <button
        type="button"
        class="cw-btn-primary btn-save-oprep"
        :disabled="disabled || saving"
        @click="handleSave"
      >
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
          <polyline points="17 21 17 13 7 13 7 21"></polyline>
          <polyline points="7 3 7 8 15 8"></polyline>
        </svg>
        <span>{{ saving ? 'Menyimpan...' : editingId ? 'Perbarui Laporan' : 'Simpan Laporan Operasi' }}</span>
      </button>
    </div>
  </div>
</template>

<style scoped>
.oprep-page-wrap {
  display: flex;
  flex-direction: column;
  gap: 1.15rem;
}

.oprep-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  overflow: hidden;
}

.oprep-card-header {
  display: flex;
  align-items: center;
  background: #f8fafc;
  border-bottom: 1px solid #e2e8f0;
  padding: 0.85rem 1.25rem;
}

.oprep-card-title {
  font-size: 0.85rem;
  font-weight: 700;
  color: #334155;
  letter-spacing: 0.03em;
  text-transform: uppercase;
}

.oprep-card-body {
  padding: 1.25rem;
}

.oprep-textarea {
  width: 100%;
  min-height: 220px;
  font-size: 0.875rem;
  line-height: 1.6;
  resize: vertical;
}

.oprep-submit-footer {
  display: flex;
  justify-content: center;
}

.btn-save-oprep {
  min-width: 118px;
  height: 40px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.45rem;
  padding: 0 1.4rem;
  font-size: 0.875rem;
  font-weight: 600;
}

.btn-save-oprep svg {
  width: 16px;
  height: 16px;
}

.oprep-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.75rem;
}

.oprep-field {
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
}

.saved-report-box {
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  padding: 0.75rem 1rem;
  margin-bottom: 0.65rem;
  background: #f8fafc;
}

@media (max-width: 900px) {
  .oprep-grid {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>

