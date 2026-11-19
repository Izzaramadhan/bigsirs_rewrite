import axios from 'axios'
import { tokenStorage } from './tokenStorage'

const baseURL = import.meta.env.VITE_API_BASE_URL

if (!baseURL) {
  throw new Error('VITE_API_BASE_URL belum dikonfigurasi')
}

/**
 * Satu-satunya instance HTTP untuk seluruh aplikasi.
 *
 * File ini sengaja TIDAK meng-import router atau store (dulu terjadi import
 * melingkar axios → store → axios). Reaksi terhadap 401 didaftarkan dari luar
 * lewat onUnauthorized(), lihat src/main.js.
 */
const api = axios.create({
  baseURL,
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json',
  },
})

let unauthorizedHandler = null

/**
 * Daftarkan aksi saat server membalas 401 (token tidak berlaku / kedaluwarsa).
 * @param {() => void} handler
 */
export function onUnauthorized(handler) {
  unauthorizedHandler = handler
}

api.interceptors.request.use((config) => {
  const token = tokenStorage.get()
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

api.interceptors.response.use(
  (response) => response,
  (error) => {
    const isLoginRequest = error.config?.url === '/auth/login'
    if (error.response?.status === 401 && !isLoginRequest) {
      unauthorizedHandler?.()
    }
    return Promise.reject(error)
  },
)

export default api
