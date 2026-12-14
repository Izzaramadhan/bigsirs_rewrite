import api from '@/utils/axios'

export const patientService = {
  list(params = {}, config = {}) {
    return api.get('/patients', { params, ...config }).then((response) => response.data)
  },

  search(params = {}, config = {}) {
    return api.get('/patients/search', { params, ...config }).then((response) => response.data)
  },

  show(id, config = {}) {
    return api.get(`/patients/${id}`, config).then((response) => response.data)
  },

  create(payload) {
    return api.post('/patients', payload).then((response) => response.data)
  },

  update(id, payload) {
    return api.put(`/patients/${id}`, payload).then((response) => response.data)
  },
}

export default patientService
