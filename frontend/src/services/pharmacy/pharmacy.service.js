import http from '@/utils/axios'

const API_URL = '/pharmacies'

export const pharmacyService = {
  list(params = {}, config = {}) {
    return http.get(API_URL, { params, ...config }).then((res) => res.data)
  },

  getExamination(orderId, config = {}) {
    return http.get(`${API_URL}/${encodeURIComponent(orderId)}/examination`, config).then((res) => res.data)
  },

  updateExamination(orderId, payload, config = {}) {
    return http.put(`${API_URL}/${encodeURIComponent(orderId)}/examination`, payload, config).then((res) => res.data)
  },

  completeExamination(orderId, payload, config = {}) {
    return http.post(`${API_URL}/${encodeURIComponent(orderId)}/complete`, payload, config).then((res) => res.data)
  },

  getHistory(orderId, params = {}, config = {}) {
    return http.get(`${API_URL}/${encodeURIComponent(orderId)}/history`, { params, ...config }).then((res) => res.data)
  },

  getDispensing(orderId, config = {}) {
    return http.get(`${API_URL}/${encodeURIComponent(orderId)}/dispensing`, config).then((res) => res.data)
  },

  dispenseOrder(orderId, payload, config = {}) {
    return http.post(`${API_URL}/${encodeURIComponent(orderId)}/dispense`, payload, config).then((res) => res.data)
  },

  getDispensingStaff(params = {}, config = {}) {
    return http.get(`${API_URL}/lookups/dispensing-staff`, { params, ...config }).then((res) => res.data)
  },
}

export default pharmacyService
