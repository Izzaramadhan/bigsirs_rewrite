import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/',
      redirect: { name: 'login' }
    },
    {
      path: '/login',
      name: 'login',
      component: () => import('../views/LoginView.vue'),
      meta: { guestOnly: true }
    },
    {
      path: '/dashboard',
      name: 'dashboard',
      component: () => import('../views/DashboardView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/about',
      name: 'about',
      component: () => import('../views/AboutView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/pendaftaran',
      alias: ['/pendaftaran/pasien', '/pendaftaran/pencarian-pasien'],
      name: 'registration.patient-search',
      component: () => import('../views/registration/PatientSearchView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/pendaftaran/baru',
      alias: ['/pendaftaran/pasien-baru', '/pendaftaran/tambah'],
      name: 'registration.new-patient',
      component: () => import('../views/registration/NewPatientView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/pendaftaran/:id/edit',
      alias: ['/pendaftaran/pasien/:id/edit'],
      name: 'registration.edit-patient',
      component: () => import('../views/registration/NewPatientView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/admisi',
      alias: ['/pendaftaran/admisi', '/admisi-rawat-jalan'],
      name: 'registration.admission',
      component: () => import('../views/admission/AdmissionView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/admisi/:id/edit',
      alias: ['/pendaftaran/admisi/:id/edit', '/admisi/edit/:id'],
      name: 'registration.admission-edit',
      component: () => import('../views/admission/AdmissionEditView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/pemeriksaan',
      alias: ['/rawat-jalan/pemeriksaan', '/pelayanan-klinis/pemeriksaan', '/pemeriksaan-poliklinik'],
      name: 'clinical.examination',
      component: () => import('../views/examination/ExaminationView.vue'),
      meta: { requiresAuth: true, access: ['pemeriksaan/'] }
    },
    {
      path: '/pemeriksaan/:id',
      alias: ['/rawat-jalan/pemeriksaan/:id', '/pemeriksaan-pasien/:id'],
      name: 'clinical.examination-patient',
      component: () => import('../views/examination/ExaminationPatientView.vue'),
      meta: { requiresAuth: true, access: ['pemeriksaan/'] }
    },
    {
      path: '/farmasi',
      name: 'clinical.pharmacy',
      component: () => import('../views/pharmacy/PharmacyView.vue'),
      meta: { requiresAuth: true, access: ['farmasi/'] }
    },
    {
      path: '/farmasi/:orderId/pemeriksaan',
      name: 'clinical.pharmacy-examination',
      component: () => import('../views/pharmacy/PharmacyExaminationView.vue'),
      meta: { requiresAuth: true, access: ['farmasi/'] }
    },
    {
      path: '/billing',
      alias: ['/rawat-jalan/billing', '/billing-rawat-jalan'],
      name: 'clinical.billing',
      component: () => import('../views/billing/BillingView.vue'),
      meta: { requiresAuth: true, access: ['billing/'] }
    },
    {
      path: '/billing/:id',
      alias: ['/rawat-jalan/billing/:id', '/billing-order/:id', '/billing/order/:id'],
      name: 'clinical.billing-order',
      component: () => import('../views/billing/BillingOrderView.vue'),
      meta: { requiresAuth: true, access: ['billing/'] }
    },
    {
      path: '/master-data/polyclinics',
      name: 'master-data.polyclinics',
      component: () => import('../views/master-data/PolyclinicView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/doctors',
      name: 'master-data.doctors',
      component: () => import('../views/master-data/DoctorView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/basic-data/educations',
      name: 'master-data.educations',
      component: () => import('../views/master-data/EducationView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/basic-data/regencies',
      name: 'master-data.regencies',
      component: () => import('../views/master-data/RegencyView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/basic-data/districts',
      name: 'master-data.districts',
      component: () => import('../views/master-data/DistrictView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/basic-data/villages',
      name: 'master-data.villages',
      component: () => import('../views/master-data/VillageView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/basic-data/occupations',
      name: 'master-data.occupations',
      component: () => import('../views/master-data/OccupationView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/basic-data/insurance-types',
      name: 'master-data.insurance-types',
      component: () => import('../views/master-data/InsuranceTypeView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/service-types',
      name: 'master-data.service-types',
      component: () => import('../views/master-data/ServiceTypeView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/nutrition-care',
      name: 'master-data.nutrition-care',
      component: () => import('../views/master-data/DietTypeView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/activity-types',
      name: 'master-data.activity-types',
      component: () => import('../views/master-data/ActivityTypeView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/doctor-schedules',
      name: 'master-data.doctor-schedules',
      component: () => import('../views/master-data/DoctorScheduleView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/letter-types',
      name: 'master-data.letter-types',
      component: () => import('../views/master-data/LetterTypeView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/procedure-categories',
      name: 'master-data.procedure-categories',
      component: () => import('../views/master-data/ProcedureCategoryView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/tariff-components',
      name: 'master-data.tariff-components',
      component: () => import('../views/master-data/TariffComponentView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/tariff-types',
      name: 'master-data.tariff-types',
      component: () => import('../views/master-data/TariffTypeView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/procedures',
      name: 'master-data.procedures',
      component: () => import('../views/master-data/ProcedureView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/report-groups',
      name: 'master-data.report-groups',
      component: () => import('../views/master-data/ReportGroupView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/procedure-packages',
      name: 'master-data.procedure-packages',
      component: () => import('../views/master-data/ProcedurePackageView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/employees',
      name: 'master-data.employees',
      component: () => import('../views/master-data/EmployeeView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/positions',
      name: 'master-data.positions',
      component: () => import('../views/master-data/PositionView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/procedure-user-mappings',
      name: 'master-data.procedure-user-mappings',
      component: () => import('../views/master-data/ProcedureUserMappingView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/laboratory-categories',
      name: 'master-data.laboratory-categories',
      component: () => import('../views/master-data/LaboratoryCategoryView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/laboratory-items',
      name: 'master-data.laboratory-items',
      component: () => import('../views/master-data/LaboratoryItemView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/laboratory-groups',
      name: 'master-data.laboratory-groups',
      component: () => import('../views/master-data/LaboratoryGroupView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/radiology-categories',
      name: 'master-data.radiology-categories',
      component: () => import('../views/master-data/radiology/RadiologyCategoriesView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/radiology-types',
      name: 'master-data.radiology-types',
      component: () => import('../views/master-data/radiology/RadiologyTypesView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/radiology-item-groups',
      name: 'master-data.radiology-item-groups',
      component: () => import('../views/master-data/radiology/RadiologyItemGroupsView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/radiology-items',
      name: 'master-data.radiology-items',
      component: () => import('../views/master-data/radiology/RadiologyItemsView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/radiology-groups',
      name: 'master-data.radiology-groups',
      component: () => import('../views/master-data/radiology/RadiologyGroupsView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/medicine-categories',
      name: 'master-data.medicine-categories',
      component: () => import('../views/master-data/logistics/MedicineCategoriesView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/medication-routes',
      name: 'master-data.medication-routes',
      component: () => import('../views/master-data/logistics/MedicationRoutesView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/medication-signas',
      name: 'master-data.medication-signas',
      component: () => import('../views/master-data/logistics/MedicationSignasView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/medicine-packages',
      name: 'master-data.medicine-packages',
      component: () => import('../views/master-data/logistics/MedicinePackagesView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/follow-up-handlings',
      name: 'master-data.follow-up-handlings',
      component: () => import('../views/master-data/FollowUpHandlingsView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/medicine-units',
      name: 'master-data.medicine-units',
      component: () => import('../views/master-data/logistics/MedicineUnitsView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/medicines',
      name: 'master-data.medicines',
      component: () => import('../views/master-data/logistics/MedicinesView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/suppliers',
      name: 'master-data.suppliers',
      component: () => import('../views/master-data/logistics/SuppliersView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/warehouses',
      name: 'master-data.warehouses',
      component: () => import('../views/master-data/logistics/WarehousesView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/bed/buildings',
      alias: ['/master-data/buildings'],
      name: 'master-data.buildings',
      component: () => import('../views/master-data/bed/BuildingView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/bed/floors',
      alias: ['/master-data/floors'],
      name: 'master-data.floors',
      component: () => import('../views/master-data/bed/FloorView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/bed/wards',
      alias: ['/master-data/wards'],
      name: 'master-data.wards',
      component: () => import('../views/master-data/bed/WardView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/bed/rooms',
      alias: ['/master-data/rooms'],
      name: 'master-data.rooms',
      component: () => import('../views/master-data/bed/RoomView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/bed/beds',
      alias: ['/master-data/beds'],
      name: 'master-data.beds',
      component: () => import('../views/master-data/bed/BedView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/bed/room-classes',
      alias: ['/master-data/bed/classes', '/master-data/room-classes', '/master-data/classes'],
      name: 'master-data.room-classes',
      component: () => import('../views/master-data/bed/RoomClassView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/bed/sirs-availability',
      alias: ['/master-data/bed-availability-sirs', '/master-data/sirs-bed-availability'],
      name: 'master-data.sirs-bed-availability',
      component: () => import('../views/master-data/bed/SirsBedAvailabilityView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/diagnoses/icd10',
      name: 'master-data.icd10',
      component: () => import('../views/master-data/Icd10CodeView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/master-data/diagnoses/icd9',
      name: 'master-data.icd9',
      component: () => import('../views/master-data/Icd9CmView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/faktur',
      alias: '/logistik/faktur',
      name: 'logistics.invoices',
      component: () => import('../views/logistics/InvoiceView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/logistics/mutations',
      alias: ['/mutasi', '/logistik/mutasi'],
      name: 'logistics.mutations',
      component: () => import('../views/logistics/MutationView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/logistics/stock-opnames',
      alias: ['/stok', '/logistik/stok-opname'],
      name: 'logistics.stock-opnames',
      component: () => import('../views/logistics/StockOpnameView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/logistics/goods-issues',
      alias: ['/pengeluaran', '/logistik/pengeluaran'],
      name: 'logistics.goods-issues',
      component: () => import('../views/logistics/GoodsIssueView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/logistics/goods-issues/:id',
      alias: ['/pengeluaran/:id', '/logistik/pengeluaran/:id'],
      name: 'logistics.goods-issues.detail',
      component: () => import('../views/logistics/GoodsIssueDetailView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/logistics/pos',
      alias: ['/penjualan', '/logistik/penjualan-bebas', '/pos'],
      name: 'logistics.pos',
      component: () => import('../views/logistics/PosSaleView.vue'),
      meta: { requiresAuth: true }
    },
    {
      path: '/logistics/pos/:id',
      alias: ['/logistics/pos-sales/:id', '/logistics/pos-sales/:id/detail', '/penjualan/:id', '/logistik/penjualan-bebas/:id'],
      name: 'logistics.pos.detail',
      component: () => import('../views/logistics/PosSaleDetailView.vue'),
      meta: { requiresAuth: true }
    },
  ],
})

router.beforeEach(async (to) => {
  const authStore = useAuthStore()

  if (!authStore.initialized) {
    await authStore.initialize()
  }

  const requiresAuth = to.matched.some((record) => record.meta.requiresAuth)

  if (requiresAuth && !authStore.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  if (to.meta.guestOnly && authStore.isAuthenticated) {
    return { name: 'dashboard' }
  }

  return true
})

export default router
