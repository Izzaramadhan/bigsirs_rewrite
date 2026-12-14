import http from '@/utils/axios'

const API_URL = '/billings'

export const billingService = {
  list(params = {}, config = {}) {
    return http.get(API_URL, { params, ...config }).then((res) => res.data)
  },

  exportCsv(params = {}, config = {}) {
    return http.get(`${API_URL}/export`, {
      params,
      responseType: 'blob',
      ...config,
    })
  },

  history(params = {}, config = {}) {
    return http.get(`${API_URL}/history`, { params, ...config }).then((res) => res.data)
  },

  get(visitId, config = {}) {
    return http.get(`${API_URL}/${visitId}`, config).then((res) => res.data)
  },

  reconcileLegacy(visitId, payload) {
    return http.post(`${API_URL}/${visitId}/reconcile-legacy`, payload).then((res) => res.data)
  },

  generate(visitId, payload = {}) {
    return http.post(`${API_URL}/${visitId}/generate`, payload).then((res) => res.data)
  },

  addCharge(visitId, payload) {
    return http.post(`${API_URL}/${visitId}/items`, payload).then((res) => res.data)
  },

  updateItem(visitId, detailId, payload) {
    return http.patch(`${API_URL}/${visitId}/items/${detailId}`, payload).then((res) => res.data)
  },

  cancelItem(visitId, detailId, payload) {
    return http.delete(`${API_URL}/${visitId}/items/${detailId}`, { data: payload }).then((res) => res.data)
  },

  updateDiscount(visitId, payload) {
    return http.put(`${API_URL}/${visitId}/discount`, payload).then((res) => res.data)
  },

  confirm(visitId, payload = {}) {
    return http.post(`${API_URL}/${visitId}/confirm`, payload).then((res) => res.data)
  },

  reopen(visitId, payload = {}) {
    return http.post(`${API_URL}/${visitId}/reopen`, payload).then((res) => res.data)
  },

  verifyClaim(visitId, payload) {
    return http.post(`${API_URL}/${visitId}/verify-claim`, payload).then((res) => res.data)
  },

  storePayment(visitId, payload) {
    return http.post(`${API_URL}/${visitId}/payments`, payload).then((res) => res.data)
  },

  reversePayment(visitId, paymentId, payload) {
    return http.post(`${API_URL}/${visitId}/payments/${paymentId}/reverse`, payload).then((res) => res.data)
  },

  cancelBill(visitId, payload) {
    return http.post(`${API_URL}/${visitId}/cancel`, payload).then((res) => res.data)
  },

  getInvoice(visitId, config = {}) {
    return http.get(`${API_URL}/${visitId}/invoice`, config).then((res) => res.data)
  },

  getReceipt(visitId, paymentId, config = {}) {
    return http.get(`${API_URL}/${visitId}/payments/${paymentId}/receipt`, config).then((res) => res.data)
  },
}

export default billingService
