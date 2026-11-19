import http from '@/utils/axios'

/**
 * Endpoint auth backend (big_simrsbe):
 *   POST /auth/login          { username, password, group_id? } → { data: Session, token, token_type }
 *   GET  /auth/me             → { data: Session }
 *   PUT  /auth/active-group   { group_id } → { data: Session }
 *   POST /auth/logout         → 204
 *
 * @typedef {{ id: number, name: string, username: string, employee_id: number|null }} SessionUser
 * @typedef {{ id: number, name: string|null, is_default: boolean }} SessionGroup
 * @typedef {{ id: number, name: string, link: string, type: string, branch: number, branch_child: number, order: number }} SessionMenu
 * @typedef {{ user: SessionUser, active_group: SessionGroup, groups: SessionGroup[], menus: SessionMenu[], expires_at: string|null }} Session
 */
export const authService = {
  /** @returns {Promise<{ data: Session, token: string, token_type: string }>} */
  login: ({ username, password, groupId = null }) =>
    http
      .post('/auth/login', { username, password, ...(groupId ? { group_id: groupId } : {}) })
      .then((res) => res.data),

  /** @returns {Promise<{ data: Session }>} */
  me: () => http.get('/auth/me').then((res) => res.data),

  /** @returns {Promise<{ data: Session }>} */
  switchGroup: (groupId) => http.put('/auth/active-group', { group_id: groupId }).then((res) => res.data),

  logout: () => http.post('/auth/logout'),
}
