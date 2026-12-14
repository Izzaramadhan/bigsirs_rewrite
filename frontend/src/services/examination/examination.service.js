import http from '@/utils/axios'
import { createResourceService } from '@/services/core/createResourceService'

const API_URL = '/examinations'
const { list: resourceList, get: resourceGet } = createResourceService(API_URL)

export const examinationService = {
  list: (params = {}, config = {}) =>
    Object.keys(config).length > 0
      ? http.get(API_URL, { params, ...config }).then((res) => res.data)
      : resourceList(params),

  get: (id, config = {}) =>
    Object.keys(config).length > 0
      ? http.get(`${API_URL}/${id}`, config).then((res) => res.data)
      : resourceGet(id),

  updateStatus: (id, status) =>
    http.put(`${API_URL}/${id}/status`, { status }).then((res) => res.data),

  callPatient: (id) =>
    http.post(`${API_URL}/${id}/call`).then((res) => res.data),

  saveAssessment: (id, payload) =>
    http.put(`${API_URL}/${id}/assessment`, payload).then((res) => res.data),

  saveVitals: (id, payload) =>
    http.put(`${API_URL}/${id}/vitals`, payload).then((res) => res.data),

  saveClinical: (id, payload) =>
    http.put(`${API_URL}/${id}/clinical`, payload).then((res) => res.data),

  getAllergies: (id) =>
    http.get(`${API_URL}/${id}/allergies`).then((res) => res.data),

  saveAllergies: (id, payload) =>
    http.put(`${API_URL}/${id}/allergies`, payload).then((res) => res.data),

  getDiagnoses: (visitId) =>
    http.get(`${API_URL}/${visitId}/diagnoses`).then((res) => res.data),

  addDiagnosis: (visitId, payload) =>
    http.post(`${API_URL}/${visitId}/diagnoses`, payload).then((res) => res.data),

  updateDiagnosis: (visitId, diagnosisId, payload) =>
    http.put(`${API_URL}/${visitId}/diagnoses/${diagnosisId}`, payload).then((res) => res.data),

  deleteDiagnosis: (visitId, diagnosisId) =>
    http.delete(`${API_URL}/${visitId}/diagnoses/${diagnosisId}`).then((res) => res.data),

  addIcd9: (visitId, payload) =>
    http.post(`${API_URL}/${visitId}/icd9`, payload).then((res) => res.data),

  updateIcd9: (visitId, icd9Id, payload) =>
    http.put(`${API_URL}/${visitId}/icd9/${icd9Id}`, payload).then((res) => res.data),

  deleteIcd9: (visitId, icd9Id) =>
    http.delete(`${API_URL}/${visitId}/icd9/${icd9Id}`).then((res) => res.data),

  getProcedures: (visitId) =>
    http.get(`${API_URL}/${visitId}/procedures`).then((res) => res.data),

  addProcedure: (visitId, payload) =>
    http.post(`${API_URL}/${visitId}/procedures`, payload).then((res) => res.data),

  updateProcedure: (visitId, procedureOrderId, payload) =>
    http.put(`${API_URL}/${visitId}/procedures/${procedureOrderId}`, payload).then((res) => res.data),

  deleteProcedure: (visitId, procedureOrderId) =>
    http.delete(`${API_URL}/${visitId}/procedures/${procedureOrderId}`).then((res) => res.data),

  getPrescriptions: (visitId) =>
    http.get(`${API_URL}/${visitId}/prescriptions`).then((res) => res.data),

  addPrescription: (visitId, payload) =>
    http.post(`${API_URL}/${visitId}/prescriptions`, payload).then((res) => res.data),

  updatePrescription: (visitId, prescriptionId, payload) =>
    http.put(`${API_URL}/${visitId}/prescriptions/${prescriptionId}`, payload).then((res) => res.data),

  deletePrescription: (visitId, prescriptionId) =>
    http.delete(`${API_URL}/${visitId}/prescriptions/${prescriptionId}`).then((res) => res.data),

  getLabOrders: (visitId) =>
    http.get(`${API_URL}/${visitId}/labs`).then((res) => res.data),

  addLabOrder: (visitId, payload) =>
    http.post(`${API_URL}/${visitId}/labs`, payload).then((res) => res.data),

  updateLabOrder: (visitId, labId, payload) =>
    http.put(`${API_URL}/${visitId}/labs/${labId}`, payload).then((res) => res.data),

  deleteLabOrder: (visitId, labId) =>
    http.delete(`${API_URL}/${visitId}/labs/${labId}`).then((res) => res.data),

  getRadiologyOrders: (visitId) =>
    http.get(`${API_URL}/${visitId}/radiologies`).then((res) => res.data),

  addRadiologyOrder: (visitId, payload) =>
    http.post(`${API_URL}/${visitId}/radiologies`, payload).then((res) => res.data),

  updateRadiologyOrder: (visitId, radiologyId, payload) =>
    http.put(`${API_URL}/${visitId}/radiologies/${radiologyId}`, payload).then((res) => res.data),

  deleteRadiologyOrder: (visitId, radiologyId) =>
    http.delete(`${API_URL}/${visitId}/radiologies/${radiologyId}`).then((res) => res.data),

  addSurgerySchedule: (visitId, payload) =>
    http.post(`${API_URL}/${visitId}/surgery-schedules`, payload).then((res) => res.data),

  updateSurgerySchedule: (visitId, scheduleId, payload) =>
    http.put(`${API_URL}/${visitId}/surgery-schedules/${scheduleId}`, payload).then((res) => res.data),

  deleteSurgerySchedule: (visitId, scheduleId) =>
    http.delete(`${API_URL}/${visitId}/surgery-schedules/${scheduleId}`).then((res) => res.data),

  addVkLog: (visitId, payload) =>
    http.post(`${API_URL}/${visitId}/vk-logs`, payload).then((res) => res.data),

  updateVkLog: (visitId, vkLogId, payload) =>
    http.put(`${API_URL}/${visitId}/vk-logs/${vkLogId}`, payload).then((res) => res.data),

  deleteVkLog: (visitId, vkLogId) =>
    http.delete(`${API_URL}/${visitId}/vk-logs/${vkLogId}`).then((res) => res.data),

  addSurgeryReport: (visitId, payload) =>
    http.post(`${API_URL}/${visitId}/surgery-reports`, payload).then((res) => res.data),

  updateSurgeryReport: (visitId, reportId, payload) =>
    http.put(`${API_URL}/${visitId}/surgery-reports/${reportId}`, payload).then((res) => res.data),

  deleteSurgeryReport: (visitId, reportId) =>
    http.delete(`${API_URL}/${visitId}/surgery-reports/${reportId}`).then((res) => res.data),

  saveResume: (visitId, payload) =>
    http.put(`${API_URL}/${visitId}/resume`, payload).then((res) => res.data),

  getBillingSummary: (visitId) =>
    http.get(`${API_URL}/${visitId}/billing`).then((res) => res.data),
}

export default examinationService
