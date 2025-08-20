import React, { useState } from 'react'
import { api, type Auth } from '../api'

type Props = { onSuccess: (auth: Auth) => void }

export default function LoginForm({ onSuccess }: Props) {
  const [email, setEmail] = useState('admin@tick.local')
  const [password, setPassword] = useState('admin123')
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState<string | null>(null)

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setLoading(true)
    setError(null)
    try {
      const auth = await api.login(email, password)
      onSuccess(auth)
    } catch (err: any) {
      setError(err?.message || 'Login failed')
    } finally {
      setLoading(false)
    }
  }

  return (
    <form onSubmit={handleSubmit} style={{ display: 'grid', gap: 12 }}>
      <label>
        <div>Email</div>
        <input value={email} onChange={e => setEmail(e.target.value)} placeholder="you@example.com" type="email" required style={{ width: '100%' }} />
      </label>
      <label>
        <div>Password</div>
        <input value={password} onChange={e => setPassword(e.target.value)} placeholder="••••••••" type="password" required style={{ width: '100%' }} />
      </label>
      {error && <div style={{ color: 'crimson' }}>{error}</div>}
      <button disabled={loading} type="submit">{loading ? 'Signing in…' : 'Sign in'}</button>
    </form>
  )
}
