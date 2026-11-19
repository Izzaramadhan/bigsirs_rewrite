import { describe, expect, it } from 'vitest'
import { filterNavigation, normalizeMenuLink } from '@/utils/navigation'

const navigation = [
  {
    label: 'PELAYANAN',
    items: [
      { name: 'Dashboard', path: '/dashboard' },
      { name: 'Pendaftaran', path: '/pendaftaran', access: ['pendaftaran/pasien'] },
      { name: 'Billing', path: '/billing', access: ['billing'] },
    ],
  },
  {
    label: 'MASTER',
    items: [
      {
        name: 'Master Data',
        submenu: [
          { name: 'Dokter', path: '/master-data/doctors', access: ['master/dokter'] },
          { name: 'Bed', submenu: [{ name: 'Kamar', path: '/master-data/bed/rooms', access: ['master/kamar'] }] },
        ],
      },
    ],
  },
]

describe('normalizeMenuLink', () => {
  it.each([
    ['Pendaftaran/Pasien/', 'pendaftaran/pasien'],
    ['/pendaftaran/pasien?tab=1', 'pendaftaran/pasien'],
    ['  billing ', 'billing'],
    [null, ''],
  ])('%s → %s', (input, expected) => {
    expect(normalizeMenuLink(input)).toBe(expected)
  })
})

describe('filterNavigation', () => {
  it('menampilkan item tanpa access dan item yang diizinkan', () => {
    const result = filterNavigation(navigation, ['/Pendaftaran/Pasien'])

    expect(result.map((group) => group.label)).toEqual(['PELAYANAN'])
    expect(result[0].items.map((item) => item.name)).toEqual(['Dashboard', 'Pendaftaran'])
  })

  it('menyaring submenu bertingkat dan menyembunyikan induk yang kosong', () => {
    const result = filterNavigation(navigation, ['master/kamar'])
    const master = result.find((group) => group.label === 'MASTER').items[0]

    expect(master.submenu.map((item) => item.name)).toEqual(['Bed'])
    expect(master.submenu[0].submenu.map((item) => item.name)).toEqual(['Kamar'])
  })

  it('tidak mengubah konfigurasi aslinya', () => {
    filterNavigation(navigation, [])

    expect(navigation[1].items[0].submenu).toHaveLength(2)
  })
})
