export type User = { id: number; name: string; email: string; role: string }
export type Auth = { token: string; expires_at: string; user: User }

const BASE_URL = '/api'
let authToken: string | null = null

export const api = {
  setToken: (t: string | null) => { authToken = t },
  async login(email: string, password: string): Promise<Auth> {
    const res = await fetch(`${BASE_URL}/auth/login`, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ email, password }) })
    if (!res.ok) throw new Error('Login failed')
    const auth: Auth = await res.json()
    authToken = auth.token
    return auth
  },
  async me(): Promise<User> {
    const res = await fetch(`${BASE_URL}/me`, { headers: { 'Authorization': `Bearer ${authToken}` } })
    if (!res.ok) throw new Error('Unauthorized')
    return res.json()
  },
  async logout(): Promise<void> {
    await fetch(`${BASE_URL}/auth/logout`, { method: 'POST', headers: { 'Authorization': `Bearer ${authToken}` } })
  },
  async clockIn(notes?: string) {
    const res = await fetch(`${BASE_URL}/time/clock-in`, { method: 'POST', headers: { 'Authorization': `Bearer ${authToken}`, 'Content-Type': 'application/json' }, body: JSON.stringify({ notes }) })
    if (!res.ok) throw new Error('Clock-in failed')
    return res.json()
  },
  async clockOut() {
    const res = await fetch(`${BASE_URL}/time/clock-out`, { method: 'POST', headers: { 'Authorization': `Bearer ${authToken}` } })
    if (!res.ok) throw new Error('Clock-out failed')
    return res.json()
  },
  async listEntries(): Promise<any[]> {
    const res = await fetch(`${BASE_URL}/time`, { headers: { 'Authorization': `Bearer ${authToken}` } })
    if (!res.ok) throw new Error('Fetch entries failed')
    return res.json()
  }
}

const STORAGE_KEY = 'tick_auth'
export function getStoredAuth(): Auth | null {
  const raw = localStorage.getItem(STORAGE_KEY)
  if (!raw) return null
  try { return JSON.parse(raw) } catch { return null }
}
export function setStoredAuth(auth: Auth) {
  localStorage.setItem(STORAGE_KEY, JSON.stringify(auth))
}
export function clearStoredAuth() {
  localStorage.removeItem(STORAGE_KEY)
}
