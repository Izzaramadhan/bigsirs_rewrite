export const PHARMACY_PER_PAGE_OPTIONS = [10, 25, 50, 100]

export const PHARMACY_STATUS = {
  PROSES: 'Proses',
  MENUNGGU_BAYAR: 'Menunggu Bayar',
  SELESAI: 'Selesai',
}

export const PHARMACY_STATUS_OPTIONS = [
  'Semua Status',
  PHARMACY_STATUS.PROSES,
  PHARMACY_STATUS.MENUNGGU_BAYAR,
  PHARMACY_STATUS.SELESAI,
]

/**
 * Mengembalikan daftar aksi baris berdasarkan `prescriptionStatus` order.
 * Status `Penyerahan Obat` maupun filter halaman tidak menentukan daftar aksi.
 *
 * @param {Record<string, any>|null|undefined} order
 * @returns {Array<{ key: string, label: string, tone?: 'danger' }>}
 */
export function getPharmacyRowActions(order) {
  if (!order) return []

  const isCompleted = order.prescriptionStatus === PHARMACY_STATUS.SELESAI
  const actions = [
    isCompleted
      ? { key: 'detail', label: 'Detail Pemeriksaan' }
      : { key: 'examine', label: 'Lakukan Pemeriksaan' },
    { key: 'call_queue', label: 'Panggil Antrian Pasien' },
    { key: 'dispense', label: 'Penyerahan Obat' },
  ]

  if (isCompleted) {
    actions.push({ key: 'cancel_complete', label: 'Batal Selesai Farmasi', tone: 'danger' })
  }

  return actions
}

const INDONESIAN_MONTHS = [
  'Januari',
  'Februari',
  'Maret',
  'April',
  'Mei',
  'Juni',
  'Juli',
  'Agustus',
  'September',
  'Oktober',
  'November',
  'Desember',
]

/**
 * Mengembalikan tanggal hari ini sesuai waktu lokal browser/aplikasi (`YYYY-MM-DD`).
 *
 * @param {Date} [referenceDate]
 * @returns {string}
 */
export function todayIsoDate(referenceDate = new Date()) {
  const year = referenceDate.getFullYear()
  const month = String(referenceDate.getMonth() + 1).padStart(2, '0')
  const day = String(referenceDate.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

/**
 * Memformat tanggal ISO `YYYY-MM-DD` menjadi format panjang Indonesia, mis. `31 Desember 2026`.
 *
 * @param {string|null|undefined} isoDate
 * @returns {string}
 */
export function formatIndonesianDateLong(isoDate) {
  if (!isoDate) return '—'
  const parts = String(isoDate).slice(0, 10).split('-')
  if (parts.length !== 3) return String(isoDate)
  const [year, monthStr, dayStr] = parts
  const monthIdx = Number(monthStr) - 1
  const monthLabel = INDONESIAN_MONTHS[monthIdx]
  if (!monthLabel) return String(isoDate)
  return `${dayStr.padStart(2, '0')} ${monthLabel} ${year}`
}

/**
 * Memformat tanggal lahir ISO `YYYY-MM-DD` menjadi `DD-MM-YYYY`.
 *
 * @param {string|null|undefined} isoDate
 * @returns {string}
 */
export function formatBirthDateDMY(isoDate) {
  if (!isoDate) return '—'
  const parts = String(isoDate).slice(0, 10).split('-')
  if (parts.length !== 3) return String(isoDate)
  return `${parts[2]}-${parts[1]}-${parts[0]}`
}

/**
 * Memastikan jam tampil dalam format `HH:mm:ss`.
 *
 * @param {string|null|undefined} timeStr
 * @returns {string}
 */
export function formatTimeHMS(timeStr) {
  if (!timeStr) return '00:00:00'
  const clean = String(timeStr).replace(/\s*WIB/i, '').trim()
  if (/^\d{2}:\d{2}$/.test(clean)) return `${clean}:00`
  if (/^\d{2}:\d{2}:\d{2}$/.test(clean)) return clean
  return clean || '00:00:00'
}

/**
 * Nilai waktu numerik (epoch ms lokal) untuk pengurutan kronologis yang akurat.
 *
 * @param {string|null|undefined} isoDate
 * @param {string|null|undefined} timeStr
 * @returns {number}
 */
export function toDateTimeTimestamp(isoDate, timeStr) {
  if (!isoDate) return 0
  const datePart = String(isoDate).slice(0, 10)
  const timePart = formatTimeHMS(timeStr)
  const timestamp = new Date(`${datePart}T${timePart}`).getTime()
  return Number.isFinite(timestamp) ? timestamp : 0
}

/**
 * Menentukan tone token warna BigSIRS untuk badge Status Resep.
 *
 * @param {string} status
 * @returns {'success'|'warning'|'primary'|'neutral'}
 */
export function getPharmacyStatusTone(status) {
  if (status === 'Selesai') return 'success'
  if (status === 'Proses') return 'primary'
  if (status === 'Menunggu Bayar') return 'warning'
  return 'neutral'
}

/**
 * Kelas CSS badge berbasis token BigSIRS (`tokens.css`) yang kontras dan mudah dibedakan.
 *
 * @param {'success'|'warning'|'primary'|'neutral'} tone
 * @returns {string}
 */
export function getPharmacyBadgeClass(tone) {
  switch (tone) {
    case 'success':
      return 'border border-success/25 bg-success-subtle text-success-strong'
    case 'warning':
      return 'border border-warning/30 bg-warning-subtle text-warning-strong'
    case 'primary':
      return 'border border-primary/25 bg-primary-subtle text-primary-strong'
    default:
      return 'border border-line bg-canvas text-fg-muted'
  }
}

/**
 * Menyaring daftar order resep berdasarkan kata kunci identitas pasien, rentang tanggal admisi,
 * status resep, dan poliklinik pengirim.
 *
 * @param {Array<Record<string, any>>} orders
 * @param {{ search?: string, startDate?: string, endDate?: string, status?: string, polyclinic?: string }} filters
 * @returns {Array<Record<string, any>>}
 */
export function filterPharmacyOrders(orders, filters = {}) {
  const query = String(filters.search ?? '').trim().toLowerCase()
  const compactQuery = query.replace(/[\s-]/g, '')
  const startTs = filters.startDate ? toDateTimeTimestamp(filters.startDate, '00:00:00') : null
  const endTs = filters.endDate ? toDateTimeTimestamp(filters.endDate, '23:59:59') : null
  const statusFilter = String(filters.status ?? 'Semua Status')
  const polyclinicFilter = String(filters.polyclinic ?? 'Semua Klinik')

  return orders.filter((item) => {
    if (query) {
      const name = String(item.patientName ?? '').toLowerCase()
      const rm = String(item.medicalRecordNumber ?? '').toLowerCase()
      const compactRm = rm.replace(/[\s-]/g, '')
      const nik = String(item.nik ?? '').toLowerCase()
      const matchedIdentity =
        name.includes(query) ||
        rm.includes(query) ||
        (compactQuery !== '' && compactRm.includes(compactQuery)) ||
        nik.includes(query)
      if (!matchedIdentity) return false
    }

    if (startTs !== null || endTs !== null) {
      const admTs = toDateTimeTimestamp(item.admissionDate, item.admissionTime)
      if (startTs !== null && admTs < startTs) return false
      if (endTs !== null && admTs > endTs) return false
    }

    if (statusFilter && statusFilter !== 'Semua Status') {
      if (item.prescriptionStatus !== statusFilter) return false
    }

    if (polyclinicFilter && polyclinicFilter !== 'Semua Klinik') {
      if (item.clinic !== polyclinicFilter) return false
    }

    return true
  })
}

/**
 * Mengurutkan order resep sebelum paginasi.
 * Kolom waktu diurutkan dari nilai tanggal + jam, bukan teks tanggal Indonesia.
 *
 * @param {Array<Record<string, any>>} orders
 * @param {string} sortKey
 * @param {'asc'|'desc'} sortDirection
 * @returns {Array<Record<string, any>>}
 */
export function sortPharmacyOrders(orders, sortKey = 'orderAt', sortDirection = 'desc') {
  const dir = sortDirection === 'asc' ? 1 : -1

  return [...orders].sort((a, b) => {
    if (sortKey === 'admissionAt') {
      const diff =
        toDateTimeTimestamp(a.admissionDate, a.admissionTime) -
        toDateTimeTimestamp(b.admissionDate, b.admissionTime)
      if (diff !== 0) return diff * dir
    } else if (sortKey === 'orderAt') {
      const diff =
        toDateTimeTimestamp(a.orderDate, a.orderTime) -
        toDateTimeTimestamp(b.orderDate, b.orderTime)
      if (diff !== 0) return diff * dir
    } else if (sortKey === 'queueNumber') {
      const qa = String(a.queueNumber ?? '').trim()
      const qb = String(b.queueNumber ?? '').trim()
      if (!qa && !qb) return 0
      if (!qa) return 1
      if (!qb) return -1
      const diff = qa.localeCompare(qb, 'id', { numeric: true, sensitivity: 'base' })
      if (diff !== 0) return diff * dir
    } else {
      const va = String(a[sortKey] ?? '').trim()
      const vb = String(b[sortKey] ?? '').trim()
      if (!va && !vb) return 0
      if (!va) return 1
      if (!vb) return -1
      const diff = va.localeCompare(vb, 'id', { sensitivity: 'base' })
      if (diff !== 0) return diff * dir
    }

    return String(a.id).localeCompare(String(b.id)) * dir
  })
}
