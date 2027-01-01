import http from '@/utils/axios'

const API_URL = '/pharmacies'

export const pharmacyService = {
  list(params = {}, config = {}) {
    return http.get(API_URL, { params, ...config }).then((res) => res.data)
  },
}

export default pharmacyService
