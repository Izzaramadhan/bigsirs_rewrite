import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useAuthStore } from '@/stores/auth'
import { authService } from '@/services/auth.service'
import { tokenStorage } from '@/utils/tokenStorage'

vi.mock('@/services/auth.service', () => ({
  authService: {
    login: vi.fn(),
    me: vi.fn(),
    switchGroup: vi.fn(),
    logout: vi.fn(),
  },
}))

const session = (overrides = {}) => ({
  user: { id: 7, name: 'Siti', username: 'siti', employee_id: null },
  active_group: { id: 2, name: 'Pendaftaran', is_default: true },
  groups: [
    { id: 2, name: 'Pendaftaran', is_default: true },
    { id: 5, name: 'Kasir', is_default: false },
  ],
  menus: [{ id: 1, name: 'Pasien', link: 'pendaftaran/pasien' }],
  expires_at: '2026-11-19T18:00:00+07:00',
  ...overrides,
})

const httpError = (status, data = {}) => Object.assign(new Error('http'), { response: { status, data } })

describe('auth store', () => {
  beforeEach(() => {
    localStorage.clear()
    vi.clearAllMocks()
    setActivePinia(createPinia())
  })

  it('login menyimpan token dan sesi', async () => {
    authService.login.mockResolvedValue({ data: session(), token: '1|abc', token_type: 'Bearer' })
    const store = useAuthStore()

    const result = await store.login({ username: 'siti', password: 'rahasia' })

    expect(result).toEqual({ ok: true })
    expect(store.isAuthenticated).toBe(true)
    expect(store.user.name).toBe('Siti')
    expect(store.activeGroup.name).toBe('Pendaftaran')
    expect(store.menuLinks).toEqual(['pendaftaran/pasien'])
    expect(tokenStorage.get()).toBe('1|abc')
  })

  it('login gagal mengembalikan error per field tanpa menyimpan token', async () => {
    authService.login.mockRejectedValue(
      httpError(422, { message: 'invalid', errors: { username: ['Username atau password salah.'] } }),
    )
    const store = useAuthStore()

    const result = await store.login({ username: 'siti', password: 'salah' })

    expect(result.ok).toBe(false)
    expect(result.error.fieldErrors.username).toBe('Username atau password salah.')
    expect(store.isAuthenticated).toBe(false)
    expect(tokenStorage.get()).toBeNull()
  })

  it('memberi pesan khusus saat terlalu banyak percobaan', async () => {
    authService.login.mockRejectedValue(httpError(429, { message: 'Too Many Attempts.' }))

    const result = await useAuthStore().login({ username: 'siti', password: 'salah' })

    expect(result.error.message).toBe('Terlalu banyak percobaan login. Tunggu satu menit lalu coba lagi.')
  })

  it('initialize memulihkan sesi dari token tersimpan', async () => {
    tokenStorage.set('1|abc')
    authService.me.mockResolvedValue({ data: session() })
    const store = useAuthStore()

    await store.initialize()

    expect(store.initialized).toBe(true)
    expect(store.isAuthenticated).toBe(true)
  })

  it('initialize membuang token yang ditolak server', async () => {
    tokenStorage.set('1|lama')
    authService.me.mockRejectedValue(httpError(401))
    const store = useAuthStore()

    await store.initialize()

    expect(store.isAuthenticated).toBe(false)
    expect(tokenStorage.get()).toBeNull()
    expect(store.notice).toBe('')
  })

  it('initialize menampilkan alasan saat grup akses dicabut', async () => {
    tokenStorage.set('1|abc')
    authService.me.mockRejectedValue(
      httpError(403, { message: 'Grup akses sesi ini sudah tidak berlaku. Silakan login ulang.' }),
    )
    const store = useAuthStore()

    await store.initialize()

    expect(store.notice).toBe('Grup akses sesi ini sudah tidak berlaku. Silakan login ulang.')
  })

  it('initialize tanpa token tidak memanggil server', async () => {
    const store = useAuthStore()

    await store.initialize()

    expect(authService.me).not.toHaveBeenCalled()
    expect(store.initialized).toBe(true)
  })

  it('pindah grup mengganti sesi', async () => {
    authService.login.mockResolvedValue({ data: session(), token: '1|abc' })
    authService.switchGroup.mockResolvedValue({
      data: session({ active_group: { id: 5, name: 'Kasir', is_default: false }, menus: [] }),
    })
    const store = useAuthStore()
    await store.login({ username: 'siti', password: 'rahasia' })

    const result = await store.switchGroup(5)

    expect(result).toEqual({ ok: true })
    expect(authService.switchGroup).toHaveBeenCalledWith(5)
    expect(store.activeGroup.name).toBe('Kasir')
    expect(store.menuLinks).toEqual([])
  })

  it('logout membuang sesi walau server gagal dihubungi', async () => {
    authService.login.mockResolvedValue({ data: session(), token: '1|abc' })
    authService.logout.mockRejectedValue(new Error('offline'))
    const store = useAuthStore()
    await store.login({ username: 'siti', password: 'rahasia' })

    await store.logout()

    expect(store.isAuthenticated).toBe(false)
    expect(tokenStorage.get()).toBeNull()
  })

  it('expire membuang sesi dan menyiapkan pesan untuk halaman login', async () => {
    authService.login.mockResolvedValue({ data: session(), token: '1|abc' })
    const store = useAuthStore()
    await store.login({ username: 'siti', password: 'rahasia' })

    store.expire()

    expect(store.isAuthenticated).toBe(false)
    expect(store.notice).toBe('Sesi Anda sudah berakhir. Silakan login lagi.')
  })
})
