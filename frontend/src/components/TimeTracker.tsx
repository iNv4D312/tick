import React, { useEffect, useMemo, useState } from 'react'
import { api } from '../api'

function formatDate(s?: string | null) {
  if (!s) return '-'
  try { return new Date(s).toLocaleString() } catch { return s }
}

export default function TimeTracker() {
  const [entries, setEntries] = useState<any[]>([])
  const [loading, setLoading] = useState(false)
  const [notes, setNotes] = useState('')

  const refresh = async () => {
    setLoading(true)
    try {
      const list = await api.listEntries()
      setEntries(list)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => { refresh() }, [])

  const openEntry = useMemo(() => entries.find(e => !e.clock_out), [entries])

  const handleClockIn = async () => {
    await api.clockIn(notes || undefined)
    setNotes('')
    refresh()
  }
  const handleClockOut = async () => {
    await api.clockOut()
    refresh()
  }

  return (
    <div>
      <section style={{ marginBottom: 24 }}>
        {openEntry ? (
          <div style={{ display: 'flex', gap: 8, alignItems: 'center' }}>
            <span>Clocked in at {formatDate(openEntry.clock_in)}</span>
            <button onClick={handleClockOut}>Clock out</button>
          </div>
        ) : (
          <div style={{ display: 'flex', gap: 8, alignItems: 'center' }}>
            <input placeholder="Notes (optional)" value={notes} onChange={e => setNotes(e.target.value)} />
            <button onClick={handleClockIn}>Clock in</button>
          </div>
        )}
      </section>

      <section>
        <h3 style={{ margin: '8px 0' }}>My entries {loading && <small>(loading…)</small>}</h3>
        <table style={{ width: '100%', borderCollapse: 'collapse' }}>
          <thead>
            <tr>
              <th style={{ textAlign: 'left', borderBottom: '1px solid #ddd', padding: 8 }}>Clock in</th>
              <th style={{ textAlign: 'left', borderBottom: '1px solid #ddd', padding: 8 }}>Clock out</th>
              <th style={{ textAlign: 'left', borderBottom: '1px solid #ddd', padding: 8 }}>Notes</th>
            </tr>
          </thead>
          <tbody>
            {entries.map(e => (
              <tr key={e.id}>
                <td style={{ borderBottom: '1px solid #eee', padding: 8 }}>{formatDate(e.clock_in)}</td>
                <td style={{ borderBottom: '1px solid #eee', padding: 8 }}>{formatDate(e.clock_out)}</td>
                <td style={{ borderBottom: '1px solid #eee', padding: 8 }}>{e.notes || ''}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </section>
    </div>
  )
}
