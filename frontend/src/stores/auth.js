import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { authService } from '@/services/auth.service'
import { normalizeApiError } from '@/utils/http-error'
import { tokenStorage } from '@/utils/tokenStorage'

/**
 * Sesi login: token, user, grup akses aktif, dan menu yang boleh dibuka.
 *
 * Aturan:
 * - Hanya store ini yang menulis token (lewat tokenStorage).
 * - Komponen membaca `user`, `activeGroup`, `groups`, `menuLinks`; tidak memanggil API auth sendiri.
 * - Error dikembalikan dalam bentuk normalizeApiError() supaya form bisa menampilkan error per field.
 */
export const useAuthStore = defineStore('auth', () => {
  const token = ref(tokenStorage.get())
  /** @type {import('vue').Ref<import('@/services/auth.service').Session|null>} */
  const session = ref(null)
  const initialized = ref(false)
  const loading = ref(false)
  /** Pesan untuk halaman login, mis. saat sesi berakhir. */
  const notice = ref('')

  const user = computed(() => session.value?.user ?? null)
  const activeGroup = computed(() => session.value?.active_group ?? null)
  const groups = computed(() => session.value?.groups ?? [])
  const menus = computed(() => session.value?.menus ?? [])
  const menuLinks = computed(() => menus.value.map((menu) => menu.link))
  const isAuthenticated = computed(() => Boolean(token.value && session.value))

  function setSession(nextSession) {
    session.value = nextSession
  }

  function clear(message = '') {
    token.value = null
    session.value = null
    notice.value = message
    tokenStorage.clear()
  }

  /**
   * Dipanggil sekali oleh router guard sebelum navigasi pertama.
   */
  async function initialize() {
    if (initialized.value) return

    if (token.value) {
      try {
        setSession((await authService.me()).data)
      } catch (error) {
        const { status, message } = normalizeApiError(error)
        clear(status === 403 ? message : '')
      }
    }

    initialized.value = true
  }

  /**
   * @returns {Promise<{ ok: true } | { ok: false, error: ReturnType<typeof normalizeApiError> }>}
   */
  async function login({ username, password, groupId = null }) {
    loading.value = true
    notice.value = ''

    try {
      const response = await authService.login({ username, password, groupId })
      token.value = response.token
      tokenStorage.set(response.token)
      setSession(response.data)
      return { ok: true }
    } catch (error) {
      const normalized = normalizeApiError(error, 'Login gagal. Periksa koneksi lalu coba lagi.')
      if (normalized.status === 429) {
        normalized.message = 'Terlalu banyak percobaan login. Tunggu satu menit lalu coba lagi.'
      }
      return { ok: false, error: normalized }
    } finally {
      loading.value = false
    }
  }

  /**
   * @returns {Promise<{ ok: true } | { ok: false, error: ReturnType<typeof normalizeApiError> }>}
   */
  async function switchGroup(groupId) {
    try {
      setSession((await authService.switchGroup(groupId)).data)
      return { ok: true }
    } catch (error) {
      return { ok: false, error: normalizeApiError(error, 'Gagal pindah grup akses.') }
    }
  }

  async function logout() {
    try {
      await authService.logout()
    } catch {
      // Token tetap dibuang di sisi klien walau server tidak bisa dihubungi.
    } finally {
      clear()
    }
  }

  /** Dipanggil interceptor axios saat server membalas 401. */
  function expire() {
    if (token.value) clear('Sesi Anda sudah berakhir. Silakan login lagi.')
  }

  return {
    token,
    session,
    initialized,
    loading,
    notice,
    user,
    activeGroup,
    groups,
    menus,
    menuLinks,
    isAuthenticated,
    initialize,
    login,
    switchGroup,
    logout,
    expire,
    clear,
  }
})
