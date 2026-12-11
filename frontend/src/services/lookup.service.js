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

  async getDoctorsByPolyclinic(polyclinicId, params = {}) {
    const baseParams = {
      polyclinic_id: polyclinicId,
      is_active: true,
      per_page: 100,
      ...params,
    }
    const response = await axios.get('/lookups/doctors', { params: baseParams })
    const items = [...extractCollection(response)]
    const meta = response.data?.meta
    if (meta && !baseParams.page && meta.current_page < meta.last_page) {
      for (let page = meta.current_page + 1; page <= meta.last_page; page += 1) {
        const next = await axios.get('/lookups/doctors', { params: { ...baseParams, page } })
        items.push(...extractCollection(next))
      }
    }
    if (meta) {
      items.meta = meta
    }
    return items
  }

  async getReferralSources(params = {}) {
    return this.fetchAllPages('/lookups/referral-sources', params)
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

  async getLaboratoryGroups(params = {}) {
    return this.fetchAllPages('/lookups/laboratory-groups', params)
  }

  async getRadiologyItems(params = {}) {
    return this.fetchOptions('/lookups/radiology-items', params)
  }

  async getRadiologyGroups(params = {}) {
    return this.fetchAllPages('/lookups/radiology-groups', params)
  }

  async getLaboratoryItems(params = {}) {
    return this.fetchOptions('/lookups/laboratory-items', params)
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
    return this.fetchOptions('/lookups/icd9-cms', params)
  }

  async getIcd10Codes(params = {}) {
    return this.fetchOptions('/lookups/icd10-codes', params)
  }

  async fetchOptions(path, params) {
    const response = await axios.get(path, { params: { per_page: 20, ...params } })
    return extractCollection(response)
  }

  async getFollowUpHandlings(params = {}) {
    return this.fetchAllPages('/lookups/follow-up-handlings', params)
  }

  async getReportGroups(params = {}) {
    return this.fetchAllPages('/lookups/report-groups', params)
  }

  async getProceduresPage(params = {}) {
    const response = await axios.get('/lookups/procedures', { params })
    return response.data
  }

  async getProcedures(params = {}) {
    return this.fetchOptions('/lookups/procedures', params)
  }

  async getProcedurePackages(params = {}) {
    return this.fetchOptions('/lookups/procedure-packages', params)
  }
  
  async getProvinces(params = {}) {
    const response = await axios.get('/lookups/provinces', { params })
    return extractCollection(response)
  }

  async getRegencies(params = {}) {
    const response = await axios.get('/lookups/regencies', { params })
    return extractCollection(response)
  }

  async getDistrictsPage(params = {}) {
    const response = await axios.get('/lookups/districts', { params })
    return response.data
  }

  async getDistricts(params = {}) {
    if (!params.regency_id || params.page) {
      const response = await axios.get('/lookups/districts', { params })
      return extractCollection(response)
    }
    return this.fetchAllPages('/lookups/districts', params)
  }

  async getVillagesPage(params = {}) {
    const response = await axios.get('/lookups/villages', { params })
    return response.data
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

  async getGuarantors(params = {}) {
    const response = await axios.get('/lookups/guarantors', { params })
    return extractCollection(response)
  }

  async getWarehouses(params = {}) {
    const response = await axios.get('/lookups/warehouses', { params })
    return extractCollection(response)
  }

  async getAllLookupPages(url, params = {}) {
    const firstResponse = await axios.get(url, { params })
    const firstItems = extractCollection(firstResponse)
    const meta = firstResponse?.data?.meta

    if (!meta || params.page || (meta.current_page ?? 1) >= (meta.last_page ?? 1)) {
      return firstItems
    }

    const allItems = [...firstItems]
    for (let page = (meta.current_page ?? 1) + 1; page <= meta.last_page; page += 1) {
      const nextResponse = await axios.get(url, {
        params: { ...params, page }
      })
      allItems.push(...extractCollection(nextResponse))
    }

    return allItems
  }

  async getMedicineUnits(params = {}) {
    return this.getAllLookupPages('/lookups/medicine-units', params)
  }

  async getMedicineCategories(params = {}) {
    return this.getAllLookupPages('/lookups/medicine-categories', params)
  }

  async getMedicineClassifications(params = {}) {
    return this.getAllLookupPages('/lookups/medicine-classifications', params)
  }

  async getMedicineRoutes(params = {}) {
    return this.getAllLookupPages('/lookups/medicine-routes', params)
  }

  async getMedicinesPage(params = {}) {
    const response = await axios.get('/lookups/medicines', { params })
    return response.data
  }

  async getMedicines(params = {}) {
    return this.fetchOptions('/lookups/medicines', params)
  }

  async getMedicinePackages(params = {}) {
    return this.fetchOptions('/lookups/medicine-packages', params)
  }

  async getMedicationSignas(params = {}) {
    return this.fetchAllPages('/lookups/medication-signas', params)
  }

  async getWarehouseStocks(params = {}) {
    const response = await axios.get('/logistics/warehouse-stocks', { params })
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

  async getBuildings(params = {}) {
    return this.getAllLookupPages('/lookups/buildings', params)
  }

  async getBuildingsPage(params = {}) {
    const response = await axios.get('/lookups/buildings', { params })
    return response.data
  }

  async getFloors(params = {}) {
    return this.getAllLookupPages('/lookups/floors', params)
  }

  async getFloorsPage(params = {}) {
    const response = await axios.get('/lookups/floors', { params })
    return response.data
  }

  async getWards(params = {}) {
    return this.getAllLookupPages('/lookups/wards', params)
  }

  async getWardsPage(params = {}) {
    const response = await axios.get('/lookups/wards', { params })
    return response.data
  }

  async getRooms(params = {}) {
    return this.getAllLookupPages('/lookups/rooms', params)
  }

  async getRoomsPage(params = {}) {
    const response = await axios.get('/lookups/rooms', { params })
    return response.data
  }

  async getRoomClasses(params = {}) {
    return this.getAllLookupPages('/lookups/room-classes', params)
  }

  async getRoomClassesPage(params = {}) {
    const response = await axios.get('/lookups/room-classes', { params })
    return response.data
  }

  async getBeds(params = {}) {
    return this.getAllLookupPages('/lookups/beds', params)
  }
}

export default new LookupService()
