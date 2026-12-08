import { createContext, useContext, useEffect, useState } from 'react'
import { db } from './backend'
import { DEFAULT_DATA } from '../data/defaults'

const ContentCtx = createContext({ data: DEFAULT_DATA, ready: false })

const TABLES = ['services', 'board', 'clients', 'posts', 'gallery', 'videos', 'jobs', 'library']

// بيحمّل كل المحتوى من الباك اند (PHP + MySQL) مرة واحدة. أي جدول فاضي أو فيه مشكلة → المحتوى الافتراضي.
async function loadAll() {
  const [blocksRes, ...tableRes] = await Promise.all([
    db.from('blocks').select('key,data'),
    ...TABLES.map((t) => db.from(t).select('*').eq('active', true).order('sort_order', { ascending: true })),
  ])
  const data = { ...DEFAULT_DATA, blocks: { ...DEFAULT_DATA.blocks } }
  if (!blocksRes.error) {
    for (const row of blocksRes.data || []) {
      // القيم الفاضية في لوحة التحكم ما بتمسحش الافتراضي
      const clean = Object.fromEntries(Object.entries(row.data || {}).filter(([, v]) => v !== '' && v !== null && v !== undefined))
      data.blocks[row.key] = { ...(DEFAULT_DATA.blocks[row.key] || {}), ...clean }
    }
  }
  TABLES.forEach((t, i) => {
    const r = tableRes[i]
    if (!r.error && r.data && r.data.length) data[t] = r.data
  })
  return data
}

export function ContentProvider({ children }) {
  const [state, setState] = useState({ data: DEFAULT_DATA, ready: false })
  useEffect(() => {
    let alive = true
    loadAll()
      .then((data) => alive && setState({ data, ready: true }))
      .catch(() => alive && setState({ data: DEFAULT_DATA, ready: true }))
    return () => { alive = false }
  }, [])
  return <ContentCtx.Provider value={state}>{children}</ContentCtx.Provider>
}

export const useContent = () => useContext(ContentCtx).data
export const useBlock = (key) => useContext(ContentCtx).data.blocks[key] || {}
export const useReady = () => useContext(ContentCtx).ready

// رقم الهاتف: أرقام بس (بيحوّل الأرقام العربي ٠١٢ لإنجليزي) ويسمح بـ + في الأول
export const cleanPhone = (v) => String(v || '').replace(/[٠-٩]/g, (d) => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[۰-۹]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/(?!^\+)[^\d]/g, '').slice(0, 16)
export const validPhone = (v) => { const d = cleanPhone(v).replace(/\D/g, ''); return d.length >= 8 && d.length <= 15 }
export const phoneInput = { type: 'tel', inputMode: 'tel', dir: 'ltr', maxLength: 16, pattern: '\\+?[0-9]{8,15}', onInput: (e) => { const c = cleanPhone(e.target.value); if (c !== e.target.value) e.target.value = c } }

export async function sendMessage(payload) {
  const { error } = await db.from('messages').insert({ ...payload, is_read: false })
  if (error) throw error
}
