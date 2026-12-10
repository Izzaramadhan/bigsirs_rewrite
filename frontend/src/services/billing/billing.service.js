import http from '@/utils/axios'

const API_URL = '/billings'

export const billingService = {
  list(params = {}, config = {}) {
    return http.get(API_URL, { params, ...config }).then((res) => res.data)
  },

  get(visitId, config = {}) {
    return http.get(`${API_URL}/${visitId}`, config).then((res) => res.data)
  },
}

export default billingService
