import axios from '@/utils/axios'

function extractCollection(response) {
  const payload = response?.data?.data ?? response?.data ?? []
  return Array.isArray(payload) ? payload : payload.data ?? []
}

class LookupService {
  async getEmployees(params = {}) {
    const response = await axios.get('/lookups/employees', { params })
    return response.data // Keep this as is if they expect paginator for employees
  }
  async getDoctors(params = {}) {
    const response = await axios.get('/lookups/doctors', { params })
    const items = [...extractCollection(response)]
    const meta = response.data?.meta
    if (!meta || params.page || meta.current_page >= meta.last_page) {
      return response.data
    }

    for (let page = meta.current_page + 1; page <= meta.last_page; page++) {
      const next = await axios.get('/lookups/doctors', { params: { ...params, page } })
      items.push(...extractCollection(next))
    }

    return {
      ...response.data,
      data: items,
    }
  }

  async getPolyclinics(params = {}) {
    return this.fetchAllPages('/lookups/polyclinics', params)
  }

  async fetchAllPages(path, params = {}) {
    const response = await axios.get(path, { params })
    const items = [...extractCollection(response)]
    const meta = response.data?.meta
    if (!meta || params.page) return items

    for (let page = meta.current_page + 1; page <= meta.last_page; page++) {
      const next = await axios.get(path, { params: { ...params, page } })
      items.push(...extractCollection(next))
    }
    return items
  }

  async getSpecializations(params = {}) {
    return this.fetchAllPages('/lookups/specializations', params)
  }

  async getPositions(params = {}) {
    return this.fetchAllPages('/lookups/positions', params)
  }

  async getProcedureCategories(params = {}) {
    return this.fetchAllPages('/lookups/procedure-categories', params)
  }

  async getLaboratoryCategories(params = {}) {
    return this.fetchAllPages('/lookups/laboratory-categories', params)
  }

  async getLaboratoryItems(params = {}) {
    return this.fetchAllPages('/lookups/laboratory-items', params)
  }

  async getTariffComponentsPage(params = {}) {
    const response = await axios.get('/lookups/tariff-components', { params })
    return response.data
  }

  async getTariffComponents(params = {}) {
    return this.fetchAllPages('/lookups/tariff-components', params)
  }

  async getTariffTypes(params = {}) {
    return this.fetchAllPages('/lookups/tariff-types', params)
  }

  async getIcd9Cms(params = {}) {
    return this.fetchAllPages('/lookups/icd9-cms', params)
  }

  async getReportGroups(params = {}) {
    return this.fetchAllPages('/lookups/report-groups', params)
  }

  async getProceduresPage(params = {}) {
    const response = await axios.get('/lookups/procedures', { params })
    return response.data
  }
  
  async getProvinces(params = {}) {
    const response = await axios.get('/lookups/provinces', { params })
    return extractCollection(response)
  }

  async getRegencies(params = {}) {
    const response = await axios.get('/lookups/regencies', { params })
    return extractCollection(response)
  }

  async getDistricts(params = {}) {
    if (!params.regency_id || params.page) {
      const response = await axios.get('/lookups/districts', { params })
      return extractCollection(response)
    }
    return this.fetchAllPages('/lookups/districts', params)
  }

  async getVillages(params = {}) {
    if (!params.district_id || params.page) {
      const response = await axios.get('/lookups/villages', { params })
      return extractCollection(response)
    }
    return this.fetchAllPages('/lookups/villages', params)
  }

  async getEducations(params = {}) {
    const response = await axios.get('/lookups/educations', { params })
    return extractCollection(response)
  }

  async getOccupations(params = {}) {
    const response = await axios.get('/lookups/occupations', { params })
    return extractCollection(response)
  }

  async getWarehouses(params = {}) {
    const response = await axios.get('/lookups/warehouses', { params })
    return extractCollection(response)
  }

  async getMedicineUnits(params = {}) {
    const response = await axios.get('/lookups/medicine-units', { params })
    return extractCollection(response)
  }

  async getMedicineCategories(params = {}) {
    const response = await axios.get('/lookups/medicine-categories', { params })
    return extractCollection(response)
  }

  async getMedicineClassifications(params = {}) {
    const response = await axios.get('/lookups/medicine-classifications', { params })
    return extractCollection(response)
  }

  async getMedicineRoutes(params = {}) {
    const response = await axios.get('/lookups/medicine-routes', { params })
    return extractCollection(response)
  }

  async getGenericMedicines(params = {}) {
    const response = await axios.get('/lookups/generic-medicines', { params })
    return extractCollection(response)
  }

  async createGenericMedicine(data) {
    const response = await axios.post('/master-data/generic-medicines', data)
    return response.data?.data ?? response.data
  }
}

export default new LookupService()
