import React, { useEffect, useMemo, useState } from 'react'
import LoginForm from './components/LoginForm'
import TimeTracker from './components/TimeTracker'
import { api, getStoredAuth, setStoredAuth, clearStoredAuth } from './api'

export default function App() {
  const [token, setToken] = useState<string | null>(getStoredAuth()?.token ?? null)
  const [user, setUser] = useState(getStoredAuth()?.user ?? null)
  const isAuthed = useMemo(() => Boolean(token && user), [token, user])

  useEffect(() => {
    if (token) api.setToken(token)
  }, [token])

  const handleLogout = async () => {
    try { await api.logout() } catch {}
    clearStoredAuth()
    setToken(null)
    setUser(null)
  }

  if (!isAuthed) {
    return (
      <div style={{ maxWidth: 420, margin: '64px auto', padding: 16, fontFamily: 'system-ui, sans-serif' }}>
        <h1 style={{ marginBottom: 8 }}>Tick</h1>
        <p style={{ color: '#555', marginBottom: 16 }}>Daily Time Record</p>
        <LoginForm onSuccess={(auth) => { setStoredAuth(auth); setToken(auth.token); setUser(auth.user) }} />
        <p style={{ color: '#888', marginTop: 16 }}>Default admin: admin@tick.local / admin123</p>
      </div>
    )
  }

  return (
    <div style={{ maxWidth: 800, margin: '32px auto', padding: 16, fontFamily: 'system-ui, sans-serif' }}>
      <header style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 24 }}>
        <div>
          <h2 style={{ margin: 0 }}>Tick</h2>
          <div style={{ color: '#555' }}>Signed in as {user.name} ({user.email})</div>
        </div>
        <button onClick={handleLogout}>Logout</button>
      </header>
      <TimeTracker />
    </div>
  )
}
