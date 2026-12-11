<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import MasterDataPageHeader from '@/components/master-data/shared/MasterDataPageHeader.vue'
import AppToast from '@/components/common/AppToast.vue'
import { useExaminationWorkspace } from '@/composables/examination/useExaminationWorkspace'

import './components/patient/patientWorkspace.css'
import ExaminationTabHistory from './components/patient/ExaminationTabHistory.vue'
import ExaminationTabAllergy from './components/patient/ExaminationTabAllergy.vue'
import ExaminationTabClinical from './components/patient/ExaminationTabClinical.vue'
import ExaminationTabDiagnosis from './components/patient/ExaminationTabDiagnosis.vue'
import ExaminationTabProcedures from './components/patient/ExaminationTabProcedures.vue'
import ExaminationTabOrderResep from './components/patient/ExaminationTabOrderResep.vue'
import ExaminationTabOrderLab from './components/patient/ExaminationTabOrderLab.vue'
import ExaminationTabOrderRadiologi from './components/patient/ExaminationTabOrderRadiologi.vue'
import ExaminationTabOperasiVk from './components/patient/ExaminationTabOperasiVk.vue'
import ExaminationTabOperasiSchedule from './components/patient/ExaminationTabOperasiSchedule.vue'
import ExaminationTabOperasiLaporan from './components/patient/ExaminationTabOperasiLaporan.vue'
import ExaminationTabResume from './components/patient/ExaminationTabResume.vue'
import ExaminationTabBilling from './components/patient/ExaminationTabBilling.vue'

const route = useRoute()
const router = useRouter()
const ws = useExaminationWorkspace()

const activeTab = ref('riwayat')
const activeSubTabs = ref({
  pemeriksaan: 'dokter',
  order: 'pharmacy',
  operasi: 'vk',
})
const openDropdown = ref(null)
const tabsNavRef = ref(null)

const toast = ref({
  show: false,
  type: 'success',
  title: '',
  message: '',
})

const showToast = ({ type = 'success', title, message }) => {
  toast.value = { show: true, type, title, message }
}

const closeToast = () => {
  toast.value.show = false
}

const patientSummary = ws.patientSummary
const allergyNote = ws.allergyNote
const clinicalForm = ws.clinicalForm
const hasAllergy = ws.hasAllergy

const formatDateDMY = (isoDate) => {
  if (!isoDate) return '-'
  const parts = String(isoDate).split('-')
  if (parts.length !== 3) return isoDate
  return `${parts[2]}-${parts[1]}-${parts[0]}`
}

const formatGuarantorLabel = (val) => {
  if (!val) return 'UMUM'
  const lower = String(val).toLowerCase()
  if (lower.includes('umum') || lower.includes('tunai') || lower.includes('mandiri')) {
    return 'UMUM'
  }
  return val
}

const loadAll = async () => {
  const res = await ws.loadPatientData(route.params.id)
  if (!res?.ok && res?.error) {
    showToast({
      type: 'error',
      title: 'Kunjungan Tidak Ditemukan',
      message: res.error,
    })
  }
}

loadAll()
ws.loadStaffCatalogs()
ws.loadOrderCatalogs()
ws.loadOperationAndResumeCatalogs()

watch(
  () => route.params.id,
  () => {
    activeTab.value = 'riwayat'
    openDropdown.value = null
    loadAll()
  },
)

const handleDocumentClick = (e) => {
  if (tabsNavRef.value && !tabsNavRef.value.contains(e.target)) {
    openDropdown.value = null
  }
}

const handleKeydown = (e) => {
  if (e.key === 'Escape') {
    openDropdown.value = null
  }
}

onMounted(() => {
  document.addEventListener('click', handleDocumentClick)
  document.addEventListener('keydown', handleKeydown)
})

onBeforeUnmount(() => {
  document.removeEventListener('click', handleDocumentClick)
  document.removeEventListener('keydown', handleKeydown)
})

const tabMenus = {
  pemeriksaan: [
    { key: 'bidan', label: 'ASESMEN AWAL BIDAN (NONAKTIF)' },
    { key: 'dokter', label: 'ASESMEN AWAL DOKTER' },
    { key: 'perawat', label: 'ASESMEN AWAL PERAWAT' },
    { key: 'hais', label: 'MONITOR HAIS (BACA SAJA)' },
  ],
  order: [
    { key: 'pharmacy', label: 'RESEP' },
    { key: 'lab', label: 'LABORATORIUM' },
    { key: 'radiology', label: 'RADIOLOGI' },
  ],
  operasi: [
    { key: 'vk', label: 'VK' },
    { key: 'ibs', label: 'IBS' },
    { key: 'surgery_report', label: 'LAPORAN OPERASI' },
  ],
}

const selectTab = (tabKey) => {
  activeTab.value = tabKey
  openDropdown.value = null
  if (tabKey === 'resume') {
    ws.loadOperationAndResumeCatalogs()
  } else if (tabKey === 'tagihan') {
    ws.loadBillingSummary()
  }
}

const toggleDropdown = (groupKey) => {
  openDropdown.value = openDropdown.value === groupKey ? null : groupKey
}

const selectSubTab = (groupKey, subKey) => {
  activeTab.value = groupKey
  activeSubTabs.value = {
    ...activeSubTabs.value,
    [groupKey]: subKey,
  }
  openDropdown.value = null
  if (groupKey === 'order') {
    ws.loadOrderCatalogs(subKey)
  } else if (groupKey === 'operasi') {
    ws.loadOperationAndResumeCatalogs()
  }
}

const handleChangeStatus = async (targetStatus) => {
  const res = await ws.updateServiceStatus(targetStatus)
  if (res?.ok) {
    showToast({
      type: 'success',
      title: 'Status Pelayanan Diperbarui',
      message: `Status kunjungan ${patientSummary.value.patient_name} sekarang ${patientSummary.value.status}.`,
    })
  } else if (res?.error) {
    showToast({
      type: 'error',
      title: 'Gagal Memperbarui Status',
      message: res.error,
    })
  }
}

const handleSaveAllergy = async (note) => {
  const res = await ws.saveAllergy(note)
  if (res?.ok) {
    const requestedClear = !String(note || '').trim()
    let message = res.note
      ? `Catatan alergi pasien ${patientSummary.value.patient_name} berhasil disimpan.`
      : `Catatan alergi pasien ${patientSummary.value.patient_name} dikosongkan.`
    if (requestedClear && res.note && res.allergySource === 'mpi') {
      message = `Catatan alergi kunjungan dikosongkan. Alergi obat/makanan terdaftar (${res.note}) tetap dipertahankan.`
    }
    showToast({
      type: 'success',
      title: 'Data Alergi Disimpan',
      message,
    })
  } else if (res?.error) {
    showToast({
      type: 'error',
      title: 'Gagal Menyimpan Alergi',
      message: res.error,
    })
  }
}

const handleSaveClinical = async (role) => {
  if (role === 'bidan' || role === 'hais') {
    return
  }
  const res = await ws.saveClinicalAssessment(role)
  if (res?.ok) {
    const label = role === 'perawat' ? 'Asesmen Awal Perawat' : 'Asesmen Awal Dokter'
    showToast({
      type: 'success',
      title: 'Catatan Klinis Disimpan',
      message: `${label} pasien ${patientSummary.value.patient_name} berhasil disimpan ke server.`,
    })
  } else if (res?.error) {
    showToast({
      type: 'error',
      title: 'Gagal Menyimpan Asesmen',
      message: res.error,
    })
  }
}

const handleDiagnosisAction = async (actionFn, arg, successTitle, successMessage, errorTitle) => {
  const res = await actionFn(arg)
  if (res?.ok) {
    showToast({ type: 'success', title: successTitle, message: successMessage })
  } else if (res?.error) {
    showToast({ type: 'error', title: errorTitle, message: res.error })
  }
}

const prescriptionHistory = computed(() =>
  (Array.isArray(patientSummary.value.visit_history) ? patientSummary.value.visit_history : [])
    .filter((v) => Array.isArray(v.prescriptions) && v.prescriptions.length > 0)
    .map((v) => ({
      id: v.visit_id || v.id,
      date: v.visit_date || v.visit_datetime || '-',
      unit: v.polyclinic || '-',
      doctor: v.doctor || '-',
      prescriptions: v.prescriptions,
    })),
)

const handleSavePrescription = async ({ prescriptionId = null, payload, onSuccess }) => {
  const res = await ws.savePrescriptionOrder(payload, prescriptionId)
  if (res?.ok) {
    onSuccess?.()
    showToast({
      type: 'success',
      title: prescriptionId ? 'Order Resep Diperbarui' : 'Order Resep Disimpan',
      message: 'Order resep berhasil tercatat ke database kunjungan.',
    })
  } else if (res?.error) {
    showToast({ type: 'error', title: 'Gagal Menyimpan Resep', message: res.error })
  }
}

const handleSaveLabOrder = async ({ labId = null, payload, onSuccess }) => {
  const res = await ws.saveLabOrder(payload, labId)
  if (res?.ok) {
    onSuccess?.()
    showToast({
      type: 'success',
      title: labId ? 'Order Lab Diperbarui' : 'Order Lab Disimpan',
      message: 'Order laboratorium berhasil disimpan ke server.',
    })
  } else if (res?.error) {
    showToast({ type: 'error', title: 'Gagal Menyimpan Order Lab', message: res.error })
  }
}

const handleSaveRadiologyOrder = async ({ radiologyId = null, payload, onSuccess }) => {
  const res = await ws.saveRadiologyOrder(payload, radiologyId)
  if (res?.ok) {
    onSuccess?.()
    showToast({
      type: 'success',
      title: radiologyId ? 'Order Radiologi Diperbarui' : 'Order Radiologi Disimpan',
      message: 'Order radiologi berhasil disimpan ke server.',
    })
  } else if (res?.error) {
    showToast({ type: 'error', title: 'Gagal Menyimpan Order Radiologi', message: res.error })
  }
}

const handleSaveSurgerySchedule = async ({ scheduleId = null, payload, onSuccess }) => {
  const res = await ws.saveSurgerySchedule(payload, scheduleId)
  if (res?.ok) {
    onSuccess?.()
    showToast({
      type: 'success',
      title: scheduleId ? 'Jadwal IBS Diperbarui' : 'Jadwal IBS Disimpan',
      message: 'Jadwal operasi IBS berhasil disimpan ke server.',
    })
  } else if (res?.error) {
    showToast({ type: 'error', title: 'Gagal Menyimpan Jadwal IBS', message: res.error })
  }
}

const handleSaveVkLog = async ({ vkLogId = null, payload, onSuccess }) => {
  const res = await ws.saveVkLog(payload, vkLogId)
  if (res?.ok) {
    onSuccess?.()
    showToast({
      type: 'success',
      title: vkLogId ? 'Log VK Diperbarui' : 'Log VK Disimpan',
      message: 'Catatan tindakan VK berhasil disimpan ke server.',
    })
  } else if (res?.error) {
    showToast({ type: 'error', title: 'Gagal Menyimpan Log VK', message: res.error })
  }
}

const handleSaveSurgeryReport = async ({ reportId = null, payload, onSuccess }) => {
  const res = await ws.saveSurgeryReport(payload, reportId)
  if (res?.ok) {
    onSuccess?.()
    showToast({
      type: 'success',
      title: reportId ? 'Laporan Operasi Diperbarui' : 'Laporan Operasi Disimpan',
      message: 'Laporan operasi berhasil disimpan ke server.',
    })
  } else if (res?.error) {
    showToast({ type: 'error', title: 'Gagal Menyimpan Laporan Operasi', message: res.error })
  }
}

const handleSaveResume = async (payload) => {
  const res = await ws.saveResume(payload)
  if (res?.ok) {
    showToast({
      type: 'success',
      title: payload?.finalize ? 'Resume Medis Difinalisasi' : 'Draf Resume Disimpan',
      message: payload?.finalize
        ? 'Resume medis berhasil disimpan dan pelayanan kunjungan berstatus Selesai.'
        : 'Draf resume medis berhasil disimpan ke server.',
    })
  } else if (res?.error) {
    showToast({ type: 'error', title: 'Gagal Menyimpan Resume', message: res.error })
  }
}

const handlePrintResume = () => {
  if (typeof window !== 'undefined' && typeof window.print === 'function') {
    window.print()
  }
}

const doctorUnavailableReason = computed(() => {
  if (ws.isServiceLocked.value) {
    return 'Kunjungan sudah berstatus Selesai atau terkunci oleh farmasi/billing. Catatan dalam mode baca-saja.'
  }
  if (!ws.staffAvailability.value.dokter || ws.doctors.value.length === 0) {
    return 'Belum ada dokter aktif pada master dokter.'
  }
  return ''
})

const nurseUnavailableReason = computed(() => {
  if (ws.isServiceLocked.value) {
    return 'Kunjungan sudah berstatus Selesai atau terkunci oleh farmasi/billing. Catatan dalam mode baca-saja.'
  }
  if (!ws.staffAvailability.value.perawat || ws.nurses.value.length === 0) {
    return 'Form Asesmen Awal Perawat dinonaktifkan karena belum ada pegawai berjabatan Perawat yang aktif di master pegawai.'
  }
  return ''
})

const bidanUnavailableReason = computed(() => {
  if (!ws.staffAvailability.value.bidan_schema_mapped && !ws.staffAvailability.value.bidan) {
    return 'Form Asesmen Awal Bidan dinonaktifkan: tabel trx_pemeriksaan_obsteri_bidan belum memetakan kolom kebidanan dan pegawai berjabatan Bidan belum tersedia.'
  }
  if (!ws.staffAvailability.value.bidan) {
    return 'Form Asesmen Awal Bidan dinonaktifkan karena belum ada pegawai berjabatan Bidan aktif di master pegawai.'
  }
  return 'Form Asesmen Awal Bidan belum diaktifkan pada Tahap 1.'
})

const statusBadgeClass = computed(() => {
  if (patientSummary.value.status === 'Selesai') return 'status-pill--done'
  if (patientSummary.value.status === 'Dibatalkan') return 'status-pill--cancel'
  return 'status-pill--active'
})

const goBack = () => {
  router.push('/pemeriksaan')
}
</script>

<template>
  <div class="page-container exam-patient-page">
    <!-- Toast Notification -->
    <AppToast
      :show="toast.show"
      :type="toast.type"
      :title="toast.title"
      :message="toast.message"
      @close="closeToast"
    />

    <!-- Standardized Page Header -->
    <MasterDataPageHeader
      title="Pemeriksaan Pasien"
      subtitle="Ringkasan identitas pasien, riwayat kunjungan, dan catatan pemeriksaan klinis terintegrasi."
      :breadcrumbs="[
        { label: 'Home', active: false },
        { label: 'Pemeriksaan', active: false },
        { label: 'Pemeriksaan Pasien', active: true }
      ]"
      badge="Pemeriksaan"
    >
      <template #actions>
        <button
          type="button"
          class="btn-secondary btn-header-back"
          @click="goBack"
        >
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="15 18 9 12 15 6"></polyline>
          </svg>
          <span>Kembali ke Pemeriksaan</span>
        </button>
      </template>
    </MasterDataPageHeader>

    <div class="page-content">
      <div v-if="ws.isLoadingPatient.value" class="card stage-state-card">
        <p class="stage-state-text">Memuat data kunjungan pasien...</p>
      </div>

      <div v-else-if="ws.loadPatientError.value" class="card stage-state-card stage-state-card--error" role="alert">
        <div>
          <h2 class="stage-state-title">Gagal Memuat Data Kunjungan</h2>
          <p class="stage-state-text">{{ ws.loadPatientError.value }}</p>
        </div>
        <div class="stage-state-actions">
          <button type="button" class="btn-secondary btn-header-back" @click="loadAll">Muat Ulang</button>
          <button type="button" class="cw-btn-primary" @click="goBack">Kembali ke Daftar</button>
        </div>
      </div>

      <template v-else>
        <!-- Card 1: DATA PASIEN & STATUS PELAYANAN -->
        <div class="card patient-info-card">
          <div class="card-header-bar">
            <div class="header-left">
              <div class="header-icon-box" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                  <circle cx="12" cy="7" r="4"></circle>
                </svg>
              </div>
              <div>
                <h2 class="card-title">DATA PASIEN</h2>
                <p class="card-subtitle">{{ patientSummary.polyclinic }} &bull; {{ patientSummary.doctor }}</p>
              </div>
            </div>

            <div class="header-chips">
              <span class="queue-badge-chip font-mono">No. Antrean: {{ patientSummary.queue_number }}</span>
              <span class="exam-status-pill" :class="statusBadgeClass">{{ patientSummary.status }}</span>
              <button
                v-if="patientSummary.status === 'Menunggu'"
                type="button"
                class="cw-btn-primary btn-status-step"
                :disabled="ws.savingFlags.value.status"
                @click="handleChangeStatus('Proses')"
              >
                Mulai Periksa
              </button>
              <button
                v-if="patientSummary.status !== 'Selesai' && !ws.isServiceLocked.value"
                type="button"
                class="cw-btn-primary btn-status-finish"
                :disabled="ws.savingFlags.value.status"
                @click="handleChangeStatus('Ya')"
              >
                Selesaikan Pemeriksaan
              </button>
            </div>
          </div>

          <div class="patient-summary-body">
            <div class="patient-kv-list">
              <div class="kv-row">
                <span class="kv-label">No. RM</span>
                <span class="kv-colon">:</span>
                <span class="kv-value">
                  <span class="rm-tag font-mono">{{ patientSummary.medical_record_number }}</span>
                </span>
              </div>
              <div class="kv-row">
                <span class="kv-label">Nama</span>
                <span class="kv-colon">:</span>
                <span class="kv-value">
                  <strong>{{ patientSummary.patient_name }}</strong>
                  <span class="gender-tag"> ({{ patientSummary.gender }})</span>
                </span>
              </div>
              <div class="kv-row">
                <span class="kv-label">TTL</span>
                <span class="kv-colon">:</span>
                <span class="kv-value">{{ patientSummary.birth_place }}, {{ formatDateDMY(patientSummary.birth_date) }}</span>
              </div>
              <div class="kv-row">
                <span class="kv-label">Alamat</span>
                <span class="kv-colon">:</span>
                <span class="kv-value">{{ patientSummary.address }}</span>
              </div>
              <div class="kv-row">
                <span class="kv-label">Jaminan</span>
                <span class="kv-colon">:</span>
                <span class="kv-value">
                  <span class="guarantor-tag">{{ formatGuarantorLabel(patientSummary.guarantor_type) }}</span>
                </span>
              </div>
            </div>
          </div>
        </div>

        <!-- Card 2: Tabbed Clinical Workspace -->
        <div class="card tabs-workspace-card">
        <div ref="tabsNavRef" class="clinical-tabs-bar" role="tablist" aria-label="Menu Pemeriksaan Pasien">
          <!-- Tab 1: RIWAYAT -->
          <button
            type="button"
            role="tab"
            class="tab-btn"
            :class="{ 'is-active': activeTab === 'riwayat' }"
            :aria-selected="activeTab === 'riwayat'"
            @click="selectTab('riwayat')"
          >
            RIWAYAT
          </button>

          <!-- Tab 2: ALERGI (Red Alert Styling) -->
          <button
            type="button"
            role="tab"
            class="tab-btn tab-btn--allergy"
            :class="{ 'is-active': activeTab === 'alergi' }"
            :aria-selected="activeTab === 'alergi'"
            @click="selectTab('alergi')"
          >
            <span>ALERGI</span>
            <span v-if="hasAllergy" class="allergy-badge" title="Pasien memiliki catatan alergi">!</span>
          </button>

          <!-- Tab 3: PEMERIKSAAN (Dropdown) -->
          <div class="tab-dropdown-wrap">
            <button
              type="button"
              role="tab"
              class="tab-btn tab-btn--dropdown"
              :class="{ 'is-active': activeTab === 'pemeriksaan', 'is-open': openDropdown === 'pemeriksaan' }"
              :aria-expanded="openDropdown === 'pemeriksaan'"
              @click.stop="toggleDropdown('pemeriksaan')"
            >
              <span>PEMERIKSAAN</span>
              <svg class="tab-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="6 9 12 15 18 9"></polyline>
              </svg>
            </button>

            <div v-if="openDropdown === 'pemeriksaan'" class="tab-dropdown-menu" role="menu">
              <button
                v-for="sub in tabMenus.pemeriksaan"
                :key="sub.key"
                type="button"
                role="menuitem"
                class="tab-dropdown-item"
                :class="{ 'is-current': activeTab === 'pemeriksaan' && activeSubTabs.pemeriksaan === sub.key }"
                @click="selectSubTab('pemeriksaan', sub.key)"
              >
                {{ sub.label }}
              </button>
            </div>
          </div>

          <!-- Tab 4: DIAGNOSIS -->
          <button
            type="button"
            role="tab"
            class="tab-btn"
            :class="{ 'is-active': activeTab === 'diagnosis' }"
            :aria-selected="activeTab === 'diagnosis'"
            @click="selectTab('diagnosis')"
          >
            DIAGNOSIS
          </button>

          <!-- Tab 5: TINDAKAN -->
          <button
            type="button"
            role="tab"
            class="tab-btn"
            :class="{ 'is-active': activeTab === 'tindakan' }"
            :aria-selected="activeTab === 'tindakan'"
            @click="selectTab('tindakan')"
          >
            TINDAKAN
          </button>

          <!-- Tab 6: ORDER (Dropdown) -->
          <div class="tab-dropdown-wrap">
            <button
              type="button"
              role="tab"
              class="tab-btn tab-btn--dropdown"
              :class="{ 'is-active': activeTab === 'order', 'is-open': openDropdown === 'order' }"
              :aria-expanded="openDropdown === 'order'"
              @click.stop="toggleDropdown('order')"
            >
              <span>ORDER</span>
              <svg class="tab-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="6 9 12 15 18 9"></polyline>
              </svg>
            </button>

            <div v-if="openDropdown === 'order'" class="tab-dropdown-menu" role="menu">
              <button
                v-for="sub in tabMenus.order"
                :key="sub.key"
                type="button"
                role="menuitem"
                class="tab-dropdown-item"
                :class="{ 'is-current': activeTab === 'order' && activeSubTabs.order === sub.key }"
                @click="selectSubTab('order', sub.key)"
              >
                {{ sub.label }}
              </button>
            </div>
          </div>

          <!-- Tab 7: OPERASI (Dropdown) -->
          <div class="tab-dropdown-wrap">
            <button
              type="button"
              role="tab"
              class="tab-btn tab-btn--dropdown"
              :class="{ 'is-active': activeTab === 'operasi', 'is-open': openDropdown === 'operasi' }"
              :aria-expanded="openDropdown === 'operasi'"
              @click.stop="toggleDropdown('operasi')"
            >
              <span>OPERASI</span>
              <svg class="tab-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="6 9 12 15 18 9"></polyline>
              </svg>
            </button>

            <div v-if="openDropdown === 'operasi'" class="tab-dropdown-menu" role="menu">
              <button
                v-for="sub in tabMenus.operasi"
                :key="sub.key"
                type="button"
                role="menuitem"
                class="tab-dropdown-item"
                :class="{ 'is-current': activeTab === 'operasi' && activeSubTabs.operasi === sub.key }"
                @click="selectSubTab('operasi', sub.key)"
              >
                {{ sub.label }}
              </button>
            </div>
          </div>

          <!-- Tab 8: RESUME MEDIS -->
          <button
            type="button"
            role="tab"
            class="tab-btn"
            :class="{ 'is-active': activeTab === 'resume' }"
            :aria-selected="activeTab === 'resume'"
            @click="selectTab('resume')"
          >
            RESUME MEDIS
          </button>

          <!-- Tab 9: TAGIHAN -->
          <button
            type="button"
            role="tab"
            class="tab-btn"
            :class="{ 'is-active': activeTab === 'tagihan' }"
            :aria-selected="activeTab === 'tagihan'"
            @click="selectTab('tagihan')"
          >
            TAGIHAN
          </button>
        </div>

        <!-- Tab Content Body -->
        <div :key="ws.workspaceVisitKey.value" class="clinical-tabs-body">
          <ExaminationTabHistory
            v-if="activeTab === 'riwayat'"
            :visit-history="patientSummary.visit_history"
          />

          <ExaminationTabAllergy
            v-else-if="activeTab === 'alergi'"
            :allergy-note="allergyNote"
            :allergy-info="ws.allergyInfo.value"
            :saving="ws.savingFlags.value.allergy"
            :disabled="ws.isSaveLocked.value"
            @save-allergy="handleSaveAllergy"
          />

          <ExaminationTabClinical
            v-else-if="activeTab === 'pemeriksaan'"
            :sub-tab="activeSubTabs.pemeriksaan"
            :patient="patientSummary"
            :clinical-form="clinicalForm"
            :doctors="ws.doctors.value"
            :nurses="ws.nurses.value"
            :midwives="ws.midwives.value"
            :saving="ws.savingFlags.value.clinical"
            :disabled="ws.isSaveLocked.value"
            :can-use-doctor="ws.canUseDoctorForm.value"
            :can-use-nurse="ws.canUseNurseForm.value"
            :can-use-bidan="ws.canUseBidanForm.value"
            :hais-mapping="ws.haisMapping.value"
            :doctor-unavailable-reason="doctorUnavailableReason"
            :nurse-unavailable-reason="nurseUnavailableReason"
            :bidan-unavailable-reason="bidanUnavailableReason"
            @save-clinical="handleSaveClinical"
          />

          <ExaminationTabDiagnosis
            v-else-if="activeTab === 'diagnosis'"
            :initial-diagnosis="patientSummary.initial_diagnosis"
            :diagnoses="ws.diagnoses.value"
            :icd9-list="ws.icd9List.value"
            :odontograms="ws.odontograms.value"
            :icd10-catalog="ws.icd10Catalog.value"
            :icd9-catalog="ws.icd9Catalog.value"
            :searching-icd10="ws.searchingIcd10.value"
            :searching-icd9="ws.searchingIcd9.value"
            :saving="ws.savingFlags.value.diagnosis"
            :disabled="ws.isSaveLocked.value"
            @search-icd10="(q) => ws.searchIcd10Options(q)"
            @search-icd9="(q) => ws.searchIcd9Options(q)"
            @add-diagnosis="(item) => handleDiagnosisAction(ws.addDiagnosis, item, 'Diagnosis ICD-10 Ditambahkan', `${item.code} berhasil disimpan.`, 'Gagal Menambah Diagnosis')"
            @update-diagnosis="(item) => handleDiagnosisAction(ws.updateDiagnosis, item, 'Diagnosis ICD-10 Diperbarui', `${item.code} berhasil diperbarui.`, 'Gagal Memperbarui Diagnosis')"
            @remove-diagnosis="(id) => handleDiagnosisAction(ws.removeDiagnosis, id, 'Diagnosis ICD-10 Dihapus', 'Diagnosis berhasil diarsipkan dari kunjungan.', 'Gagal Menghapus Diagnosis')"
            @add-icd9="(item) => handleDiagnosisAction(ws.addIcd9, item, 'Prosedur ICD-9 Ditambahkan', `${item.code} berhasil disimpan.`, 'Gagal Menambah ICD-9')"
            @update-icd9="(item) => handleDiagnosisAction(ws.updateIcd9, item, 'Prosedur ICD-9 Diperbarui', `${item.code} berhasil diperbarui.`, 'Gagal Memperbarui ICD-9')"
            @remove-icd9="(id) => handleDiagnosisAction(ws.removeIcd9, id, 'Prosedur ICD-9 Dihapus', 'Prosedur ICD-9 berhasil diarsipkan dari kunjungan.', 'Gagal Menghapus ICD-9')"
          />

          <ExaminationTabProcedures
            v-else-if="activeTab === 'tindakan'"
            :procedures="ws.procedures.value"
            :procedure-catalog="ws.procedureCatalog.value"
            :package-catalog="ws.procedurePackageCatalog.value"
            :doctors="ws.doctors.value"
            :paramedics="ws.allEmployees.value"
            :default-doctor-id="patientSummary.doctor_id"
            :searching="ws.searchingProcedures.value"
            :saving="ws.savingFlags.value.procedure"
            :disabled="ws.isSaveLocked.value"
            @search-procedures="({ mode, search }) => ws.searchProcedureOptions(mode, search)"
            @add-procedure="(item) => handleDiagnosisAction(ws.addProcedureItem, item, 'Tindakan Ditambahkan', `${item.name} berhasil disimpan ke kunjungan.`, 'Gagal Menambah Tindakan')"
            @update-procedure="(item) => handleDiagnosisAction(ws.updateProcedureItem, item, 'Tindakan Diperbarui', `${item.name} berhasil diperbarui.`, 'Gagal Memperbarui Tindakan')"
            @remove-procedure="(id) => handleDiagnosisAction(ws.removeProcedureItem, id, 'Tindakan Dihapus', 'Tindakan berhasil diarsipkan dari kunjungan.', 'Gagal Menghapus Tindakan')"
          />

          <ExaminationTabOrderResep
            v-else-if="activeTab === 'order' && activeSubTabs.order === 'pharmacy'"
            :prescriptions="ws.prescriptions.value"
            :stock-catalog="ws.pharmacyStockCatalog.value"
            :package-catalog="ws.medicinePackageCatalog.value"
            :warehouses="ws.warehouseOptions.value"
            :signa-catalog="ws.signaCatalog.value"
            :prescription-history="prescriptionHistory"
            :default-doctor-id="patientSummary.doctor_id"
            :searching="ws.searchingPharmacy.value"
            :saving="ws.savingFlags.value.prescription"
            :disabled="ws.isSaveLocked.value"
            @search-pharmacy="(opts) => ws.searchPharmacyOptions(opts)"
            @save-prescription="handleSavePrescription"
            @cancel-prescription="(id) => handleDiagnosisAction(ws.removePrescriptionOrder, id, 'Order Resep Dibatalkan', 'Order resep berhasil dibatalkan dari kunjungan.', 'Gagal Membatalkan Resep')"
          />

          <ExaminationTabOrderLab
            v-else-if="activeTab === 'order' && activeSubTabs.order === 'lab'"
            :lab-orders="ws.labOrders.value"
            :lab-catalog="ws.labCatalog.value"
            :doctors="ws.doctors.value"
            :employees="ws.allEmployees.value"
            :default-doctor-id="patientSummary.doctor_id"
            :saving="ws.savingFlags.value.lab"
            :disabled="ws.isSaveLocked.value"
            @save-lab-order="handleSaveLabOrder"
            @cancel-lab-order="(id) => handleDiagnosisAction(ws.removeLabOrder, id, 'Order Lab Dibatalkan', 'Order laboratorium berhasil dibatalkan.', 'Gagal Membatalkan Order Lab')"
          />

          <ExaminationTabOrderRadiologi
            v-else-if="activeTab === 'order' && activeSubTabs.order === 'radiology'"
            :radiology-orders="ws.radiologyOrders.value"
            :radiology-catalog="ws.radiologyCatalog.value"
            :default-doctor-id="patientSummary.doctor_id"
            :saving="ws.savingFlags.value.radiology"
            :disabled="ws.isSaveLocked.value"
            @save-radiology-order="handleSaveRadiologyOrder"
            @cancel-radiology-order="(id) => handleDiagnosisAction(ws.removeRadiologyOrder, id, 'Order Radiologi Dibatalkan', 'Order radiologi berhasil dibatalkan.', 'Gagal Membatalkan Order Radiologi')"
          />

          <ExaminationTabOperasiVk
            v-else-if="activeTab === 'operasi' && activeSubTabs.operasi === 'vk'"
            :vk-logs="ws.vkLogs.value"
            :procedures="ws.procedures.value"
            :saving="ws.savingFlags.value.operation"
            :disabled="ws.isSaveLocked.value"
            @save-vk-log="handleSaveVkLog"
            @delete-vk-log="(id) => handleDiagnosisAction(ws.removeVkLog, id, 'Log VK Dihapus', 'Catatan tindakan VK berhasil dihapus.', 'Gagal Menghapus Log VK')"
          />

          <ExaminationTabOperasiSchedule
            v-else-if="activeTab === 'operasi' && activeSubTabs.operasi === 'ibs'"
            :schedules="ws.surgerySchedules.value"
            :specializations="ws.specializationCatalog.value"
            :beds="ws.bedCatalog.value"
            :default-polyclinic-id="patientSummary.polyclinic_id"
            :saving="ws.savingFlags.value.operation"
            :disabled="ws.isSaveLocked.value"
            @save-schedule="handleSaveSurgerySchedule"
            @cancel-schedule="(id) => handleDiagnosisAction(ws.removeSurgerySchedule, id, 'Jadwal IBS Dibatalkan', 'Jadwal operasi IBS berhasil dibatalkan.', 'Gagal Membatalkan Jadwal IBS')"
          />

          <ExaminationTabOperasiLaporan
            v-else-if="activeTab === 'operasi' && activeSubTabs.operasi === 'surgery_report'"
            :reports="ws.surgeryReports.value"
            :doctors="ws.doctors.value"
            :employees="ws.allEmployees.value"
            :default-doctor-id="patientSummary.doctor_id"
            :saving="ws.savingFlags.value.operation"
            :disabled="ws.isSaveLocked.value"
            @save-surgery-report="handleSaveSurgeryReport"
            @delete-surgery-report="(id) => handleDiagnosisAction(ws.removeSurgeryReport, id, 'Laporan Operasi Dihapus', 'Laporan operasi berhasil dihapus.', 'Gagal Menghapus Laporan Operasi')"
          />

          <ExaminationTabResume
            v-else-if="activeTab === 'resume'"
            :patient="patientSummary"
            :allergy-note="allergyNote"
            :clinical-form="clinicalForm"
            :diagnoses="ws.diagnoses.value"
            :icd9-list="ws.icd9List.value"
            :procedures="ws.procedures.value"
            :prescriptions="ws.prescriptions.value"
            :lab-orders="ws.labOrders.value"
            :radiology-orders="ws.radiologyOrders.value"
            :follow-up-handlings="ws.followUpHandlingCatalog.value"
            :doctors="ws.doctors.value"
            :paramedics="ws.allEmployees.value"
            :saving="ws.savingFlags.value.resume"
            :disabled="ws.isSaveLocked.value"
            @save-resume="handleSaveResume"
            @print-resume="handlePrintResume"
          />

          <ExaminationTabBilling
            v-else-if="activeTab === 'tagihan'"
            :patient="patientSummary"
            :billing-summary="ws.billingSummary.value"
            :loading="ws.loadingBilling.value"
            :error="ws.billingError.value"
            @refresh-billing="ws.loadBillingSummary()"
          />

          <div v-else class="stage-two-deferred-box" role="status">
            <h3 class="stage-two-title">Tab Tidak Dikenal</h3>
          </div>
        </div>
      </div>
      </template>
    </div>
  </div>
</template>

<style scoped>
.exam-patient-page {
  font-family: 'Inter', system-ui, -apple-system, sans-serif;
  font-size: 0.875rem;
  animation: fadeIn 0.25s ease-out;
}

.exam-patient-page :deep(button),
.exam-patient-page :deep(input),
.exam-patient-page :deep(select),
.exam-patient-page :deep(textarea) {
  font-family: inherit;
}

.exam-patient-page :deep(strong),
.exam-patient-page :deep(b) {
  font-weight: 700;
}

.exam-patient-page :deep(button > span:not(.allergy-badge)) {
  font-weight: inherit;
  font-size: inherit;
}

@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(4px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.page-content {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.btn-header-back {
  height: 40px;
  padding: 0 1rem;
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  background: #ffffff;
  color: var(--color-text-navy);
  border: 1px solid var(--color-border-soft);
  border-radius: 8px;
  font-size: 0.85rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.15s ease;
  font-family: inherit;
  white-space: nowrap;
}

.btn-header-back:hover {
  background: #f8fafc;
  border-color: #cbd5e1;
}

.btn-header-back svg {
  width: 16px;
  height: 16px;
  flex-shrink: 0;
}

/* Card 1: DATA PASIEN */
.patient-info-card,
.tabs-workspace-card {
  background: var(--color-card-bg);
  border: 1px solid var(--color-border-soft);
  border-radius: 12px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.02);
}

.tabs-workspace-card {
  overflow: visible;
}

.patient-info-card {
  overflow: hidden;
}

.card-header-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1.05rem 1.5rem;
  border-bottom: 1px solid var(--color-border-soft);
  background: #ffffff;
  gap: 1rem;
  flex-wrap: wrap;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 0.85rem;
}

.header-icon-box {
  width: 38px;
  height: 38px;
  border-radius: 10px;
  background: var(--color-primary-light);
  color: var(--color-primary);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.header-icon-box svg {
  width: 19px;
  height: 19px;
}

.card-title {
  margin: 0;
  font-size: 1.05rem;
  font-weight: 700;
  color: var(--color-text-navy);
  letter-spacing: -0.01em;
}

.card-subtitle {
  margin: 0.12rem 0 0 0;
  font-size: 0.84rem;
  color: var(--color-text-secondary);
}

.header-chips {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  flex-wrap: wrap;
}

.queue-badge-chip {
  display: inline-flex;
  align-items: center;
  background: var(--color-primary-light);
  color: var(--color-primary-dark);
  font-size: 0.82rem;
  font-weight: 700;
  padding: 0.25rem 0.75rem;
  border-radius: 9999px;
}

.exam-status-pill {
  display: inline-flex;
  align-items: center;
  font-size: 0.8rem;
  font-weight: 700;
  padding: 0.25rem 0.7rem;
  border-radius: 9999px;
}

.status-pill--active {
  background: #eff6ff;
  color: #1d4ed8;
}

.status-pill--done {
  background: #ecfdf5;
  color: #047857;
}

.status-pill--cancel {
  background: #fef2f2;
  color: #dc2626;
}

.patient-summary-body {
  padding: 1.15rem 1.5rem 1.25rem;
  background: #ffffff;
}

.patient-kv-list {
  display: flex;
  flex-direction: column;
  gap: 0.45rem;
}

.kv-row {
  display: grid;
  grid-template-columns: 90px 14px 1fr;
  align-items: baseline;
  font-size: 0.875rem;
  line-height: 1.45;
}

.kv-label,
.kv-colon {
  font-weight: 600;
  color: var(--color-text-secondary);
}

.kv-value {
  color: var(--color-text-navy);
}

.rm-tag {
  display: inline-block;
  background: #f1f5f9;
  color: var(--color-text-navy);
  font-weight: 700;
  font-size: 0.825rem;
  padding: 0.08rem 0.48rem;
  border-radius: 5px;
}

.gender-tag {
  font-style: italic;
  font-weight: 600;
  color: var(--color-text-secondary);
}

.guarantor-tag {
  font-weight: 700;
  color: var(--color-text-navy);
}

.font-mono {
  font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
  font-variant-numeric: tabular-nums;
}

/* Card 2: Tabs Strip */
.clinical-tabs-bar {
  display: flex;
  align-items: flex-end;
  gap: 0.25rem;
  padding: 0.85rem 1.25rem 0;
  border-bottom: 1px solid var(--color-border-soft);
  background: #f8fafc;
  border-radius: 12px 12px 0 0;
  flex-wrap: wrap;
}

.tab-btn {
  position: relative;
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.65rem 1rem;
  border: 1px solid transparent;
  border-bottom: none;
  border-radius: 8px 8px 0 0;
  background: transparent;
  color: #0284c7;
  font-size: 0.84rem;
  font-weight: 700;
  letter-spacing: 0.015em;
  line-height: 1.25;
  cursor: pointer;
  font-family: inherit;
  transition: all 0.15s ease;
  margin-bottom: -1px;
}

.tab-btn > span:not(.allergy-badge) {
  font-weight: 700;
  font-size: inherit;
  color: inherit;
  letter-spacing: inherit;
}

.tab-btn:hover {
  color: var(--color-primary-dark);
  background: rgba(255, 255, 255, 0.7);
}

.tab-btn.is-active {
  background: #ffffff;
  color: var(--color-text-navy);
  border-color: var(--color-border-soft);
  box-shadow: inset 0 2px 0 var(--color-primary);
}

.tab-btn--allergy {
  color: #dc2626;
}

.tab-btn--allergy:hover {
  color: #b91c1c;
}

.tab-btn--allergy.is-active {
  color: #dc2626;
  box-shadow: inset 0 2px 0 #dc2626;
}

.allergy-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 17px;
  height: 17px;
  padding: 0 0.3rem;
  border-radius: 9999px;
  background: #dc2626;
  color: #ffffff;
  font-size: 0.68rem;
  font-weight: 700;
}

.tab-caret {
  width: 13px;
  height: 13px;
  flex-shrink: 0;
  transition: transform 0.16s ease;
}

.tab-btn--dropdown.is-open {
  background: #e9eef5;
  color: #0284c7;
}

.tab-btn--dropdown.is-open .tab-caret {
  transform: rotate(180deg);
}

.tab-dropdown-wrap {
  position: relative;
}

.tab-dropdown-menu {
  position: absolute;
  top: calc(100% + 7px);
  left: 0;
  min-width: 225px;
  background: #ffffff;
  border: 1px solid var(--color-border-soft);
  border-radius: 10px;
  box-shadow: 0 10px 24px rgba(15, 23, 42, 0.12);
  padding: 0.45rem;
  z-index: 40;
  display: flex;
  flex-direction: column;
  gap: 0.2rem;
}

.tab-dropdown-menu::before,
.tab-dropdown-menu::after {
  content: '';
  position: absolute;
  left: 20px;
  width: 0;
  height: 0;
  border-style: solid;
}

.tab-dropdown-menu::before {
  top: -7px;
  border-width: 0 7px 7px 7px;
  border-color: transparent transparent var(--color-border-soft) transparent;
}

.tab-dropdown-menu::after {
  top: -6px;
  left: 21px;
  border-width: 0 6px 6px 6px;
  border-color: transparent transparent #ffffff transparent;
}

.tab-dropdown-item {
  width: 100%;
  text-align: left;
  background: transparent;
  border: none;
  border-radius: 7px;
  padding: 0.6rem 0.85rem;
  font-size: 0.84rem;
  font-weight: 600;
  letter-spacing: 0.015em;
  color: var(--color-text-secondary);
  cursor: pointer;
  font-family: inherit;
  transition: background-color 0.12s ease, color 0.12s ease;
}

.tab-dropdown-item:hover {
  background: #f1f5f9;
  color: var(--color-primary-dark);
}

.tab-dropdown-item.is-current {
  background: var(--color-primary-light);
  color: var(--color-primary-dark);
}

.clinical-tabs-body {
  padding: 1.25rem;
  background: #ffffff;
  border-radius: 0 0 12px 12px;
}

@media (max-width: 768px) {
  .card-header-bar,
  .patient-summary-body,
  .clinical-tabs-body {
    padding: 1rem;
  }

  .clinical-tabs-bar {
    padding: 0.75rem 0.75rem 0;
  }

  .kv-row {
    grid-template-columns: 78px 12px 1fr;
  }
}

.stage-state-card {
  padding: 1.5rem;
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
}

.stage-state-card--error {
  border-color: #fecaca;
  background: #fef2f2;
}

.stage-state-title {
  margin: 0 0 0.25rem;
  font-size: 1rem;
  font-weight: 700;
  color: #991b1b;
}

.stage-state-text {
  margin: 0;
  font-size: 0.875rem;
  color: #475569;
}

.stage-state-actions {
  display: flex;
  gap: 0.75rem;
}

.stage-two-deferred-box {
  padding: 1.25rem;
  border-radius: 10px;
  border: 1px solid #fde68a;
  background: #fffbeb;
  color: #92400e;
}

.stage-two-title {
  margin: 0 0 0.35rem;
  font-size: 0.95rem;
  font-weight: 700;
}

.stage-two-text {
  margin: 0;
  font-size: 0.85rem;
}

.btn-status-step,
.btn-status-finish {
  height: 34px;
  padding: 0 0.85rem;
  font-size: 0.78rem;
}
</style>
