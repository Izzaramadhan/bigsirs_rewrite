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

  saveVitals: (id, payload) =>
    http.put(`${API_URL}/${id}/vitals`, payload).then((res) => res.data),

  saveClinical: (id, payload) =>
    http.put(`${API_URL}/${id}/clinical`, payload).then((res) => res.data),

  getAllergies: (id) =>
    http.get(`${API_URL}/${id}/allergies`).then((res) => res.data),

  saveAllergies: (id, payload) =>
    http.put(`${API_URL}/${id}/allergies`, payload).then((res) => res.data),
}

export default examinationService
