import { beforeEach, describe, expect, it, vi } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { createMemoryHistory, createRouter } from 'vue-router'
import LoginView from '@/views/LoginView.vue'
import { authService } from '@/services/auth.service'
import { useAuthStore } from '@/stores/auth'

vi.mock('@/services/auth.service', () => ({
  authService: { login: vi.fn(), me: vi.fn(), switchGroup: vi.fn(), logout: vi.fn() },
}))

async function mountLogin(path = '/login') {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/login', name: 'login', component: LoginView },
      { path: '/dashboard', name: 'dashboard', component: { template: '<div>dashboard</div>' } },
      { path: '/billing', name: 'billing', component: { template: '<div>billing</div>' } },
    ],
  })
  router.push(path)
  await router.isReady()

  const wrapper = mount(LoginView, { global: { plugins: [router] } })
  return { wrapper, router }
}

async function submit(wrapper, username = 'siti', password = 'rahasia') {
  await wrapper.find('#username').setValue(username)
  await wrapper.find('#password').setValue(password)
  await wrapper.find('form').trigger('submit')
  await flushPromises()
}

describe('LoginView', () => {
  beforeEach(() => {
    localStorage.clear()
    vi.clearAllMocks()
    setActivePinia(createPinia())
  })

  it('tidak lagi menampilkan captcha', async () => {
    const { wrapper } = await mountLogin()

    expect(wrapper.text()).not.toMatch(/captcha/i)
    expect(wrapper.find('input[aria-label="CAPTCHA Answer"]').exists()).toBe(false)
  })

  it('login berhasil lalu pindah ke halaman redirect', async () => {
    authService.login.mockResolvedValue({ data: { user: { id: 1 } }, token: '1|abc' })
    const { wrapper, router } = await mountLogin('/login?redirect=/billing')

    await submit(wrapper)

    expect(authService.login).toHaveBeenCalledWith({ username: 'siti', password: 'rahasia', groupId: null })
    expect(router.currentRoute.value.path).toBe('/billing')
  })

  it('menampilkan pesan dari backend dan mengosongkan password saat gagal', async () => {
    authService.login.mockRejectedValue(
      Object.assign(new Error('422'), {
        response: { status: 422, data: { message: 'x', errors: { username: ['Username atau password salah.'] } } },
      }),
    )
    const { wrapper } = await mountLogin()

    await submit(wrapper)

    expect(wrapper.text()).toContain('Username atau password salah.')
    expect(wrapper.find('#username').attributes('aria-invalid')).toBe('true')
    expect(wrapper.find('#password').element.value).toBe('')
  })

  it('menampilkan pesan sesi berakhir dari store', async () => {
    useAuthStore().notice = 'Sesi Anda sudah berakhir. Silakan login lagi.'

    const { wrapper } = await mountLogin()

    expect(wrapper.text()).toContain('Sesi Anda sudah berakhir. Silakan login lagi.')
  })
})
