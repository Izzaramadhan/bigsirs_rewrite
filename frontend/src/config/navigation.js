/**
 * Struktur menu sidebar.
 *
 * Hak akses menu berasal dari backend (GET /auth/me → menus[].link, isi kolom
 * tbl_user_modul.link_modul untuk grup aktif). Untuk membatasi sebuah item,
 * isi `access` dengan link_modul yang setara, mis. access: ['pendaftaran/pasien'].
 * Item tanpa `access` selalu tampil. Lihat utils/navigation.js.
 */
export const navigation = [
  {
    label: 'PELAYANAN KLINIS',
    items: [
      { name: 'Dashboard', path: '/dashboard', icon: 'M4 6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6zM14 6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2a2 2 0 0 1-2 2h-2a2 2 0 0 1-2-2V6zM4 16a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-2zM14 16a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2a2 2 0 0 1-2 2h-2a2 2 0 0 1-2-2v-2z' },
      { name: 'Pendaftaran', path: '/pendaftaran', access: ['registrasi/'], icon: 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M9 7a4 4 0 1 0 0-8 4 4 0 0 0 0 8z' },
      { name: 'Admisi', path: '/admisi', access: ['admisi/'], icon: 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z M14 2v6h6 M16 13H8 M16 17H8 M10 9H8' },
      { name: 'Pemeriksaan', path: '/pemeriksaan', access: ['pemeriksaan/'], icon: 'M22 12h-4l-3 9L9 3l-3 9H2' },
      { name: 'Farmasi', path: '/farmasi', access: ['farmasi/'], icon: 'M4 12l8-8a5.66 5.66 0 0 1 8 8l-8 8a5.66 5.66 0 0 1-8-8z M8 8l8 8' },
      { name: 'Billing Rawat Jalan', path: '/billing', access: ['billing/'], icon: 'M12 1v22 M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6' }
    ]
  },
  {
    label: 'LOGISTIK FARMASI',
    items: [
      { name: 'Faktur', path: '/faktur', icon: 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z M14 2v6h6' },
      { name: 'Mutasi', path: '/logistics/mutations', icon: 'M8 3v3a2 2 0 0 1-2 2H3 M21 8h-3a2 2 0 0 1-2-2V3 M3 16h3a2 2 0 0 1 2 2v3 M16 21v-3a2 2 0 0 1 2-2h3 M2 12h20 M12 2v20' },
      { name: 'Stok Opname', path: '/logistics/stock-opnames', icon: 'M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z M3.27 6.96L12 12.01l8.73-5.05 M12 22.08V12' },
      { name: 'Pengeluaran Barang', path: '/logistics/goods-issues', icon: 'M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4 M17 8l-5-5-5 5 M12 3v12' },
      { name: 'Penjualan Bebas', path: '/logistics/pos', icon: 'M9 11l3 3L22 4 M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11' }
    ]
  },
  {
    label: 'SISTEM & PENGATURAN',
    items: [
      { name: 'Laporan', path: '/laporan', icon: 'M3 3v18h18 M18 9l-5-5-3 3-5-5', disabled: true },
      {
        name: 'Master Data',
        icon: 'M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z',
        expanded: false,
        submenu: [
          { name: 'Poliklinik', path: '/master-data/polyclinics' },
          {
            name: 'Data Dasar',
            submenu: [
              { name: 'Kabupaten', path: '/master-data/basic-data/regencies' },
              { name: 'Kecamatan', path: '/master-data/basic-data/districts' },
              { name: 'Kelurahan', path: '/master-data/basic-data/villages' },
              { name: 'Pendidikan', path: '/master-data/basic-data/educations' },
              { name: 'Pekerjaan', path: '/master-data/basic-data/occupations' },
              { name: 'Jenis Asuransi', path: '/master-data/basic-data/insurance-types' },
              { name: 'Jenis Layanan', path: '/master-data/service-types' },
              { name: 'Asuhan Gizi', path: '/master-data/nutrition-care' },
              { name: 'Jenis Kegiatan', path: '/master-data/activity-types' },
              { name: 'Surat-Surat', path: '/master-data/letter-types' }
            ]
          },
          {
            name: 'Data Dokter',
            submenu: [
              { name: 'Dokter', path: '/master-data/doctors' },
              { name: 'Jadwal Dokter', path: '/master-data/doctor-schedules' }
            ]
          },
          {
            name: 'Data Pegawai',
            submenu: [
              { name: 'Pegawai', path: '/master-data/employees' },
              { name: 'Jabatan', path: '/master-data/positions' }
            ]
          },
          { 
            name: 'Master Data Tindakan',
            submenu: [
              { name: 'Kategori Tindakan', path: '/master-data/procedure-categories' },
              { name: 'Komponen', path: '/master-data/tariff-components' },
              { name: 'Jenis Tarif', path: '/master-data/tariff-types' },
              { name: 'Tindakan', path: '/master-data/procedures' },
              { name: 'Paket Tindakan', path: '/master-data/procedure-packages' },
              { name: 'Mapping Tindakan User', path: '/master-data/procedure-user-mappings' }
            ]
          },
          {
            name: 'Data Lab',
            submenu: [
              { name: 'Kategori Lab', path: '/master-data/laboratory-categories' },
              { name: 'Item Lab', path: '/master-data/laboratory-items' },
              { name: 'Grup Lab', path: '/master-data/laboratory-groups' }
            ]
          },
          {
            name: 'Data Radiologi',
            submenu: [
              { name: 'Kategori Rad', path: '/master-data/radiology-categories' },
              { name: 'Tipe Rad', path: '/master-data/radiology-types' },
              { name: 'Kelompok Item Rad', path: '/master-data/radiology-item-groups' },
              { name: 'Item Rad', path: '/master-data/radiology-items' },
              { name: 'Grup Rad', path: '/master-data/radiology-groups' }
            ]
          },
          {
            name: 'Data Logistik',
            submenu: [
              { name: 'Kategori Obat', path: '/master-data/medicine-categories' },
              { name: 'Satuan Obat', path: '/master-data/medicine-units' },
              { name: 'Obat', path: '/master-data/medicines' },
              { name: 'Supplier', path: '/master-data/suppliers' },
              { name: 'Gudang', path: '/master-data/warehouses' },
              { name: 'Jalur Masuk Obat', path: '/master-data/medication-routes' },
              { name: 'Signa Obat', path: '/master-data/medication-signas' },
              { name: 'Master Paket Obat', path: '/master-data/medicine-packages' }
            ]
          },
          {
            name: 'Data Bed',
            submenu: [
              { name: 'Gedung', path: '/master-data/bed/buildings' },
              { name: 'Lantai', path: '/master-data/bed/floors' },
              { name: 'Bangsal', path: '/master-data/bed/wards' },
              { name: 'Kamar', path: '/master-data/bed/rooms' },
              { name: 'Bed', path: '/master-data/bed/beds' },
              { name: 'Kelas', path: '/master-data/bed/room-classes' },
              { name: 'Ketersediaan Bed SIRS', path: '/master-data/bed/sirs-availability' }
            ]
          },
          {
            name: 'Data Diagnosa',
            submenu: [
              { name: 'ICD-10', path: '/master-data/diagnoses/icd10' },
              { name: 'ICD-9-CM', path: '/master-data/diagnoses/icd9' }
            ]
          },
          { name: 'Penanganan Lanjutan', path: '/master-data/follow-up-handlings' }
        ]
      },
      { name: 'Pengaturan', path: '/pengaturan', icon: 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z', disabled: true }
    ]
  }
];
