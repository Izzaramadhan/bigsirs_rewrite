/**
 * Samakan bentuk link menu: huruf kecil, tanpa query string, tanpa garis miring di awal/akhir.
 * 'Pendaftaran/Pasien/' dan '/pendaftaran/pasien?x=1' dianggap sama.
 *
 * @param {string|null|undefined} link
 */
export function normalizeMenuLink(link) {
  return String(link ?? '')
    .trim()
    .split('?')[0]
    .replace(/^\/+|\/+$/g, '')
    .toLowerCase()
}

/**
 * Saring menu sidebar berdasarkan link menu yang boleh dibuka grup aktif.
 *
 * - Item dengan `access` tampil kalau salah satu link-nya ada di `allowedLinks`.
 * - Item tanpa `access` selalu tampil (belum dipetakan ke tbl_user_modul).
 * - Induk submenu disembunyikan kalau semua anaknya tersaring habis.
 * - Grup yang kosong disembunyikan.
 *
 * @template {{ items: object[] }} TGroup
 * @param {TGroup[]} navigation
 * @param {string[]} allowedLinks
 * @returns {TGroup[]}
 */
export function filterNavigation(navigation, allowedLinks) {
  const allowed = new Set(allowedLinks.map(normalizeMenuLink))

  const isAllowed = (item) =>
    !item.access?.length || item.access.some((link) => allowed.has(normalizeMenuLink(link)))

  const filterItems = (items) =>
    items.flatMap((item) => {
      if (!isAllowed(item)) return []
      if (!item.submenu) return [item]

      const submenu = filterItems(item.submenu)
      return submenu.length ? [{ ...item, submenu }] : []
    })

  return navigation
    .map((group) => ({ ...group, items: filterItems(group.items) }))
    .filter((group) => group.items.length > 0)
}
