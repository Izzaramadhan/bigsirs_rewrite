/**
 * Generator pola batang Code 39 deterministik berbasis SVG untuk nomor rekam medis.
 */
const CODE39_PATTERNS = {
  '0': 'nnnwwnwnn',
  '1': 'wnnwnnnnw',
  '2': 'nnwwnnnnw',
  '3': 'wnwwnnnnn',
  '4': 'nnnwwnnnw',
  '5': 'wnnwwnnnn',
  '6': 'nnwwwnnnn',
  '7': 'nnnwnnwnw',
  '8': 'wnnwnnwnn',
  '9': 'nnwwnnwnn',
  A: 'wnnnnwnnw',
  B: 'nnwnnwnnw',
  C: 'wnwnnwnnn',
  D: 'nnnnwwnnw',
  E: 'wnnnwwnnn',
  F: 'nnwnwwnnn',
  G: 'nnnnnwwnw',
  H: 'wnnnnwwnn',
  I: 'nnwnnwwnn',
  J: 'nnnnwwwnn',
  K: 'wnnnnnnww',
  L: 'nnwnnnnww',
  M: 'wnwnnnnwn',
  N: 'nnnnwnnww',
  O: 'wnnnwnnwn',
  P: 'nnwnwnnwn',
  Q: 'nnnnnnwww',
  R: 'wnnnnnwwn',
  S: 'nnwnnnwwn',
  T: 'nnnnwnwwn',
  U: 'wwnnnnnnw',
  V: 'nwwnnnnnw',
  W: 'wwwnnnnnn',
  X: 'nwnnwnnnw',
  Y: 'wwnnwnnnn',
  Z: 'nwwnwnnnn',
  '-': 'nwnnnnwnw',
  '.': 'wwnnnnwnn',
  ' ': 'nwwnnnwnn',
  $: 'nwnwnwnnn',
  '/': 'nwnwnnnwn',
  '+': 'nwnnnwnwn',
  '%': 'nnnwnwnwn',
  '*': 'nwnnwnwnn',
}

export function sanitizeBarcodeText(raw) {
  const cleaned = String(raw ?? '')
    .toUpperCase()
    .replace(/[^0-9A-Z\-. $/+%]/g, '')
    .trim()
  return cleaned || '000000'
}

export function buildCode39SvgData(rawValue, { narrow = 2, wide = 5, gap = 2, height = 38 } = {}) {
  const text = sanitizeBarcodeText(rawValue)
  const full = `*${text}*`
  const bars = []
  let x = 0

  for (let cIdx = 0; cIdx < full.length; cIdx += 1) {
    const pattern = CODE39_PATTERNS[full[cIdx]] || CODE39_PATTERNS['-']
    for (let pIdx = 0; pIdx < pattern.length; pIdx += 1) {
      const width = pattern[pIdx] === 'w' ? wide : narrow
      const isBar = pIdx % 2 === 0
      if (isBar) {
        bars.push({ x, width, height })
      }
      x += width
    }
    if (cIdx < full.length - 1) {
      x += gap
    }
  }

  return {
    text,
    encodedText: full,
    width: Math.max(1, x),
    height,
    viewBox: `0 0 ${Math.max(1, x)} ${height}`,
    bars,
  }
}
