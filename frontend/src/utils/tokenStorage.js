const STORAGE_KEY = 'bigsimrs.token'
const LEGACY_KEY = 'token'

/**
 * Satu-satunya tempat token login disimpan dan dibaca.
 * Token Sanctum dikirim sebagai header Authorization: Bearer <token>.
 */
export const tokenStorage = {
  get() {
    try {
      return localStorage.getItem(STORAGE_KEY)
    } catch {
      return null
    }
  },

  set(token) {
    try {
      localStorage.setItem(STORAGE_KEY, token)
      localStorage.removeItem(LEGACY_KEY)
    } catch {
      // Storage diblokir (mode privat): sesi tetap jalan sampai tab ditutup.
    }
  },

  clear() {
    try {
      localStorage.removeItem(STORAGE_KEY)
      localStorage.removeItem(LEGACY_KEY)
    } catch {
      // abaikan
    }
  },
}
