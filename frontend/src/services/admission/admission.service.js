import api from '@/utils/axios'
import { createResourceService } from '@/services/core/createResourceService'

const API_URL = '/admissions'
const resource = createResourceService(API_URL)

export const admissionService = {
  ...resource,

  list(params = {}, config = {}) {
    return api.get(API_URL, { params, ...config }).then((res) => res.data)
  },

  get(id, config = {}) {
    return api.get(`${API_URL}/${id}`, config).then((res) => res.data)
  },

  create(payload, config = {}) {
    const headers = payload?.idempotency_key
      ? { ...(config.headers || {}), 'X-Idempotency-Key': String(payload.idempotency_key) }
      : config.headers
    return api.post(API_URL, payload, { ...config, headers }).then((res) => res.data)
  },

  update(id, payload, config = {}) {
    return api.put(`${API_URL}/${id}`, payload, config).then((res) => res.data)
  },

  cancel(id, payload = {}, config = {}) {
    return api.post(`${API_URL}/${id}/cancel`, payload, config).then((res) => res.data)
  },

  remove(id, payload = {}, config = {}) {
    return api.delete(`${API_URL}/${id}`, { ...config, data: payload }).then((res) => res.data)
  },

  nextQueue(params = {}, config = {}) {
    return api.get(`${API_URL}/next-queue`, { params, ...config }).then((res) => res.data)
  },
}

export default admissionService
